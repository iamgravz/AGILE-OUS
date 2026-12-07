<?php

declare(strict_types=1);

// Creates an officer account and emails the link to set its password (BR-18). An MSW Committee Head with a student
// number is also made a member holding that position, because nobody can appoint the first one in the app. Other
// officers' member records come from an appointment, or from jobs/add_member.php.
// Usage: php jobs/create_user.php email first_name last_name role_slug [student_no]

require_once __DIR__ . '/_bootstrap.php';

use App\Models\PositionRepository;
use App\Services\AuthService;
use App\Services\MemberRecordsService;

[, $email, $firstName, $lastName, $role] = array_pad($argv, 5, '');
$studentNo = $argv[5] ?? null;

try {
    if ($email === '' || $firstName === '' || $lastName === '' || $role === '') {
        throw new DomainException('Usage: php jobs/create_user.php email first_name last_name role_slug [student_no]');
    }

    $userId = (new AuthService())->createAccount($email, $firstName, $lastName, $role, $studentNo);
    job_log("Created account {$userId}. The set-password email is queued.");

    if ($role === 'msw_head' && $studentNo !== null) {
        $position = (new PositionRepository())->findByTitle('Committee Head', (string) config('role_mapping.msw_committee'));

        if ($position !== null) {
            $member = (new MemberRecordsService())->addMemberRecord($userId, (int) $position['position_id'], 'First MSW Committee Head, added with the account (jobs/create_user.php).');
            job_log("Member {$member['member_no']}, MSW Committee Head.");
        }
    }
} catch (DomainException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
