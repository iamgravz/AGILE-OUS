<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Tests\Support\TestServer;

/** The redesigned public pages (Nov 23, 2026): real data in each, no inline styles, and Apply arriving pre-chosen. */
final class PortalPagesTest extends TestCase
{
    protected function setUp(): void
    {
        TestServer::db()->exec('DELETE FROM rate_limits');
    }

    public function testEveryPublicPageOpensWithItsBandOrMastheadWithoutInlineStyles(): void
    {
        $server = new TestServer();

        // Each opens with its masthead, or The Source Code's nameplate (css/site.css).
        $openings = [
            '/about' => 'class="masthead__kicker">About AGILE',
            '/committees' => 'class="masthead__kicker">Committees',
            '/positions' => 'class="lead-band__kicker">Open positions',
            '/news' => 'class="masthead__kicker">News',
            '/events' => 'class="masthead__kicker">Events',
            '/publications' => 'class="nameplate__kicker">Official student publication',
        ];

        foreach ($openings as $path => $opening) {
            $page = $server->get($path);
            $this->assertSame(200, $page['status'], $path);
            $this->assertStringContainsString('css/site.css', $page['body'], $path);
            $this->assertStringContainsString($opening, $page['body'], $path);
            $this->assertDoesNotMatchRegularExpression('/<main[\s\S]*style="/', $page['body'], "{$path} has an inline style, which the CSP blocks.");
        }
    }

    public function testAMemberRegistersFromTheEventPage(): void
    {
        $db = TestServer::db();
        $event = $db->query("SELECT post_id, slug FROM content_posts WHERE type = 'event' AND status = 'published' AND event_start > NOW() ORDER BY event_start LIMIT 1")->fetch();

        if ($event === false) {
            $this->markTestSkipped('No upcoming event is seeded.');
        }

        $db->prepare("DELETE r FROM event_registrations r JOIN members m ON m.member_id = r.member_id JOIN users u ON u.user_id = m.user_id WHERE r.post_id = ? AND u.email = 'member@agile.test'")
            ->execute([(int) $event['post_id']]);
        $guest = (new TestServer())->get("/posts/{$event['slug']}");
        $this->assertStringContainsString('Sign in to register', $guest['body']);

        $member = TestServer::loggedIn('member@agile.test');
        $this->assertStringContainsString('Register for this event', $member->get("/posts/{$event['slug']}")['body']);
        $page = $member->follow($member->post("/events/{$event['post_id']}/register", []))['body'];
        $this->assertStringContainsString('You are registered', $page);

        $this->assertStringContainsString('id="sub-events"', $member->get('/my-submissions')['body'], 'My Submissions lists the event.');
        $page = $member->follow($member->post("/events/{$event['post_id']}/cancel", []))['body'];
        $this->assertStringContainsString('Register for this event', $page, 'Cancelling gives the slot back.');
        $this->assertSame(403, $member->get('/events/attendance')['status'], 'Members do not take attendance.');

        $officer = TestServer::loggedIn('mswmember@agile.test');
        $this->assertStringContainsString('Event attendance', $officer->get('/events/attendance')['body']);
        $sheet = $officer->get("/events/attendance/{$event['post_id']}");
        $this->assertSame(200, $sheet['status']);
        $this->assertStringContainsString('Member number or ID QR', $sheet['body']);
        $this->assertDoesNotMatchRegularExpression('/<main[\s\S]*style="/', $sheet['body']);
    }

    public function testCommitteesShowTheStandingSevenAndTheSourceCodeApart(): void
    {
        $body = (new TestServer())->get('/committees')['body'];

        foreach (['Academics and Training', 'Membership and Student Welfare', 'Events and External Relations'] as $name) {
            $this->assertStringContainsString($name, $body);
        }

        $this->assertStringContainsString('class="directory__number" aria-hidden="true">01<', $body, 'Committees are a numbered directory.');
        $this->assertStringContainsString('class="nameplate"', $body, 'The Source Code sits apart.');
        $this->assertStringNotContainsString('Year-Level Council', $body);

        $id = (int) TestServer::db()->query("SELECT committee_id FROM committees WHERE name = 'Logistics'")->fetchColumn();
        $page = (new TestServer())->get("/committees/{$id}");
        $this->assertSame(200, $page['status']);
        $this->assertStringContainsString('Committee Head', $page['body']);
        $council = (int) TestServer::db()->query("SELECT committee_id FROM committees WHERE name = 'Year-Level Council'")->fetchColumn();
        $this->assertSame(404, (new TestServer())->get("/committees/{$council}")['status']);
    }

