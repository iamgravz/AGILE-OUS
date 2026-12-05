<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Core\Config;

/** Development driver: writes each email to storage/mail/ instead of sending it. */
final class LogMailer implements MailerInterface
{
    public function send(string $to, string $subject, string $html, array $attachments = []): void
    {
        $name = sprintf('%s_%s.html', date('Ymd_His'), bin2hex(random_bytes(4)));
        $files = $attachments === [] ? '' : ' | Attachments: ' . implode(', ', array_map(static fn (array $a): string => e($a['name']), $attachments));
        $envelope = sprintf("<!-- To: %s | Subject: %s%s -->\n", e($to), e($subject), $files);

        file_put_contents(Config::basePath("storage/mail/{$name}"), $envelope . EmailBanner::forPreview($html));
    }
}
