<?php
/**
 * A full-screen split page (AGILE-OUS Modern Redesign, Dec 7, 2026): the page's own content on the left with the
 * brand above and a small footer line below, and a campus photo with a caption card on the right. No site header.
 * Used by Log in. On a phone the slides move under the form.
 *
 * @var \App\Core\View $this
 * @var list<array{photo: string, kicker: string, title: string, text: string, url: ?string}> $slides the campus photo
 *      with its caption from Settings, then the next events and latest news (LoginShowcaseService). app.js turns them
 *      every few seconds; without JavaScript the first one shows.
 */
$slides ??= (new \App\Services\LoginShowcaseService())->slides();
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
        <section class="split__aside showcase" aria-roledescription="carousel" aria-label="From AGILE" data-showcase>
            <?php foreach ($slides as $index => $slide) : ?>
                <div class="showcase__slide" role="group" aria-roledescription="slide" aria-label="<?= e(($index + 1) . ' of ' . count($slides)) ?>" data-slide<?= $index === 0 ? '' : ' hidden' ?>>
                    <img class="split__photo" src="<?= e($slide['photo']) ?>" alt="" width="1400" height="924"<?= $index === 0 ? '' : ' loading="lazy"' ?>>
                    <div class="split__caption">
                        <?php if ($slide['kicker'] !== '') : ?><p class="showcase__kicker"><?= e($slide['kicker']) ?></p><?php endif; ?>
                        <p class="split__caption-title"><?= e($slide['title']) ?></p>
                        <?php if ($slide['text'] !== '') : ?><p class="showcase__text"><?= e($slide['text']) ?></p><?php endif; ?>
                        <?php if ($slide['url'] !== null) : ?><a class="showcase__link" href="<?= e($slide['url']) ?>">See details <?= icon('arrow-right') ?></a><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (count($slides) > 1) : ?>
                <div class="showcase__dots" hidden data-showcase-dots>
                    <?php foreach ($slides as $index => $slide) : ?>
                        <button type="button" class="showcase__dot" aria-label="Show slide <?= e($index + 1) ?>: <?= e($slide['title']) ?>" aria-current="<?= $index === 0 ? 'true' : 'false' ?>" data-slide-to="<?= e($index) ?>"></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <?= $this->partial('partials/overlays') ?>
</body>
</html>
