<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Models\MemberRepository;
use DomainException;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Demo data for showing the system: accounts in several roles, HR requests, applications to General Membership and to
 * the open committee positions, and events with registrations. Nothing is fixed in a page: the committees, open
 * positions and questions are read from the database, names are put together at random, and the records go through the
 * same tables (and, where the step allows it, the same services) as real ones, so every page shows them like real data.
 *
 * Every demo person has an @demo.agileous.online email. That is how they are told apart and removed
 * (SeedDataRemover with this domain), and their emails never reach anyone (EmailQueueService, MAIL_DEMO_TO).
 * Real accounts and records are never changed, except that a demo Committee Head becomes the head of a committee
 * that had none, which removal clears again.
 */
final class DemoDataService
{
    public const DOMAIN = '@demo.agileous.online';

    private const FIRST_NAMES = ['Angelo', 'Bea', 'Carlo', 'Danica', 'Enzo', 'Francine', 'Gabriel', 'Hannah', 'Ivan', 'Jasmine',
        'Kevin', 'Lianne', 'Marco', 'Nicole', 'Oliver', 'Patricia', 'Quincy', 'Rina', 'Sean', 'Trixie', 'Ulysses', 'Vanessa',
        'Warren', 'Ysabel', 'Zachary', 'Alyssa', 'Bryan', 'Camille', 'Darren', 'Erika'];
    private const LAST_NAMES = ['Aquino', 'Bautista', 'Castillo', 'Dela Cruz', 'Estrada', 'Fernandez', 'Gonzales', 'Hernandez',
        'Ilagan', 'Jimenez', 'Lacson', 'Macaraeg', 'Navarro', 'Ocampo', 'Pascual', 'Quizon', 'Ramirez', 'Salazar', 'Tolentino',
        'Umali', 'Valdez', 'Villanueva', 'Yap', 'Zamora', 'Abad', 'Buenaventura', 'Cortez', 'Domingo', 'Evangelista', 'Flores'];
    private const SECTIONS = ['BSITOUMN 1-1', 'BSITOUMN 2-1', 'BSITOUMN 2-2', 'BSITOUMN 3-1', 'BSITOUMN 3-2', 'BSITOUMN 4-1'];

    /** Short answers for the application questions, picked at random. */
    private const ANSWERS = [
        'I want to grow with other IT students and help with the organization\'s projects and events.',
        'I am good at web development and graphic design, and I would like to use both for AGILE.',
        'I work during the day, so I plan my weekends for school and AGILE activities ahead of time.',
        'I organized a small study group last semester and we met every week until finals.',
        'I can help with documentation, social media posts and setting up online meetings.',
        'I would like to learn how to plan events and work with a team from start to finish.',
        'I have joined a school publication before as a writer and layout artist.',
        'I would propose short weekend workshops on tools students use at work, like Git and Figma.',
        'I talk to the person first and look for a fair way forward that the whole team agrees on.',
        'I keep a weekly schedule and set aside fixed hours for organization work.',
    ];

    private const EVENTS = [
        ['General Assembly', 'The whole organization meets to look back on the semester and plan the next one.', 'PUP OUS, Room 301'],
        ['Web development workshop', 'A hands-on session on building a simple website, for beginners.', 'Online, Google Meet'],
        ['Career talk with alumni', 'AGILE alumni talk about their first IT jobs and answer questions.', 'PUP OUS Auditorium'],
        ['Study jam before finals', 'Review together in small groups, with officers ready to help.', 'PUP OUS Library'],
    ];

    private string $password = '';
    /** @var list<string> */
    private array $usedNames = [];
    /** @var list<string> Sample document files written so far, deleted again if adding fails. */
    private array $files = [];

    public function __construct(private readonly PDO $db)
    {
    }

    public static function make(): self
    {
        return new self(Database::connection());
    }

    public static function isDemoAddress(string $email): bool
    {
        return str_ends_with(strtolower(trim($email)), self::DOMAIN);
    }

    /**
     * Where demo emails go instead: MAIL_DEMO_TO, one address or several separated by commas. Empty: nowhere.
     *
     * @return list<string>
     */
    public static function inboxes(): array
    {
        $addresses = array_map('trim', explode(',', (string) config('app.mail.demo_to', '')));

        return array_values(array_filter($addresses, static fn (string $address): bool => filter_var($address, FILTER_VALIDATE_EMAIL) !== false));
    }

    /** @return array{accounts: int, applicants: int} */
    public function counts(): array
    {
        $count = function (string $table): int {
            $statement = $this->db->prepare("SELECT COUNT(*) FROM {$table} WHERE email LIKE ?");
            $statement->execute(['%' . self::DOMAIN]);

            return (int) $statement->fetchColumn();
        };

        return ['accounts' => $count('users'), 'applicants' => $count('applicants')];
    }

