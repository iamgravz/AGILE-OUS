<?php
/**
 * @var \App\Core\View $this
 * @var array<string, mixed> $post
 * @var array{title: string, route: string} $list
 * @var array<string, mixed>|null $author
 * @var list<array<string, mixed>> $related other posts of the same type (none for events)
 * @var array<string, mixed>|null $registration EventRegistrationService::summary(), for events
 * One post on the public layout (css/site.css): the masthead, the article, and a side panel with event details or
 * more posts of the same kind.
 */
?>
<?php $this->start('title') ?><?= e($post['title']) ?><?php $this->end() ?>
<?php $this->start('description') ?><?= e($post['excerpt']) ?><?php $this->end() ?>
<?php $this->start('head') ?>
<link rel="canonical" href="<?= e(url(route('posts.show', ['slug' => $post['slug']]))) ?>">
<meta property="og:site_name" content="<?= e(config('app.name')) ?>">
<meta property="og:type" content="article">
<meta property="og:title" content="<?= e($post['title']) ?>">
<meta property="og:description" content="<?= e($post['excerpt']) ?>">
<meta property="og:url" content="<?= e(url(route('posts.show', ['slug' => $post['slug']]))) ?>">
<meta property="og:image" content="<?= e(url($post['cover_image'] !== null ? media_url($post['cover_image']) : asset('img/logo-large.png'))) ?>">
<?php $this->end() ?>
<?php
$isEvent = $post['type'] === 'event';
$typeLabel = ['news' => 'News', 'event' => 'Event', 'publication' => 'The Source Code', 'announcement' => 'Announcement'][$post['type']] ?? ucfirst($post['type']);
$venue = (string) $post['venue_or_link'];
$byline = $isEvent
    ? ($post['event_start'] !== null ? date('l, F j, Y', (int) strtotime((string) $post['event_start'])) . ', ' . time_ph((string) $post['event_start']) . ($post['event_end'] !== null ? ' to ' . time_ph((string) $post['event_end']) : '') : '')
    : trim(($post['published_at'] !== null ? 'Published ' . date_ph((string) $post['published_at']) : '') . ($author !== null ? ' by ' . $author['first_name'] . ' ' . $author['last_name'] : ''));
?>
<?php $this->start('hero') ?>
<?= $this->partial('portal/_masthead', [
    'kicker' => $typeLabel,
    'title' => $post['title'],
    'lead' => (string) $post['excerpt'],
    'note' => $byline,
    'action' => ['Back to ' . $list['title'], route($list['route'])],
]) ?>
<?php $this->end() ?>

<div class="article-layout">
    <div class="article-layout__main">
        <?= $this->partial('cms/_article', ['post' => $post, 'bodyOnly' => true]) ?>
    </div>
    <aside class="article-layout__side" aria-label="<?= $isEvent ? 'Event details' : 'More to read' ?>">
        <?php if ($isEvent) : ?>
            <section class="side-panel" aria-labelledby="event-details">
                <h2 class="side-panel__title" id="event-details">Event details</h2>
                <dl class="side-panel__facts">
                    <?php if ($post['event_start'] !== null) : ?>
                        <div><dt>Date</dt><dd><?= e(date_ph($post['event_start'])) ?><?= $post['event_end'] !== null && date_ph($post['event_end']) !== date_ph($post['event_start']) ? ' to ' . e(date_ph($post['event_end'])) : '' ?></dd></div>
                        <div><dt>Time</dt><dd><?= e(time_ph($post['event_start'])) ?><?= $post['event_end'] !== null ? ' to ' . e(time_ph($post['event_end'])) : '' ?></dd></div>
                    <?php endif; ?>
                    <?php if ($venue !== '') : ?>
                        <div>
                            <dt>Venue or link</dt>
                            <dd><?php if (preg_match('#^https?://#i', $venue) === 1) : ?><a href="<?= e($venue) ?>" rel="noopener noreferrer"><?= e($venue) ?></a><?php else : ?><?= e($venue) ?><?php endif; ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
                <?php if ($post['event_start'] !== null) : ?>
                    <?= $this->partial('portal/_ics_link', ['post' => $post]) ?>
                <?php endif; ?>
                <?php if ($registration !== null) : ?>
                    <?= $this->partial('portal/_event_registration', ['post' => $post, 'registration' => $registration]) ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <?php if ($related !== []) : ?>
            <section class="side-panel side-panel--plain" aria-labelledby="related">
                <h2 class="side-panel__title" id="related">More <?= e(strtolower($list['title'])) ?></h2>
                <ul class="side-panel__links">
                    <?php foreach ($related as $other) : ?>
                        <li><a href="<?= e(route('posts.show', ['slug' => $other['slug']])) ?>"><?= e($other['title']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </aside>
</div>
