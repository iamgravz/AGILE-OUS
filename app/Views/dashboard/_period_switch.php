<?php
/**
 * The 3, 6 or 12 months the trend, the month table and the insights cover. Links, so all three follow.
 *
 * @var int $period
 */
?>
<nav class="segmented" aria-label="Period shown">
    <?php foreach (\App\Services\DashboardService::PERIODS as $months) : ?>
        <a class="segmented__item" href="?period=<?= e($months) ?>"<?= $months === $period ? ' aria-current="page"' : '' ?>><?= e($months) ?> months</a>
    <?php endforeach; ?>
</nav>
