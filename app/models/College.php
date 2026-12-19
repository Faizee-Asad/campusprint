<?php
/**
 * College model (PDO prepared statements only).
 */

declare(strict_types=1);

class College
{
    public static function all(?int $cityId = null): array
    {
        $sql = 'SELECT col.*, c.name AS city_name, c.state AS city_state,
                    (SELECT COUNT(*) FROM hostels h WHERE h.college_id = col.id) AS hostels_count
                FROM colleges col
                INNER JOIN cities c ON c.id = col.city_id';
        $params = [];

        if ($cityId !== null && $cityId > 0) {
            $sql .= ' WHERE col.city_id = :city_id';
            $params[':city_id'] = $cityId;
        }

        $sql .= ' ORDER BY c.name ASC, col.name ASC';
        return Database::fetchAll($sql, $params);
    }

    public static function find(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM colleges WHERE id = :id LIMIT 1', [':id' => $id]);
    }

    public static function create(int $cityId, string $name): int
    {
        return Database::insert('colleges', [
            'city_id' => $cityId,
            'name'    => trim($name),
        ]);
    }

    public static function update(int $id, int $cityId, string $name): void
    {
        Database::query(
            'UPDATE colleges SET city_id = :city_id, name = :name WHERE id = :id',
            [':id' => $id, ':city_id' => $cityId, ':name' => trim($name)]
        );
    }

    public static function delete(int $id): void
    {
        Database::query('DELETE FROM colleges WHERE id = :id', [':id' => $id]);
    }

    public static function countAll(): int
    {
        $row = Database::fetchOne('SELECT COUNT(*) AS cnt FROM colleges');
        return (int) ($row['cnt'] ?? 0);
    }
}
