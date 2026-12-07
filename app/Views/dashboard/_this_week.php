<?php
/**
 * Coming up (dashboard v3, Dec 7, 2026): the interviews scheduled this week and the next published events, in date
 * order, so one list answers "what is coming up?". Interviews open the application; events open their public page.
 *
 * @var list<array<string, mixed>> $interviews Monday to Sunday of this week
 * @var list<array<string, mixed>> $events upcoming published events
 */
$items = [];

foreach ($interviews as $interview) {
    $items[] = [
        'at' => (string) $interview['scheduled_at'],
        'title' => 'Interview: ' . $interview['applicant_name'],
        'meta' => time_ph((string) $interview['scheduled_at']),
        'url' => route('applications.show', ['id' => (int) $interview['application_id']]) . '?tab=interviews',
    ];
}

foreach ($events as $event) {
    $items[] = [
        'at' => (string) $event['event_start'],
        'title' => (string) $event['title'],
        'meta' => time_ph((string) $event['event_start']) . ' · Event',
        'url' => route('posts.show', ['slug' => $event['slug']]),
    ];
}

usort($items, static fn (array $a, array $b): int => strcmp($a['at'], $b['at']));
$items = array_slice($items, 0, 6);
?>
<section class="card dashboard-section week" aria-labelledby="dashboard-week">
    <div class="card__header">
        <h2 class="card__title" id="dashboard-week">Coming up</h2>
        <a class="card__link" href="<?= e(route('events')) ?>">All events <?= icon('arrow-right') ?></a>
    </div>
    <div class="card__body">
        <?php if ($items === []) : ?>
            <p class="text-muted">No interviews this week and no upcoming events.</p>
        <?php else : ?>
            <ul class="week__list">
                <?php foreach ($items as $item) : ?>
                    <?php $at = (int) strtotime($item['at']); ?>
                    <li class="week__item">
                        <time class="week__when" datetime="<?= e(date('c', $at)) ?>"><?= e(date('D, M j', $at)) ?></time>
                        <span class="week__what">
                            <a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a>
                            <span class="week__meta"><?= e($item['meta']) ?></span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
