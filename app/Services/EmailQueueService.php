<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EmailDraftAttachmentRepository;
use App\Models\NotificationRepository;
use App\Services\Mail\MailerInterface;
use RuntimeException;
use Throwable;

final class EmailQueueService
{
    public const MAX_ATTEMPTS = 3;

    // These payloads hold a live token or code. Section 11 stores tokens only as hashes, so the plain value
    // is erased from the row as soon as the email is finished with.
    private const SECRET_TEMPLATES = ['ACCOUNT_SETUP', 'APPLICATION_LINK', 'PASSWORD_RESET', 'GUEST_EMAIL_CODE', 'MEMBER_REGISTRATION_CODE', 'LOGIN_CODE'];

    public function __construct(
        private readonly NotificationRepository $notifications = new NotificationRepository(),
        private readonly TemplateRenderer $renderer = new TemplateRenderer(),
    ) {
    }

    /**
     * Sends due emails. $log receives one line per email, with ids only and never any content.
     *
     * @return array{sent: int, retrying: int, failed: int}
     */
    public function run(MailerInterface $mailer, callable $log, int $limit = 50): array
    {
        $counts = ['sent' => 0, 'retrying' => 0, 'failed' => 0];

        foreach ($this->notifications->dueEmails($limit) as $row) {
            $id = (int) $row['notification_id'];

            try {
                $this->send($mailer, $row);
                $this->markSent($row);
                $counts['sent']++;
                $log("#{$id} sent");
            } catch (Throwable $exception) {
                $attempts = $this->markFailed($row, $exception->getMessage());
                $outcome = $attempts < self::MAX_ATTEMPTS ? 'retrying' : 'failed';
                $counts[$outcome]++;
                $log(sprintf('#%d %s (attempt %d of %d): %s', $id, $outcome, $attempts, self::MAX_ATTEMPTS, $exception->getMessage()));
            }
        }

        return $counts;
    }

    /**
     * Called at the end of a web request on hosts without cron (public/index.php). The page is finished first when the
     * server allows it; a failure here is logged and never shown to the visitor, and the email stays queued for a retry.
     */
    public static function sendAfterResponse(int $limit = 10): void
    {
        // The session is saved and unlocked first. PHP locks a session file until the script ends, so without this the
        // person's next click waited for the mail server (13 seconds after logging in on the live host).
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        }

        try {
            (new self())->run(\App\Services\Mail\MailerFactory::make(), static function (string $line): void {
            }, $limit);
        } catch (Throwable $exception) {
            error_log('Queued email delivery after the response failed: ' . $exception->getMessage());
        }
    }

    /** @param array<string, mixed> $row */
    private function send(MailerInterface $mailer, array $row): void
    {
        $to = $row['user_id'] === null ? $row['recipient_email'] : $row['user_email'];

        if ($to === null || $to === '') {
            throw new RuntimeException('The notification has no recipient address.');
        }

        if ($row['template_code'] === null) {
            throw new RuntimeException('The notification has no email template.');
        }

        $payload = json_decode($row['payload_json'], true, 512, JSON_THROW_ON_ERROR);
        $rendered = $this->renderer->render($row['template_code'], $payload);
        $subject = $rendered['subject'];

        // A demo person has no inbox: a copy goes to each MAIL_DEMO_TO address, or none, and it counts as sent.
        if (DemoDataService::isDemoAddress($to)) {
            foreach (DemoDataService::inboxes() as $inbox) {
                $mailer->send($inbox, "[Demo: {$to}] {$subject}", $rendered['html'], $this->attachmentsFor($payload));
            }

            return;
        }

        $mailer->send($to, $subject, $rendered['html'], $this->attachmentsFor($payload));
    }

    /**
     * An announcement carries its draft's files, read when each copy is sent.
     *
     * @param array<string, mixed> $payload
     * @return list<array{path: string, name: string}>
     */
    private function attachmentsFor(array $payload): array
    {
        if (!isset($payload['draft_id']) || !is_int($payload['draft_id'])) {
            return [];
        }

        $files = new FileStorageService();

        return array_map(
            static fn (array $a): array => ['path' => $files->path((string) $a['stored_path']), 'name' => (string) $a['original_name']],
            (new EmailDraftAttachmentRepository())->forDraft($payload['draft_id']),
        );
    }

    /** @param array<string, mixed> $row */
    private function markSent(array $row): void
    {
        NotificationStatus::assertTransition($row['status'], NotificationStatus::SENT);

        $this->notifications->update((int) $row['notification_id'], [
            'status' => NotificationStatus::SENT,
            'sent_at' => date('Y-m-d H:i:s'),
            'last_error' => null,
        ] + $this->eraseSecrets($row));
    }

    /**
     * Records queued -> failed, then failed -> queued while attempts remain.
     *
     * @param array<string, mixed> $row
     * @return int Attempts used so far.
     */
    private function markFailed(array $row, string $error): int
    {
        $attempts = (int) $row['attempts'] + 1;
        $status = NotificationStatus::FAILED;
        NotificationStatus::assertTransition($row['status'], $status);

        $data = ['attempts' => $attempts, 'last_error' => mb_substr($error, 0, 1000)];

        if ($attempts < self::MAX_ATTEMPTS) {
            NotificationStatus::assertTransition($status, NotificationStatus::QUEUED);
            $status = NotificationStatus::QUEUED;
        } else {
            $data += $this->eraseSecrets($row);
        }

        $this->notifications->update((int) $row['notification_id'], ['status' => $status] + $data);

        return $attempts;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function eraseSecrets(array $row): array
    {
        // APP_FOR_REVISION carries an edit link only for someone without an account, so this looks at the payload too.
        return in_array($row['template_code'], self::SECRET_TEMPLATES, true) || str_contains((string) $row['payload_json'], 'token=')
            ? ['payload_json' => '{}', 'link' => null]
            : [];
    }
}
