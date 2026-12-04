<?php
/**
 * A labelled bar per row: the name and its count on one line, a bar under it. Rows with a url open the matching list.
 * 'total' scales each bar against the sum (shares of one whole, such as statuses); 'max' against the largest row
 * (rankings, such as committees). The bars are SVG, because the Content Security Policy blocks style attributes.
 * Every number is in the text, so the bars are hidden from screen readers.
 *
 * @var list<array{label: string, count: int, tone?: string, url?: string}> $rows tone: one of the .breakdown--* colours
 * @var string $label what the list shows, for its accessible name
 * @var string $scale 'total' or 'max'
 * @var bool $rank optional: largest first
 */
$scale ??= 'total';
$rank ??= false;

if ($rank) {
    usort($rows, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);
}

$counts = array_column($rows, 'count');
$base = $scale === 'max' ? max([0, ...$counts]) : array_sum($counts);
$total = array_sum($counts);
?>
<ul class="bar-list<?= count($rows) > 6 ? ' bar-list--scroll' : '' ?>" aria-label="<?= e($label) ?>"<?= count($rows) > 6 ? ' tabindex="0"' : '' ?>>
    <?php foreach ($rows as $row) : ?>
        <?php $width = $base > 0 ? round($row['count'] / $base * 100, 2) : 0; ?>
        <li class="bar-list__row">
            <span class="bar-list__head">
                <?php if (isset($row['url'])) : ?>
                    <a class="bar-list__label" href="<?= e($row['url']) ?>"><?= e($row['label']) ?></a>
                <?php else : ?>
                    <span class="bar-list__label"><?= e($row['label']) ?></span>
                <?php endif; ?>
                <span class="bar-list__count"><?= e($row['count']) ?><?php if ($scale === 'total' && $total > 0) : ?> <span class="bar-list__share"><?= e(round($row['count'] / $total * 100)) ?>%</span><?php endif; ?></span>
            </span>
            <svg class="bar-list__track" viewBox="0 0 100 1" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                <?php if ($width > 0) : ?><rect class="breakdown--<?= e($row['tone'] ?? 'primary') ?>" x="0" y="0" width="<?= e(max($width, 1.5)) ?>" height="1"></rect><?php endif; ?>
            </svg>
        </li>
    <?php endforeach; ?>
</ul>
