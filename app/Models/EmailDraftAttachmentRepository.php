<?php

declare(strict_types=1);

namespace App\Models;

/** Files attached to an announcement email draft. */
final class EmailDraftAttachmentRepository extends BaseRepository
{
    protected string $table = 'email_draft_attachments';
    protected string $primaryKey = 'attachment_id';

    /** @return list<array<string, mixed>> Oldest first. */
    public function forDraft(int $draftId): array
    {
        $statement = $this->pdo()->prepare('SELECT * FROM email_draft_attachments WHERE draft_id = ? ORDER BY attachment_id');
        $statement->execute([$draftId]);

        return $statement->fetchAll();
    }
}
