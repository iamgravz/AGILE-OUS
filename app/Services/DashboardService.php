<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AcademicTermRepository;
use App\Models\ApplicationDocumentRepository;
use App\Models\AppointmentRepository;
use App\Models\ContentPostRepository;
use App\Models\DashboardRepository;
use App\Models\MemberRepository;
use App\Models\MembershipApplicationRepository;

/**
 * What each role's dashboard shows (FR-ADM-04, FR-ADM-06). Every number here is read-only. Cards and tasks are
 * plain label, value and link rows, so a view only has to list them.
 */
final class DashboardService
{
    private const ACKNOWLEDGE_HOURS = 24;

    /** The periods the overview dashboards offer, in months. */
    public const PERIODS = [3, 6, 12];

    private int $months = 6;

    public function __construct(private readonly DashboardRepository $data = new DashboardRepository())
    {
    }

    /** The months the trend, the monthly table and the insights cover. Anything not in PERIODS keeps the default. */
    public function forPeriod(int $months): self
    {
        $this->months = in_array($months, self::PERIODS, true) ? $months : 6;

        return $this;
    }

    /** @return array<string, mixed> What every dashboard shows, plus the sections for this user's role. */
    public function forCurrentUser(array $user): array
    {
        $userId = (int) $user['user_id'];
        $member = (new MemberRepository())->findByUser($userId);

        $term = (new AcademicTermRepository())->current();

        $common = [
            'semester' => $term === null ? null : EligibilityService::termLabel($term),
            'eligibilityNotice' => $member === null ? null : (new EligibilityService())->noticeFor((int) $member['member_id']),
            'notifications' => (new NotificationService())->latest($userId, 5),
            // The notice bar at the top rolls through up to five unread ones.
            'unread' => array_values(array_filter((new NotificationService())->latest($userId, 10), static fn (array $n): bool => $n['read_at'] === null)),
            'announcements' => (new ContentPostRepository())->publishedList('announcement', '', 1, 3)['data'],
            // The same published, upcoming events as the home page: public, so safe on every role's dashboard.
            'events' => (new ContentPostRepository())->publishedList('event', '', 1, 3, 'upcoming')['data'],
        ];

        return $common + match ($user['role_slug']) {
            'general_member' => $this->generalMember($userId),
            'committee_head' => $this->committeeHead($userId),
            'msw_member' => $this->mswMember(),
            'msw_head' => $this->mswHead(),
            'president' => $this->president(),
            'admin' => $this->admin(),
            'execomm' => $this->overview(),
            default => [],
        };
    }

