<?php

declare(strict_types=1);

namespace App\Models;

final class LoginCodeRepository extends BaseRepository
{
    protected string $table = 'login_codes';
    protected string $primaryKey = 'code_id';

    /** @return array<string, mixed>|null The person's newest code. Must run inside a transaction. */
    public function lockLatest(int $userId): ?array
    {
        $statement = $this->pdo()->prepare('SELECT * FROM login_codes WHERE user_id = ? ORDER BY code_id DESC LIMIT 1 FOR UPDATE');
        $statement->execute([$userId]);

        return $statement->fetch() ?: null;
    }

    /** A new code ends the earlier ones. */
    public function retireAll(int $userId): void
    {
        $statement = $this->pdo()->prepare('UPDATE login_codes SET used_at = ? WHERE user_id = ? AND used_at IS NULL');
        $statement->execute([date('Y-m-d H:i:s'), $userId]);
    }
}