    /**
     * Adds the demo data. Refused while earlier demo data is still there.
     *
     * @return array{password: string, accounts: list<array{email: string, role: string, name: string, detail: string}>, counts: array<string, int>}
     */
    public function add(): array
    {
        if (array_sum($this->counts()) > 0) {
            throw new DomainException('Demo data is already there. Remove it first (php database/demo_data.php --remove --yes).');
        }

        $this->password = 'Demo-' . bin2hex(random_bytes(4)) . '!7';
        $previousUser = Session::get('user_id');

        $accounts = [];

        // All or nothing: if any step fails, no row stays behind and the sample files made so far are deleted.
        try {
            $counts = Database::transaction(function () use (&$accounts): array {
                $heads = $this->addCommitteeHeads(3, $accounts);
                $this->addOfficer('execomm', 'officer', $accounts);
                $mswMember = $this->addOfficer('msw_member', 'committee_member', $accounts, 'Membership and Student Welfare');
                $members = [];

                for ($i = 0; $i < 6; $i++) {
                    $members[] = $this->addAccount('general_member', null, 'general', $accounts, 'General Member');
                }

                return [
                    'accounts' => count($accounts),
                    'hr_requests' => $this->addHrRequests($heads),
                    'applications' => $this->addApplications(),
                    // Committee Heads and MSW members may write posts; the first demo one of them writes the events.
                    'events' => $this->addEvents($heads[0]['user_id'] ?? $mswMember, $members),
                ];
            });
        } catch (Throwable $exception) {
            array_map(static fn (string $file): bool => @unlink($file), $this->files);

            throw $exception;
        } finally {
            Session::set('user_id', $previousUser);
            RbacService::clearCache();
        }

        return ['password' => $this->password, 'accounts' => $accounts, 'counts' => $counts];
    }

    /**
     * What removal would take away, and then takes it away. The sample documents were made by add(), so they are deleted.
     *
     * @return array{plan: array<string, mixed>, result: array<string, mixed>|null}
     */
    public function remove(bool $apply): array
    {
        $remover = new SeedDataRemover($this->db, self::DOMAIN);
        $plan = $remover->plan(true);

        return ['plan' => $plan, 'result' => $apply ? $remover->apply($plan, true, true) : null];
    }

    // ---------- People ----------

    /**
     * Committee Heads for committees that have none yet (not MSW, whose head is the MSW Committee Head).
     *
     * @param list<array<string, string>> $accounts
     * @return list<array{user_id: int, committee_id: int, committee: string}>
     */
    private function addCommitteeHeads(int $howMany, array &$accounts): array
    {
        $committees = $this->db->query(
            "SELECT c.committee_id, c.name, p.position_id
             FROM committees c JOIN positions p ON p.committee_id = c.committee_id AND p.role_type = 'committee_head'
             WHERE c.head_user_id IS NULL AND c.name <> 'Membership and Student Welfare'
               AND EXISTS (SELECT 1 FROM positions m WHERE m.committee_id = c.committee_id AND m.role_type = 'committee_member')
             ORDER BY RAND() LIMIT " . $howMany
        )->fetchAll();
        $heads = [];

        foreach ($committees as $committee) {
            $userId = $this->addAccount('committee_head', (int) $committee['position_id'], 'officer', $accounts, 'Committee Head, ' . $committee['name']);
            $this->db->prepare('UPDATE committees SET head_user_id = ? WHERE committee_id = ?')->execute([$userId, $committee['committee_id']]);
            $heads[] = ['user_id' => $userId, 'committee_id' => (int) $committee['committee_id'], 'committee' => (string) $committee['name']];
        }

        return $heads;
    }

