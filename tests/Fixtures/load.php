<?php

declare(strict_types=1);

// Test data: made-up people at every stage (password Password123!), posts, open positions and activity. The tests load
// it into their own database after database/setup.php; it is never part of a real installation.
// Usage (tests only): php tests/Fixtures/load.php

use App\Core\Database;

require_once dirname(__DIR__, 2) . '/database/bootstrap.php';
require_once dirname(__DIR__, 2) . '/database/seed_helpers.php';

if (config('app.env') === 'production' || !str_ends_with((string) config('app.database.name'), '_test')) {
    fwrite(STDERR, "Test data goes only into a test database (DB_NAME ending in _test, APP_ENV not production).\n");
    exit(1);
}

/**
 * A fixed 12-character code in the format MembershipService::generateTrackingCode() uses, so made-up applications and
 * welfare cases look like real ones and loading the fixtures again finds the same rows. $key names the row.
 */
function seed_code(string $key): string
{
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $hash = hash('sha256', 'agile-seed:' . $key, true);
    $code = '';

    for ($i = 0; $i < 12; $i++) {
        $code .= $alphabet[ord($hash[$i]) % strlen($alphabet)];
    }

    return $code;
}

$fixtures = [
    'users' => 'seed_users',
    'applicants' => 'seed_applicants',
    'organization' => 'seed_organization',
    'content posts' => 'content_posts',
    'open positions' => 'seed_open_positions',
    'activity' => 'seed_activity',
];

Database::transaction(static function (PDO $db) use ($fixtures): void {
    foreach ($fixtures as $label => $file) {
        (require __DIR__ . "/{$file}.php")($db);
        echo "Loaded test {$label}.\n";
    }
});
