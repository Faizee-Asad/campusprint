<?php
/**
 * TempUpload model — tracks staged customer uploads strictly owned by user_id
 * before order submission (prevents ID tampering / cross-user file theft).
 */

declare(strict_types=1);

class TempUpload
{
    public static function create(int $userId, string $originalName, string $storedName, string $mime, int $size): array
    {
        $token = bin2hex(random_bytes(24));
        $id = Database::insert('temp_uploads', [
            'user_id'       => $userId,
            'upload_token'  => $token,
            'original_name' => mb_substr($originalName, 0, 250),
            'stored_name'   => $storedName,
            'mime'          => $mime,
            'size'          => $size,
        ]);

        return [
            'id'            => $id,
            'upload_token'  => $token,
            'original_name' => $originalName,
            'stored_name'   => $storedName,
            'mime'          => $mime,
            'size'          => $size,
        ];
    }

    public static function findByTokenForUser(string $token, int $userId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM temp_uploads WHERE upload_token = :token AND user_id = :uid LIMIT 1',
            [':token' => $token, ':uid' => $userId]
        );
    }

    public static function deleteById(int $id): void
    {
        Database::query('DELETE FROM temp_uploads WHERE id = :id', [':id' => $id]);
    }
}
