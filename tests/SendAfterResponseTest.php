<?php

declare(strict_types=1);

use App\Core\Database;
use App\Services\EmailQueueService;
use App\Services\NotificationService;
use PHPUnit\Framework\TestCase;

/** Hosts without cron (MAIL_SEND_AFTER_RESPONSE): the request that queued an email also delivers it. */
final class SendAfterResponseTest extends TestCase
{
    public function testAQueuedCodeIsSentAtTheEndOfTheRequest(): void
    {
        // The test environment uses the log mailer, so nothing leaves this computer.
        $this->assertSame('log', config('app.mail.driver'));
        $this->assertFalse(config('app.mail.send_after_response'), 'Off unless the host turns it on.');

        $id = (new NotificationService())->notifyEmail('someone@example.test', 'GUEST_EMAIL_CODE', ['code' => '123456', 'minutes' => 15]);
        $status = static fn (): string => (string) Database::connection()->query("SELECT status FROM notifications WHERE notification_id = {$id}")->fetchColumn();
        $this->assertSame('queued', $status());

        // Other tests may have left emails queued; a larger batch makes sure this one is reached.
        EmailQueueService::sendAfterResponse(1000);

        $this->assertSame('sent', $status());
        $payload = (string) Database::connection()->query("SELECT payload_json FROM notifications WHERE notification_id = {$id}")->fetchColumn();
        $this->assertStringNotContainsString('123456', $payload, 'The code is erased once the email is sent.');
    }

    public function testTheSessionIsUnlockedBeforeTheMailServerIsContacted(): void
    {
        // A session the way a web request has one: while it is open, the person's next request waits for its lock.
        ini_set('session.use_cookies', '0');
        ini_set('session.cache_limiter', '');
        session_id('agilesendafterresponsetest');
        session_start();
        $_SESSION['kept'] = 'yes';

        EmailQueueService::sendAfterResponse(1000);

        $this->assertSame(PHP_SESSION_NONE, session_status(), 'The session is closed, so the next click does not wait for the email.');
        session_start();
        $this->assertSame('yes', $_SESSION['kept'] ?? null, 'What the page put in the session was saved first.');
        session_destroy();
    }
}
