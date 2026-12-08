<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Core\Config;
use App\Models\SettingRepository;
use App\Services\FileStorageService;
use InvalidArgumentException;

/**
 * The banner at the top of every email. The Administrator uploads it in Settings › Email header (`email.banner`);
 * without one, public/assets/img/email-banner.jpg is used if it exists, and otherwise the email has a text header.
 * Embedded in the message, so it shows even when the app runs on localhost.
 */
final class EmailBanner
{
    public const CID = 'agile-banner';
    public const ALT = 'AGILE OUS, Membership and Student Welfare Committee';
    public const SETTING = 'email.banner';
    private const FILE = 'public/assets/img/email-banner.jpg';

    /** The banner file on disk: the uploaded one, or the default file (which may not exist). */
    public static function path(): string
    {
        $stored = self::stored();

        if ($stored !== '') {
            try {
                $path = (new FileStorageService())->path($stored);

                if (is_file($path)) {
                    return $path;
                }
            } catch (InvalidArgumentException) {
                // A malformed setting falls back to the default, like a missing file.
            }
        }

        return Config::basePath(self::FILE);
    }

    public static function mime(): string
    {
        return strtolower(pathinfo(self::path(), PATHINFO_EXTENSION)) === 'png' ? 'image/png' : 'image/jpeg';
    }

    /** What the wrapper's img points at. Empty when there is no banner, so the wrapper shows a text header instead. */
    public static function src(): string
    {
        return is_file(self::path()) ? 'cid:' . self::CID : (string) config('app.mail.logo_url');
    }

    /** The banner for pages in the app (template previews): the uploaded one, or the default file. */
    public static function webUrl(): string
    {
        $stored = self::stored();

        return $stored !== '' && is_file(self::path()) ? media_url($stored) : asset('img/email-banner.jpg');
    }

    /** storage/mail previews open as local files, so the banner goes in as a data URI. */
    public static function forPreview(string $html): string
    {
        $path = self::path();

        if (!str_contains($html, 'cid:' . self::CID) || !is_file($path)) {
            return $html;
        }

        return str_replace('cid:' . self::CID, 'data:' . self::mime() . ';base64,' . base64_encode((string) file_get_contents($path)), $html);
    }

    private static function stored(): string
    {
        try {
            return (string) (new SettingRepository())->value(self::SETTING, '');
        } catch (\Throwable) {
            // No database yet (setup, some jobs): the default file still works.
            return '';
        }
    }
}
