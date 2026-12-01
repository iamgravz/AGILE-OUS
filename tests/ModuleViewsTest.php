<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\ForbiddenException;
use App\Services\MemberRecordsService;
use App\Services\MembershipService;
use App\Services\RbacService;
use App\Services\WelfareService;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestServer;

/**
 * The counts above the module lists (Dec 1, 2026): the member lifecycle, the recruitment pipeline and the welfare
 * summary. Each count must match its own list, with the same scope, so a tab never shows more than its list would.
 * Needs the seeded database.
 */
final class ModuleViewsTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SESSION['user_id']);
        RbacService::clearCache();
    }

    public function testEachLifecycleCountMatchesItsList(): void
    {
        $this->signIn('mswhead@agile.test');
        $records = new MemberRecordsService();
        $counts = $records->lifecycleCounts([]);
        $views = [
            'all' => [],
            'general' => ['type' => 'general'],
            'officer' => ['type' => 'officer'],
            'active' => ['role_status' => 'active'],
            'expired' => ['role_status' => 'expired'],
            'unregistered' => ['registration' => 'unregistered'],
        ];

        $this->assertGreaterThan(0, $counts['all']);

        foreach ($views as $key => $filters) {
            $this->assertSame($records->list($filters, 1)['total'], $counts[$key], $key);
        }

        // The search narrows the counts too.
        $narrowed = $records->lifecycleCounts(['q' => 'AGILE-2026-0124']);
        $this->assertSame($records->list(['q' => 'AGILE-2026-0124'], 1)['total'], $narrowed['all']);
    }

    public function testThePipelineCountsMatchTheListForTheMswHeadAndACommitteeHead(): void
    {
        foreach (['mswhead@agile.test', 'head@agile.test'] as $email) {
            $this->signIn($email);
            $membership = new MembershipService();
            $stages = $membership->stageCountsForStaff([]);

            $this->assertSame($membership->listForStaff([], 'submitted_at', 'desc', 1)['total'], array_sum($stages), "{$email}: All");

            foreach (['submitted', 'under_review', 'for_revision', 'waitlisted', 'approved', 'rejected', 'withdrawn'] as $status) {
                $this->assertSame(
                    $membership->listForStaff(['status' => $status], 'submitted_at', 'desc', 1)['total'],
                    $stages[$status] ?? 0,
                    "{$email}: {$status}"
                );
            }

            $this->assertArrayNotHasKey('draft', $stages, 'Drafts are never counted.');
        }

        // A committee head sees fewer than the MSW Committee Head (only what they may review, BR-05).
        $this->signIn('mswhead@agile.test');
        $all = array_sum((new MembershipService())->stageCountsForStaff([]));
        $this->signIn('head@agile.test');
        $this->assertLessThan($all, array_sum((new MembershipService())->stageCountsForStaff([])));
    }

    public function testTheWelfareSummaryCountsOpenCasesOnlyForThoseWhoSeeTheQueue(): void
    {
        $this->signIn('mswhead@agile.test');
        $summary = (new WelfareService())->queueSummary();
        $open = (int) Database::connection()->query("SELECT COUNT(*) FROM welfare_cases WHERE status NOT IN ('resolved', 'closed')")->fetchColumn();

        $this->assertSame($open, $summary['open']);
        $this->assertLessThanOrEqual($summary['open'], $summary['urgent']);
        $this->assertLessThanOrEqual($summary['open'], $summary['unassigned']);

        foreach (['mswmember@agile.test', 'admin@agile.test', 'execomm@agile.test'] as $email) {
            $this->signIn($email);

            try {
                (new WelfareService())->queueSummary();
                $this->fail("{$email} should not see the welfare summary.");
            } catch (ForbiddenException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testThePagesShowTheirModuleViews(): void
    {
        $head = TestServer::loggedIn('mswhead@agile.test');

        $members = $head->get('/members')['body'];
        $this->assertStringContainsString('aria-label="Member lifecycle"', $members);
        $this->assertStringContainsString('app-main--membership', $members);

        $applications = $head->get('/applications?status=submitted')['body'];
        $this->assertStringContainsString('aria-label="Recruitment pipeline"', $applications);
        $this->assertMatchesRegularExpression('/href="[^"]*status=submitted"[^>]*aria-current="page"/', $applications);

        $welfare = $head->get('/welfare')['body'];
        $this->assertStringContainsString('<strong>Confidential.</strong>', $welfare);
        $this->assertStringContainsString('app-main--student-welfare', $welfare);

        $settings = TestServer::loggedIn('admin@agile.test')->get('/admin/settings')['body'];
        $this->assertStringContainsString('aria-label="Settings sections"', $settings);
        $this->assertStringContainsString('app-main--administration', $settings);
    }

    private function signIn(string $email): void
    {
        $statement = Database::connection()->prepare('SELECT user_id FROM users WHERE email = ?');
        $statement->execute([$email]);
        $_SESSION['user_id'] = (int) $statement->fetchColumn();
        RbacService::clearCache();
    }
}
