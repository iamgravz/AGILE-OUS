<?php

declare(strict_types=1);

// The optional AI suggestions for eligibility screening are removed (owner decision, Nov 23, 2026): eligibility is
// always read and decided by a person. Their table goes with them. It refuses to drop a table that still holds
// suggestions, so nothing is lost by accident. Safe to run again.
return static function (PDO $db): void {
    $exists = (int) $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ai_extractions'")->fetchColumn();

    if ($exists === 0) {
        return;
    }

    $rows = (int) $db->query('SELECT COUNT(*) FROM ai_extractions')->fetchColumn();

    if ($rows > 0) {
        throw new RuntimeException("ai_extractions still holds {$rows} rows. Export them first, then empty the table, and run the migration again.");
    }

    $db->exec('DROP TABLE ai_extractions');
    echo "Removed the ai_extractions table.\n";
};
