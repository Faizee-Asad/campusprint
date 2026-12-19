<?php
/**
 * City model (PDO prepared statements only).
 */

declare(strict_types=1);

class City
{
    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT c.*,
                    (SELECT COUNT(*) FROM colleges col WHERE col.city_id = c.id) AS colleges_count,
                    (SELECT COUNT(*) FROM hostels h WHERE h.city_id = c.id) AS hostels_count
                FROM cities c';
        if ($onlyActive) {
            $sql .= ' WHERE c.is_active = 1';
        }
        $sql .= ' ORDER BY c.name ASC, c.state ASC';

        return Database::fetchAll($sql);
    }

    public static function find(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM cities WHERE id = :id LIMIT 1', [':id' => $id]);
    }

    public static function create(string $name, string $state, bool $isActive = true): int
    {
        return Database::insert('cities', [
            'name'      => trim($name),
            'state'     => trim($state),
            'is_active' => $isActive ? 1 : 0,
        ]);
    }

    public static function update(int $id, string $name, string $state): void
    {
        Database::query(
            'UPDATE cities SET name = :name, state = :state WHERE id = :id',
            [':id' => $id, ':name' => trim($name), ':state' => trim($state)]
        );
    }

    public static function toggleActive(int $id): bool
    {
        $row = self::find($id);
        if ($row === null) {
            return false;
        }
        $next = ((int) $row['is_active']) === 1 ? 0 : 1;
        Database::query('UPDATE cities SET is_active = :next WHERE id = :id', [':next' => $next, ':id' => $id]);
        return true;
    }

    public static function countAll(): int
    {
        $row = Database::fetchOne('SELECT COUNT(*) AS cnt FROM cities');
        return (int) ($row['cnt'] ?? 0);
    }
}
