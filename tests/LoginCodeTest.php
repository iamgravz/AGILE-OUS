<?php

declare(strict_types=1);

use App\Services\LoginCodeService;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestServer;

/** The emailed sign-in code (Dec 1, 2026): every account except General Member, over real HTTP. */
final class LoginCodeTest extends TestCase
{
    private const STAFF = 'execomm@agile.test';

    protected function setUp(): void
    {
        $db = TestServer::db();
        $db->exec('DELETE FROM rate_limits');
        $db->exec("DELETE d FROM trusted_devices d JOIN users u ON u.user_id = d.user_id WHERE u.email = '" . self::STAFF . "'");
    }

    public function testTheCodeIsRequiredOnlyForStaffAndOfficerRoles(): void
    {
        $this->assertTrue(LoginCodeService::requiredFor('admin'));
        $this->assertTrue(LoginCodeService::requiredFor('msw_head'));
        $this->assertTrue(LoginCodeService::requiredFor('president'));
        $this->assertTrue(LoginCodeService::requiredFor('committee_head'));
        $this->assertFalse(LoginCodeService::requiredFor('general_member'));
    }

    public function testAMemberLogsInWithThePasswordAlone(): void
    {
        $browser = new TestServer();
        $browser->get('/login');
        $response = $browser->post('/login', ['email' => 'member@agile.test', 'password' => 'Password123!']);

        $this->assertStringEndsWith('/dashboard', $response['location']);
    }

    public function testTheRightPasswordAloneDoesNotLogStaffIn(): void
    {
        $browser = new TestServer();
        $browser->get('/login');
        $response = $browser->post('/login', ['email' => self::STAFF, 'password' => 'Password123!']);

        $this->assertStringEndsWith('/login/code', $response['location']);
        $page = $browser->get('/login/code');
        $this->assertSame(200, $page['status']);
        $this->assertStringContainsString('e******@agile.test', $page['body'], 'The address is shown masked.');
        $this->assertStringNotContainsString(self::STAFF, $page['body']);
        $this->assertMatchesRegularExpression('/id="code"[^>]*inputmode="numeric"/s', $page['body'], 'Phones show the number pad for the code.');
        $this->assertStringContainsString('/login', $browser->get('/dashboard')['location'], 'Nobody is logged in yet.');

        $code = TestServer::lastLoginCode(self::STAFF);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $stored = TestServer::db()->query("SELECT c.code_hash FROM login_codes c JOIN users u ON u.user_id = c.user_id WHERE u.email = '" . self::STAFF . "' ORDER BY c.code_id DESC LIMIT 1")->fetchColumn();
        $this->assertSame(\App\Services\EncryptionService::codeHash($code), $stored, 'Only the keyed hash is kept.');
        $this->assertNotSame(hash('sha256', $code), $stored, 'A plain SHA-256 of six digits could be reversed.');

        $done = $browser->post('/login/code', ['code' => $code]);
        $this->assertStringEndsWith('/dashboard', $done['location']);
        $this->assertSame(200, $browser->get('/dashboard')['status']);
        $this->assertNull($browser->cookie(LoginCodeService::DEVICE_COOKIE), 'Not trusted unless asked.');

        // The code works once.
        $again = new TestServer();
        $again->get('/login');
        $again->post('/login', ['email' => self::STAFF, 'password' => 'Password123!']);
        $again->get('/login/code');
        $this->assertStringEndsWith('/login/code', $again->post('/login/code', ['code' => $code])['location']);
    }

    public function testFiveWrongCodesEndTheSignIn(): void
    {
        $browser = new TestServer();
        $browser->get('/login');
        $browser->post('/login', ['email' => self::STAFF, 'password' => 'Password123!']);
        $browser->get('/login/code');
        $code = TestServer::lastLoginCode(self::STAFF);
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 4; $i++) {
            $this->assertStringEndsWith('/login/code', $browser->post('/login/code', ['code' => $wrong])['location']);
        }

