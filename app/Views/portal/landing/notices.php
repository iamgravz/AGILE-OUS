<?php
/**
 * The latest announcements as a short list, newest first (css/site.css).
 *
 * @var \App\Core\View $this
 * @var list<array<string, mixed>> $notices at most 3
 */
?>
<section class="home-block" aria-labelledby="home-notices" data-reveal>
    <div class="home-block__head">
        <h2 class="home-block__title" id="home-notices">Latest announcements</h2>
        <span class="home-block__links"><a href="<?= e(route('announcements')) ?>">All announcements</a><a href="<?= e(route('news')) ?>">All news</a></span>
    </div>
    <ol class="story-list">
        <?php foreach ($notices as $post) : ?>
            <li class="story">
                <div class="story__body">
                    <p class="story__date"><?= e(($post['type'] === 'news' ? 'News' : 'Announcement') . ' · ' . date_ph((string) $post['published_at'])) ?></p>
                    <h3 class="story__title"><a href="<?= e(route('posts.show', ['slug' => $post['slug']])) ?>"><?= e($post['title']) ?></a></h3>
                    <p class="story__excerpt"><?= e($post['excerpt']) ?></p>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
