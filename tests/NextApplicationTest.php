<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\MembershipApplicationRepository;
use App\Services\MembershipService;
use App\Services\RbacService;
use PHPUnit\Framework\TestCase;

/** "Next application" on the detail page: the next one waiting for action, newest first, starting over past the oldest. Needs the seeded database. */
final class NextApplicationTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SESSION['user_id']);
        RbacService::clearCache();
    }

    public function testItGoesToTheNextOlderWaitingOneThenStartsOver(): void
    {
        $waiting = $this->waitingNewestFirst();
        $this->assertGreaterThanOrEqual(2, count($waiting), 'The seeded data has several waiting applications.');
        $repository = new MembershipApplicationRepository();

        // From the newest, the next is the second newest.
        $this->assertSame((int) $waiting[1]['application_id'], $repository->nextWaiting((int) $waiting[0]['application_id'], $waiting[0]['submitted_at'])['id']);

        // From the oldest, it starts over at the newest.
        $last = end($waiting);
        $this->assertSame((int) $waiting[0]['application_id'], $repository->nextWaiting((int) $last['application_id'], $last['submitted_at'])['id']);

        // The count leaves out the one open now.
        $this->assertSame(count($waiting) - 1, $repository->nextWaiting((int) $waiting[0]['application_id'], $waiting[0]['submitted_at'])['waiting']);
    }

    public function testADecidedApplicationLeadsToTheWaitingOneJustOlderThanIt(): void
    {
        // Any decided application with a waiting one submitted before it, whatever the seeded data holds.
        $decided = Database::connection()->query(
            "SELECT d.application_id, d.submitted_at FROM membership_applications d
             WHERE d.status IN ('approved', 'rejected', 'waitlisted', 'for_revision', 'withdrawn') AND d.submitted_at IS NOT NULL
               AND EXISTS (SELECT 1 FROM membership_applications w WHERE w.status IN ('submitted', 'under_review') AND w.submitted_at < d.submitted_at)
             ORDER BY d.submitted_at DESC LIMIT 1"
        )->fetch();

        if ($decided === false) {
            // Make one: the newest waiting application, treated as if it were decided, has the next waiting one below it.
            $waiting = $this->waitingNewestFirst();
            $decided = $waiting[0];
            $expected = $waiting[1]['application_id'];
        } else {
            $older = Database::connection()->prepare("SELECT application_id FROM membership_applications WHERE status IN ('submitted', 'under_review') AND submitted_at < ? ORDER BY submitted_at DESC, application_id DESC LIMIT 1");
            $older->execute([$decided['submitted_at']]);
            $expected = $older->fetchColumn();
        }

        $this->assertSame((int) $expected, (new MembershipApplicationRepository())->nextWaiting((int) $decided['application_id'], $decided['submitted_at'])['id']);
    }

    public function testOnlyThoseWhoDecideGetTheButton(): void
    {
        $application = $this->waitingNewestFirst()[0];

        $this->signIn('mswhead@agile.test');
        $this->assertNotNull((new MembershipService())->nextWaitingFor($application));

        // A committee head sees only some applications, so Next could lead outside them: no button.
        $this->signIn('bea.navarro@agile.test');
        $this->assertNull((new MembershipService())->nextWaitingFor($application));
    }

    /** @return list<array<string, mixed>> */
    private function waitingNewestFirst(): array
    {
        return Database::connection()->query("SELECT application_id, submitted_at FROM membership_applications WHERE status IN ('submitted', 'under_review') AND submitted_at IS NOT NULL ORDER BY submitted_at DESC, application_id DESC")->fetchAll();
    }

    private function signIn(string $email): void
    {
        $statement = Database::connection()->prepare('SELECT user_id FROM users WHERE email = ?');
        $statement->execute([$email]);
        $_SESSION['user_id'] = (int) $statement->fetchColumn();
        RbacService::clearCache();
    }
}
