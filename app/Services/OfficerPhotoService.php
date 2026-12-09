<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\UserRepository;
use DomainException;

/**
 * Officer photos on the public About page. A profile photo is private unless its owner turns this on, and even then it
 * is shown only while they hold a position the About page lists (the Executive Board, the Year-Level Council and the
 * Committee Heads). When the term ends, or the choice is turned off, the page goes back to their initials.
 */
final class OfficerPhotoService
{
    /** The same people PortalService::officerGroups() lists. */
    public const LISTED = "m.role_status = 'active' AND (p.committee_id IS NULL OR c.name = '" . ElectedOfficerService::COUNCIL . "' OR p.role_type = 'committee_head')";

    public function __construct(private readonly UserRepository $users = new UserRepository())
    {
    }

    public function isListed(int $userId): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM members m JOIN positions p ON p.position_id = m.position_id LEFT JOIN committees c ON c.committee_id = p.committee_id
             WHERE m.user_id = ? AND ' . self::LISTED
        );
        $statement->execute([$userId]);

        return $statement->fetchColumn() !== false;
    }

    /** The current user's choice. Refused for anyone the About page does not list. */
    public function setPublic(bool $public): void
    {
        $userId = (int) current_user_id();

        if (!$this->isListed($userId)) {
            throw new DomainException('Only officers listed on the About page can show their photo there.');
        }

        $this->users->update($userId, ['photo_public' => $public ? 1 : 0]);
        AuditService::log('profile.photo_visibility', 'user', $userId, ['public' => $public]);
    }

    /** The stored photo the public may see, or null: no photo, not turned on, or not a listed officer now. */
    public function publicPhoto(int $userId): ?string
    {
        $user = $this->users->find($userId);

        if ($user === null || (int) ($user['photo_public'] ?? 0) !== 1 || $user['photo_path'] === null || !$this->isListed($userId)) {
            return null;
        }

        return (string) $user['photo_path'];
    }

    /** The public URL of a shown photo. Its file name changes with each new photo, so browsers never keep an old one. */
    public static function url(int $userId, string $storedPath): string
    {
        return route('officers.photo', ['id' => $userId]) . '?v=' . substr(basename($storedPath), 0, 8);
    }
}
