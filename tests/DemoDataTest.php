<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Config;
use App\Core\Database;
use App\Services\DemoDataService;
use App\Services\FileStorageService;
use App\Services\EmailQueueService;
use App\Services\Mail\MailerInterface;
use App\Services\NotificationService;
use App\Services\RbacService;
use PHPUnit\Framework\TestCase;

/**
 * Demo data (database/demo_data.php): it is told apart by its email domain, it leaves real records alone, it comes out
 * again completely, and its emails reach nobody unless MAIL_DEMO_TO says where.
 * Needs the seeded database. Each test removes what it added.
 */
final class DemoDataTest extends TestCase
{
    protected function tearDown(): void
    {
        DemoDataService::make()->remove(true);
        Config::set('app.mail.demo_to', '');
        unset($_SESSION['user_id']);
        RbacService::clearCache();
    }

    public function testDemoDataComesInMarkedAndGoesOutCompletely(): void
    {
        $db = Database::connection();
        $realUsers = (int) $db->query("SELECT COUNT(*) FROM users WHERE email NOT LIKE '%" . DemoDataService::DOMAIN . "'")->fetchColumn();
        $realApplications = (int) $db->query('SELECT COUNT(*) FROM membership_applications')->fetchColumn();
        $demo = DemoDataService::make();

        $added = $demo->add();

        $this->assertGreaterThan(0, $added['counts']['accounts']);
        $this->assertSame(12, $added['counts']['applications']);
        $this->assertGreaterThan(0, $added['counts']['events']);
        $this->assertMatchesRegularExpression('/^Demo-[a-f0-9]{8}!7$/', $added['password'], 'A new password each time, never one written in the code.');

        foreach ($added['accounts'] as $account) {
            $this->assertTrue(DemoDataService::isDemoAddress($account['email']), "{$account['email']} is not marked as demo.");
        }

        $this->assertSame($realApplications + 12, (int) $db->query('SELECT COUNT(*) FROM membership_applications')->fetchColumn());
        $this->assertSame(0, (int) $db->query(
            "SELECT COUNT(*) FROM membership_applications a JOIN applicants p ON p.applicant_id = a.applicant_id
             LEFT JOIN application_documents d ON d.application_id = a.application_id AND d.doc_type = 'cor'
             WHERE p.email LIKE '%" . DemoDataService::DOMAIN . "' AND d.document_id IS NULL"
        )->fetchColumn(), 'Every demo application has its COR.');

        $this->assertGreaterThan(1, $added['counts']['posts']);
        $covers = $db->query(
            "SELECT p.type, p.cover_image FROM content_posts p JOIN users u ON u.user_id = p.author_id
             WHERE u.email LIKE '%" . DemoDataService::DOMAIN . "'"
        )->fetchAll();
        $types = array_values(array_unique(array_column($covers, 'type')));
        sort($types);
        $this->assertSame(['event', 'news', 'publication'], $types);
        $coverFiles = [];

        foreach ($covers as $row) {
            $this->assertNotNull($row['cover_image'], "A demo {$row['type']} has no cover photo.");
            $coverFiles[] = (new FileStorageService())->path($row['cover_image']);
            $this->assertFileExists(end($coverFiles));
        }

        try {
            $demo->add();
            $this->fail('Demo data was added twice.');
        } catch (\DomainException $exception) {
            $this->assertStringContainsString('already there', $exception->getMessage());
        }

        $demo->remove(true);

        $this->assertSame(['accounts' => 0, 'applicants' => 0], $demo->counts());

        foreach ($coverFiles as $file) {
            $this->assertFileDoesNotExist($file, 'Removal deletes the cover photos too.');
        }
        $this->assertSame($realUsers, (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn(), 'Real accounts stay.');
        $this->assertSame($realApplications, (int) $db->query('SELECT COUNT(*) FROM membership_applications')->fetchColumn());
    }

    public function testDemoEmailsReachNobodyOrOnlyTheDemoInbox(): void
    {
        $mailer = new class () implements MailerInterface {
            /** @var list<array{0: string, 1: string}> */
            public array $sent = [];

            public function send(string $to, string $subject, string $html, array $attachments = []): void
            {
                $this->sent[] = [$to, $subject];
            }
        };
        $notifications = new NotificationService();
        $queue = new EmailQueueService();
        $quiet = static function (string $line): void {
        };

        $notifications->notifyEmail('someone' . DemoDataService::DOMAIN, 'GUEST_EMAIL_CODE', ['code' => '123456', 'minutes' => 10]);
        $queue->run($mailer, $quiet, 500);
        $this->assertSame([], array_filter($mailer->sent, static fn (array $sent): bool => str_contains($sent[0] . $sent[1], 'someone')));

        Config::set('app.mail.demo_to', 'inbox@example.com,second@example.com');
        $notifications->notifyEmail('someone' . DemoDataService::DOMAIN, 'GUEST_EMAIL_CODE', ['code' => '123456', 'minutes' => 10]);
        $queue->run($mailer, $quiet, 500);
        $redirected = array_values(array_filter($mailer->sent, static fn (array $sent): bool => in_array($sent[0], ['inbox@example.com', 'second@example.com'], true)));

        $this->assertSame(['inbox@example.com', 'second@example.com'], array_column($redirected, 0), 'Each demo inbox gets a copy.');
        $this->assertStringStartsWith('[Demo: someone' . DemoDataService::DOMAIN . ']', $redirected[0][1]);
    }
}
