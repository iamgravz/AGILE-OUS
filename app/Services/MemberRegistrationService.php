<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MemberRepository;
use App\Models\RegistrationLinkRepository;

/**
 * BR-18: an approved applicant registers with their PUP student number. The approval email has a "Create my account"
 * link, which proves the email the way a code does, so most members never type a code (Dec 9, 2026). Without the link
 * (lost or expired), the code goes to the email on their approved application, so knowing a student number is not
 * enough. AuthService::registerMember() creates the account.
 */
final class MemberRegistrationService
{
    public const LINK_DAYS = 14;
    private const MAX_REQUESTS = 5;
    private const WINDOW_MINUTES = 15;

    public function __construct(
        private readonly MemberRepository $members = new MemberRepository(),
        private readonly GuestVerificationService $verification = new GuestVerificationService(),
        private readonly RateLimiter $limiter = new RateLimiter(),
        private readonly RegistrationLinkRepository $links = new RegistrationLinkRepository(),
    ) {
    }

    /** A new link for the approval email. Only its hash is stored; the link itself goes in the email's payload. */
    public function issueLink(int $memberId): string
    {
        $token = bin2hex(random_bytes(32));
        $this->links->insert([
            'member_id' => $memberId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + self::LINK_DAYS * 86400),
        ]);

        return $token;
    }

    /**
     * The member a link belongs to, while it is unused, not expired and the member still has no account. Opening the link
     * does not use it up, so a mail scanner that opens it first does not spoil it; creating the account does.
     *
     * @return array{member_id: int, student_no: string}|null
     */
    public function memberForLink(string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return null;
        }

        $link = $this->links->findUsable(hash('sha256', $token));

        return $link === null ? null : $this->members->findUnregistered((int) $link['member_id']);
    }

    /** The account exists, so the member's links stop working. */
    public function retireLinks(int $memberId): void
    {
        $this->links->retireAll($memberId);
    }

    /**
     * Sends a code only for an approved applicant with no account yet. The caller shows one message for every outcome
     * except the limit, so this page cannot be used to test student numbers.
     *
     * @return bool False when the limit stopped it, which every student number reaches the same way.
     */
    public function requestCode(string $studentNo, string $ip): bool
    {
        // Both count, so a blocked address cannot hide how often a student number is tried.
        $blockedForIp = $this->limiter->hit("register:{$ip}", self::MAX_REQUESTS + 1, self::WINDOW_MINUTES);
        $blockedForNumber = $this->limiter->hit("register_no:{$studentNo}", self::MAX_REQUESTS + 1, self::WINDOW_MINUTES);

        if ($blockedForIp || $blockedForNumber) {
            AuditService::log('register.rate_limited');

            return false;
        }

        $member = $this->members->findUnregisteredByStudentNo($studentNo);

        return $member === null || $this->verification->requestCode($member['email'], $ip, GuestVerificationService::PURPOSE_MEMBER);
    }

    /** @return int|null The member the code belongs to, or null for a wrong, used or expired code or an unknown number. */
    public function confirmCode(string $studentNo, string $code): ?int
    {
        $member = $this->members->findUnregisteredByStudentNo($studentNo);

        if ($member === null || $this->verification->verify($member['email'], $code, GuestVerificationService::PURPOSE_MEMBER) !== GuestVerificationService::RESULT_OK) {
            return null;
        }

        return (int) $member['member_id'];
    }
}