    /**
     * @param list<array<string, string>> $accounts
     * @return int|null the new account, or null when no position was free
     */
    private function addOfficer(string $role, string $roleType, array &$accounts, ?string $committee = null): ?int
    {
        // A position nobody holds, so no real officer is pushed aside, and not one that gives another role
        // (the President's, by config/role_mapping.php).
        $otherRoles = array_keys(array_filter(
            (array) config('role_mapping.executive', []),
            static fn (string $slug, string $title): bool => $title !== 'default' && $slug !== $role,
            ARRAY_FILTER_USE_BOTH,
        ));
        $skip = $otherRoles === [] ? "''" : implode(',', array_map(fn (string $title): string => $this->db->quote($title), $otherRoles));
        $statement = $this->db->prepare(
            "SELECT p.position_id, p.title FROM positions p LEFT JOIN committees c ON c.committee_id = p.committee_id
             WHERE p.role_type = ? AND ((? IS NULL AND p.committee_id IS NULL) OR c.name = ?) AND p.title NOT IN ({$skip})
               AND NOT EXISTS (SELECT 1 FROM members m WHERE m.position_id = p.position_id)
             ORDER BY p.position_id LIMIT 1"
        );
        $statement->execute([$roleType, $committee, $committee]);
        $position = $statement->fetch();

        if ($position === false && $roleType === 'committee_member') {
            // Committee Member positions hold many people.
            $statement = $this->db->prepare("SELECT p.position_id, p.title FROM positions p JOIN committees c ON c.committee_id = p.committee_id WHERE p.role_type = 'committee_member' AND c.name = ? LIMIT 1");
            $statement->execute([$committee]);
            $position = $statement->fetch();
        }

        return $position === false ? null
            : $this->addAccount($role, (int) $position['position_id'], 'officer', $accounts, $position['title'] . ($committee !== null ? ', ' . $committee : ''));
    }

    /** @param list<array<string, string>> $accounts */
    private function addAccount(string $role, ?int $positionId, string $membershipType, array &$accounts, string $detail): int
    {
        [$first, $last] = $this->newName();
        $email = $this->emailFor($first, $last);
        $roleId = $this->db->prepare('SELECT role_id FROM roles WHERE slug = ?');
        $roleId->execute([$role]);
        $now = date('Y-m-d H:i:s');

        $this->db->prepare(
            'INSERT INTO users (role_id, email, password_hash, first_name, last_name, student_no, contact_no, status, email_verified_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([(int) $roleId->fetchColumn(), $email, password_hash($this->password, PASSWORD_DEFAULT), $first, $last,
            $this->newStudentNo(), $this->newContactNo(), 'active', $now]);
        $userId = (int) $this->db->lastInsertId();

