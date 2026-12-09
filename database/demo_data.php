<?php

declare(strict_types=1);

// Demo data for showing the system (DemoDataService): accounts in several roles, HR requests, applications to General
// Membership and to the open committee positions, and events with registrations. Every demo person has an
// @demo.agileous.online email; their emails go to MAIL_DEMO_TO in .env, or nowhere.
//
// Usage:
//   php database/demo_data.php                     Shows how much demo data there is. Changes nothing.
//   php database/demo_data.php --add               Adds it and prints the demo accounts and their password (once).
//   php database/demo_data.php --remove            Shows what removal would take away. Changes nothing.
//   php database/demo_data.php --remove --yes      Backs up the database, then removes every demo record.
//   --no-backup                                    With --remove --yes: skip the backup.

use App\Services\BackupService;
use App\Services\DemoDataService;

require_once __DIR__ . '/bootstrap.php';

$options = array_slice($argv, 1);
$known = ['--add', '--remove', '--yes', '--no-backup'];

foreach ($options as $option) {
    if (!in_array($option, $known, true)) {
        fwrite(STDERR, "Unknown option {$option}. Options: " . implode(' ', $known) . "\n");
        exit(1);
    }
}

$demo = DemoDataService::make();
echo 'Database: ' . config('app.database.name') . ' (APP_ENV=' . config('app.env') . ")\n";

if (in_array('--add', $options, true)) {
    try {
        $added = $demo->add();
    } catch (Throwable $exception) {
        fwrite(STDERR, "\nNothing was added: {$exception->getMessage()}\n");
        exit(1);
    }

    echo "\nAdded: {$added['counts']['accounts']} accounts, {$added['counts']['hr_requests']} HR requests, "
        . "{$added['counts']['applications']} applications, {$added['counts']['events']} events, "
        . "{$added['counts']['posts']} news and publications.\n\n";
    printf("%-48s %-16s %s\n", 'Email', 'Role', 'Name, position');
    echo str_repeat('-', 110) . "\n";

    foreach ($added['accounts'] as $account) {
        printf("%-48s %-16s %s, %s\n", $account['email'], $account['role'], $account['name'], $account['detail']);
    }

    echo "\nPassword for every demo account: {$added['password']}\n";
    echo "It is shown only now. Write it down somewhere private.\n";
    $inboxes = DemoDataService::inboxes();
    echo $inboxes === []
        ? "MAIL_DEMO_TO is empty, so demo emails (sign-in codes too) are dropped. Set it in .env to receive them.\n"
        : 'Demo emails, sign-in codes included, go to ' . count($inboxes) . " MAIL_DEMO_TO address(es).\n";
    exit(0);
}

if (in_array('--remove', $options, true)) {
    $preview = $demo->remove(false)['plan'];
    $total = 0;
    echo "\nRows to remove:\n";

    foreach ($preview['delete'] as $table => $ids) {
        printf("  %-30s %6d\n", $table, count($ids));
        $total += count($ids);
    }

    foreach ($preview['deleteWhere'] as $entry) {
        printf("  %-30s %6d\n", $entry['table'], $entry['count']);
        $total += $entry['count'];
    }

    if ($total === 0) {
        echo "  none. There is no demo data.\n";
        exit(0);
    }

    if ($preview['problems'] !== []) {
        echo "\nNothing can be removed until these are sorted out:\n";

        foreach ($preview['problems'] as $problem) {
            echo "  - {$problem}\n";
        }

        exit(1);
    }

    if (!in_array('--yes', $options, true)) {
        echo "\nNothing was changed. Run again with --yes to remove it.\n";
        exit(0);
    }

    if (!in_array('--no-backup', $options, true)) {
        try {
            echo "\nBackup made: " . (new BackupService())->run()['file'] . "\n";
        } catch (Throwable $exception) {
            fwrite(STDERR, "\nThe backup failed, so nothing was removed: {$exception->getMessage()}\n");
            exit(1);
        }
    }

    $result = $demo->remove(true)['result'];
    printf("\nRemoved %d rows, cleared %d names, deleted %d sample files.\n",
        array_sum($result['removed']), $result['cleared'], count($result['moved']));
    exit(0);
}

$counts = $demo->counts();
echo "\nDemo accounts: {$counts['accounts']}   Demo applicants: {$counts['applicants']}\n";
echo $counts === ['accounts' => 0, 'applicants' => 0] ? "Add it with --add.\n" : "Remove it with --remove --yes.\n";
