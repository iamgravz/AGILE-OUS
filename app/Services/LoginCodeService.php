<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\LoginCodeRepository;
use App\Models\TrustedDeviceRepository;

/**
 * The second sign-in step (Dec 1, 2026): after the right password, every account except General
 * Member enters a 6-digit code sent to its email. These accounts reach member records, decisions and confidential
 * welfare cases, so a stolen password alone is not enough. Only the code's hash is kept, it works once, and it expires.
 *
 * A browser can be trusted for 30 days, so an officer on their own computer is not asked every time. The cookie holds
 * a random token; only its hash is stored. A new password forgets every trusted browser.
 */
final class LoginCodeService
{
    public const RESULT_OK = 'ok';
    public const RESULT_WRONG = 'wrong';
    public const RESULT_EXPIRED = 'expired';
    public const RESULT_LOCKED = 'locked';

    public const EXPIRY_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_SECONDS = 60;
    public const TRUST_DAYS = 30;
    public const DEVICE_COOKIE = 'agile_device';

    private const MAX_SENDS = 5;
    private const WINDOW_MINUTES = 15;

    // Members sign in with their password only: they reach only their own record.
    private const EXEMPT_ROLES = ['general_member'];

    public function __construct(
        private readonly LoginCodeRepository $codes = new LoginCodeRepository(),
        private readonly TrustedDeviceRepository $devices = new TrustedDeviceRepository(),
        private readonly NotificationService $notifications = new NotificationService(),
        private readonly RateLimiter $limiter = new RateLimiter(),
    ) {
    }

    public static function requiredFor(string $roleSlug): bool
    {
        return (bool) config('app.login_code', true) && !in_array($roleSlug, self::EXEMPT_ROLES, true);
    }

    /** Sends a new code, which replaces any earlier one. False when this account asked for too many. */
    public function send(int $userId): bool
    {
        if ($this->limiter->hit("login_code:{$userId}", self::MAX_SENDS + 1, self::WINDOW_MINUTES)) {
            AuditService::log('login.code_limited', 'user', $userId);

            return false;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Database::transaction(function () use ($userId, $code): void {
            $this->codes->retireAll($userId);
            $id = $this->codes->insert([
                'user_id' => $userId,
                'code_hash' => EncryptionService::codeHash($code),
                'expires_at' => date('Y-m-d H:i:s', time() + self::EXPIRY_MINUTES * 60),
            ]);
            // Email only: the bell is not reachable before the sign-in finishes.
            $this->notifications->notify($userId, 'LOGIN_CODE', ['code' => $code, 'minutes' => self::EXPIRY_MINUTES], null, ['email']);
            AuditService::log('login.code_sent', 'user', $userId, ['code_id' => $id]);
        });

        return true;
    }

    /** Checks the newest code. A wrong code is saved as an attempt, so it must not roll back. */
    public function verify(int $userId, string $code): string
    {
        return Database::transaction(function () use ($userId, $code): string {
            $row = $this->codes->lockLatest($userId);

            if ($row === null || $row['used_at'] !== null || $row['expires_at'] <= date('Y-m-d H:i:s')) {
                return self::RESULT_EXPIRED;
            }

            if ((int) $row['attempts'] >= self::MAX_ATTEMPTS) {
                return self::RESULT_LOCKED;
            }

            $id = (int) $row['code_id'];

            if (preg_match('/^\d{6}$/', $code) !== 1 || !hash_equals($row['code_hash'], EncryptionService::codeHash($code))) {
                $attempts = (int) $row['attempts'] + 1;
                $this->codes->update($id, ['attempts' => $attempts]);
                AuditService::log('login.code_failed', 'user', $userId, ['code_id' => $id, 'attempt' => $attempts]);

                if ($attempts >= self::MAX_ATTEMPTS) {
                    $this->codes->update($id, ['used_at' => date('Y-m-d H:i:s')]);
                    AuditService::log('login.code_locked', 'user', $userId, ['code_id' => $id]);

                    return self::RESULT_LOCKED;
                }

                return self::RESULT_WRONG;
            }

            $this->codes->update($id, ['used_at' => date('Y-m-d H:i:s')]);

            return self::RESULT_OK;
        });
    }

    /** @return string The cookie value. Only its hash is stored. */
    public function trustDevice(int $userId, string $userAgent): string
    {
        $token = bin2hex(random_bytes(32));
        $this->devices->insert([
            'user_id' => $userId,
            'token_hash' => self::hash($token),
            'user_agent' => mb_substr($userAgent, 0, 255),
            'expires_at' => date('Y-m-d H:i:s', time() + self::TRUST_DAYS * 86400),
        ]);
        AuditService::log('login.device_trusted', 'user', $userId, ['days' => self::TRUST_DAYS]);

        return $token;
    }

    public function isTrusted(int $userId, ?string $token): bool
    {
        if ($token === null || preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return false;
        }

        $device = $this->devices->findValid($userId, self::hash($token));

        if ($device === null) {
            return false;
        }

        $this->devices->update((int) $device['device_id'], ['last_used_at' => date('Y-m-d H:i:s')]);

        return true;
    }

    /** After a new password, every browser asks for a code again. */
    public function forgetDevices(int $userId): void
    {
        $forgotten = $this->devices->forgetAll($userId);

        if ($forgotten > 0) {
            AuditService::log('login.devices_forgotten', 'user', $userId, ['count' => $forgotten]);
        }
    }

    /** "c******@gmail.com": enough to recognise the address, not enough to learn it. */
    public static function maskEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($name, 0, 1) . str_repeat('*', max(3, mb_strlen($name) - 1)) . '@' . $domain;
    }

    /** For the 32-byte device token, which is too long to guess, so a plain SHA-256 is enough. Codes use EncryptionService::codeHash. */
    private static function hash(string $value): string
    {
        return hash('sha256', $value);
    }
}
