<?php
/**
 * Hostel model (PDO prepared statements only).
 * Includes girls hostel safety rules (cutoff time & gate/reception handover).
 */

declare(strict_types=1);

class Hostel
{
    public static function all(bool $onlyActive = false, ?int $cityId = null): array
    {
        $sql = 'SELECT h.*, c.name AS city_name, col.name AS college_name
                FROM hostels h
                INNER JOIN cities c ON c.id = h.city_id
                LEFT JOIN colleges col ON col.id = h.college_id';
        $where = [];
        $params = [];

        if ($onlyActive) {
            $where[] = 'h.is_active = 1 AND c.is_active = 1';
        }
        if ($cityId !== null && $cityId > 0) {
            $where[] = 'h.city_id = :city_id';
            $params[':city_id'] = $cityId;
        }
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY c.name ASC, h.type ASC, h.name ASC';
        return Database::fetchAll($sql, $params);
    }

    public static function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT h.*, c.name AS city_name, col.name AS college_name
             FROM hostels h
             INNER JOIN cities c ON c.id = h.city_id
             LEFT JOIN colleges col ON col.id = h.college_id
             WHERE h.id = :id
             LIMIT 1',
            [':id' => $id]
        );
    }

    public static function create(array $data): int
    {
        $cutoff = self::normalizeTime($data['delivery_cutoff_time'] ?? null);
        // Apply default girls hostel cutoff from settings if omitted
        if ($cutoff === null && ($data['type'] ?? '') === 'girls') {
            $cutoff = self::normalizeTime((string) setting('girls_hostel_cutoff_time', '21:00'));
        }

        return Database::insert('hostels', [
            'city_id'              => (int) $data['city_id'],
            'college_id'           => !empty($data['college_id']) ? (int) $data['college_id'] : null,
            'name'                 => trim((string) $data['name']),
            'type'                 => (string) $data['type'],
            'address'              => self::nullIfEmpty($data['address'] ?? null),
            'handover_point'       => trim((string) ($data['handover_point'] ?? '')) ?: 'Main gate / Warden desk',
            'delivery_cutoff_time' => $cutoff,
            'allow_entry'          => !empty($data['allow_entry']) ? 1 : 0,
            'is_active'            => 1,
        ]);
    }

    public static function update(int $id, array $data): void
    {
        $cutoff = self::normalizeTime($data['delivery_cutoff_time'] ?? null);

        Database::query(
            'UPDATE hostels
             SET city_id = :city_id,
                 college_id = :college_id,
                 name = :name,
                 type = :type,
                 address = :address,
                 handover_point = :handover_point,
                 delivery_cutoff_time = :cutoff,
                 allow_entry = :allow_entry
             WHERE id = :id',
            [
                ':id'             => $id,
                ':city_id'        => (int) $data['city_id'],
                ':college_id'     => !empty($data['college_id']) ? (int) $data['college_id'] : null,
                ':name'           => trim((string) $data['name']),
                ':type'           => (string) $data['type'],
                ':address'        => self::nullIfEmpty($data['address'] ?? null),
                ':handover_point' => trim((string) ($data['handover_point'] ?? '')) ?: 'Main gate / Warden desk',
                ':cutoff'         => $cutoff,
                ':allow_entry'    => !empty($data['allow_entry']) ? 1 : 0,
            ]
        );
    }

    public static function toggleActive(int $id): bool
    {
        $row = Database::fetchOne('SELECT is_active FROM hostels WHERE id = :id LIMIT 1', [':id' => $id]);
        if ($row === null) {
            return false;
        }
        $next = ((int) $row['is_active']) === 1 ? 0 : 1;
        Database::query('UPDATE hostels SET is_active = :next WHERE id = :id', [':next' => $next, ':id' => $id]);
        return true;
    }

    public static function countAll(): int
    {
        $row = Database::fetchOne('SELECT COUNT(*) AS cnt FROM hostels');
        return (int) ($row['cnt'] ?? 0);
    }

    /**
     * Check whether deliveries are currently permitted based on cutoff time (IST).
     */
    public static function isPastCutoff(array $hostel, ?string $nowHm = null): bool
    {
        $cutoff = $hostel['delivery_cutoff_time'] ?? null;
        if (empty($cutoff)) {
            return false;
        }
        $current = $nowHm ?? date('H:i');
        return $current >= substr((string) $cutoff, 0, 5);
    }

    private static function normalizeTime(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $trimmed)) {
            return $trimmed . ':00';
        }
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $trimmed)) {
            return $trimmed;
        }
        return null;
    }

    private static function nullIfEmpty(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $trimmed = trim($val);
        return $trimmed === '' ? null : $trimmed;
    }
}
