<?php

declare(strict_types=1);

use App\Services\FileStorageService;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestServer;

/** An officer's photo on the public About page (Dec 10, 2026): off until they turn it on, and only while listed. */
final class OfficerPhotoTest extends TestCase
{
    private const OFFICER = 'head@agile.test';
    private const JSON = ['Accept: application/json', 'X-Requested-With: XMLHttpRequest'];

    protected function setUp(): void
    {
        TestServer::db()->exec('DELETE FROM rate_limits');
    }

    protected function tearDown(): void
    {
        $db = TestServer::db();
        $path = $db->query("SELECT photo_path FROM users WHERE email = '" . self::OFFICER . "'")->fetchColumn();

        if (is_string($path) && $path !== '') {
            (new FileStorageService())->delete($path);
        }

        $db->exec("UPDATE users SET photo_path = NULL, photo_public = 0 WHERE email = '" . self::OFFICER . "'");
    }

    public function testThePhotoStaysPrivateUntilTheOfficerTurnsItOn(): void
    {
        $officer = TestServer::loggedIn(self::OFFICER);
        $id = $this->userId(self::OFFICER);
        $lastAudit = (int) TestServer::db()->query('SELECT COALESCE(MAX(log_id), 0) FROM audit_logs')->fetchColumn();

        $account = $officer->get('/account')['body'];
        $this->assertStringContainsString('data-about-photo', $account, 'A listed officer gets the choice.');
        $this->assertStringContainsString('js/about-photo.js', $account);
        $this->assertMatchesRegularExpression('/role="switch"[^>]*disabled/', $account, 'With no photo yet, there is nothing to show.');

        $upload = $officer->upload('/account/photo', [], 'photo', 'me.png', $this->png(), 'image/png');
        $this->assertSame(302, $upload['status']);

        $guest = new TestServer();
        $this->assertSame(404, $guest->get("/officers/{$id}/photo")['status'], 'Uploaded, but not shown until turned on.');
        $this->assertStringNotContainsString("/officers/{$id}/photo", $guest->get('/about')['body']);

        // The switch's script: JSON back, no page load.
        $on = $officer->post('/account/photo/public', ['photo_public' => '1'], true, self::JSON);
        $this->assertSame(200, $on['status']);
        $this->assertTrue(json_decode($on['body'], true)['public']);

        $photo = $guest->get("/officers/{$id}/photo");
        $this->assertSame(200, $photo['status']);
        $this->assertStringStartsWith("\xFF\xD8", $photo['body'], 'The profile photo, stored as JPEG.');
        $this->assertMatchesRegularExpression('#<img class="officer__initials officer__photo" src="/officers/' . $id . '/photo\?v=[a-f0-9]{8}" alt=""#', $guest->get('/about')['body']);

        // Without the script: the form posts the hidden "0" and comes back to the section.
        $off = $officer->post('/account/photo/public', ['photo_public' => '0']);
        $this->assertSame(302, $off['status']);
        $this->assertStringEndsWith('/account#about-photo', $off['location']);
        $this->assertSame(404, $guest->get("/officers/{$id}/photo")['status'], 'Turned off, the page goes back to the initials.');

        $this->assertSame(2, (int) TestServer::db()->query(
            "SELECT COUNT(*) FROM audit_logs WHERE action = 'profile.photo_visibility' AND entity_id = {$id} AND log_id > {$lastAudit}"
        )->fetchColumn(), 'Each choice is in the audit log.');
    }

    public function testOnlyListedOfficersCanShowAPhoto(): void
    {
        $member = TestServer::loggedIn('member@agile.test');
        $id = $this->userId('member@agile.test');

        $this->assertStringNotContainsString('data-about-photo', $member->get('/account')['body']);

        $refused = $member->post('/account/photo/public', ['photo_public' => '1'], true, self::JSON);
        $this->assertSame(422, $refused['status']);
        $this->assertSame(0, (int) TestServer::db()->query("SELECT photo_public FROM users WHERE user_id = {$id}")->fetchColumn());
        $this->assertSame(404, (new TestServer())->get("/officers/{$id}/photo")['status']);
        $this->assertSame(404, (new TestServer())->get('/officers/abc/photo')['status']);
    }

    private function userId(string $email): int
    {
        $statement = TestServer::db()->prepare('SELECT user_id FROM users WHERE email = ?');
        $statement->execute([$email]);

        return (int) $statement->fetchColumn();
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(300, 300);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 132, 28, 36));
        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