    /**
     * The organization in numbers, for those with dashboard.view_all. Welfare is counts only.
     *
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        authorize('dashboard.view_all');

        $applications = $this->data->applicationsByStatus();
        $welfare = $this->data->welfareByStatus();
        $trend = $this->trend();
        // Month to date against the same stretch of last month (Dec 1 to now against Nov 1 to the same day and time),
        // so early in a month the figure is not set against a whole month. Real counts, never an invented trend.
        $now = time();
        $lastStart = (int) strtotime(date('Y-m-01 00:00:00', $now) . ' -1 month');
        $lastSameTime = mktime((int) date('G', $now), (int) date('i', $now), (int) date('s', $now), (int) date('n', $lastStart), min((int) date('j', $now), (int) date('t', $lastStart)), (int) date('Y', $lastStart));

        return [
            'cards' => [
                [
                    'label' => 'Applications this month',
                    'value' => $this->data->applicationsSubmittedBetween(date('Y-m-01 00:00:00', $now), date('Y-m-d H:i:s', $now)),
                    'previous' => $this->data->applicationsSubmittedBetween(date('Y-m-d H:i:s', $lastStart), date('Y-m-d H:i:s', $lastSameTime)),
                    'previousLabel' => 'by this time in ' . date('F', $lastStart),
                ],
                ['label' => 'Members', 'value' => $this->data->memberCount()],
                ['label' => 'Active officers', 'value' => $this->data->activeOfficerCount()],
                ['label' => 'Applications being processed', 'value' => $this->sum($applications, ['submitted', 'under_review', 'for_revision', 'waitlisted'])],
                ['label' => 'Open vacancies', 'value' => $this->data->openVacancyCount()],
                ['label' => 'Slots filled', 'value' => $this->data->filledSlotCount()],
                ['label' => 'Welfare cases not closed', 'value' => array_sum($welfare) - ($welfare['closed'] ?? 0)],
            ],
            'eligibility' => $this->eligibilityProgress(),
            'period' => $this->months,
            'trend' => $trend,
            'insights' => $this->insights($trend, $applications, $welfare),
            'charts' => [
                $this->chart('Applications per month', 'applications', $trend['received']) + ['approved' => array_values($trend['approved'])],
                $this->chart('Officers by committee', 'members', $this->data->membersByCommittee()),
                $this->chart('Welfare cases by status', 'cases', $this->labelled($welfare, WelfareService::STATUSES)),
                $this->chart('Welfare cases by category', 'cases', $this->data->welfareByCategory()),
            ],
        ];
    }

    /** @return array{label: string, url: string}|null What the applicant should do next on this application. */
    private function nextAction(array $application): ?array
    {
        $id = (int) $application['application_id'];

        if ($application['status'] === 'draft') {
            return ['label' => 'Finish your application', 'url' => route('apply.step', ['id' => $id, 'step' => (int) $application['wizard_step']])];
        }

        if ($application['status'] !== 'for_revision') {
            return null;
        }

        foreach ((new ApplicationDocumentRepository())->forApplication($id) as $document) {
            if ($document['verification_status'] === 'needs_correction') {
                return ['label' => 'Upload a corrected ' . MembershipService::documentLabel($document['doc_type']), 'url' => route('apply.step', ['id' => $id, 'step' => 5])];
            }
        }

        return ['label' => 'Revise and resubmit your application', 'url' => route('apply.step', ['id' => $id, 'step' => 1])];
    }

    /** @return array<string, mixed> */
    private function generalMember(int $userId): array
    {
        $profile = (new MemberRecordsService())->ownProfile();
        $welfare = $this->data->welfareStatusFor($userId);
        $tasks = [];

        foreach ((new MembershipApplicationRepository())->forUser($userId) as $application) {
            $action = $this->nextAction($application);

            if ($action !== null) {
                $tasks[] = $action;
            }
        }

        foreach ($this->data->pendingInterviewsFor($userId) as $interview) {
            $tasks[] = ['label' => 'Interview on ' . date('F j, Y, g:i A', strtotime($interview['scheduled_at'])), 'url' => route('my_applications')];
        }

        return [
            'cards' => [
                ['label' => 'My welfare cases', 'value' => count($welfare), 'url' => route('my_welfare_cases')],
                ['label' => 'Open positions', 'value' => $this->data->openVacancyCount(), 'url' => route('positions')],
            ],
            'tasks' => $tasks,
            'profile' => $profile,
            'welfareCases' => $welfare,
        ];
    }

    /** @return array<string, mixed> */
    private function committeeHead(int $userId): array
    {
        $requests = $this->data->hrRequestsByStatusFor($userId);
        $vacancies = $this->data->openVacanciesHeadedBy($userId);
        $toDecide = $this->data->applicationsToDecide($userId, config('role_mapping.msw_committee'));

        return [
            'cards' => [
                ['label' => 'HR requests waiting', 'value' => $requests['submitted'] ?? 0, 'url' => route('hr_requests') . '?status=submitted'],
                ['label' => 'HR requests returned to me', 'value' => $requests['returned'] ?? 0, 'url' => route('hr_requests') . '?status=returned'],
                ['label' => 'My open vacancies', 'value' => count($vacancies), 'url' => route('committee_recruitment')],
            ],
            'tasks' => [
                ...$this->oldestFirst([
                    $this->countTask($toDecide, 'application to decide', 'applications to decide', $this->data->oldestApplicationToDecide($userId, config('role_mapping.msw_committee')), route('applications.committee') . '?status=under_review'),
                ]),
            ],
            'vacancies' => $vacancies,
        ];
    }

