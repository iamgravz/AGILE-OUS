<?php
/**
 * News, events, publications or announcements, each laid out for what it is (css/site.css):
 * news is a newsroom (a top story, a list of stories, notices on the side); events are a timeline by month, with the
 * next one named in the masthead; publications open with The Source Code's dark nameplate, then the same newsroom.
 *
 * @var \App\Core\View $this
 * @var string $type
 * @var array{title: string, route: string, eyebrow: string, heading: string, intro: string} $list
 * @var string $search
 * @var string|null $when events only: upcoming or past
 * @var array{data: list<array<string, mixed>>, page: int, lastPage: int, total: int} $result
 * @var list<array<string, mixed>> $notices news only: the latest announcements
 */
$notices ??= [];
$listUrl = route($list['route']);
$query = array_filter(['when' => $when === 'past' ? 'past' : null, 'q' => $search !== '' ? $search : null]);
$tabUrl = static function (string $tab) use ($listUrl, $search): string {
    $params = array_filter(['when' => $tab === 'past' ? 'past' : null, 'q' => $search !== '' ? $search : null]);

    return $listUrl . ($params === [] ? '' : '?' . http_build_query($params));
};
$posts = $result['data'];
$firstPage = $result['page'] === 1 && $search === '';
// The first item gets the big place: the lead story, the next event, or the latest issue.
$lead = $firstPage && $posts !== [] && $type !== 'event' ? array_shift($posts) : null;
$nextEvent = $type === 'event' && $firstPage && $when === 'upcoming' ? ($posts[0] ?? null) : null;
$venue = static fn (array $post): string => preg_match('#^https?://#i', (string) $post['venue_or_link']) === 1 ? 'Online' : (string) $post['venue_or_link'];
// A link or a place written as "Online (...)" is online; anything else is a place to go to.
$isOnline = static fn (array $post): bool => preg_match('#^(https?://|online\b)#i', trim((string) $post['venue_or_link'])) === 1;

?>
<?php $this->start('title') ?><?= e($list['title']) ?><?php $this->end() ?>
<?php $this->start('description') ?><?= e($list['title'] . ' from AGILE. ' . $list['intro']) ?><?php $this->end() ?>
<?php $this->start('hero') ?>
<?php if ($type === 'publication') : ?>
    <section class="press">
        <div class="container press__inner">
            <p class="nameplate__kicker">Official student publication of AGILE-OUS</p>
            <p class="press__title" aria-hidden="true">The Source Code<span>;</span></p>
            <h1 class="sr-only">The Source Code: publications</h1>
            <p class="press__lead">News, features, opinion and comics by the publication staff. <?= e(date('F Y')) ?>.</p>
        </div>
    </section>
<?php elseif ($type === 'event') : ?>
    <?php $nextStart = $nextEvent === null ? 0 : (int) strtotime((string) $nextEvent['event_start']); ?>
    <?= $this->partial('portal/_masthead', [
        'kicker' => 'Events',
        'title' => $list['heading'],
        'lead' => $list['intro'],
        'note' => $nextEvent === null ? '' : 'Next: ' . $nextEvent['title'] . ', ' . date('l, F j', $nextStart) . ' at ' . time_ph((string) $nextEvent['event_start']) . '.',
        'action' => $nextEvent === null ? null : ['See details', route('posts.show', ['slug' => $nextEvent['slug']])],
    ]) ?>
<?php else : ?>
    <?= $this->partial('portal/_masthead', [
        'kicker' => ucfirst($list['eyebrow']),
        'title' => $list['heading'],
        'lead' => $list['intro'],
        'note' => $type === 'news' ? 'Looking for The Source Code, the student publication of AGILE?' : '',
        'action' => $type === 'news' ? ['Read the publications', '/publications'] : null,
    ]) ?>
<?php endif; ?>
<?php $this->end() ?>

