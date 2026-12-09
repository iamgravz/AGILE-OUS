<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;
use Tests\Support\TestServer;

/**
 * Signed-in pages change without a full reload (public/assets/js/navigate.js). The script is an extra on top of
 * ordinary page loads, so these tests check that it is served, that it stays on this site, and that it leaves saving
 * forms and downloads to the browser.
 */
final class PageNavigationTest extends TestCase
{
    private const SCRIPT = __DIR__ . '/../public/assets/js/navigate.js';

    public function testSignedInPagesLoadTheScriptAfterAppJs(): void
    {
        $body = TestServer::loggedIn('mswhead@agile.test')->get('/cms')['body'];

        $app = strpos($body, '/assets/js/app.js');
        $navigate = strpos($body, '/assets/js/navigate.js');

        $this->assertNotFalse($app, 'app.js is not on the page.');
        $this->assertNotFalse($navigate, 'navigate.js is not on the page.');
        $this->assertGreaterThan($app, $navigate, 'navigate.js must come after app.js, which it calls.');
        $this->assertStringContainsString('<main id="main"', $body, 'navigate.js swaps <main id="main">.');
    }

    public function testTheScriptOnlyHandlesPagesAndFallsBackToAFullLoad(): void
    {
        $script = (string) file_get_contents(self::SCRIPT);

        $this->assertStringContainsString("method !== 'get'", $script, 'Saving forms (POST) must stay ordinary submits.');
        $this->assertStringContainsString("querySelector('.app-shell')", $script, 'It must act only inside the signed-in layout.');
        $this->assertStringContainsString('fullLoad(', $script, 'Anything it cannot swap must load in full.');
        $this->assertStringContainsString('aria-live', $script, 'The new page title must be announced to screen readers.');
        $this->assertStringContainsString('popstate', $script, 'Back and Forward must work.');
        $this->assertDoesNotMatchRegularExpression('#https?://#', $script, 'It must not load anything from another site.');
    }
}
