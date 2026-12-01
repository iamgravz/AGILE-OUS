<?php

declare(strict_types=1);

namespace App\Models;

final class TrustedDeviceRepository extends BaseRepository
{
    protected string $table = 'trusted_devices';
    protected string $primaryKey = 'device_id';

    /** @return array<string, mixed>|null This person's unexpired device with this cookie. */
    public function findValid(int $userId, string $tokenHash): ?array
    {
        $statement = $this->pdo()->prepare('SELECT * FROM trusted_devices WHERE user_id = ? AND token_hash = ? AND expires_at > ? LIMIT 1');
        $statement->execute([$userId, $tokenHash, date('Y-m-d H:i:s')]);

        return $statement->fetch() ?: null;
    }

    /** @return int How many devices were forgotten. */
    public function forgetAll(int $userId): int
    {
        $statement = $this->pdo()->prepare('DELETE FROM trusted_devices WHERE user_id = ?');
        $statement->execute([$userId]);

        return $statement->rowCount();
    }
}
