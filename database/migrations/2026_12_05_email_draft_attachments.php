<?php

declare(strict_types=1);

// Files attached to an announcement email (Dec 5, 2026), sent with every copy like a Gmail attachment. Safe to run twice.
return static function (PDO $db): void {
    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS email_draft_attachments (
    attachment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    draft_id INT UNSIGNED NOT NULL,
    stored_path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (attachment_id),
    KEY idx_email_draft_attachments_draft (draft_id),
    CONSTRAINT fk_email_draft_attachments_draft FOREIGN KEY (draft_id) REFERENCES email_drafts (draft_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
};