    /** @return array<string, mixed> */
    private function mswMember(): array
    {
        $applications = $this->data->applicationsByStatus();
        $ready = (new AppointmentRepository())->readyToPrepare();
        $interviews = $this->interviewsThisWeek();
        $documents = $this->data->documentsAwaitingVerification();

        return [
            'cards' => [
                ['label' => 'New applications', 'value' => $applications['submitted'] ?? 0, 'url' => route('applications') . '?status=submitted'],
                ['label' => 'Under review', 'value' => $applications['under_review'] ?? 0, 'url' => route('applications') . '?status=under_review'],
                ['label' => 'Waitlisted', 'value' => $applications['waitlisted'] ?? 0, 'url' => route('applications') . '?status=waitlisted'],
                ['label' => 'Documents to verify', 'value' => $documents, 'url' => route('applications')],
                ['label' => 'Interviews this week', 'value' => count($interviews), 'url' => route('interviews')],
                ['label' => 'Appointments to prepare', 'value' => count($ready), 'url' => route('appointments')],
            ],
            'tasks' => $this->oldestFirst([
                $this->countTask($documents, 'document waiting for verification', 'documents waiting for verification', $this->data->oldestDocumentAwaitingVerification(), route('applications')),
                ...array_map(fn (array $row): array => $this->rowTask(
                    'Prepare an appointment for ' . $row['applicant_name'],
                    $row['decided_at'],
                    route('appointments.prepare') . '?application=' . (int) $row['application_id'],
                ), array_slice($ready, 0, 5)),
            ]),
            'applicationStatuses' => $applications,
            'latestApplications' => array_slice((new MembershipApplicationRepository())->searchForStaff([], 'submitted_at', 'desc', 1)['data'], 0, 5),
            'interviews' => $interviews,
            'cycle' => $this->recruitmentCycle($applications, count($interviews)),
            'vacancySummary' => ['open' => $this->data->openVacancyCount(), 'filled' => $this->data->filledSlotCount()],
        ];
    }

    /**
     * The recruitment cycle across the top of the MSW dashboards (dashboard v3, Dec 7, 2026): how many applications
     * are at each step, in the order an application moves. Counts only; what this person must do is in "Needs your
     * action", so the two never repeat each other.
     *
     * @param array<string, int> $applications applicationsByStatus()
     * @return list<array{key: string, label: string, count: int, note: string, url: ?string}>
     */
    private function recruitmentCycle(array $applications, int $interviewsThisWeek): array
    {
        $revision = (int) ($applications['for_revision'] ?? 0);

        return [
            ['key' => 'submitted', 'label' => 'Submitted', 'count' => (int) ($applications['submitted'] ?? 0), 'note' => 'Not opened yet', 'url' => route('applications') . '?status=submitted'],
            ['key' => 'under_review', 'label' => 'Under review', 'count' => (int) ($applications['under_review'] ?? 0), 'note' => $revision === 0 ? 'Documents and screening' : "{$revision} sent back for revision", 'url' => route('applications') . '?status=under_review'],
            ['key' => 'interview', 'label' => 'Interview', 'count' => $interviewsThisWeek, 'note' => 'Scheduled this week', 'url' => route('interviews')],
            ['key' => 'waitlisted', 'label' => 'Waitlisted', 'count' => (int) ($applications['waitlisted'] ?? 0), 'note' => 'Waiting for a slot', 'url' => route('applications') . '?status=waitlisted'],
            ['key' => 'approved', 'label' => 'Approved', 'count' => (int) ($applications['approved'] ?? 0), 'note' => 'Members and officers', 'url' => route('applications') . '?status=approved'],
        ];
    }

