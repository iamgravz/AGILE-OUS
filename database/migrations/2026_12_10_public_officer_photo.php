<?php

declare(strict_types=1);

// An officer may let the public About page show their profile photo (Dec 10, 2026). Off until they turn it on.
// Safe to run again.
return static function (PDO $db): void {
    $has = $db->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'photo_public'"
    )->fetchColumn();

    if ((int) $has === 0) {
        $db->exec('ALTER TABLE users ADD COLUMN photo_public TINYINT(1) NOT NULL DEFAULT 0 AFTER photo_path');
        echo "Officers can now choose to show their photo on the About page.\n";
    }
};
