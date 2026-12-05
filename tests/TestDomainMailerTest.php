<?php

declare(strict_types=1);

use App\Services\Mail\MailerInterface;
use App\Services\Mail\TestDomainAwareMailer;
use PHPUnit\Framework\TestCase;

/** With SMTP on, seeded ".test" addresses go to the log, real ones to SMTP. */
final class TestDomainMailerTest extends TestCase
{
    public function testTestAddressesGoToTheLogAndRealOnesToSmtp(): void
    {
        $real = new class () implements MailerInterface {
            /** @var list<string> */
            public array $to = [];

            public function send(string $to, string $subject, string $html, array $attachments = []): void
            {
                $this->to[] = $to;
            }
        };
        $log = new class () implements MailerInterface {
            /** @var list<string> */
            public array $to = [];

            public function send(string $to, string $subject, string $html, array $attachments = []): void
            {
                $this->to[] = $to;
            }
        };
        $mailer = new TestDomainAwareMailer($real, $log);

        $mailer->send('admin@agile.test', 'Code', '<p>1</p>');
        $mailer->send(' Someone@Example.TEST ', 'Code', '<p>2</p>');
        $mailer->send('member@gmail.com', 'Code', '<p>3</p>');
        $mailer->send('test@contest.com', 'Code', '<p>4</p>');

        $this->assertSame(['admin@agile.test', ' Someone@Example.TEST '], $log->to);
        $this->assertSame(['member@gmail.com', 'test@contest.com'], $real->to);
    }
}
