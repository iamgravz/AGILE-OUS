<?php
/**
 * A row of views over one list, each a link with its count: the member lifecycle, the recruitment pipeline.
 * Each link only changes the list's filter; the list itself is still checked by its service.
 *
 * @var string $label What the row is, for screen readers ("Member lifecycle").
 * @var string $variant 'stages' (tabs) or 'pipeline' (steps in order, then the decided ones).
 * @var list<array{label: string, url: string, count: int, current: bool, group?: string}> $tabs
 */
$variant ??= 'stages';
$groups = [];

foreach ($tabs as $tab) {
    $groups[$tab['group'] ?? ''][] = $tab;
}
?>
<nav class="view-tabs view-tabs--<?= e($variant) ?>" aria-label="<?= e($label) ?>">
    <?php foreach ($groups as $group => $items) : ?>
        <div class="view-tabs__group">
            <?php if ($group !== '') : ?>
                <p class="view-tabs__heading"><?= e($group) ?></p>
            <?php endif; ?>
            <ul class="view-tabs__list">
                <?php foreach ($items as $tab) : ?>
                    <li class="view-tabs__item">
                        <a class="view-tabs__link" href="<?= e($tab['url']) ?>"<?= $tab['current'] ? ' aria-current="page"' : '' ?>>
                            <span class="view-tabs__label"><?= e($tab['label']) ?></span>
                            <span class="view-tabs__count"><?= e(number_format($tab['count'])) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>
</nav>
