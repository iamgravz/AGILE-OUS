<?php
/**
 * @var string $headline
 * @var string $subheadline
 * @var list<string> $taglines
 * @var string $heroImage
 * @var string $heroSrc
 * @var list<string> $heroPhotos
 * @var array<string, mixed>|null $term
 * @var bool $canApply
 */
$eyebrow = 'PUP Open University System';
?>
<section class="hero hero--landing" data-hero>
    <?php /* The campus photos from Settings behind the hero, shown in turn by landing.js. Decorative, so hidden from screen readers. */ ?>
    <div class="hero__campus" aria-hidden="true" data-hero-photos>
        <?php foreach ($heroPhotos as $index => $photo) : ?>
            <img class="hero__campus-slide<?= $index === 0 ? ' is-active' : '' ?>" src="<?= e($photo) ?>" alt=""<?= $index === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?> decoding="async">
        <?php endforeach; ?>
    </div>
    <span class="glass-glows" aria-hidden="true"></span>
    <div class="container hero__inner">
        <div class="hero__panel">
            <div class="hero-rise">
                <img class="hero__logo<?= $heroImage !== '' ? ' hero__logo--photo' : '' ?>" src="<?= e($heroSrc) ?>" alt="" width="176" height="176" fetchpriority="high">
                <p class="eyebrow hero__badge"><?= e($eyebrow) ?></p>
                <h1 class="hero__title"><?= e($headline) ?></h1>
                <?php if ($taglines !== []) : ?><p class="hero__tagline"><?= e(implode(' · ', $taglines)) ?></p><?php endif; ?>
                <p class="hero__lead"><?= e($subheadline) ?></p>
                <div class="cluster">
                    <?php if ($canApply) : ?>
                        <a class="btn btn--primary" href="<?= e(route('apply')) ?>">Apply for membership</a>
                    <?php endif; ?>
                    <a class="btn btn--on-dark" href="<?= e(route('ask_for_help')) ?>">Ask for help</a>
                </div>
            </div>
        </div>
    </div>
    <?php /* WCAG 2.2.2: the photos change by themselves, so they can be paused. landing.js shows the button only when they move. */ ?>
    <button type="button" class="hero__pause" data-hero-pause aria-pressed="false" hidden>Pause photos</button>
</section>
