<?php
/**
 * Applications received (bars) and approved (line), with the last full month against the one before it. The month in
 * progress is set against the same days of last month elsewhere, so this never compares part of a month with a whole.
 *
 * @var array{title: string, unit: string, labels: list<string>, values: list<int>, approved?: list<int>} $lead
 */
$n = count($lead['values']);
$current = (int) ($lead['values'][$n - 2] ?? 0);
$previous = (int) ($lead['values'][$n - 3] ?? 0);
$change = $current - $previous;
$currentLabel = (string) ($lead['labels'][$n - 2] ?? '');
$previousLabel = (string) ($lead['labels'][$n - 3] ?? '');
?>
<p class="chart-card__figure">
    <?= e($current) ?>
    <?php if ($change !== 0) : ?>
        <span class="chip <?= $change > 0 ? 'chip--up' : 'chip--down' ?>"><?= icon($change > 0 ? 'arrow-up' : 'arrow-down') ?><?= e(abs($change)) ?><span class="sr-only"> <?= $change > 0 ? 'more' : 'fewer' ?></span></span>
    <?php else : ?>
        <span class="chip chip--flat">No change</span>
    <?php endif; ?>
</p>
<p class="chart-card__note">Received in <?= e($currentLabel) ?>, the last full month, compared with <?= e($previous) ?> in <?= e($previousLabel) ?></p>
<div class="dashboard-chart">
    <canvas data-chart="<?= e(json_encode($lead, JSON_THROW_ON_ERROR)) ?>" data-chart-type="combo" role="img" aria-label="Applications received and approved per month. The numbers are in the table below."></canvas>
</div>
<p class="chart-legend"><span class="chart-legend__key chart-legend__key--bar"></span>Received <span class="chart-legend__key chart-legend__key--line"></span>Approved</p>
