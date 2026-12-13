<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\ApplicationAccessLinkRepository;
use App\Models\JobRunRepository;
use App\Models\NotificationRepository;
use App\Models\UserRepository;
use App\Services\BackupService;
use App\Services\JobScheduler;
use App\Services\MembershipService;
use App\Services\RbacService;
use App\Services\SystemHealthService;
use PHPUnit\Framework\TestCase;

/** Step 21. Backups go to a temporary folder here, never to storage/backups. */
final class JobsAndBackupTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/agile_backup_test_' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (array_diff(scandir($this->directory) ?: [], ['.', '..']) as $file) {
            unlink("{$this->directory}/{$file}");
        }

        rmdir($this->directory);
        unset($_SESSION['user_id']);
        RbacService::clearCache();
    }

    public function testPruningRemovesOnlyOldBackupsOfItsOwn(): void
    {
        $today = strtotime('2026-11-01 02:00:00');

        foreach (['agile_2026-09-01.sql.gz', 'agile_2026-10-01.sql.gz', 'agile_2026-10-02.sql.gz', 'agile_2026-11-01.sql.gz', 'before_msw_head_restore_20261031_133405.sql', 'agile_notes.sql.gz', 'agile_2020-01-01.sql.gz.tmp', '.gitkeep'] as $name) {
            file_put_contents("{$this->directory}/{$name}", 'x');
        }

        $removed = (new BackupService($this->directory))->prune($today);
        sort($removed);

        $this->assertSame(['agile_2026-09-01.sql.gz', 'agile_2026-10-01.sql.gz'], $removed);
        $this->assertFileExists("{$this->directory}/before_msw_head_restore_20261031_133405.sql");
        $this->assertFileExists("{$this->directory}/agile_notes.sql.gz");
        $this->assertFileExists("{$this->directory}/agile_2020-01-01.sql.gz.tmp");
        $this->assertFileExists("{$this->directory}/.gitkeep");
        $this->assertFileExists("{$this->directory}/agile_2026-10-02.sql.gz");
    }

    public function testABackupIsARealGzippedDump(): void
    {
        $result = (new BackupService($this->directory))->run();

        $this->assertSame('agile_' . date('Y-m-d') . '.sql.gz', $result['file']);
        $this->assertGreaterThan(1000, $result['size']);
        $contents = (string) file_get_contents('compress.zlib://' . "{$this->directory}/{$result['file']}");
        $this->assertStringContainsString('CREATE TABLE `users`', $contents);
        $this->assertStringContainsString('Dump completed', $contents);
        $this->assertSame([], glob("{$this->directory}/*.tmp"));
        $this->assertSame($result['file'], (new BackupService($this->directory))->latest()['file']);
    }

    public function testAPhpBackupReadsOneSnapshotAndLeavesACallersTransactionOpen(): void
    {
        $db = Database::connection();

        (new BackupService($this->directory, null, true))->run();
        $this->assertFalse($db->inTransaction(), 'The snapshot is closed after the backup.');

        $db->beginTransaction();

        try {
            (new BackupService($this->directory, null, true))->run();
            $this->assertTrue($db->inTransaction(), 'A transaction already open is not committed by the backup.');
        } finally {
            $db->rollBack();
        }

        $source = (string) file_get_contents(dirname(__DIR__) . '/app/Services/BackupService.php');
        $this->assertStringContainsString('START TRANSACTION WITH CONSISTENT SNAPSHOT', $source);
    }

    public function testABackupWrittenByPhpRestoresTheSameData(): void
    {
        // Hostinger cannot start mysqldump, so the backup is written by PHP over the app's connection.
        $result = (new BackupService($this->directory, null, true))->run();
        $sql = (string) gzdecode((string) file_get_contents("{$this->directory}/{$result['file']}"));
        $this->assertStringContainsString('CREATE TABLE `users`', $sql);
        $this->assertStringContainsString('INSERT INTO `users` (', $sql);
        $this->assertStringEndsWith("\n", $sql);
        $this->assertMatchesRegularExpression('/-- Dump completed [0-9-]+ [0-9:]+\n$/', $sql);

        $db = Database::connection();
        $copy = 'agile_restore_check_' . bin2hex(random_bytes(3));
        $db->exec("CREATE DATABASE `{$copy}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        try {
            $db->exec("USE `{$copy}`");
            $db->exec($sql);
            $original = (string) config('app.database.name');

            foreach (['users', 'members', 'content_posts', 'settings', 'audit_logs'] as $table) {
                $this->assertSame(
                    (int) $db->query("SELECT COUNT(*) FROM `{$original}`.`{$table}`")->fetchColumn(),
                    (int) $db->query("SELECT COUNT(*) FROM `{$copy}`.`{$table}`")->fetchColumn(),
                    "{$table} restores with every row.",
                );
            }

            $this->assertSame(
                $db->query("SELECT password_hash FROM `{$original}`.users ORDER BY user_id LIMIT 1")->fetchColumn(),
                $db->query("SELECT password_hash FROM `{$copy}`.users ORDER BY user_id LIMIT 1")->fetchColumn(),
                'Values come back exactly.',
            );
        } finally {
            $db->exec('USE `' . config('app.database.name') . '`');
            $db->exec("DROP DATABASE IF EXISTS `{$copy}`");
        }
    }

    public function testTheSchedulerRunsEachJobOncePerSlotAndCatchesUp(): void
    {
        $now = (int) strtotime('2026-12-08 08:07:00');
        $at = static fn (string $time): array => ['started_at' => $time];

        // Nothing has run yet: everything is due.
        $this->assertSame(array_keys(JobScheduler::SCHEDULE), JobScheduler::due([], $now));

        $runs = array_fill_keys(array_keys(JobScheduler::SCHEDULE), $at('2026-12-08 08:05:00'));
        $this->assertSame([], JobScheduler::due($runs, $now), 'All ran in this slot: nothing to do.');

        // The email queue goes every 5 minutes; a daily job at 08:00 that last ran yesterday is made up now.
        $runs['send_email_queue'] = $at('2026-12-08 08:02:00');
        $runs['account_digest'] = $at('2026-12-07 08:00:00');
        $this->assertSame(['send_email_queue', 'account_digest'], JobScheduler::due($runs, $now));

        // Before 09:00 the 09:00 jobs are not due again; hourly jobs are due once per hour.
        $runs = array_fill_keys(array_keys(JobScheduler::SCHEDULE), $at('2026-12-08 07:59:00'));
        $due = JobScheduler::due($runs, $now);
        $this->assertContains('interview_reminders', $due);
        $this->assertContains('welfare_followups_urgent', $due);
        $this->assertContains('account_digest', $due);
        $this->assertNotContains('application_reminders', $due);
        $this->assertNotContains('backup_database', $due);

        $this->assertSame((int) strtotime('2026-12-07 09:00:00'), JobScheduler::latestSlot('daily 09:00', $now));
        $this->assertSame(array_keys(SystemHealthService::JOBS), array_keys(JobScheduler::SCHEDULE), 'The scheduler runs every job System health watches.');
    }

    public function testAFailedDumpLeavesTheLastGoodBackupAlone(): void
    {
        $file = 'agile_' . date('Y-m-d') . '.sql.gz';
        file_put_contents("{$this->directory}/{$file}", 'the last good backup');
        $service = new BackupService($this->directory, $this->directory . '/no-such-program.exe');

        try {
            $service->run();
            $this->fail('A backup with no mysqldump reported success.');
        } catch (Throwable) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame('the last good backup', file_get_contents("{$this->directory}/{$file}"));
        $this->assertSame([], glob("{$this->directory}/*.tmp"));
    }

    public function testRetryRequeuesFailedEmailsButNotErasedOnes(): void
    {
        $this->inRollback(function (): void {
            $db = Database::connection();
            $this->signIn('admin@agile.test');
            $notifications = new NotificationRepository();
            $templateId = (int) $db->query("SELECT template_id FROM email_templates WHERE code = 'APP_REJECTED'")->fetchColumn();
            $good = $notifications->insert(['recipient_email' => 'a@example.test', 'template_id' => $templateId, 'channel' => 'email', 'title' => 'T', 'payload_json' => '{"name":"A","tracking_code":"X","remarks":"R"}', 'status' => 'failed', 'attempts' => 3, 'last_error' => 'Boom']);
            $erased = $notifications->insert(['recipient_email' => 'b@example.test', 'template_id' => $templateId, 'channel' => 'email', 'title' => 'T', 'payload_json' => '{}', 'status' => 'failed', 'attempts' => 3]);
            $service = new SystemHealthService();
            $before = $service->overview();

            $this->assertSame($before['failed'] - 1, $before['retryable']);
            $this->assertGreaterThanOrEqual(1, $service->retryFailed());

            $row = $notifications->find($good);
            $this->assertSame('queued', $row['status']);
            $this->assertSame(0, (int) $row['attempts']);
            $this->assertNull($row['last_error']);
            $this->assertSame('failed', $notifications->find($erased)['status']);
        });
    }

    public function testTheHealthPageIsForTheAdministratorOnly(): void
    {
        // Not even the MSW Committee Head: system health moved to the Administrator (Dec 1, 2026).
        $this->signIn('mswhead@agile.test');
        $this->expectException(\App\Core\ForbiddenException::class);
        (new SystemHealthService())->overview();
    }

    public function testEveryJobIsListedWithItsLastRun(): void
    {
        $this->inRollback(function (): void {
            $this->signIn('admin@agile.test');
            $runs = new JobRunRepository();
            $id = $runs->start('close_vacancies');
            $runs->finish($id, true, '0 closed');

            $rows = array_column((new SystemHealthService())->overview()['jobs'], null, 'job');

            $this->assertSame('ok', $rows['close_vacancies']['run']['result']);
            $this->assertSame('0 closed', $rows['close_vacancies']['run']['summary']);
            $this->assertFalse($rows['close_vacancies']['late']);
            $this->assertArrayHasKey('backup_database', $rows);
        });
    }

    public function testRevisionRemindersComeEveryThreeDays(): void
    {
        $this->inRollback(function (): void {
            $db = Database::connection();
            $id = (int) $db->query("SELECT application_id FROM membership_applications WHERE tracking_code = 'FTAVJNRA69R4'")->fetchColumn();
            $db->prepare('DELETE FROM application_access_links WHERE application_id = ?')->execute([$id]);
            $service = new \App\Services\ApplicationReminderService();
            $log = static function (): void {
            };
            $emails = static function () use ($db): int {
                return (int) $db->query("SELECT COUNT(*) FROM notifications n JOIN email_templates t ON t.template_id = n.template_id WHERE t.code = 'APP_FOR_REVISION' AND n.recipient_email = 'jose.delacruz@agile.test'")->fetchColumn();
            };
            $age = static function (int $days) use ($db, $id): void {
                $db->prepare('UPDATE application_access_links SET created_at = ? WHERE application_id = ?')->execute([date('Y-m-d H:i:s', time() - $days * 86400), $id]);
            };

            $service->sendRevisionReminders($log);
            $first = $emails();
            $this->assertSame(1, $first);

            $age(2);
            $service->sendRevisionReminders($log);
            $this->assertSame($first, $emails(), 'Two days is too soon.');

            $age(3);
            $service->sendRevisionReminders($log);
            $this->assertSame($first + 1, $emails());
            $this->assertTrue((new ApplicationAccessLinkRepository())->hasUsable($id, 'revise'));
        });
    }

    private function inRollback(callable $test): void
    {
        $db = Database::connection();
        $db->beginTransaction();

        try {
            $test();
        } finally {
            $db->rollBack();
        }
    }

    private function signIn(string $email): void
    {
        $_SESSION['user_id'] = (int) (new UserRepository())->findBy(['email' => $email])[0]['user_id'];
        RbacService::clearCache();
    }
}