        $this->assertStringEndsWith('/login', $browser->post('/login/code', ['code' => $wrong])['location']);
        // Even the right code no longer works: the person logs in again for a new one.
        $this->assertStringEndsWith('/login', $browser->post('/login/code', ['code' => $code])['location']);
        $this->assertStringContainsString('/login', $browser->get('/dashboard')['location']);
        $this->assertGreaterThan(0, (int) TestServer::db()->query("SELECT COUNT(*) FROM audit_logs WHERE action = 'login.code_locked'")->fetchColumn());
    }

    public function testAnExpiredCodeIsRefused(): void
    {
        $browser = new TestServer();
        $browser->get('/login');
        $browser->post('/login', ['email' => self::STAFF, 'password' => 'Password123!']);
        $browser->get('/login/code');
        $code = TestServer::lastLoginCode(self::STAFF);
        TestServer::db()->exec('UPDATE login_codes SET expires_at = NOW() - INTERVAL 1 MINUTE ORDER BY code_id DESC LIMIT 1');

        $this->assertStringEndsWith('/login', $browser->post('/login/code', ['code' => $code])['location']);
    }

    public function testANewCodeWaitsAMinute(): void
    {
        $browser = new TestServer();
        $browser->get('/login');
        $browser->post('/login', ['email' => self::STAFF, 'password' => 'Password123!']);
        $browser->get('/login/code');
        $first = TestServer::lastLoginCode(self::STAFF);

        $browser->post('/login/code/resend');
        $this->assertSame($first, TestServer::lastLoginCode(self::STAFF), 'Too soon: no new code.');
    }

    public function testATrustedBrowserSkipsTheCodeUntilThePasswordChanges(): void
    {
        $browser = new TestServer();
        $browser->get('/login');
        $browser->post('/login', ['email' => self::STAFF, 'password' => 'Password123!']);
        $browser->get('/login/code');
        $browser->post('/login/code', ['code' => TestServer::lastLoginCode(self::STAFF), 'trust_device' => '1']);
        $token = $browser->cookie(LoginCodeService::DEVICE_COOKIE);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $token);
        $this->assertStringContainsStringIgnoringCase('HttpOnly', $browser->headers['set-cookie'] ?? '');

        $next = new TestServer();
        $next->setCookie(LoginCodeService::DEVICE_COOKIE, (string) $token);
        $next->get('/login');
        $this->assertStringEndsWith('/dashboard', $next->post('/login', ['email' => self::STAFF, 'password' => 'Password123!'])['location']);

        // Another account cannot use this browser's trust.
        $other = new TestServer();
        $other->setCookie(LoginCodeService::DEVICE_COOKIE, (string) $token);
        $other->get('/login');
        $this->assertStringEndsWith('/login/code', $other->post('/login', ['email' => 'president@agile.test', 'password' => 'Password123!'])['location']);

        // A new password (here through Forgot password, set to the same text) forgets every trusted browser.
        $reset = new TestServer();
        $reset->get('/forgot-password');
        $reset->post('/forgot-password', ['email' => self::STAFF]);
        $payload = json_decode((string) TestServer::db()->query(
            "SELECT n.payload_json FROM notifications n JOIN email_templates t ON t.template_id = n.template_id
             JOIN users u ON u.user_id = n.user_id WHERE t.code = 'PASSWORD_RESET' AND u.email = '" . self::STAFF . "'
             ORDER BY n.notification_id DESC LIMIT 1"
        )->fetchColumn(), true);
        $resetToken = (string) preg_replace('/^.*token=/', '', (string) $payload['link']);
        $reset->get('/reset-password?token=' . $resetToken);
        $reset->post('/reset-password', ['token' => $resetToken, 'password' => 'Password123!', 'password_confirmation' => 'Password123!']);
        $this->assertSame(0, (int) TestServer::db()->query("SELECT COUNT(*) FROM trusted_devices d JOIN users u ON u.user_id = d.user_id WHERE u.email = '" . self::STAFF . "'")->fetchColumn());

        $later = new TestServer();
        $later->setCookie(LoginCodeService::DEVICE_COOKIE, (string) $token);
        $later->get('/login');
        $this->assertStringEndsWith('/login/code', $later->post('/login', ['email' => self::STAFF, 'password' => 'Password123!'])['location']);
    }
}
