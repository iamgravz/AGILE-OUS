<?php

declare(strict_types=1);

// The "Create my account" link in the approval email and the registration reminders (Dec 9, 2026), so an approved
// applicant needs no second code.
// Safe to run twice.
return static function (PDO $db): void {
    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS registration_links (
    link_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (link_id),
    UNIQUE KEY uq_registration_links_token (token_hash),
    KEY idx_registration_links_member (member_id),
    CONSTRAINT fk_registration_links_member FOREIGN KEY (member_id) REFERENCES members (member_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

    // The reminder's wording, where nobody has edited it: the button now creates the account with no code.
    $db->prepare('UPDATE email_templates SET body_html = REPLACE(body_html, ?, ?) WHERE code = ?')->execute([
        'Please create your AGILE account at {register_url} using your PUP student number.',
        'Please create your AGILE account with the button below. If the button no longer works, go to {register_url} and enter your PUP student number, and we will email you a code.',
        'MEMBER_REGISTRATION_REMINDER',
    ]);
};
