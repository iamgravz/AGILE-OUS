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

    /** @return list<array<string, mixed>> This person's unexpired browsers, the one used most recently first. */
    public function activeFor(int $userId): array
    {
        $statement = $this->pdo()->prepare('SELECT device_id, token_hash, user_agent, created_at, last_used_at, expires_at FROM trusted_devices
            WHERE user_id = ? AND expires_at > ? ORDER BY COALESCE(last_used_at, created_at) DESC, device_id DESC');
        $statement->execute([$userId, date('Y-m-d H:i:s')]);

        return $statement->fetchAll();
    }

    /** Only this person's own browser: another person's id removes nothing. */
    public function forgetOne(int $userId, int $deviceId): bool
    {
        $statement = $this->pdo()->prepare('DELETE FROM trusted_devices WHERE device_id = ? AND user_id = ?');
        $statement->execute([$deviceId, $userId]);

        return $statement->rowCount() === 1;
    }

    /** @return int How many devices were forgotten. */
    public function forgetAll(int $userId): int
    {
        $statement = $this->pdo()->prepare('DELETE FROM trusted_devices WHERE user_id = ?');
        $statement->execute([$userId]);

        return $statement->rowCount();
    }
}