        $this->db->prepare(
            'INSERT INTO members (user_id, position_id, member_no, membership_type, role_status, joined_at, registered_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$userId, $positionId, (new MemberRepository())->nextMemberNo((int) date('Y')), $membershipType,
            $membershipType === 'officer' ? 'active' : null, date('Y-m-d', strtotime('-' . random_int(30, 300) . ' days')), $now]);

        $accounts[] = ['email' => $email, 'role' => $role, 'name' => "{$first} {$last}", 'detail' => $detail];

        return $userId;
    }

    // ---------- HR requests: each demo Committee Head asks for members, through RecruitmentService ----------

    /** @param list<array{user_id: int, committee_id: int, committee: string}> $heads */
    private function addHrRequests(array $heads): int
    {
        $made = 0;

        foreach ($heads as $head) {
            $position = $this->db->prepare("SELECT position_id FROM positions WHERE committee_id = ? AND role_type = 'committee_member' LIMIT 1");
            $position->execute([$head['committee_id']]);
            $positionId = $position->fetchColumn();

            if ($positionId === false) {
                continue;
            }

            $this->actAs($head['user_id']);
            (new RecruitmentService())->submitRequest([
                'position_id' => (int) $positionId,
                'slots' => random_int(2, 4),
                'justification' => "The {$head['committee']} committee has more projects this semester than its members can cover.",
                'qualifications' => 'An active AGILE member who can attend weekly meetings and help with at least one event.',
            ]);
            $made++;
        }

        return $made;
    }

    // ---------- Applications: General Membership and the open positions, at different stages ----------

    private function addApplications(): int
    {
        $openPositions = $this->db->query(
            "SELECT p.position_id, p.role_type FROM positions p
             WHERE p.is_open = 1 AND p.role_type IN ('committee_member', 'source_code', 'deputy', 'committee_head')
             ORDER BY RAND()"
        )->fetchAll();
        // [position or null for General Membership, status]
        $plan = [[null, 'submitted'], [null, 'submitted'], [null, 'under_review'], [null, 'for_revision'], [null, 'submitted']];
        $stages = ['submitted', 'under_review', 'submitted', 'under_review', 'waitlisted', 'submitted', 'for_revision'];

        foreach (array_slice($openPositions, 0, 7) as $index => $position) {
            $plan[] = [$position, $stages[$index]];
        }

        foreach ($plan as [$position, $status]) {
            $this->addApplication($position, $status);
        }

        return count($plan);
    }

    /** @param array{position_id: int|string, role_type: string}|null $position */
    private function addApplication(?array $position, string $status): void
    {
        [$first, $last] = $this->newName();
        $yearLevels = $this->yearLevels();
        $yearLevel = $yearLevels[array_rand($yearLevels)];
        $submittedAt = strtotime('-' . random_int(1, 20) . ' days -' . random_int(0, 600) . ' minutes');
        $submitted = date('Y-m-d H:i:s', $submittedAt);

        $this->db->prepare(
            'INSERT INTO applicants (email, first_name, last_name, student_no, contact_no, year_level, section, email_verified_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$this->emailFor($first, $last), $first, $last, $this->newStudentNo(), $this->newContactNo(), $yearLevel,
            self::SECTIONS[array_rand(self::SECTIONS)], $submitted]);
        $applicantId = (int) $this->db->lastInsertId();

        $this->db->prepare(
            'INSERT INTO membership_applications (applicant_id, position_id, tracking_code, status, wizard_step, consent_at,
                 enrollment_confirmed_at, submitted_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$applicantId, $position === null ? null : (int) $position['position_id'], $this->newTrackingCode(), $status,
            MembershipService::LAST_STEP, $submitted, $submitted, $submitted, $submitted]);
        $applicationId = (int) $this->db->lastInsertId();

        $history = $this->db->prepare(
            'INSERT INTO application_status_history (application_id, old_status, new_status, remarks, changed_at) VALUES (?, ?, ?, ?, ?)'
        );
        $history->execute([$applicationId, 'draft', 'submitted', null, $submitted]);
        $later = date('Y-m-d H:i:s', min(time(), $submittedAt + 86400));

        if ($status !== 'submitted') {
            $history->execute([$applicationId, 'submitted', 'under_review', null, $later]);
        }

        if (in_array($status, ['for_revision', 'waitlisted'], true)) {
            $remarks = $status === 'for_revision'
                ? 'The COR is blurry. Please upload a clearer copy.'
                : 'All slots for this position are filled for now. We will contact you if one opens.';
            $history->execute([$applicationId, 'under_review', $status, $remarks, $later]);
            $this->db->prepare('UPDATE membership_applications SET decision_remarks = ? WHERE application_id = ?')->execute([$remarks, $applicationId]);
        }

        $this->addAnswers($applicationId, $position === null ? 'general' : (string) $position['role_type'], $yearLevel);
        $this->addDocument($applicationId, 'cor', "{$first} {$last}", $status === 'for_revision' ? 'needs_correction' : 'pending');

        if ($position !== null) {
            $this->addDocument($applicationId, 'grades', "{$first} {$last}", 'pending');
        }
    }

    private function addAnswers(int $applicationId, string $roleType, string $yearLevel): void
    {
        $questions = $this->db->prepare(
            "SELECT question_id, role_type, input_type, options_json FROM application_questions
             WHERE is_active = 1 AND role_type IN ('academic', ?) ORDER BY sort_order"
        );
        $questions->execute([$roleType]);
        $insert = $this->db->prepare('INSERT INTO application_answers (application_id, question_id, answer_text) VALUES (?, ?, ?)');

        foreach ($questions->fetchAll() as $question) {
            $options = $question['options_json'] === null ? [] : (array) json_decode((string) $question['options_json'], true);
            $answer = match (true) {
                $question['role_type'] === 'academic' => $yearLevel,
                $options !== [] => in_array('Yes', $options, true) ? 'Yes' : (string) $options[0],
                $question['input_type'] === 'text' => random_int(4, 12) . ' hours a week',
                default => self::ANSWERS[array_rand(self::ANSWERS)],
            };
            $insert->execute([$applicationId, $question['question_id'], $answer]);
        }
    }

    /** A plain image that says it is a demo document, stored like an upload. */
    private function addDocument(int $applicationId, string $docType, string $name, string $verification): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            return;
        }

        $files = new FileStorageService();
        $storedPath = 'applications/' . date('Y/m') . '/' . bin2hex(random_bytes(16)) . '.png';
        $target = $files->path($storedPath);

        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0750, true) && !is_dir(dirname($target))) {
            throw new RuntimeException('Could not create the upload folder.');
        }

        $image = imagecreatetruecolor(800, 1000);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 255, 255, 255));
        $ink = (int) imagecolorallocate($image, 60, 60, 60);
        $red = (int) imagecolorallocate($image, 180, 30, 30);
        imagerectangle($image, 20, 20, 779, 979, $ink);
        imagestring($image, 5, 60, 80, 'SAMPLE DOCUMENT - DEMO DATA ONLY', $red);
        imagestring($image, 5, 60, 140, ApplicationRequirements::documentLabel($docType), $ink);
        imagestring($image, 4, 60, 190, 'Student: ' . $name, $ink);
        imagestring($image, 4, 60, 220, 'Not a real record.', $ink);
        imagepng($image, $target);
        imagedestroy($image);
        $this->files[] = $target;

        $this->db->prepare(
            'INSERT INTO application_documents (application_id, doc_type, original_name, stored_path, mime_type, size_bytes, verification_status, verification_remarks)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$applicationId, $docType, $docType . '-sample.png', $storedPath, 'image/png', (int) filesize($target), $verification,
            $verification === 'needs_correction' ? 'The image is blurry. Please upload a clearer copy.' : null]);
    }

    // ---------- Events: written through CmsService by a demo Committee Head ----------

    /**
     * @param int|null $author a demo account that may write posts
     * @param list<int> $members user ids of demo General Members
     */
    private function addEvents(?int $author, array $members): int
    {
        if ($author === null) {
            return 0;
        }

        $this->actAs($author);
        $cms = new CmsService();
        $made = 0;

        foreach (self::EVENTS as $index => [$title, $summary, $venue]) {
            $start = strtotime('+' . (7 * ($index + 1)) . ' days 13:00');
            $id = $cms->save(null, [
                'type' => 'event',
                'title' => "{$title}, " . date('F Y', $start),
                'slug' => '',
                'excerpt' => $summary,
                'body' => "<p>{$summary}</p><p>Open to all AGILE members. Please register so we can prepare enough seats.</p>",
                'event_start' => date('Y-m-d H:i:s', $start),
                'event_end' => date('Y-m-d H:i:s', $start + 3 * 3600),
                'venue_or_link' => $venue,
                'registration_open' => '1',
                'capacity' => (string) (40 + 20 * $index),
            ], null);

            // The last one waits for the MSW Committee Head's approval, as a real post would.
            if ($index === count(self::EVENTS) - 1) {
                $cms->submit($id);
            } else {
                $this->db->prepare("UPDATE content_posts SET status = 'published', published_at = ? WHERE post_id = ?")->execute([date('Y-m-d H:i:s'), $id]);
            }

            $made++;
        }

        // Demo General Members register for the first event, through EventRegistrationService.
        $first = $this->db->query("SELECT post_id FROM content_posts WHERE status = 'published' AND type = 'event' AND author_id = " . $author . ' ORDER BY event_start LIMIT 1')->fetchColumn();

        if ($first !== false) {
            foreach ($members as $userId) {
                $this->actAs($userId);
                (new EventRegistrationService())->register((int) $first);
            }
        }

        return $made;
    }

    // ---------- Helpers ----------

    private function actAs(int $userId): void
    {
        Session::set('user_id', $userId);
        RbacService::clearCache();
    }

    /** @return array{0: string, 1: string} */
    private function newName(): array
    {
        do {
            $name = [self::FIRST_NAMES[array_rand(self::FIRST_NAMES)], self::LAST_NAMES[array_rand(self::LAST_NAMES)]];
        } while (in_array(implode(' ', $name), $this->usedNames, true));

        $this->usedNames[] = implode(' ', $name);

        return $name;
    }

    private function emailFor(string $first, string $last): string
    {
        $base = strtolower((string) preg_replace('/[^a-z]+/i', '.', "{$first}.{$last}"));

        return trim($base, '.') . '.' . random_int(10, 99) . self::DOMAIN;
    }

    private function newStudentNo(): string
    {
        $check = $this->db->prepare('SELECT (SELECT COUNT(*) FROM users WHERE student_no = ?) + (SELECT COUNT(*) FROM applicants WHERE student_no = ?)');

        do {
            $studentNo = sprintf('%d-%05d-MN-0', random_int(2021, 2025), random_int(10000, 99999));
            $check->execute([$studentNo, $studentNo]);
        } while ((int) $check->fetchColumn() > 0);

        return $studentNo;
    }

    private function newContactNo(): string
    {
        return '09' . random_int(100000000, 999999999);
    }

    private function newTrackingCode(): string
    {
        $check = $this->db->prepare('SELECT 1 FROM membership_applications WHERE tracking_code = ?');

        do {
            $code = MembershipService::generateTrackingCode();
            $check->execute([$code]);
        } while ($check->fetchColumn() !== false);

        return $code;
    }

    /** @return list<string> */
    private function yearLevels(): array
    {
        $options = $this->db->query("SELECT options_json FROM application_questions WHERE role_type = 'academic' AND is_active = 1 LIMIT 1")->fetchColumn();
        $levels = $options === false ? [] : (array) json_decode((string) $options, true);

        return $levels === [] ? ['2nd Year', '3rd Year'] : array_values(array_map('strval', $levels));
    }
}