    /** @return array<string, mixed> */
    private function mswHead(): array
    {
        $staff = $this->mswMember();
        $overview = $this->overview();
        $applications = $staff['applicationStatuses'];
        $approvals = [
            ['label' => 'Applications to decide', 'count' => $this->data->applicationsToDecide(null, config('role_mapping.msw_committee')), 'url' => route('applications') . '?status=under_review'],
            ['label' => 'IDs and certificates to approve', 'count' => (new CredentialService())->pendingCount(), 'url' => route('credentials.approvals')],
            ['label' => 'New accounts to approve', 'count' => $this->data->pendingAccountCount(), 'url' => route('accounts.approvals')],
            ['label' => 'HR requests to decide', 'count' => $this->data->hrRequestsSubmitted(), 'url' => route('hr_requests') . '?status=submitted'],
            ['label' => 'Appointments to approve', 'count' => $this->data->appointmentsPrepared(), 'url' => route('appointments') . '?status=prepared'],
            ['label' => 'Content to approve', 'count' => $this->data->contentForApproval(), 'url' => route('cms') . '?status=for_approval'],
        ];
        $msw = config('role_mapping.msw_committee');
        $welfareQueue = $this->welfareQueue();
        $tasks = [
            $this->countTask($approvals[0]['count'], 'application to decide', 'applications to decide', $this->data->oldestApplicationToDecide(null, $msw), $approvals[0]['url']),
            $this->countTask($approvals[1]['count'], 'ID or certificate to approve', 'IDs and certificates to approve', $this->data->oldestCredentialPending(), $approvals[1]['url']),
            $this->countTask($approvals[2]['count'], 'new account to approve', 'new accounts to approve', $this->data->oldestPendingAccount(), $approvals[2]['url']),
            $this->countTask($approvals[3]['count'], 'HR request to decide', 'HR requests to decide', $this->data->oldestHrRequestSubmitted(), $approvals[3]['url']),
            $this->countTask($approvals[4]['count'], 'appointment to approve', 'appointments to approve', $this->data->oldestAppointmentPrepared(), $approvals[4]['url']),
            $this->countTask($approvals[5]['count'], 'post to approve', 'posts to approve', $this->data->oldestContentForApproval(), $approvals[5]['url']),
            $this->countTask($welfareQueue['overdue'], 'welfare case not acknowledged after 24 hours', 'welfare cases not acknowledged after 24 hours', null, route('welfare.queue')),
        ];

        return [
            'cards' => [
                ...array_map(static fn (array $a): array => ['label' => $a['label'], 'value' => $a['count'], 'url' => $a['url']], $approvals),
                ['label' => 'Failed emails', 'value' => $this->data->failedEmails()],
            ],
            'tasks' => $this->oldestFirst([...$tasks, ...$staff['tasks']]),
            'latestApplications' => $staff['latestApplications'],
            'staffCards' => $staff['cards'],
            'applicationStatuses' => $applications,
            'interviews' => $staff['interviews'],
            'cycle' => $staff['cycle'],
            'vacancySummary' => $staff['vacancySummary'],
            'welfareQueue' => $welfareQueue,
            'eligibility' => $overview['eligibility'],
            'charts' => $overview['charts'],
            'period' => $overview['period'],
            'trend' => $overview['trend'],
            'insights' => $overview['insights'],
        ];
    }

    /**
     * The Administrator: accounts and the system's health. No membership or welfare figures, which are not theirs.
     *
     * @return array<string, mixed>
     */
    private function admin(): array
    {
        $health = (new SystemHealthService())->overview();
        $late = count(array_filter($health['jobs'], static fn (array $job): bool => $job['late']));
        $locked = $this->data->lockedUserCount();

        return [
            'cards' => [
                ['label' => 'Active accounts', 'value' => $this->data->activeUserCount()],
                ['label' => 'Locked accounts', 'value' => $locked, 'url' => route('admin.users')],
                ['label' => 'Scheduled jobs late', 'value' => $late, 'url' => route('admin.system_health')],
                ['label' => 'Emails that failed', 'value' => (int) $health['failed'], 'url' => route('admin.system_health')],
            ],
            'tasks' => $this->oldestFirst([
                $this->countTask($late, 'scheduled job is late', 'scheduled jobs are late', null, route('admin.system_health')),
                $this->countTask((int) $health['failed'], 'email failed to send', 'emails failed to send', null, route('admin.system_health')),
                $this->countTask($locked, 'account is locked', 'accounts are locked', null, route('admin.users')),
            ]),
        ];
    }

    /** @return array<string, mixed> */
    private function president(): array
    {
        $queue = $this->welfareQueue();

        return [
            'welfareQueue' => $queue,
            'tasks' => $this->oldestFirst([$this->countTask($queue['overdue'], 'welfare case not acknowledged after 24 hours', 'welfare cases not acknowledged after 24 hours', null, route('welfare.queue'))]),
        ] + $this->overview();
    }

