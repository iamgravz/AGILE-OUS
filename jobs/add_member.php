<?php

declare(strict_types=1);

// Makes the member record of an existing officer account, for officers whose account came from create_user and whom
// nobody can appoint in the app yet (the first MSW Committee Head). With a position, the account takes its role.
// Usage: php jobs/add_member.php email ["Position title" ["Committee name"]]
//   php jobs/add_member.php head@iskolarngbayan.pup.edu.ph "Committee Head" "Membership and Student Welfare"
//   php jobs/add_member.php president@iskolarngbayan.pup.edu.ph President
// An Executive Board position (President, Treasurer, ...) has no committee name.

require_once __DIR__ . '/_bootstrap.php';

use App\Models\PositionRepository;
use App\Models\UserRepository;
use App\Services\MemberRecordsService;

[, $email, $title, $committee] = array_pad($argv, 4, '');

try {
    if ($email === '') {
        throw new DomainException('Usage: php jobs/add_member.php email ["Position title" ["Committee name"]]');
    }

    $user = (new UserRepository())->findByEmail(strtolower(trim($email))) ?? throw new DomainException('There is no account with that email.');
    $position = null;

    if ($title !== '') {
        $position = (new PositionRepository())->findByTitle($title, $committee === '' ? null : $committee)
            ?? throw new DomainException("There is no position \"{$title}\"" . ($committee === '' ? ' on the Executive Board.' : " in {$committee}."));
    }

    $member = (new MemberRecordsService())->addMemberRecord((int) $user['user_id'], $position === null ? null : (int) $position['position_id'], 'Added from the command line (jobs/add_member.php).');
    job_log("Member {$member['member_no']} made for account {$user['user_id']}" . ($position === null ? '.' : " as {$title}" . ($committee === '' ? '.' : ", {$committee}.")));
} catch (DomainException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
