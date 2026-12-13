<?php

declare(strict_types=1);

// End-to-end tests: reads and sets what a browser cannot see, in the e2e test database only.
// Usage (tests only):
//   php tests/e2e/helper.php login-code <email>             the code in the newest sign-in email, as the inbox would show it
//   php tests/e2e/helper.php registration <email> <slug>    registered, cancelled or none
//   php tests/e2e/helper.php open-registration <slug>       an officer opened registration for this event

use App\Core\Database;

require_once dirname(__DIR__, 2) . '/database/bootstrap.php';

if (config('app.env') === 'production' || !str_ends_with((string) config('app.database.name'), '_e2e_test')) {
    fwrite(STDERR, "This helper works only on the end-to-end test database.\n");
    exit(1);
}

$db = Database::connection();
[$command, $first, $second] = array_pad(array_slice($argv, 1), 3, '');

switch ($command) {
    case 'login-code':
        $statement = $db->prepare(
            "SELECT n.payload_json FROM notifications n
             JOIN email_templates t ON t.template_id = n.template_id
             JOIN users u ON u.user_id = n.user_id
             WHERE t.code = 'LOGIN_CODE' AND u.email = ? ORDER BY n.notification_id DESC LIMIT 1"
        );
        $statement->execute([$first]);
        $payload = json_decode((string) $statement->fetchColumn(), true);
        echo is_array($payload) ? (string) ($payload['code'] ?? '') : '';
        break;

    case 'registration':
        $statement = $db->prepare(
            'SELECT r.status FROM event_registrations r
             JOIN members m ON m.member_id = r.member_id
             JOIN users u ON u.user_id = m.user_id
             JOIN content_posts p ON p.post_id = r.post_id
             WHERE u.email = ? AND p.slug = ?'
        );
        $statement->execute([$first, $second]);
        echo (string) ($statement->fetchColumn() ?: 'none');
        break;

    case 'open-registration':
        $statement = $db->prepare("UPDATE content_posts SET registration_open = 1, capacity = 40 WHERE slug = ? AND type = 'event'");
        $statement->execute([$first]);

        if ($statement->rowCount() !== 1) {
            fwrite(STDERR, "No event with the slug {$first}.\n");
            exit(1);
        }

        echo "Registration opened for {$first}.\n";
        break;

    default:
        fwrite(STDERR, "Unknown command: {$command}\n");
        exit(1);
}
