<?php

declare(strict_types=1);

// The AI suggestions were removed on Nov 23, 2026, but the eligibility.manage description still offered "AI extraction".
// The seeds leave existing rows alone, so older databases get the new wording here. Safe to run twice.
return static function (PDO $db): void {
    $db->prepare('UPDATE permissions SET description = ? WHERE code = ?')
        ->execute(['Manage terms, verify eligibility and decide', 'eligibility.manage']);
};