    public function testTheLogInPhotoAndCaptionComeFromSettings(): void
    {
        $db = TestServer::db();
        $page = (new TestServer())->get('/login')['body'];
        $this->assertStringContainsString('img/campus/campus-lagoon.webp', $page, 'The PUP lagoon photo by default.');
        $this->assertStringContainsString('Learn. Collaborate. Innovate. Grow.', $page);

        $set = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        $set->execute(['login.caption_title', 'Welcome to AGILE week']);
        $set->execute(['login.photo', 'media/2026/12/' . str_repeat('b', 32) . '.jpg']);

        try {
            $page = (new TestServer())->get('/login')['body'];
            $this->assertStringContainsString('Welcome to AGILE week', $page);
            $this->assertStringContainsString('src="/media/' . str_repeat('b', 32) . '"', $page);
            $this->assertStringNotContainsString('campus-lagoon', $page);
        } finally {
            $db->exec("DELETE FROM settings WHERE setting_key IN ('login.caption_title', 'login.photo')");
        }
    }

    public function testTheLogInSlidesShowTheNextEventAndTheLatestNews(): void
    {
        $db = TestServer::db();
        $event = $db->query("SELECT post_id, title, slug, cover_image FROM content_posts WHERE type = 'event' AND status = 'published' AND COALESCE(event_end, event_start) >= NOW() ORDER BY event_start, post_id LIMIT 1")->fetch();
        $news = $db->query("SELECT title, slug FROM content_posts WHERE type IN ('news', 'announcement') AND status = 'published' ORDER BY published_at DESC, post_id DESC LIMIT 1")->fetch();
        $this->assertNotFalse($event, 'The test data has an upcoming event.');
        $this->assertNotFalse($news, 'The test data has published news.');

        $page = (new TestServer())->get('/login')['body'];
        $this->assertStringContainsString('data-showcase', $page);
        $this->assertStringContainsString(e($event['title']), $page);
        $this->assertStringContainsString('href="/posts/' . $event['slug'] . '"', $page);
        $this->assertStringContainsString(e($news['title']), $page);

        // A cover whose file is gone: that slide shows the campus photo, never a broken image.
        $missing = 'media/2026/12/' . str_repeat('c', 32) . '.jpg';
        $db->prepare('UPDATE content_posts SET cover_image = ? WHERE post_id = ?')->execute([$missing, $event['post_id']]);

        try {
            $page = (new TestServer())->get('/login')['body'];
            $this->assertStringNotContainsString('/media/' . str_repeat('c', 32), $page);
            $this->assertMatchesRegularExpression('/campus-lagoon\.webp[^"]*"[^>]*>\s*<div class="split__caption">\s*<p class="showcase__kicker">Upcoming event[^<]*<\/p>\s*<p class="split__caption-title">' . preg_quote(e($event['title']), '/') . '/', $page);
        } finally {
            $db->prepare('UPDATE content_posts SET cover_image = ? WHERE post_id = ?')->execute([$event['cover_image'], $event['post_id']]);
        }
    }

    public function testApplyFromAPositionArrivesWithItChosen(): void
    {
        // Whatever Open Positions offers right now: the Apply link on its first card.
        preg_match('/href="\/apply\?position=(\d+)"/', (new TestServer())->get('/positions')['body'], $match);

        if ($match === []) {
            $this->markTestSkipped('Nothing is open for application in this run.');
        }

        $id = (int) $match[1];
        $role = (string) TestServer::db()->query("SELECT role_type FROM positions WHERE position_id = {$id}")->fetchColumn();

        $body = (new TestServer())->get("/apply?position={$id}")['body'];
        $this->assertMatchesRegularExpression('/<option value="' . $role . '"[^>]*selected/', $body);
        $this->assertMatchesRegularExpression('/<option value="' . $id . '"[^>]*selected/', $body);
    }
}