    /** @return array{label: string, title: string, age: ?string, count: int, url: string, since: ?string}|null "3 documents waiting for verification, oldest 4 days". Null when none. */
    private function countTask(int $count, string $one, string $many, ?string $oldest, string $url): ?array
    {
        if ($count === 0) {
            return null;
        }

        $label = $count === 1 ? "1 {$one}" : "{$count} {$many}";

        // title and age are the same words split, for the action list's columns; label keeps the full sentence.
        return [
            'label' => $oldest === null ? $label : $label . ($count === 1 ? ', waiting ' : ', oldest ') . $this->age($oldest),
            'title' => $label,
            'age' => $oldest === null ? null : ($count === 1 ? 'Waiting ' : 'Oldest ') . $this->age($oldest),
            'count' => $count,
            'url' => $url,
            'since' => $oldest,
        ];
    }

    /** @return array{label: string, title: string, age: ?string, url: string, since: ?string} */
    private function rowTask(string $what, ?string $since, string $url): array
    {
        return [
            'label' => $since === null ? $what : $what . ', waiting ' . $this->age($since),
            'title' => $what,
            'age' => $since === null ? null : 'Waiting ' . $this->age($since),
            'url' => $url,
            'since' => $since,
        ];
    }

    private function age(string $since): string
    {
        $days = (int) floor((time() - (int) strtotime($since)) / 86400);

        return $days < 1 ? 'less than a day' : ($days === 1 ? '1 day' : "{$days} days");
    }

    /**
     * Empty ones dropped, then the longest waiting first. Tasks with no date go last.
     *
     * @param list<array{label: string, url: string, since?: ?string}|null> $tasks
     * @return list<array{label: string, url: string, since?: ?string}>
     */
    private function oldestFirst(array $tasks): array
    {
        $tasks = array_values(array_filter($tasks));
        usort($tasks, static fn (array $a, array $b): int => ($a['since'] ?? '9999') <=> ($b['since'] ?? '9999'));

        return $tasks;
    }

    /** @return array{priorities: array<string, int>, overdue: int} Counts only. */
    private function welfareQueue(): array
    {
        authorize('welfare.view');

        return [
            'priorities' => $this->labelled($this->data->openWelfareByPriority(), array_reverse(WelfareService::PRIORITIES)),
            'overdue' => $this->data->overdueWelfareCount(date('Y-m-d H:i:s', time() - self::ACKNOWLEDGE_HOURS * 3600)),
        ];
    }

    /** @return array{term: string, counts: array<string, int>, total: int}|null */
    private function eligibilityProgress(): ?array
    {
        $term = (new AcademicTermRepository())->current();

        if ($term === null) {
            return null;
        }

        $counts = $this->data->eligibilityByResult((int) $term['term_id']);

        return ['term' => EligibilityService::termLabel($term), 'counts' => $counts, 'total' => array_sum($counts)];
    }

    /** @return list<array<string, mixed>> Monday to Sunday of the current week. */
    private function interviewsThisWeek(): array
    {
        $start = strtotime('monday this week');

        return $this->data->interviewsBetween(date('Y-m-d 00:00:00', $start), date('Y-m-d 23:59:59', $start + 6 * 86400));
    }

    /** @return array<string, int> "Oct 2026" => count, with empty months kept. */
    /**
     * Received, approved and rejected applications for each of the last $this->months months, this month included.
     *
     * @return array{received: array<string, int>, approved: array<string, int>, rejected: array<string, int>, previousReceived: int}
     */
    private function trend(): array
    {
        $first = (int) strtotime(date('Y-m-01') . ' -' . ($this->months - 1) . ' months');
        $from = date('Y-m-d 00:00:00', $first);
        $counts = [
            'received' => $this->data->applicationsPerMonth($from),
            'approved' => $this->data->decisionsPerMonth($from, 'approved'),
            'rejected' => $this->data->decisionsPerMonth($from, 'rejected'),
        ];
        $trend = ['received' => [], 'approved' => [], 'rejected' => []];

        for ($i = 0; $i < $this->months; $i++) {
            $month = (int) strtotime('+' . $i . ' months', $first);

            foreach ($counts as $series => $byMonth) {
                $trend[$series][date('M Y', $month)] = $byMonth[date('Y-m', $month)] ?? 0;
            }
        }

        // The same number of months just before, for "up or down from the period before".
        $before = date('Y-m-d 00:00:00', (int) strtotime(date('Y-m-01') . ' -' . (2 * $this->months - 1) . ' months'));
        $trend['previousReceived'] = $this->data->applicationsSubmittedBetween($before, date('Y-m-d H:i:s', $first - 1));

        return $trend;
    }

