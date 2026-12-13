<?php

declare(strict_types=1);

use App\Services\LoginCodeService;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestServer;

/** Trusted browsers on My account (Dec 13, 2026): the list, Remove, Remove all, and the email when one is added. */
final class TrustedBrowsersTest extends TestCase
{
    private const STAFF = 'execomm@agile.test';
    private const OTHER = 'president@agile.test';

    protected function setUp(): void
    {
        $db = TestServer::db();
        $db->exec('DELETE FROM rate_limits');
        $db->exec("DELETE d FROM trusted_devices d JOIN users u ON u.user_id = d.user_id WHERE u.email IN ('" . self::STAFF . "', '" . self::OTHER . "')");
    }

    public function testBrowsersAreDescribedFromTheirUserAgent(): void
    {
        $this->assertSame('Chrome on Windows', LoginCodeService::describeBrowser('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'));
        $this->assertSame('Edge on Windows', LoginCodeService::describeBrowser('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0'));
        $this->assertSame('Safari on iPhone or iPad', LoginCodeService::describeBrowser('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1'));
        $this->assertSame('Firefox on Android', LoginCodeService::describeBrowser('Mozilla/5.0 (Android 14; Mobile; rv:132.0) Gecko/132.0 Firefox/132.0'));
        $this->assertSame('A browser', LoginCodeService::describeBrowser(''));
    }

    public function testTrustingABrowserEmailsTheOwnerAndListsItOnMyAccount(): void
    {
        $browser = $this->trustedSignIn(self::STAFF);

        $db = TestServer::db();
        $notice = $db->query("SELECT n.title, n.payload_json, t.body_html FROM notifications n JOIN email_templates t ON t.template_id = n.template_id JOIN users u ON u.user_id = n.user_id
            WHERE t.code = 'NEW_BROWSER_TRUSTED' AND u.email = '" . self::STAFF . "' AND n.channel = 'email' ORDER BY n.notification_id DESC LIMIT 1")->fetch();
        $this->assertNotFalse($notice, 'The owner is emailed when a browser is trusted.');
        $this->assertStringContainsString('new browser', (string) $notice['title']);
        $this->assertStringContainsString('"browser"', (string) $notice['payload_json']);
        $this->assertStringContainsString('remove the browser', (string) $notice['body_html']);

        $page = $browser->get('/account')['body'];
        $this->assertStringContainsString('id="trusted-browsers"', $page);
        $this->assertStringContainsString('This browser', $page);
        $this->assertStringContainsString('Remove all trusted browsers', $page);
    }

    public function testRemovingABrowserMakesItAskForTheCodeAgainAndOnlyTheOwnerCanRemoveIt(): void
    {
        $browser = $this->trustedSignIn(self::STAFF);
        $token = (string) $browser->cookie(LoginCodeService::DEVICE_COOKIE);
        $db = TestServer::db();
        $deviceId = (int) $db->query("SELECT d.device_id FROM trusted_devices d JOIN users u ON u.user_id = d.user_id WHERE u.email = '" . self::STAFF . "' ORDER BY d.device_id DESC LIMIT 1")->fetchColumn();

        // Another account cannot remove it: the id is checked against the person signed in.
        $other = TestServer::loggedIn(self::OTHER);
        $other->post('/account/browsers/' . $deviceId . '/remove');
        $this->assertSame(1, (int) $db->query("SELECT COUNT(*) FROM trusted_devices WHERE device_id = {$deviceId}")->fetchColumn());

        $done = $browser->post('/account/browsers/' . $deviceId . '/remove');
        $this->assertStringEndsWith('/account#trusted-browsers', $done['location']);
        $this->assertSame(0, (int) $db->query("SELECT COUNT(*) FROM trusted_devices WHERE device_id = {$deviceId}")->fetchColumn());

        $next = new TestServer();
        $next->setCookie(LoginCodeService::DEVICE_COOKIE, $token);
        $next->get('/login');
        $this->assertStringEndsWith('/login/code', $next->post('/login', ['email' => self::STAFF, 'password' => 'Password123!'])['location']);
    }

    public function testRemoveAllForgetsEveryBrowserOfThatPersonOnly(): void
    {
        $first = $this->trustedSignIn(self::STAFF);
        $this->trustedSignIn(self::STAFF);
        $this->trustedSignIn(self::OTHER);
        $db = TestServer::db();
        $count = static fn (string $email): int => (int) $db->query("SELECT COUNT(*) FROM trusted_devices d JOIN users u ON u.user_id = d.user_id WHERE u.email = '{$email}'")->fetchColumn();
        $this->assertSame(2, $count(self::STAFF));

        $first->post('/account/browsers/remove-all');

        $this->assertSame(0, $count(self::STAFF));
        $this->assertSame(1, $count(self::OTHER), 'Someone else\'s browsers stay.');
        $this->assertStringContainsString('No browser is trusted', $first->get('/account')['body']);
    }

    public function testAGeneralMemberSeesNoTrustedBrowsersCard(): void
    {
        $this->assertStringNotContainsString('id="trusted-browsers"', TestServer::loggedIn('member@agile.test')->get('/account')['body']);
    }

    private function trustedSignIn(string $email): TestServer
    {
        $browser = new TestServer();
        $browser->get('/login');
        $browser->post('/login', ['email' => $email, 'password' => 'Password123!']);
        $browser->get('/login/code');
        $done = $browser->post('/login/code', ['code' => TestServer::lastLoginCode($email), 'trust_device' => '1']);
        $this->assertStringNotContainsString('/login', $done['location'] ?? '/login', "Could not sign in as {$email}.");
        // Signing in changes the form token, so the next page supplies the new one.
        $browser->follow($done);

        return $browser;
    }
}
