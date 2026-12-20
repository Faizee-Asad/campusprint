<?php
/**
 * Server-side Pricing Engine (Source of Truth — PRD Section 9).
 *
 * All money values are integer paise. Mirrored identically in public/assets/js/new-order.js.
 */

declare(strict_types=1);

class PricingEngine
{
    /**
     * Parse a page range string like "1-5, 8, 10-12" against $maxPages.
     * Returns unique sorted count of selected pages.
     *
     * @return array{ok:bool, count:int, normalized:string, error?:string}
     */
    public static function parsePageRange(string $raw, int $maxPages): array
    {
        $maxPages = max(1, $maxPages);
        $clean = trim(strtolower($raw));

        if ($clean === '' || $clean === 'all') {
            return [
                'ok'         => true,
                'count'      => $maxPages,
                'normalized' => '1-' . $maxPages,
            ];
        }

        if (!preg_match('/^[\d\s,\-]+$/', $clean)) {
            return [
                'ok'         => false,
                'count'      => 0,
                'normalized' => '',
                'error'      => 'Page range can only contain numbers, hyphens, and commas (e.g. 1-5, 8).',
            ];
        }

        $pages = [];
        $parts = array_filter(array_map('trim', explode(',', $clean)), static fn (string $s): bool => $s !== '');

        foreach ($parts as $part) {
            if (str_contains($part, '-')) {
                $bounds = explode('-', $part);
                if (count($bounds) !== 2 || !ctype_digit(trim($bounds[0])) || !ctype_digit(trim($bounds[1]))) {
                    return ['ok' => false, 'count' => 0, 'normalized' => '', 'error' => "Invalid range token '{$part}'."];
                }
                $start = (int) trim($bounds[0]);
                $end   = (int) trim($bounds[1]);
                if ($start < 1 || $end < $start || $end > $maxPages) {
                    return ['ok' => false, 'count' => 0, 'normalized' => '', 'error' => "Range '{$part}' is outside 1–{$maxPages}."];
                }
                for ($p = $start; $p <= $end; $p++) {
                    $pages[$p] = true;
                }
            } else {
                if (!ctype_digit($part)) {
                    return ['ok' => false, 'count' => 0, 'normalized' => '', 'error' => "Invalid page number '{$part}'."];
                }
                $p = (int) $part;
                if ($p < 1 || $p > $maxPages) {
                    return ['ok' => false, 'count' => 0, 'normalized' => '', 'error' => "Page {$p} is outside 1–{$maxPages}."];
                }
                $pages[$p] = true;
            }
        }

        if (empty($pages)) {
            return ['ok' => false, 'count' => 0, 'normalized' => '', 'error' => 'Please select at least one page.'];
        }

        return [
            'ok'         => true,
            'count'      => count($pages),
            'normalized' => preg_replace('/\s+/', '', $clean) ?? $clean,
        ];
    }

