<?php

declare(strict_types=1);

// End-to-end tests, step 1: builds their own database and storage folder, then prints the settings the test web server
// runs with, as JSON. Run by tests/e2e/run.mjs; never touches the real database or storage/.
// Usage (tests only): php tests/e2e/prepare.php <port>

use App\Core\Config;
use Dotenv\Dotenv;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$port = (int) ($argv[1] ?? 0);

if ($port <= 0) {
    fwrite(STDERR, "Usage: php tests/e2e/prepare.php <port>\n");
    exit(1);
}

$envFile = Config::basePath('.env');
$values = is_file($envFile) ? Dotenv::parse((string) file_get_contents($envFile)) : [];
$realName = (string) ($values['DB_NAME'] ?? 'agile_ams');
$database = 'agile_ams_e2e_test';

// Rebuilding drops the database, so the real one can never be named here.
if ($database === $realName) {
    fwrite(STDERR, "Refusing to rebuild {$database}: it is the database in .env.\n");
    exit(1);
}

$storage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'agile_e2e_storage_' . bin2hex(random_bytes(6));

foreach (['uploads', 'credentials', 'mail', 'logs', 'cache', 'backups'] as $folder) {
    mkdir($storage . DIRECTORY_SEPARATOR . $folder, 0777, true);
}

// The same fixed settings as phpunit.xml and TestEnvironment: no real email, a test encryption key, and the emailed
// sign-in code turned on so the officer test goes through it.
$settings = [
    'DB_NAME' => $database,
    'STORAGE_DIR' => $storage,
    'BACKUP_DIR' => $storage . DIRECTORY_SEPARATOR . 'backups',
    'APP_ENV' => 'local',
    'APP_DEBUG' => '0',
    'APP_URL' => "http://127.0.0.1:{$port}",
    'MAIL_DRIVER' => 'log',
    'MAIL_SEND_AFTER_RESPONSE' => 'false',
    'SMTP_HOST' => 'invalid.invalid',
    'LOGIN_CODE' => 'true',
    'CREDENTIAL_MODE' => 'generated',
    'ENCRYPTION_KEY' => 'dGVzdC1rZXktZm9yLXBocHVuaXQtb25seS0zMi1ieXQ=',
];

$environment = array_map('strval', array_merge(array_filter(getenv(), 'is_scalar'), $settings));

$steps = [
    ['database/setup.php', '--fresh'],
    ['tests/Fixtures/load.php'],
    ['tests/e2e/helper.php', 'open-registration', 'git-github-workshop'],
];

foreach ($steps as $step) {
    $script = array_shift($step);
    $arguments = $step;

    $process = proc_open(
        [PHP_BINARY, '-d', 'variables_order=EGPCS', Config::basePath($script), ...$arguments],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        Config::basePath(),
        $environment,
    );

    $output = is_resource($process) ? stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]) : '';

    if (!is_resource($process) || proc_close($process) !== 0) {
        fwrite(STDERR, "Could not run {$script}:\n{$output}");
        exit(1);
    }
}

echo json_encode($settings, JSON_UNESCAPED_SLASHES), "\n";
