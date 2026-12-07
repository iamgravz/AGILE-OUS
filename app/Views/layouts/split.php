<?php
/**
 * A full-screen split page (AGILE-OUS Modern Redesign, Dec 7, 2026): the page's own content on the left with the
 * brand above and a small footer line below, and a campus photo with a caption card on the right. No site header.
 * Used by Log in. The photo and caption are set in Administration > Settings > Log in page. The photo is
 * decorative; on a phone it moves under the form.
 *
 * @var \App\Core\View $this
 * @var array{photo: string, title: string, text: string} $side the photo and caption, from Administration > Settings
 */
$side ??= \App\Services\SettingsService::loginSide();
?>
<!doctype html>
<html lang="en">
<head>
    <?= $this->partial('partials/head') ?>
</head>
<body class="site-body split-body">
    <a class="skip-link" href="#main">Skip to main content</a>

    <div class="split">
        <div class="split__main">
            <a class="split__brand" href="/">
                <img src="<?= e(asset('img/logo-small.png')) ?>" alt="" width="36" height="36">
                AGILE-OUS
            </a>
            <main id="main" class="split__content" tabindex="-1">
                <?= $this->partial('partials/flash') ?>
                <?= $this->section('content') ?>
            </main>
            <p class="split__foot">&copy; <?= e(date('Y')) ?> AGILE-OUS · <a href="<?= e(route('privacy')) ?>">Privacy Notice</a></p>
        </div>
        <aside class="split__aside" aria-hidden="true">
            <img class="split__photo" src="<?= e($side['photo']) ?>" alt="" width="1400" height="924">
            <div class="split__caption">
                <p class="split__caption-title"><?= e($side['title']) ?></p>
                <p><?= e($side['text']) ?></p>
            </div>
        </aside>
    </div>

    <?= $this->partial('partials/overlays') ?>
</body>
</html>