<?php
$searchForm = static function () use ($listUrl, $search, $when): void { ?>
    <form class="finder" method="get" action="<?= e($listUrl) ?>" role="search" data-no-guard>
        <?php if ($when === 'past') : ?><input type="hidden" name="when" value="past"><?php endif; ?>
        <label class="sr-only" for="q">Search by title</label>
        <input class="input finder__input" id="q" name="q" type="search" value="<?= e($search) ?>" placeholder="Search by title">
        <button type="submit" class="btn btn--secondary">Search</button>
    </form>
<?php };
$emptyState = static function () use ($search, $type, $when, $listUrl, $tabUrl): void { ?>
    <div class="directory__empty">
        <p><?= $search !== '' ? 'No titles match your search. Try other words.' : ($type === 'event' && $when === 'upcoming' ? 'No upcoming events yet. See what AGILE did before.' : 'New posts appear here once they are published.') ?></p>
        <?php if ($search !== '') : ?>
            <a class="btn btn--secondary btn--sm" href="<?= e($listUrl . ($when === 'past' ? '?when=past' : '')) ?>">Clear the search</a>
        <?php elseif ($type === 'event' && $when === 'upcoming') : ?>
            <a class="btn btn--secondary btn--sm" href="<?= e($tabUrl('past')) ?>">See past events</a>
        <?php else : ?>
            <a class="btn btn--secondary btn--sm" href="<?= e(route('home')) ?>">Back to Home</a>
        <?php endif; ?>
    </div>
<?php };
?>
<?php if ($type === 'event') : ?>
    <div class="toolbar">
        <nav class="date-tabs" aria-label="Event dates">
            <a class="date-tabs__item" href="<?= e($tabUrl('upcoming')) ?>"<?= $when === 'upcoming' ? ' aria-current="page"' : '' ?>>Upcoming</a>
            <a class="date-tabs__item" href="<?= e($tabUrl('past')) ?>"<?= $when === 'past' ? ' aria-current="page"' : '' ?>>Past</a>
        </nav>
        <?php $searchForm(); ?>
    </div>
    <?php if ($result['data'] === []) : ?>
        <?php $emptyState(); ?>
    <?php else : ?>
        <div class="agenda<?= $when === 'past' ? ' agenda--past' : '' ?>">
            <?php $month = ''; ?>
            <?php foreach ($posts as $post) : ?>
                <?php $start = (int) strtotime((string) $post['event_start']); ?>
                <?php if (date('F Y', $start) !== $month) : ?>
                    <?php if ($month !== '') : ?></ol><?php endif; ?>
                    <?php $month = date('F Y', $start); ?>
                    <h2 class="agenda__month"><?= e($month) ?></h2>
                    <ol class="agenda__list">
                <?php endif; ?>
                <li class="agenda__row">
                    <span class="agenda__day" aria-hidden="true"><b><?= e(date('j', $start)) ?></b><small><?= e(date('D', $start)) ?></small></span>
                    <div class="agenda__body">
                        <h3 class="agenda__title"><a href="<?= e(route('posts.show', ['slug' => $post['slug']])) ?>"><?= e($post['title']) ?></a></h3>
                        <p class="agenda__meta"><span class="sr-only"><?= e(date('F j', $start)) ?>, </span><?= e(time_ph((string) $post['event_start'])) ?><?= $venue($post) !== '' ? ' · ' . e($venue($post)) : '' ?></p>
                    </div>
                    <?php if ($venue($post) !== '') : ?>
                        <span class="agenda__mode<?= $isOnline($post) ? ' agenda__mode--online' : '' ?>"><?= $isOnline($post) ? 'Online' : 'Onsite' ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
            <?php if ($month !== '') : ?></ol><?php endif; ?>
        </div>
    <?php endif; ?>
<?php else : ?>
    <div class="newsroom">
        <div class="newsroom__main">
            <?php if ($result['data'] === []) : ?>
                <?php $emptyState(); ?>
            <?php endif; ?>
            <?php if ($lead !== null) : ?>
                <article class="lead-story">
                    <?php if ($lead['cover_image'] !== null) : ?>
                        <img class="lead-story__photo" src="<?= e(media_url($lead['cover_image'])) ?>" alt="" width="960" height="540" loading="lazy">
                    <?php endif; ?>
                    <p class="lead-story__kicker"><?= $type === 'publication' ? 'Latest' : 'Top story' ?> · <?= e(date_ph((string) $lead['published_at'])) ?></p>
                    <h2 class="lead-story__title"><a href="<?= e(route('posts.show', ['slug' => $lead['slug']])) ?>"><?= e($lead['title']) ?></a></h2>
                    <p class="lead-story__excerpt"><?= e($lead['excerpt']) ?></p>
                </article>
            <?php endif; ?>
            <?php if ($posts !== []) : ?>
                <h2 class="directory__heading"><?= $type === 'publication' ? 'Past issues and stories' : ($lead !== null ? 'More stories' : 'Stories') ?></h2>
                <ol class="story-list">
                    <?php foreach ($posts as $post) : ?>
                        <li class="story">
                            <div class="story__body">
                                <p class="story__date"><?= e(date_ph((string) $post['published_at'])) ?></p>
                                <h3 class="story__title"><a href="<?= e(route('posts.show', ['slug' => $post['slug']])) ?>"><?= e($post['title']) ?></a></h3>
                                <p class="story__excerpt"><?= e($post['excerpt']) ?></p>
                            </div>
                            <?php if ($post['cover_image'] !== null) : ?>
                                <img class="story__photo" src="<?= e(media_url($post['cover_image'])) ?>" alt="" width="240" height="160" loading="lazy">
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
        <aside class="newsroom__side" aria-label="Search and notices">
            <?php $searchForm(); ?>
            <?php if ($notices !== []) : ?>
                <section class="notice-board" aria-labelledby="notices">
                    <h2 class="notice-board__title" id="notices">Notices</h2>
                    <ul class="notice-board__list">
                        <?php foreach ($notices as $notice) : ?>
                            <li>
                                <a href="<?= e(route('posts.show', ['slug' => $notice['slug']])) ?>"><?= e($notice['title']) ?></a>
                                <span><?= e(date_ph((string) $notice['published_at'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        </aside>
    </div>
<?php endif; ?>

<?php if ($result['lastPage'] > 1) : ?>
    <div class="portal-pagination">
        <?= $this->partial('partials/pagination', ['page' => $result['page'], 'lastPage' => $result['lastPage'], 'url' => $listUrl, 'query' => $query]) ?>
    </div>
<?php endif; ?>
