<?php

declare(strict_types=1);

// One cron line for every scheduled job, on hosts that allow few cron lines or cannot start other processes
// (Hostinger blocks proc_open and exec). Run it every 5 minutes:
//   */5 * * * * /usr/bin/php /path/to/agile/jobs/scheduler.php >/dev/null 2>&1
// It runs, one after another in this process, each job that has not started since its latest scheduled time
// (App\Services\JobScheduler). A job that is already running elsewhere is skipped, not waited for.

define('AGILE_SCHEDULER', true);

require_once __DIR__ . '/_bootstrap.php';

if (!job_lock('scheduler')) {
    exit(0);
}

$due = App\Services\JobScheduler::due((new App\Models\JobRunRepository())->latestByJob(), time());
$failed = 0;

foreach ($due as $job) {
    [$script, $options] = App\Services\JobScheduler::SCHEDULE[$job];
    $ok = (static function (string $script, array $options): bool {
        // The job reads its options from $argv and names its log lines after $_SERVER['argv'][0].
        $argv = [__DIR__ . "/{$script}.php", ...$options];
        $_SERVER['argv'] = $argv;
        $GLOBALS['agile_job_ok'] = false;

        require __DIR__ . "/{$script}.php";

        return (bool) $GLOBALS['agile_job_ok'];
    })($script, $options);

    $failed += $ok ? 0 : 1;
}

exit($failed > 0 ? 1 : 0);
