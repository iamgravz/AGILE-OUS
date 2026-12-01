<?php
/**
 * A breakdown in the manner of Stripe's: one bar split by share, then a row per part with its count and share.
 * The bar is SVG, because the Content Security Policy blocks style attributes and SVG widths are plain attributes.
 * The rows carry every number, so the bar is decoration for screen readers.
 *
 * @var list<array{label: string, count: int, tone: string, url?: string}> $parts tone: one of the .breakdown--* colours
 * @var string $label what is being broken down, for the bar's accessible name
 */
$total = array_sum(array_column($parts, 'count'));
$x = 0.0;
?>
<?php if ($total > 0) : ?>
    <svg class="breakdown__bar" viewBox="0 0 100 4" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <?php foreach ($parts as $part) : ?>
            <?php if ($part['count'] > 0) : ?>
                <?php $width = $part['count'] / $total * 100; ?>
                <rect class="breakdown--<?= e($part['tone']) ?>" x="<?= e(round($x, 3)) ?>" y="0" width="<?= e(round($width, 3)) ?>" height="4"></rect>
                <?php $x += $width; ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </svg>
<?php endif; ?>
<ul class="breakdown__rows" aria-label="<?= e($label) ?>">
    <?php foreach ($parts as $part) : ?>
        <li class="breakdown__row">
            <span class="breakdown__swatch breakdown--<?= e($part['tone']) ?>" aria-hidden="true"></span>
            <span class="breakdown__label"><?php if (isset($part['url'])) : ?><a href="<?= e($part['url']) ?>"><?= e($part['label']) ?></a><?php else : ?><?= e($part['label']) ?><?php endif; ?></span>
            <span class="breakdown__count"><?= e($part['count']) ?></span>
            <span class="breakdown__share"><?= $total > 0 ? e(round($part['count'] / $total * 100)) . '%' : '–' ?></span>
        </li>
    <?php endforeach; ?>
</ul>
