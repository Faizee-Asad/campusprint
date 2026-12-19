<?php
/**
 * Home & Legal Pages Controller — Milestone 12.
 */

declare(strict_types=1);

class HomeController extends Controller
{
    /**
     * Launch-ready student landing page.
     */
    public function index(Request $request): void
    {
        $startingBwPaise = 200;
        $startingColorPaise = 600;
        $hostelCount = 0;

        if (Database::isAvailable()) {
            try {
                $bwRow = Database::fetchOne(
                    "SELECT MIN(price_paise) AS min_p FROM rate_cards WHERE color_mode = 'bw'"
                );
                $colRow = Database::fetchOne(
                    "SELECT MIN(price_paise) AS min_p FROM rate_cards WHERE color_mode = 'color'"
                );
                $hRow = Database::fetchOne('SELECT COUNT(*) AS cnt FROM hostels WHERE is_active = 1');

                if (!empty($bwRow['min_p'])) $startingBwPaise = (int) $bwRow['min_p'];
                if (!empty($colRow['min_p'])) $startingColorPaise = (int) $colRow['min_p'];
                $hostelCount = (int) ($hRow['cnt'] ?? 0);
            } catch (Throwable) {
                // Graceful defaults before schema import
            }
        }

        $this->render('home/index', [
            'pageTitle'          => config('app.name') . ' — ' . config('app.tagline'),
            'startingBwPaise'    => $startingBwPaise,
            'startingColorPaise' => $startingColorPaise,
            'hostelCount'        => $hostelCount,
            'retentionHours'     => (int) config('uploads.retention_hours', 48),
        ]);
    }

    /**
     * Legal pages: /terms, /privacy, /refunds (PRD Section 12).
     */
    public function terms(Request $request): void
    {
        $this->render('legal/page', [
            'pageTitle' => 'Terms & Content Policy — ' . config('app.name'),
            'heading'   => 'Terms of Service & Content Policy',
            'updated'   => date('d M Y'),
            'sections'  => [
                ['title' => '1. Acceptable Documents', 'body' => 'You confirm you own or have permission to print every uploaded document. Uploading illegal, pirated, obscene, hateful, or harmful material is strictly prohibited. Partner print shops reserve the right to reject violating orders, and accounts may be suspended.'],
                ['title' => '2. Pricing & Verification', 'body' => 'Per-page prices, binding, lamination, delivery fees, and slab discounts are calculated automatically by our server and locked at checkout. For DOC/DOCX/PPT files whose exact page count cannot be detected in the browser, final pricing is confirmed by the print shop before printing begins.'],
                ['title' => '3. Hostel Delivery & Safety Rules', 'body' => 'Deliveries are made only to designated handover points (such as the Main Gate or Warden Desk). Girls hostels enforce configurable delivery cut-off times; orders placed past cut-off are scheduled for the next morning slot.'],
                ['title' => '4. OTP Handover', 'body' => 'A 4-digit delivery OTP is shown in your order details. Share this OTP only when receiving your printed documents at the handover point.'],
            ],
        ]);
    }

    public function privacy(Request $request): void
    {
        $hours = (int) config('uploads.retention_hours', 48);
        $this->render('legal/page', [
            'pageTitle' => 'Privacy Policy — ' . config('app.name'),
            'heading'   => 'Privacy Policy (DPDP Principles)',
            'updated'   => date('d M Y'),
            'sections'  => [
                ['title' => '1. Purpose Limitation & Consent', 'body' => 'We collect only the details needed to print and deliver your order: mobile number (for OTP login & delivery coordination), name, hostel, room/block, and uploaded documents.'],
                ['title' => '2. Document Protection', 'body' => 'Uploaded documents are stored outside the public web root with script execution disabled and served only through short-lived, HMAC-signed, user-bound links. Other students can never access your orders or files.'],
                ['title' => '3. Automatic & Instant Deletion', 'body' => "Documents are automatically deleted {$hours} hours after delivery via scheduled cleanup. Orders marked Confidential (such as Aadhaar, PAN, or marksheets) are deleted immediately upon delivery. You can also permanently delete your files anytime from completed/cancelled orders."],
                ['title' => '4. Phone Privacy & Data Requests', 'body' => 'Your phone number is never shown to other students. To request account deletion or raise a privacy concern, submit a ticket under Support or contact the platform administrator.'],
            ],
        ]);
    }

    public function refunds(Request $request): void
    {
        $this->render('legal/page', [
            'pageTitle' => 'Refund & Cancellation Policy — ' . config('app.name'),
            'heading'   => 'Refund & Cancellation Policy',
            'updated'   => date('d M Y'),
            'sections'  => [
                ['title' => '1. Free Cancellation Before Acceptance', 'body' => 'You can cancel any order for free while its status is Placed (before the print shop accepts it).'],
                ['title' => '2. After Acceptance / Printing', 'body' => 'Once printing has started, orders cannot be cancelled online because paper and ink have already been consumed. Contact the shop if you need urgent adjustments.'],
                ['title' => '3. Stale Order Auto-Cancellation', 'body' => 'If a shop does not respond within the configured acceptance window (default 15 minutes), the order is automatically cancelled with zero charge.'],
                ['title' => '4. Wrong Print or Quality Issues', 'body' => 'Check your prints at handover before paying via cash or UPI. If pages are missing or misprinted, report an issue on your order page so our team can arrange a reprint or refund resolution.'],
            ],
        ]);
    }

    /**
     * Lightweight JSON health endpoint for monitoring & smoke tests.
     */
    public function health(Request $request): void
    {
        $dbOk = Database::isAvailable();

        $this->json([
            'ok'       => true,
            'app'      => config('app.name'),
            'version'  => config('app.version'),
            'env'      => config('app.env'),
            'php'      => PHP_VERSION,
            'database' => $dbOk ? 'connected' : 'disconnected',
            'time'     => date('c'),
        ], 200);
    }

    /**
     * Demo POST endpoint to verify CSRF middleware end-to-end.
     */
    public function csrfCheck(Request $request): void
    {
        $this->json([
            'ok'      => true,
            'message' => 'CSRF token verified successfully.',
            'echo'    => (string) $request->input('ping', 'pong'),
        ]);
    }
}
