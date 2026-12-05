<?php

declare(strict_types=1);

namespace App\Services\Mail;

/**
 * Real email for real addresses, the log for ".test" ones. ".test" is reserved (RFC 2606) and can never receive mail,
 * so the seeded accounts' emails, sign-in codes included, go to storage/mail instead of bouncing back to AGILE's inbox.
 */
final class TestDomainAwareMailer implements MailerInterface
{
    public function __construct(
        private readonly MailerInterface $real,
        private readonly MailerInterface $log = new LogMailer(),
    ) {
    }

    public function send(string $to, string $subject, string $html, array $attachments = []): void
    {
        (str_ends_with(strtolower(trim($to)), '.test') ? $this->log : $this->real)->send($to, $subject, $html, $attachments);
    }
}
