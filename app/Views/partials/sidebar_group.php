<?php
/**
 * A sidebar group: a heading that folds its links (app.js remembers it) and the links. The group holding the current
 * page always opens. A System group starts folded until someone opens it.
 *
 * @var \App\Core\View $this
 * @var array{heading: string, items: list<array<string, mixed>>} $group
 * @var int $groupIndex
 * @var string|null $activeUrl
 * @var bool $foldedByDefault
 */
$groupId = 'nav-group-' . $groupIndex;
$hasCurrent = in_array($activeUrl, array_column($group['items'], 'url'), true);
?>
<h2 class="sidebar__heading">
    <button type="button" class="sidebar__group-toggle" aria-expanded="true" aria-controls="<?= e($groupId) ?>" data-nav-group="<?= e($group['heading']) ?>"<?= $hasCurrent ? ' data-nav-current' : '' ?><?= $foldedByDefault ? ' data-nav-folded-default' : '' ?>>
        <span><?= e($group['heading']) ?></span><?= icon('chevron-down') ?>
    </button>
</h2>
<ul class="sidebar__list" id="<?= e($groupId) ?>">
    <?php foreach ($group['items'] as $item) : ?>
        <li><?= $this->partial('partials/sidebar_link', ['item' => $item, 'activeUrl' => $activeUrl]) ?></li>
    <?php endforeach; ?>
</ul>
