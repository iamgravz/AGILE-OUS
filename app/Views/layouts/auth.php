<?php
/**
 * A small centered card on a plain page. Only the style guide's auth sample uses it now; the login, password and
 * registration pages use the public layout with Iskobot (auth/_robot_page.php).
 *
 * @var \App\Core\View $this
 */
?>
<!doctype html>
<html lang="en">
<head>
    <?= $this->partial('partials/head') ?>
</head>
<body>
    <a class="skip-link" href="#main">Skip to main content</a>

    <div class="auth-page">
        <div class="auth-page__grid">
        <main id="main" class="auth-card" tabindex="-1">
            <div class="auth-card__brand">
                <a class="brand" href="/">
                    <img class="brand__logo" src="<?= e(asset('img/logo-hero.webp')) ?>" alt="" width="72" height="72">
                    <span class="brand__name">AGILE-OUS</span>
                </a>
            </div>
            <?= $this->partial('partials/flash') ?>
            <div class="card">
                <div class="card__body">
                    <?= $this->section('content') ?>
                </div>
            </div>
        </main>
        </div>
        <p class="auth-page__links">
            <a href="/">Back to home</a>
            <a href="/privacy">Privacy Notice</a>
        </p>
    </div>

    <?= $this->partial('partials/overlays') ?>
</body>
</html>
