<?php
/**
 * Why join AGILE: benefits and IT skills from Settings, and the latest events that already took place (css/landing.css).
 *
 * @var \App\Core\View $this
 * @var list<array{title: string, text: string}> $benefits
 * @var list<string> $skills
 * @var list<array<string, mixed>> $pastEvents at most 3, newest first
 * @var bool $canApply
 */
?>
<section class="landing-section" aria-labelledby="home-benefits" data-reveal>
    <?= $this->partial('portal/landing/_head', [
        'id' => 'home-benefits',
        'eyebrow' => 'Membership',
        'title' => 'Why join AGILE',
        'intro' => 'What you get as a member, besides a line on your résumé.',
        'links' => $canApply ? [['Apply for membership', route('apply')]] : [],
    ]) ?>
    <ol class="landing-tiles benefits">
        <?php foreach ($benefits as $benefit) : ?>
            <li class="landing-tile" data-spotlight>
                <h3><?= e($benefit['title']) ?></h3>
                <?php if ($benefit['text'] !== '') : ?><p><?= e($benefit['text']) ?></p><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
    <div class="benefits__more">
        <?php if ($skills !== []) : ?>
            <div>
                <h3 class="benefits__label" id="home-skills">IT skills you can build</h3>
                <ul class="benefits__skills" aria-labelledby="home-skills">
                    <?php foreach ($skills as $skill) : ?><li><?= e($skill) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php if ($pastEvents !== []) : ?>
            <div>
                <div class="home-columns__head">
                    <h3 class="benefits__label">Recent seminars and events</h3>
                    <a href="<?= e(route('events') . '?when=past') ?>">All past events <?= icon('arrow-right') ?></a>
                </div>
                <ul class="benefits__events">
                    <?php foreach ($pastEvents as $event) : ?>
                        <li>
                            <?php if ((string) ($event['cover_image'] ?? '') !== '') : ?>
                                <img src="<?= e(media_url((string) $event['cover_image'])) ?>" alt="" width="96" height="54" loading="lazy">
                            <?php endif; ?>
                            <span>
                                <a href="<?= e(route('posts.show', ['slug' => $event['slug']])) ?>"><?= e($event['title']) ?></a>
                                <small>Held <?= e(date_ph((string) $event['event_start'])) ?></small>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>
