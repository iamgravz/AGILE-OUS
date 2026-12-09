<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use Throwable;
use App\Core\Database;
use App\Models\CommitteeRepository;
use App\Models\CredentialRepository;
use App\Models\MemberRepository;
use App\Models\MembershipApplicationRepository;
use App\Models\UserRepository;

/** Member records for staff, and the Membership section of a member's own account. */
final class MemberRecordsService
{
    public function __construct(
        private readonly MemberRepository $members = new MemberRepository(),
        private readonly CredentialRepository $credentials = new CredentialRepository(),
        private readonly MembershipApplicationRepository $applications = new MembershipApplicationRepository(),
    ) {
    }

    /** @return array<string, mixed>|null The signed-in user's membership, or null when they are not a member. */
    public function ownProfile(): ?array
    {
        $member = $this->members->findByUser((int) current_user_id());

        return $member === null ? null : $this->profile((int) $member['member_id']);
    }

    /** @param array{q?: string, type?: string, committee_id?: int, role_status?: string, registration?: string} $filters */
    public function list(array $filters, int $page): array
    {
        authorize('member.view');

        return $this->members->search($filters, $page);
    }

    /**
     * The lifecycle strip above the list: members per stage, with the list's search and committee filters.
     *
     * @param array{q?: string, committee_id?: int} $filters
     * @return array{all: int, general: int, officer: int, active: int, expired: int, unregistered: int}
     */
    public function lifecycleCounts(array $filters): array
    {
        authorize('member.view');

        return $this->members->lifecycleCounts($filters);
    }

    /** The most rows one export holds. AGILE has a few hundred members, so a filter is only needed far beyond that. */
    public const EXPORT_LIMIT = 5000;

    /**
     * The Members list as CSV or PDF, with the list's filters and every matching row, not just one page.
     * Personal data leaves the system here, so it needs report.export as well (MSW Committee Head), and is audit-logged.
     *
     * @param array<string, string|int> $filters
     * @return array{filename: string, contents: string, mime: string}
     */
    public function export(array $filters, string $format): array
    {
        authorize('member.view');
        authorize('report.export');

        if (!in_array($format, ReportService::FORMATS, true)) {
            throw new DomainException('Please choose CSV or PDF.');
        }

        $result = $this->members->search($filters, 1, self::EXPORT_LIMIT);
        $rows = array_map(static fn (array $member): array => [
            $member['last_name'] . ', ' . $member['first_name'],
            (string) $member['member_no'],
            (string) ($member['student_no'] ?? ''),
            MemberRoleService::roleLabel($member),
            ucfirst((string) $member['membership_type']),
            $member['role_status'] === null ? 'None' : ucfirst((string) $member['role_status']),
            date_ph((string) $member['joined_at']),
        ], $result['data']);

        $report = [
            'title' => 'Member records',
            'subtitle' => $result['total'] . ' ' . ($result['total'] === 1 ? 'member' : 'members') . ($filters === [] ? '' : ', filtered'),
            'columns' => ['Name', 'Member number', 'Student number', 'Role and position', 'Type', 'Role status', 'Joined'],
            'rows' => $rows,
        ];

        AuditService::log('member.exported', 'member', null, ['format' => $format, 'filters' => $filters, 'rows' => count($rows)]);

        return [
            'filename' => 'agile-member-records-' . date('Y-m-d') . '.' . $format,
            'contents' => $format === 'csv' ? ReportService::toCsv($report) : (new ReportService())->toPdf($report),
            'mime' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/pdf',
        ];
    }

    /** @return list<array<string, mixed>> */
    public function committeeOptions(): array
    {
        authorize('member.view');

        return (new CommitteeRepository())->options();
    }

    /**
     * Opens a record for staff. Every open is logged.
     *
     * @return array<string, mixed>|null
     */
    public function open(int $memberId): ?array
    {
        authorize('member.view');

        $profile = $this->profile($memberId);

        if ($profile !== null) {
            AuditService::log('member.viewed', 'member', $memberId);
        }

        return $profile;
    }

    /**
     * MSW Committee Head only. Emails an approved applicant the steps to create their account (BR-18).
     *
     * @throws DomainException when they have registered already
     */
    public function resendRegistration(int $memberId): void
    {
        authorize('member.manage');

        Database::transaction(function () use ($memberId): void {
            $member = $this->members->findDetailed($memberId);

            if ($member === null || $member['user_id'] !== null || $member['applicant_id'] === null) {
                throw new DomainException('This member has already registered.');
            }

            $this->sendInstructions((int) $member['member_id'], $member['email'], $member['first_name'], $member['member_no'], (string) $member['student_no']);
            AuditService::log('member.registration_resent', 'member', $memberId);
        });
    }

