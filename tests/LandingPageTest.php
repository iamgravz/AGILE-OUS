<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Database;
use App\Models\SettingRepository;
use App\Models\UserRepository;
use App\Services\LandingService;
use App\Services\RbacService;
use App\Services\SettingsService;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestServer;

/** P7. Needs the seeded database. Tests that save settings roll back, and the HTTP tests put back what they change. */
final class LandingPageTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SESSION['user_id']);
        RbacService::clearCache();
    }

    public function testCommitteeInitials(): void
    {
        $this->assertSame('AC', LandingService::initials('Academic'));
        $this->assertSame('SC', LandingService::initials('The Source Code'));
        $this->assertSame('MSW', LandingService::initials('Membership and Student Welfare'));
    }

    public function testGalleryIsOffByDefaultAndOldSavedListsLoseIt(): void
    {
        $db = Database::connection();
        $db->beginTransaction();

        try {
            $settings = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            $db->prepare('DELETE FROM settings WHERE setting_key = ?')->execute(['landing.show_sections']);
            $this->assertNotContains('gallery', (new LandingService())->shownSections());
            $this->assertContains('positions', (new LandingService())->shownSections());

            $db->prepare('DELETE FROM settings WHERE setting_key = ?')->execute(['landing.known_sections']);
            $settings->execute(['landing.show_sections', '["hero","positions","intro","events","gallery","cta"]']);
            // Why join AGILE came after this list was saved, so it shows too.
            $this->assertSame(['hero', 'benefits', 'positions', 'cta'], (new LandingService())->shownSections());

            $settings->execute(['landing.show_sections', '["hero","gallery"]']);
            $this->assertSame(['hero', 'benefits', 'gallery'], (new LandingService())->shownSections());

            // Once a list is saved knowing every section, a section left out stays hidden.
            $settings->execute(['landing.known_sections', json_encode(array_keys(LandingService::SECTIONS))]);
            $this->assertSame(['hero', 'gallery'], (new LandingService())->shownSections());
        } finally {
            $db->rollBack();
        }
    }

    public function testHeroPhotosComeFromSettingsWithCampusPhotosForEmptySlots(): void
    {
        $db = Database::connection();
        $stored = 'media/2026/12/' . str_repeat('d', 32) . '.jpg';
        $file = (new \App\Services\FileStorageService())->path($stored);
        @mkdir(dirname($file), 0775, true);
        file_put_contents($file, "\xFF\xD8\xFF\xE0fake-jpeg");
        $db->beginTransaction();

        try {
            $db->exec("DELETE FROM settings WHERE setting_key LIKE 'landing.hero\\_photo\\_%'");
            $defaults = [asset('img/campus/hero-ous-building.webp'), asset('img/campus/hero-pup-main.webp'), asset('img/campus/hero-pup-garden.webp')];
            $this->assertSame($defaults, (new LandingService())->heroPhotos());

            foreach (array_filter(LandingService::HERO_PHOTOS) as $default) {
                $this->assertFileExists(dirname(__DIR__) . '/public/assets/' . $default);
            }

            // Slot 2 replaced, slot 4 added, and slot 3 points at a file that is gone, so it keeps its campus photo.
            $set = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)');
            $set->execute(['landing.hero_photo_2', $stored]);
            $set->execute(['landing.hero_photo_3', 'media/2026/12/' . str_repeat('0', 32) . '.jpg']);
            $set->execute(['landing.hero_photo_4', $stored]);
            $this->assertSame([$defaults[0], media_url($stored), $defaults[2], media_url($stored)], (new LandingService())->heroPhotos());

            foreach (array_keys(LandingService::HERO_PHOTOS) as $key) {
                $this->assertContains($key, SettingsService::imageKeys());
            }
        } finally {
            $db->rollBack();
            unlink($file);
        }
    }

    public function testTheHeroShowsEachCampusPhotoAndTheScriptMovesThem(): void
    {
        $body = (new TestServer())->get('/')['body'];

        $this->assertSame(1, preg_match('#<div class="hero__campus"[^>]*data-hero-photos>(.*?)</div>#s', $body, $match));
        $this->assertSame(3, substr_count($match[1], '<img class="hero__campus-slide'));
        $this->assertSame(1, substr_count($match[1], 'is-active'), 'Only the first photo shows before the script runs.');
        // WCAG 2.2.2: they move for longer than 5 seconds, so they can be paused. Hidden until the script moves them.
        $this->assertStringContainsString('<button type="button" class="hero__pause" data-hero-pause aria-pressed="false" hidden>Pause photos</button>', $body);

        $script = (string) file_get_contents(dirname(__DIR__) . '/public/assets/js/landing.js');
        $this->assertStringContainsString("const hero = document.querySelector('[data-hero]');", $script);
        $this->assertStringContainsString('calm.matches', $script);
    }

    public function testSavedOldStepWordingBecomesTheNewDefault(): void
    {
        $db = Database::connection();
        $db->beginTransaction();

        try {
            $old = "Apply online | Fill in the membership form. You do not need an account, and we verify your email with a one-time code.\r\n"
                . "Verify documents | The MSW Committee checks your school ID and proof of enrollment.\r\n"
                . "Interview/Decision | Applicants for a position are also interviewed. We email you the decision.\r\n"
                . 'Register your account | Once approved, register with your student number. The MSW Committee Head then approves your account.';
            $settings = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            $settings->execute(['landing.join_steps', $old]);
            $this->assertSame(LandingService::DEFAULT_JOIN_STEPS, (new LandingService())->joinStepsText());

            $settings->execute(['landing.join_steps', "A | a\nB | b\nC | c\nD | d"]);
            $this->assertSame("A | a\nB | b\nC | c\nD | d", (new LandingService())->joinStepsText());
        } finally {
            $db->rollBack();
        }
    }

    public function testTaglinesAndJoinStepsAreParsed(): void
    {
        $this->assertSame(['Learn', 'Collaborate', 'Innovate', 'Grow'], LandingService::taglinesFrom(LandingService::DEFAULT_TAGLINES));
        $this->assertSame([], LandingService::taglinesFrom(' , '));

        $steps = LandingService::joinStepsFrom(LandingService::DEFAULT_JOIN_STEPS);
        $this->assertCount(LandingService::JOIN_STEP_COUNT, $steps);
        $this->assertSame('Apply online', $steps[0]['title']);

        $benefits = LandingService::joinStepsFrom(LandingService::DEFAULT_BENEFITS);
        $this->assertGreaterThanOrEqual(LandingService::BENEFITS_MIN, count($benefits));
        $this->assertLessThanOrEqual(LandingService::BENEFITS_MAX, count($benefits));
        $this->assertContains('Web development', LandingService::taglinesFrom(LandingService::DEFAULT_SKILLS));
    }

    public function testSettingsRejectBadLandingValuesAndSaveGoodOnes(): void
    {
        $db = Database::connection();
        $db->beginTransaction();

        try {
            $_SESSION['user_id'] = (int) (new UserRepository())->findBy(['email' => 'admin@agile.test'])[0]['user_id'];
            RbacService::clearCache();
            $service = new SettingsService();
            $input = $this->validSettings($service);

            $errors = $service->save(['landing_taglines' => ' , ', 'landing_join_steps' => "Only one | step", 'landing_headline' => '', 'landing_benefits' => "A | a\nB | b", 'landing_skills' => ','] + $input);
            $this->assertArrayHasKey('landing_benefits', $errors);
            $this->assertArrayHasKey('landing_skills', $errors);
            $this->assertArrayHasKey('landing_taglines', $errors);
            $this->assertArrayHasKey('landing_join_steps', $errors);
            $this->assertArrayHasKey('landing_headline', $errors);

            $noText = (string) preg_replace('/^Apply online.*$/m', 'Apply online', LandingService::DEFAULT_JOIN_STEPS);
            $this->assertArrayHasKey('landing_join_steps', $service->save(['landing_join_steps' => $noText] + $input));

            $saved = ['landing_headline' => 'New headline', 'landing_show_sections' => ['hero', 'join', 'not-a-section'], 'landing_benefits' => "Learn | Workshops.\nServe | Committees.\nLead | Officer posts.", 'landing_skills' => 'PHP, SQL'] + $input;
            $this->assertSame([], $service->save($saved));

            $settings = new SettingRepository();
            $this->assertSame('New headline', $settings->value('landing.headline'));
            $page = (new LandingService())->page();
            $this->assertSame(['Learn', 'Serve', 'Lead'], array_column($page['benefits'], 'title'));
            $this->assertSame(['PHP', 'SQL'], $page['skills']);
            $this->assertSame(['hero', 'join'], (new LandingService())->shownSections());
        } finally {
            $db->rollBack();
        }
    }

    public function testHomeShowsRealContentWithNoLibraryOrOutsideScript(): void
    {
        $body = (new TestServer())->get('/')['body'];

        $this->assertStringContainsString('css/landing.css', $body);
        $this->assertStringContainsString('js/landing.js', $body);
        $this->assertStringContainsString('Learn · Collaborate · Innovate · Grow', $body);
        // Committees are in the nav bar now, not a home page section.
        $this->assertStringContainsString('href="/committees"', $body);
        $this->assertStringNotContainsString('home-committees', $body);

        // Nothing moves by itself, and the page has five sections at most.
        foreach (['data-ticker', 'data-carousel', 'data-network', '<canvas', 'data-countdown', 'data-taglines', 'home-gallery', 'mission-vision'] as $gone) {
            $this->assertStringNotContainsString($gone, $body);
        }

        $this->assertSame(6, substr_count($body, '<section'));
        // Why join AGILE uses the default wording until Settings changes it.
        $this->assertStringContainsString('id="home-benefits"', $body);
        $this->assertStringContainsString('Learn beyond class', $body);
        $this->assertStringContainsString('IT skills you can build', $body);

        // Every count is in the HTML, so the page is complete without JavaScript.
        $db = TestServer::db();
        $members = (int) $db->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn();
        $this->assertStringContainsString('data-count="' . $members . '">' . $members . '</dd>', $body);
        $this->assertSame(1, substr_count($body, '<h1'));
        $this->assertDoesNotMatchRegularExpression('#<(script|link)[^>]+(src|href)="https?://#i', $body);

        $code = (string) file_get_contents(dirname(__DIR__) . '/public/assets/js/landing.js') . file_get_contents(dirname(__DIR__) . '/public/assets/css/landing.css');
        $this->assertDoesNotMatchRegularExpression('/gsap|lottie|three\.js|jquery|\bAOS\b|https?:\/\//i', $code);
    }

    public function testWhyJoinListsEventsThatAlreadyTookPlace(): void
    {
        $db = TestServer::db();
        $slug = 'past-seminar-' . bin2hex(random_bytes(4));
        $db->prepare("INSERT INTO content_posts (type, title, slug, excerpt, body, event_start, venue_or_link, status, author_id, published_at)
                      SELECT 'event', 'Past web security seminar', ?, 'x', '<p>x</p>', ?, 'Room 1', 'published', user_id, NOW() FROM users WHERE email = 'mswhead@agile.test'")
            ->execute([$slug, date('Y-m-d H:i:s', time() - 86400 * 3)]);

        try {
            $body = (new TestServer())->get('/')['body'];

            $this->assertStringContainsString('Recent seminars and events', $body);
            $this->assertStringContainsString('/' . $slug . '"', $body);
            $this->assertStringContainsString('Held ', $body);
        } finally {
            $db->prepare('DELETE FROM content_posts WHERE slug = ?')->execute([$slug]);
        }
    }

    public function testHiddenSectionsLeaveThePageAndHidingTheHeroKeepsTheHeading(): void
    {
        $db = TestServer::db();
        $find = $db->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
        $find->execute(['landing.show_sections']);
        $before = $find->fetchColumn();
        $set = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');

        try {
            $set->execute(['landing.show_sections', json_encode(['join'], JSON_THROW_ON_ERROR)]);
            $body = (new TestServer())->get('/')['body'];

            $this->assertStringContainsString('id="how-to-join"', $body);
            $this->assertStringNotContainsString('data-hero', $body);
            $this->assertStringNotContainsString('data-count', $body);
            $this->assertStringNotContainsString('home-committees', $body);
            $this->assertStringNotContainsString('home-cta', $body);
            $this->assertStringNotContainsString('home-lists', $body);
            $this->assertSame(1, substr_count($body, '<h1'));
        } finally {
            if ($before === false) {
                $db->prepare('DELETE FROM settings WHERE setting_key = ?')->execute(['landing.show_sections']);
            } else {
                $set->execute(['landing.show_sections', $before]);
            }
        }
    }

    public function testOnlySettingsPermissionHoldersCanChangeTheLandingPage(): void
    {
        $response = TestServer::loggedIn('member@agile.test')->post('/admin/settings', ['landing_headline' => 'Changed by a member']);

        $this->assertSame(403, $response['status']);
        $find = TestServer::db()->prepare('SELECT COUNT(*) FROM settings WHERE setting_value = ?');
        $find->execute(['Changed by a member']);
        $this->assertSame(0, (int) $find->fetchColumn());
    }

    /** @return array<string, mixed> */
    private function validSettings(SettingsService $service): array
    {
        $current = $service->current();
        $input = [];

        foreach ($current['values'] as $key => $value) {
            $input[SettingsService::fieldName($key)] = $value;
        }

        return $input;
    }
}
