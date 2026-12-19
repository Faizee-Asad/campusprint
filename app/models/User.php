<?php
/**
 * User model (PDO prepared statements only).
 */

declare(strict_types=1);

class User
{
    public static function findById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT id, name, phone, email, role, hostel_id, room_info, college_id_last4, status, last_login_at, created_at, updated_at
             FROM users
             WHERE id = :id
             LIMIT 1',
            [':id' => $id]
        );
    }

    public static function findByPhone(string $phone): ?array
    {
        return Database::fetchOne(
            'SELECT id, name, phone, email, password_hash, role, hostel_id, room_info, college_id_last4, status, last_login_at, created_at, updated_at
             FROM users
             WHERE phone = :phone
             LIMIT 1',
            [':phone' => $phone]
        );
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::fetchOne(
            'SELECT id, name, phone, email, password_hash, role, hostel_id, room_info, college_id_last4, status, last_login_at, created_at, updated_at
             FROM users
             WHERE email = :email
             LIMIT 1',
            [':email' => strtolower(trim($email))]
        );
    }

    /**
     * Auto-register a student customer account on first verified OTP login.
     */
    public static function createCustomerByPhone(string $phone): array
    {
        $id = Database::insert('users', [
            'phone'  => $phone,
            'role'   => 'customer',
            'status' => 'active',
        ]);

        return self::findById($id) ?? [
            'id'     => $id,
            'phone'  => $phone,
            'role'   => 'customer',
            'status' => 'active',
        ];
    }

    /**
     * Update a user's last login timestamp.
     */
    public static function markLogin(int $userId): void
    {
        Database::query(
            'UPDATE users SET last_login_at = NOW() WHERE id = :id',
            [':id' => $userId]
        );
    }

    /**
     * Update allowed profile fields for the authenticated user (never role/status).
     */
    public static function updateProfile(int $userId, array $fields): void
    {
        $allowed = ['name', 'hostel_id', 'room_info', 'college_id_last4'];
        $sets = [];
        $params = [':id' => $userId];

        foreach ($allowed as $col) {
            if (array_key_exists($col, $fields)) {
                $sets[] = "`{$col}` = :{$col}";
                $val = $fields[$col];
                if ($col === 'hostel_id') {
                    $params[":{$col}"] = ($val === '' || $val === null || (int) $val <= 0) ? null : (int) $val;
                } else {
                    $params[":{$col}"] = ($val === '' || $val === null) ? null : trim((string) $val);
                }
            }
        }

        if (empty($sets)) {
            return;
        }

        $sql = 'UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = :id';
        Database::query($sql, $params);
    }

    /**
     * List users with role = owner (for assigning shops in Super Admin panel).
     */
    public static function listOwners(): array
    {
        return Database::fetchAll(
            'SELECT id, name, email, phone, status
             FROM users
             WHERE role = :role
             ORDER BY name ASC, email ASC',
            [':role' => 'owner']
        );
    }

    /**
     * Create a new shop owner account (called by Super Admin).
     */
    public static function createOwner(string $name, string $email, string $phone, string $password): int
    {
        return Database::insert('users', [
            'name'          => trim($name),
            'email'         => strtolower(trim($email)),
            'phone'         => $phone,
            'password_hash' => Security::hashPassword($password),
            'role'          => 'owner',
            'status'        => 'active',
        ]);
    }

    public static function countAll(): int
    {
        $row = Database::fetchOne('SELECT COUNT(*) AS cnt FROM users');
        return (int) ($row['cnt'] ?? 0);
    }
}
