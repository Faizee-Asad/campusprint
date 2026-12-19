<?php
/**
 * Shop model (PDO prepared statements only).
 */

declare(strict_types=1);

class Shop
{
    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT s.*, u.name AS owner_name, u.email AS owner_email
             FROM shops s
             INNER JOIN users u ON u.id = s.owner_id
             ORDER BY s.created_at DESC'
        );
    }

    public static function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT s.*, u.name AS owner_name, u.email AS owner_email
             FROM shops s
             INNER JOIN users u ON u.id = s.owner_id
             WHERE s.id = :id
             LIMIT 1',
            [':id' => $id]
        );
    }

    public static function findByOwner(int $ownerId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM shops WHERE owner_id = :owner_id LIMIT 1',
            [':owner_id' => $ownerId]
        );
    }

    public static function create(array $data): int
    {
        $slug = self::uniqueSlug((string) $data['name']);

        return Database::insert('shops', [
            'owner_id'         => (int) $data['owner_id'],
            'name'             => trim((string) $data['name']),
            'slug'             => $slug,
            'phone'            => (string) $data['phone'],
            'address'          => trim((string) ($data['address'] ?? '')) ?: null,
            'upi_id'           => trim((string) ($data['upi_id'] ?? '')) ?: null,
            'is_online'        => 0,
            'opens_at'         => self::toTime((string) ($data['opens_at'] ?? '09:00'), '09:00:00'),
            'closes_at'        => self::toTime((string) ($data['closes_at'] ?? '21:00'), '21:00:00'),
            'min_order_paise'  => max(0, (int) ($data['min_order_paise'] ?? 0)),
            'commission_type'  => (string) ($data['commission_type'] ?? 'flat'),
            'commission_value' => max(0, (int) ($data['commission_value'] ?? 0)),
            'status'           => 'active',
        ]);
    }

    public static function update(int $id, array $data): void
    {
        Database::query(
            'UPDATE shops
             SET name = :name,
                 phone = :phone,
                 address = :address,
                 upi_id = :upi_id,
                 opens_at = :opens_at,
                 closes_at = :closes_at,
                 min_order_paise = :min_order_paise,
                 commission_type = :commission_type,
                 commission_value = :commission_value
             WHERE id = :id',
            [
                ':id'               => $id,
                ':name'             => trim((string) $data['name']),
                ':phone'            => (string) $data['phone'],
                ':address'          => trim((string) ($data['address'] ?? '')) ?: null,
                ':upi_id'           => trim((string) ($data['upi_id'] ?? '')) ?: null,
                ':opens_at'         => self::toTime((string) ($data['opens_at'] ?? '09:00'), '09:00:00'),
                ':closes_at'        => self::toTime((string) ($data['closes_at'] ?? '21:00'), '21:00:00'),
                ':min_order_paise'  => max(0, (int) ($data['min_order_paise'] ?? 0)),
                ':commission_type'  => (string) ($data['commission_type'] ?? 'flat'),
                ':commission_value' => max(0, (int) ($data['commission_value'] ?? 0)),
            ]
        );
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['active', 'inactive', 'suspended'], true)) {
            return;
        }
        Database::query(
            'UPDATE shops SET status = :status WHERE id = :id',
            [':status' => $status, ':id' => $id]
        );
    }

    /**
     * Update owner-editable shop profile settings (never touches commission/status).
     */
    public static function updateOwnerSettings(int $id, array $data): void
    {
        Database::query(
            'UPDATE shops
             SET name = :name,
                 phone = :phone,
                 address = :address,
                 upi_id = :upi_id,
                 opens_at = :opens_at,
                 closes_at = :closes_at,
                 min_order_paise = :min_order_paise,
                 express_fee_paise = :express_fee_paise,
                 slab_basis = :slab_basis
             WHERE id = :id',
            [
                ':id'                => $id,
                ':name'              => trim((string) $data['name']),
                ':phone'             => (string) $data['phone'],
                ':address'           => trim((string) ($data['address'] ?? '')) ?: null,
                ':upi_id'            => trim((string) ($data['upi_id'] ?? '')) ?: null,
                ':opens_at'          => self::toTime((string) ($data['opens_at'] ?? '09:00'), '09:00:00'),
                ':closes_at'         => self::toTime((string) ($data['closes_at'] ?? '21:00'), '21:00:00'),
                ':min_order_paise'   => max(0, (int) ($data['min_order_paise'] ?? 0)),
                ':express_fee_paise' => max(0, (int) ($data['express_fee_paise'] ?? 0)),
                ':slab_basis'        => ($data['slab_basis'] ?? 'page') === 'sheet' ? 'sheet' : 'page',
            ]
        );
    }

    public static function toggleOnline(int $id): bool
    {
        $row = Database::fetchOne('SELECT is_online FROM shops WHERE id = :id LIMIT 1', [':id' => $id]);
        if ($row === null) {
            return false;
        }
        $next = ((int) $row['is_online']) === 1 ? 0 : 1;
        Database::query('UPDATE shops SET is_online = :next WHERE id = :id', [':next' => $next, ':id' => $id]);
        return $next === 1;
    }

    public static function updateQrImage(int $id, string $relativePath): void
    {
        Database::query('UPDATE shops SET upi_qr_image = :qr WHERE id = :id', [':qr' => $relativePath, ':id' => $id]);
    }

    public static function countAll(): int
    {
        $row = Database::fetchOne('SELECT COUNT(*) AS cnt FROM shops');
        return (int) ($row['cnt'] ?? 0);
    }

    public static function generateSlug(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? 'shop';
        $slug = trim($slug, '-');
        return $slug !== '' ? substr($slug, 0, 140) : 'shop';
    }

    private static function uniqueSlug(string $name): string
    {
        $base = self::generateSlug($name);
        $slug = $base;
        $i = 2;

        while (Database::fetchOne('SELECT id FROM shops WHERE slug = :slug LIMIT 1', [':slug' => $slug]) !== null) {
            $slug = $base . '-' . $i;
            $i++;
        }
        return $slug;
    }

    private static function toTime(string $hm, string $fallback): string
    {
        $trimmed = trim($hm);
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $trimmed)) {
            return $trimmed . ':00';
        }
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $trimmed)) {
            return $trimmed;
        }
        return $fallback;
    }
}