    /**
     * Pure calculation helper (unit-testable without DB).
     *
     * @param array<int, array> $rateCards
     * @param array<int, array> $services
     * @param array{slab_basis?:string, express_fee_paise?:int} $shop
     * @param array{delivery_fee_paise?:int, free_delivery_above_paise?:int|null} $hostelFee
     * @param array<int, array> $items
     * @return array{ok:bool, error?:string, lines?:array, summary?:array}
     */
    public static function calculate(
        array $shop,
        array $hostelFee,
        array $rateCards,
        array $services,
        array $items,
        string $deliverySlot,
        int $platformFeePaise = 0,
        int $discountPaise = 0
    ): array {
        if (empty($items)) {
            return ['ok' => false, 'error' => 'Please add at least one file to your order.'];
        }

        $serviceById = [];
        $laminationUnitPaise = 0;
        foreach ($services as $sv) {
            if (empty($sv['is_active'])) {
                continue;
            }
            $serviceById[(int) $sv['id']] = $sv;
            if (($sv['category'] ?? '') === 'lamination' && $laminationUnitPaise === 0) {
                $laminationUnitPaise = (int) $sv['price_paise'];
            }
        }

        $slabBasis = ($shop['slab_basis'] ?? 'page') === 'sheet' ? 'sheet' : 'page';
        $subtotal = 0;
        $anyNeedsConfirm = false;
        $lines = [];

        foreach ($items as $idx => $item) {
            $label = 'File ' . ($idx + 1);
            $pageCount = max(1, (int) ($item['page_count'] ?? 1));
            $needsConfirm = !empty($item['needs_page_confirm']);
            if ($needsConfirm) {
                $anyNeedsConfirm = true;
            }

            $rangeRes = self::parsePageRange((string) ($item['page_range'] ?? ''), $pageCount);
            if (!$rangeRes['ok']) {
                return ['ok' => false, 'error' => $label . ': ' . $rangeRes['error']];
            }

            $pagesSelected = $rangeRes['count'];
            $rawColorMode = (string) ($item['color_mode'] ?? 'bw');
            $colorMode = in_array($rawColorMode, ['bw', 'color', 'color_photo'], true)
                ? $rawColorMode
                : 'bw';
            $side = ($item['side'] ?? 'single') === 'double' ? 'double' : 'single';
            $rawPaperSize = (string) ($item['paper_size'] ?? 'A4');
            $paperSize = in_array($rawPaperSize, ['A4', 'A3', 'Legal'], true)
                ? $rawPaperSize
                : 'A4';
            $paperType = ($item['paper_type'] ?? 'normal') === 'bond' ? 'bond' : 'normal';
            $copies = max(1, min(500, (int) ($item['copies'] ?? 1)));
            $rawPps = (int) ($item['pages_per_sheet'] ?? 1);
            $pps = in_array($rawPps, [1, 2, 4], true) ? $rawPps : 1;
            $orientation = ($item['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';

            // Effective printed sides after N-up pages per sheet
            $effectiveSidesPerCopy = (int) ceil($pagesSelected / $pps);
            $totalSides = $effectiveSidesPerCopy * $copies;
            $physicalSheets = ($side === 'double') ? (int) ceil($totalSides / 2) : $totalSides;
            $slabCount = ($side === 'double' && $slabBasis === 'sheet') ? $physicalSheets : $totalSides;

            $unitRate = self::findSlabRate($rateCards, $colorMode, $side, $paperSize, $slabCount);
            if ($unitRate === null) {
                return [
                    'ok'    => false,
                    'error' => sprintf(
                        '%s: This shop has no rate configured for %s / %s / %s.',
                        $label,
                        strtoupper($colorMode),
                        $side,
                        $paperSize
                    ),
                ];
            }

            $printPaise = $totalSides * $unitRate;

            // Optional binding (per copy)
            $bindingId = !empty($item['binding_service_id']) ? (int) $item['binding_service_id'] : null;
            $bindingName = null;
            $bindingPaise = 0;
            if ($bindingId !== null) {
                if (!isset($serviceById[$bindingId]) || $serviceById[$bindingId]['category'] !== 'binding') {
                    return ['ok' => false, 'error' => $label . ': Selected binding option is unavailable.'];
                }
                $bindingName = (string) $serviceById[$bindingId]['name'];
                $bindingPaise = ((int) $serviceById[$bindingId]['price_paise']) * $copies;
            }

            // Optional lamination (per physical sheet)
            $lamination = !empty($item['lamination']) ? 1 : 0;
            $laminationPaise = ($lamination === 1 && $laminationUnitPaise > 0)
                ? ($laminationUnitPaise * $physicalSheets)
                : 0;

            $linePaise = $printPaise + $bindingPaise + $laminationPaise;
            $subtotal += $linePaise;

            $lines[] = [
                'page_count'           => $pageCount,
                'pages_selected'       => $pagesSelected,
                'page_range'           => $rangeRes['normalized'],
                'needs_page_confirm'   => $needsConfirm ? 1 : 0,
                'color_mode'           => $colorMode,
                'side'                 => $side,
                'paper_size'           => $paperSize,
                'paper_type'           => $paperType,
                'copies'               => $copies,
                'pages_per_sheet'      => $pps,
                'orientation'          => $orientation,
                'binding_service_id'   => $bindingId,
                'binding_name'         => $bindingName,
                'binding_price_paise'  => $bindingPaise,
                'lamination'           => $lamination,
                'lamination_price_paise' => $laminationPaise,
                'unit_rate_paise'      => $unitRate,
                'total_sides'          => $totalSides,
                'physical_sheets'      => $physicalSheets,
                'print_price_paise'    => $printPaise,
                'line_price_paise'     => $linePaise,
            ];
        }

        $baseDelivery = max(0, (int) ($hostelFee['delivery_fee_paise'] ?? 0));
        $freeAbove = $hostelFee['free_delivery_above_paise'] ?? null;
        $deliveryFee = ($freeAbove !== null && (int) $freeAbove > 0 && $subtotal >= (int) $freeAbove)
            ? 0
            : $baseDelivery;

        $expressFee = ($deliverySlot === 'asap') ? max(0, (int) ($shop['express_fee_paise'] ?? 0)) : 0;
        $platformFee = max(0, $platformFeePaise);
        $discount = max(0, $discountPaise);

        $rawTotal = max(0, $subtotal + $deliveryFee + $expressFee + $platformFee - $discount);
        // Round to nearest rupee for cash/UPI collection (PRD Section 9)
        $roundedTotal = (int) (round($rawTotal / 100) * 100);

        return [
            'ok'      => true,
            'lines'   => $lines,
            'summary' => [
                'subtotal_paise'     => $subtotal,
                'delivery_fee_paise' => $deliveryFee,
                'express_fee_paise'  => $expressFee,
                'platform_fee_paise' => $platformFee,
                'discount_paise'     => $discount,
                'raw_total_paise'    => $rawTotal,
                'total_paise'        => $roundedTotal,
                'free_delivery'      => ($baseDelivery > 0 && $deliveryFee === 0),
                'price_confirmed'    => $anyNeedsConfirm ? 0 : 1,
            ],
        ];
    }

    /**
     * Match highest-min_pages slab from an array of rate_cards rows.
     */
    private static function findSlabRate(array $rateCards, string $colorMode, string $side, string $paperSize, int $count): ?int
    {
        $bestMin = -1;
        $bestRate = null;

        foreach ($rateCards as $rc) {
            if (
                ($rc['color_mode'] ?? '') !== $colorMode
                || ($rc['side'] ?? '') !== $side
                || ($rc['paper_size'] ?? '') !== $paperSize
            ) {
                continue;
            }
            $min = (int) $rc['min_pages'];
            $max = ($rc['max_pages'] === null || $rc['max_pages'] === '') ? null : (int) $rc['max_pages'];
            if ($min <= $count && ($max === null || $max >= $count) && $min > $bestMin) {
                $bestMin = $min;
                $bestRate = (int) $rc['price_paise'];
            }
        }

        return $bestRate;
    }
}
