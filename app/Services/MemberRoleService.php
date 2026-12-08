<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\CommitteeRepository;
use App\Models\MemberRepository;
use App\Models\PositionRepository;
use App\Models\RoleRepository;
use App\Models\UserRepository;
use DomainException;

/**
 * A member's record and role: becoming a member, taking a position, changing or ending a role, and the label and
 * role a position gives (config/role_mapping.php). MembershipService keeps the application itself. Every public
 * method checks permission itself; the caller holds the transaction where a method says so.
 */
final class MemberRoleService
{
    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly NotificationService $notifications = new NotificationService(),
    ) {
    }

    /**
     * An approved application for a position: the member takes it, with the role it gives (config/role_mapping.php)
     * if they have an account; without one, /register gives it later. A Committee Head becomes the committee's head.
     * Refused when the position is already full. The caller holds the transaction and checked who decides (BR-20).
     *
     * @throws DomainException
     */
    public function assignPosition(int $memberId, int $positionId, string $reason): void
    {
        authorize('application.decide');

        $position = (new PositionRepository())->findWithCommittee($positionId) ?? throw new DomainException('This position no longer exists, so the application cannot be approved.');
        $members = new MemberRepository();
        $before = $members->findDetailed($memberId) ?? throw new DomainException('This member no longer exists.');

        // Someone who meanwhile got a position keeps it; the choice does not replace a role quietly.
        if ($before['position_id'] !== null) {
            // A Committee Member or Year-Level Representative may take this as their second committee (P4).
            if ($position['role_type'] === 'committee_member' && (int) $position['committee_id'] !== (int) ($before['committee_id'] ?? 0)) {
                $this->assertSlotLeft($positionId);
                (new MemberCommitteeService())->joinFromApplication($memberId, $positionId, trim($reason));
            }

            return;
        }

        $this->assertSlotLeft($positionId);

        $members->update($memberId, ['position_id' => $positionId, 'membership_type' => 'officer', 'role_status' => 'active', 'role_expired_at' => null]);

        if ($before['user_id'] !== null) {
            $userId = (int) $before['user_id'];
            $this->users->update($userId, ['role_id' => (new RoleRepository())->findBySlug(self::roleSlugFor($position))['role_id']]);

            if ($position['role_type'] === 'committee_head') {
                (new CommitteeRepository())->update((int) $position['committee_id'], ['head_user_id' => $userId]);
            }

            RbacService::clearCache();
        }

        // Written out, because roleLabel() needs an account's role and someone without one has not registered yet.
        $label = $position['committee_name'] === null ? $position['title'] : $position['title'] . ', ' . $position['committee_name'];
        $members->addHistory($memberId, 'General Member', $label, trim($reason), (int) current_user_id());
    }

    /** @throws DomainException when every slot of the position is filled. */
    private function assertSlotLeft(int $positionId): void
    {
        foreach (OpenPositionsService::all() as $row) {
            if ($row['position_id'] === $positionId && $row['remaining'] === 0) {
                throw new DomainException('Every slot for ' . $row['label'] . ' is filled. Raise its target in Open for application, or waitlist this application.');
            }
        }
    }

    /**
     * The one way a member's role changes, used by appointments and role expiry. A null position returns them to
     * General Member: they stay an active member (BR-13) and only the role ends. $actorId says who the change is
     * recorded against. $roleOverride replaces the role config/role_mapping.php would give. The last active MSW
     * Committee Head cannot lose the role (BR-10), because only that role can approve the appointment of another.
     *
     * @throws DomainException
     */
    public function changeRole(int $memberId, ?int $newPositionId, string $reason, int $actorId, ?string $roleOverride = null): void
    {
        authorize_any('appointment.approve', 'eligibility.manage', 'eligibility.decide_msw_head', 'admin.settings');
        $this->requireRemarks($reason);

        Database::transaction(function () use ($memberId, $newPositionId, $reason, $actorId, $roleOverride): void {
            $members = new MemberRepository();
            $members->lockRow($memberId);
            $member = $members->findDetailed($memberId) ?? throw new DomainException('This member no longer exists.');
            $position = $newPositionId === null ? null : (new PositionRepository())->findWithCommittee($newPositionId);

            if ($newPositionId !== null && $position === null) {
                throw new DomainException('This position no longer exists.');
            }

            $hadPosition = $member['position_id'] !== null;

            if ($newPositionId === ($hadPosition ? (int) $member['position_id'] : null)) {
                throw new DomainException('This member already holds that role.');
            }

            $userId = (int) $member['user_id'];
            $roleSlug = $roleOverride ?? self::roleSlugFor($position);
            $this->assertNotLastMswHead($member, $roleSlug);
            $committees = new CommitteeRepository();
            $committees->clearHead($userId);

            if (($position['role_type'] ?? null) === 'committee_head') {
                $committees->update((int) $position['committee_id'], ['head_user_id' => $userId]);
            }

            $this->users->update($userId, ['role_id' => (new RoleRepository())->findBySlug($roleSlug)['role_id']]);
            $members->update($memberId, [
                'position_id' => $newPositionId,
                'membership_type' => $position === null || $position['role_type'] === 'general' ? 'general' : 'officer',
                'role_status' => $position !== null ? 'active' : ($hadPosition ? 'expired' : null),
                'role_expired_at' => $position === null && $hadPosition ? date('Y-m-d H:i:s') : null,
            ]);

            $oldLabel = self::roleLabel($member);
            $newLabel = self::roleLabel($members->findDetailed($memberId));
            $members->addHistory($memberId, $oldLabel, $newLabel, trim($reason), $actorId);
            // A new main position may not allow a second committee, and an MSW second committee raises the role (P4).
            (new MemberCommitteeService())->afterMainChange($memberId, $reason);
            RbacService::clearCache();

            AuditService::log('member.role_changed', 'member', $memberId, ['from' => $oldLabel, 'to' => $newLabel, 'reason' => mb_substr(trim($reason), 0, 255), 'actor_id' => $actorId]);

            (new CredentialService())->reissue($memberId, $reason);
        });
    }

    /**
     * BR-10, BR-13: the officer role ends and they stay an Active General Member, with new credentials and a notice.
     * The caller holds the transaction.
     *
     * @throws DomainException
     */
    public function expireRole(int $memberId, string $remarks, int $actorId): void
    {
        authorize_any('eligibility.manage', 'eligibility.decide_msw_head');
        $this->requireRemarks($remarks);

        $members = new MemberRepository();
        $member = $members->findDetailed($memberId) ?? throw new DomainException('This member no longer exists.');
        $position = self::roleLabel($member);

        $this->changeRole($memberId, null, 'Confirmed ineligible: ' . trim($remarks), $actorId);
        AuditService::log('member.role_expired', 'member', $memberId, ['position' => $position, 'actor_id' => $actorId]);

        $this->notifications->notify((int) $member['user_id'], 'ROLE_EXPIRED', ['position' => $position, 'remarks' => trim($remarks)], '/account');
    }

    /**
     * @param array<string, mixed> $member A row from MemberRepository::findDetailed().
     * @throws DomainException
     */
    private function assertNotLastMswHead(array $member, string $newRoleSlug): void
    {
        if ($member['role_slug'] !== 'msw_head' || $newRoleSlug === 'msw_head') {
            return;
        }

        $others = array_diff($this->users->activeIdsByRole('msw_head'), [(int) $member['user_id']]);

        if ($others === []) {
            throw new DomainException('This person is the only active MSW Committee Head, so this role cannot end yet. Please appoint another MSW Committee Head first.');
        }
    }

    /** @param array<string, mixed> $member A row from MemberRepository::findDetailed(). */
    public static function roleLabel(array $member): string
    {
        if (($member['position_title'] ?? null) === null) {
            return $member['role_name'];
        }

        return $member['committee_name'] === null ? $member['position_title'] : $member['position_title'] . ', ' . $member['committee_name'];
    }

    /**
     * The role a position gives, from config/role_mapping.php. No position means general_member.
     *
     * @param array<string, mixed>|null $position A row from PositionRepository::findWithCommittee().
     */
    public static function roleSlugFor(?array $position): string
    {
        $mapping = config('role_mapping');
        $default = $mapping['default'];

        if ($position === null) {
            return $default;
        }

        if ($position['role_type'] === 'officer') {
            return $mapping['executive'][$position['title']] ?? $mapping['executive']['default'];
        }

        $group = $position['committee_name'] === $mapping['msw_committee'] ? 'msw' : 'other_committees';

        return $mapping[$group][$position['role_type']] ?? $default;
    }

    /**
     * Someone who is already a member, applying for a position, keeps their record and role.
     * Their role changes at appointment. The caller holds the transaction.
     *
     * @return array{member_id: int, member_no: string}
     */
    public function ensureMember(int $userId, string $reason): array
    {
        authorize_any('application.decide', 'appointment.approve', 'admin.settings');

        $members = new MemberRepository();
        $existing = $members->findByUser($userId);

        if ($existing !== null) {
            return ['member_id' => (int) $existing['member_id'], 'member_no' => $existing['member_no']];
        }

        $memberNo = $members->nextMemberNo((int) date('Y'));
        $memberId = $members->insert([
            'user_id' => $userId,
            'member_no' => $memberNo,
            'membership_type' => 'general',
            'status' => 'active',
            'joined_at' => date('Y-m-d'),
        ]);

        $user = $this->users->findWithRole($userId);
        $this->users->update($userId, ['role_id' => (new RoleRepository())->findBySlug('general_member')['role_id']]);
        $members->addHistory($memberId, $user['role_name'], 'General Member', $reason, (int) current_user_id());
        RbacService::clearCache();

        return ['member_id' => $memberId, 'member_no' => $memberNo];
    }

    /**
     * BR-18: an approved applicant becomes a member with no account until they register at /register.
     * The caller holds the transaction.
     *
     * @return array{member_id: int, member_no: string}
     */
    public function ensureApplicantMember(int $applicantId, string $reason): array
    {
        authorize('application.decide');

        $members = new MemberRepository();
        $existing = $members->findByApplicant($applicantId);

        if ($existing !== null) {
            return ['member_id' => (int) $existing['member_id'], 'member_no' => $existing['member_no']];
        }

        $memberNo = $members->nextMemberNo((int) date('Y'));
        $memberId = $members->insert([
            'applicant_id' => $applicantId,
            'member_no' => $memberNo,
            'membership_type' => 'general',
            'status' => 'active',
            'joined_at' => date('Y-m-d'),
        ]);
        $members->addHistory($memberId, 'Applicant', 'General Member', $reason, (int) current_user_id());

        return ['member_id' => $memberId, 'member_no' => $memberNo];
    }

    private function requireRemarks(string $remarks): void
    {
        if (trim($remarks) === '') {
            throw new DomainException('Remarks are required.');
        }
    }
}
