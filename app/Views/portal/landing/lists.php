<?php
/**
 * What is open now: positions and the next events, side by side (css/site.css).
 *
 * @var \App\Core\View $this
 * @var list<array<string, mixed>> $vacancies at most 3
 * @var list<array<string, mixed>> $events at most 3
 */
?>
<section class="home-block" aria-labelledby="home-lists" data-reveal>
    <h2 class="home-block__title" id="home-lists">Open now</h2>
    <div class="home-columns">
        <div>
            <div class="home-columns__head">
                <h3>Open positions</h3>
                <a href="<?= e(route('positions')) ?>">All positions <?= icon('arrow-right') ?></a>
            </div>
            <?php if ($vacancies === []) : ?>
                <p class="home-columns__empty">No open positions this semester. Watch the Announcements page for the next recruitment. You can still apply for general membership.</p>
            <?php else : ?>
                <ul class="home-list">
                    <?php foreach ($vacancies as $vacancy) : ?>
                        <?php $left = max(0, (int) $vacancy['slots'] - (int) $vacancy['slots_filled']); ?>
                        <li>
                            <a href="<?= e(route('positions.show', ['id' => $vacancy['vacancy_id']])) ?>"><?= e($vacancy['title']) ?></a>
                            <span><?= e(implode(' · ', array_filter([(string) ($vacancy['committee_name'] ?? ''), $left . ($left === 1 ? ' slot left' : ' slots left'), 'apply by ' . date_ph($vacancy['closes_at'])], static fn (string $part): bool => $part !== ''))) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <div>
            <div class="home-columns__head">
                <h3>Upcoming events</h3>
                <a href="<?= e(route('events')) ?>">All events <?= icon('arrow-right') ?></a>
            </div>
            <?php if ($events === []) : ?>
                <p class="home-columns__empty">No upcoming events yet. Dates will appear here once a committee posts them.</p>
            <?php else : ?>
                <ul class="home-list home-list--dated">
                    <?php foreach ($events as $event) : ?>
                        <?php $start = (int) strtotime((string) $event['event_start']); ?>
                        <?php $venue = trim((string) $event['venue_or_link']); ?>
                        <li>
                            <span class="home-list__day" aria-hidden="true"><b><?= e(date('j', $start)) ?></b><small><?= e(date('M', $start)) ?></small></span>
                            <span class="home-list__text">
                                <a href="<?= e(route('posts.show', ['slug' => $event['slug']])) ?>"><?= e($event['title']) ?></a>
                                <span><span class="sr-only"><?= e(date_ph((string) $event['event_start'])) ?>, </span><?= e(date('D', $start) . ', ' . time_ph((string) $event['event_start'])) ?><?= $venue === '' ? '' : ' · ' . e(preg_match('#^https?://#i', $venue) === 1 ? 'Online' : $venue) ?></span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</section>