    /**
     * Plain sentences written from the same counts the page shows. A sentence only appears when it has real numbers
     * behind it; welfare is counts only, never a case.
     *
     * @param array{received: array<string, int>, approved: array<string, int>, rejected: array<string, int>, previousReceived: int} $trend
     * @param array<string, int> $applications by status
     * @param array<string, int> $welfare by status
     * @return list<array{tone: string, text: string}> tone: up, down, alert or info
     */
    private function insights(array $trend, array $applications, array $welfare): array
    {
        $insights = [];
        $period = $this->months . ' months';
        $received = array_sum($trend['received']);
        $approved = array_sum($trend['approved']);
        $rejected = array_sum($trend['rejected']);
        $before = $trend['previousReceived'];

        if ($received > 0 && $before > 0) {
            $change = (int) round(($received - $before) / $before * 100);
            $insights[] = $change === 0
                ? ['tone' => 'info', 'text' => "Applications held steady: {$received} in the last {$period}, the same as the {$period} before."]
                : ['tone' => $change > 0 ? 'up' : 'down', 'text' => sprintf('Applications %s %d%% in the last %s: %d, against %d the %s before.', $change > 0 ? 'rose' : 'fell', abs($change), $period, $received, $before, $period)];
        } elseif ($received > 0) {
            $insights[] = ['tone' => 'up', 'text' => "{$received} " . ($received === 1 ? 'application' : 'applications') . " came in during the last {$period}, and none the {$period} before."];
        }

        if ($approved + $rejected > 0) {
            $rate = (int) round($approved / ($approved + $rejected) * 100);
            $insights[] = ['tone' => 'info', 'text' => "{$rate}% of decided applications were approved: {$approved} approved, {$rejected} rejected."];
        }

        if ($received > 0) {
            $busiest = array_search(max($trend['received']), $trend['received'], true);
            $insights[] = ['tone' => 'info', 'text' => "The busiest month was {$busiest}, with " . max($trend['received']) . ' ' . (max($trend['received']) === 1 ? 'application.' : 'applications.')];
        }

        $waiting = $this->sum($applications, ['submitted', 'under_review']);

        if ($waiting > 0) {
            $insights[] = ['tone' => 'alert', 'text' => "{$waiting} " . ($waiting === 1 ? 'application is' : 'applications are') . ' still waiting to be reviewed or decided.'];
        }

        $openCases = array_sum($welfare) - ($welfare['closed'] ?? 0) - ($welfare['resolved'] ?? 0);

        if ($openCases > 0) {
            $insights[] = ['tone' => 'info', 'text' => "{$openCases} welfare " . ($openCases === 1 ? 'case is' : 'cases are') . ' open (counts only).'];
        }

        return $insights;
    }

    /**
     * Every known status in order, zero included, with a readable name.
     *
     * @param array<string, int> $counts
     * @param list<string> $keys
     * @return array<string, int>
     */
    private function labelled(array $counts, array $keys): array
    {
        $labelled = [];

        foreach ($keys as $key) {
            $labelled[config("statuses.{$key}")[0] ?? $key] = $counts[$key] ?? 0;
        }

        return $labelled;
    }

    /** @param array<string, int> $counts @param list<string> $keys */
    private function sum(array $counts, array $keys): int
    {
        return array_sum(array_intersect_key($counts, array_flip($keys)));
    }

    /**
     * @param array<string, int> $values
     * @return array{title: string, unit: string, labels: list<string>, values: list<int>}
     */
    private function chart(string $title, string $unit, array $values): array
    {
        return ['title' => $title, 'unit' => $unit, 'labels' => array_map(strval(...), array_keys($values)), 'values' => array_values($values)];
    }
}