    /**
     * For jobs/application_reminders.php: 7 and 14 days after approval, if still not registered. The count on the row
     * keeps a second run from sending again, and someone found late gets one email, not two.
     *
     * @return array{sent: int, failed: int}
     */
    public function sendRegistrationReminders(callable $log): array
    {
        $counts = ['sent' => 0, 'failed' => 0];

        foreach ($this->members->dueForRegistrationReminder(date('Y-m-d')) as $member) {
            try {
                Database::transaction(function () use ($member): void {
                    $this->sendInstructions((int) $member['member_id'], $member['email'], $member['first_name'], $member['member_no'], (string) $member['student_no']);
                    $this->members->update((int) $member['member_id'], ['registration_reminders' => (int) $member['reminders_after']]);
                });
                $counts['sent']++;
            } catch (Throwable $exception) {
                $counts['failed']++;
                $log('Member ' . $member['member_id'] . ': ' . $exception->getMessage());
            }
        }

        return $counts;
    }

    /** Each email has a fresh "Create my account" link, so the member still needs no code. */
    private function sendInstructions(int $memberId, string $email, string $name, string $memberNo, string $studentNo): void
    {
        (new NotificationService())->notifyEmail($email, 'MEMBER_REGISTRATION_REMINDER', [
            'name' => $name,
            'member_no' => $memberNo,
            'student_no' => $studentNo,
            'register_url' => url('/register'),
            // The link goes in the payload only, because the queue erases that after sending.
            'link' => '/register/link?token=' . (new MemberRegistrationService())->issueLink($memberId),
        ]);
    }

    /**
     * The member record of an officer whose account was made from the command line (jobs/create_user.php,
     * jobs/add_member.php), such as the first MSW Committee Head, whom nobody can appoint in the app yet. With a
     * position, the account takes that position's role. Command line only; the history names the officer themselves.
     *
     * @return array{member_id: int, member_no: string}
     */
    public function addMemberRecord(int $userId, ?int $positionId, string $reason): array
    {
        if (PHP_SAPI !== 'cli') {
            throw new DomainException('Member records are made through applications and appointments.');
        }

        return Database::transaction(function () use ($userId, $positionId, $reason): array {
            $members = new MemberRepository();
            $user = (new UserRepository())->findWithRole($userId) ?? throw new DomainException('There is no account with that email.');

            if ($members->findByUser($userId) !== null) {
                throw new DomainException('This account is already a member.');
            }

            if ((string) ($user['student_no'] ?? '') === '') {
                throw new DomainException('A member needs a student number. This account has none.');
            }

            $memberNo = $members->nextMemberNo((int) date('Y'));
            $memberId = $members->insert([
                'user_id' => $userId,
                'member_no' => $memberNo,
                'membership_type' => 'general',
                'status' => 'active',
                'joined_at' => date('Y-m-d'),
                'registered_at' => date('Y-m-d H:i:s'),
            ]);
            $members->addHistory($memberId, null, 'General Member', $reason, $userId);
            AuditService::log('member.created', 'member', $memberId, ['user_id' => $userId, 'source' => 'cli']);

            if ($positionId !== null) {
                (new MemberRoleService())->changeRole($memberId, $positionId, $reason, $userId);
            }

            return ['member_id' => $memberId, 'member_no' => $memberNo];
        });
    }

    /** MSW Committee Head only. Also issues credentials to a seeded or older member who has none. */
    public function reissueCredentials(int $memberId, string $reason): void
    {
        authorize('credential.reissue');

        Database::transaction(function () use ($memberId, $reason): void {
            (new CredentialService())->reissue($memberId, $reason, CredentialService::REASON_REISSUE);
        });
    }

    /** @return array<string, mixed>|null */
    private function profile(int $memberId): ?array
    {
        $member = $this->members->findDetailed($memberId);

        if ($member === null) {
            return null;
        }

        $credentials = $this->credentials->forMember($memberId);
        // An eligibility result is for the member and those who handle eligibility, not all member-record staff (section 6).
        $mayReadNotice = ($member['user_id'] !== null && (int) $member['user_id'] === current_user_id()) || can('eligibility.manage');

        return [
            'notice' => $mayReadNotice ? (new EligibilityService())->noticeFor($memberId) : null,
            'member' => $member,
            'roleLabel' => MemberRoleService::roleLabel($member),
            'history' => $this->members->history($memberId),
            'applications' => array_values(array_filter(
                $member['user_id'] === null ? $this->applications->forApplicant((int) $member['applicant_id']) : $this->applications->forUser((int) $member['user_id']),
                static fn (array $application): bool => $application['status'] !== 'draft'
            )),
            'credentials' => $credentials,
            'activeCredentials' => array_values(array_filter($credentials, static fn (array $credential): bool => $credential['revoked_at'] === null)),
        ];
    }
}
