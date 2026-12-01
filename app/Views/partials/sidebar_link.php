<?php
/**
 * One sidebar link: icon, label, and a badge only when there is something waiting for this person.
 * The title becomes the icon rail's tooltip (app.js).
 *
 * @var array{label: string, url: string, icon: string, badge?: string} $item
 * @var string|null $activeUrl the link that stands for the current page (sidebar_active_url())
 */
$badge = isset($item['badge']) ? sidebar_badge($item['badge']) : 0;
?>
<a class="sidebar__link" href="<?= e($item['url']) ?>" title="<?= e($item['label']) ?>"<?= $item['url'] === $activeUrl ? ' aria-current="page"' : '' ?>>
    <?= icon($item['icon']) ?>
    <span><?= e($item['label']) ?></span>
    <?php if ($badge > 0) : ?>
        <span class="sidebar__badge"><?= e($badge) ?><span class="sr-only"> waiting</span></span>
    <?php endif; ?>
</a>
