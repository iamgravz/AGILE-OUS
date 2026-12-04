<?php

declare(strict_types=1);

// Seeds the reference data the system needs: roles, committees, email templates, settings and questions. No people or
// posts. Safe to run again: existing rows are left as they are.
// Usage: php database/seed.php

use App\Core\Database;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/seed_helpers.php';

$seeders = [
    'roles and permissions' => 'roles_permissions',
    'welfare categories' => 'welfare_categories',
    'committees and positions' => 'committees_positions',
    'email templates' => 'email_templates',
    'settings' => 'settings',
    'application questions' => 'application_questions',
    'interview question bank' => 'interview_questions',
];

Database::transaction(static function (PDO $db) use ($seeders): void {
    foreach ($seeders as $label => $file) {
        (require __DIR__ . "/seeds/{$file}.php")($db);
        echo "Seeded {$label}.\n";
    }
});
