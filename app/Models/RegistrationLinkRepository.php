<?php

declare(strict_types=1);

namespace App\Models;

final class RegistrationLinkRepository extends BaseRepository
{
    protected string $table = 'registration_links';
    protected string $primaryKey = 'link_id';

    /** @return array<string, mixed>|null A link that is unused and not expired. */
    public function findUsable(string $tokenHash): ?array
    {
        $statement = $this->pdo()->prepare('SELECT * FROM registration_links WHERE token_hash = ? AND used_at IS NULL AND expires_at > ? LIMIT 1');
        $statement->execute([$tokenHash, date('Y-m-d H:i:s')]);

        return $statement->fetch() ?: null;
    }

    /** Once the account exists, every link the member was sent stops working. */
    public function retireAll(int $memberId): void
    {
        $statement = $this->pdo()->prepare('UPDATE registration_links SET used_at = ? WHERE member_id = ? AND used_at IS NULL');
        $statement->execute([date('Y-m-d H:i:s'), $memberId]);
    }
}
