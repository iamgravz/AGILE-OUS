<?php
/**
 * Applications per month leads: bars for received with a line for approved, a period switch (3, 6 or 12 months, as
 * links so the table and insights follow), a month-by-month table and plain-language insights from the same counts.
 * The other figures are labelled bar lists (dashboard/_bars.php).
 *
 * @var \App\Core\View $this
 * @var list<array{title: string, unit: string, labels: list<string>, values: list<int>}> $charts
 * @var array{received: array<string, int>, approved: array<string, int>, rejected: array<string, int>, previousReceived: int}|null $trend
 * @var list<array{tone: string, text: string}> $insights
 * @var int $period months shown
 */
$trend ??= null;
$insights ??= [];
$period ??= 6;
$lead = null;
foreach ($charts as $index => $chart) {
    if ($chart['title'] === 'Applications per month') {
        $lead = $chart;
        unset($charts[$index]);
    }
}
?>
<?php if ($lead !== null) : ?>
    <?php
    // The last full month against the one before it: the month in progress is set against the same days of last
    // month on the "Applications this month" card instead, so this figure never compares part of a month with a whole one.
    $n = count($lead['values']);
    $current = (int) ($lead['values'][$n - 2] ?? 0);
    $previous = (int) ($lead['values'][$n - 3] ?? 0);
    $change = $current - $previous;
    $currentLabel = (string) ($lead['labels'][$n - 2] ?? '');
    $previousLabel = (string) ($lead['labels'][$n - 3] ?? '');
    [$firstMonth, $firstYear] = explode(' ', $lead['labels'][0]) + ['', ''];
    [$lastMonth, $lastYear] = explode(' ', (string) end($lead['labels'])) + ['', ''];
    $range = $firstYear === $lastYear ? "{$firstMonth}–{$lastMonth} {$lastYear}" : "{$firstMonth} {$firstYear}–{$lastMonth} {$lastYear}";
    ?>
    <section class="card dashboard-section" aria-labelledby="chart-title-lead">
        <div class="card__header">
            <h2 class="card__title" id="chart-title-lead">Applications received and approved, <?= e($range) ?></h2>
            <nav class="segmented" aria-label="Period shown">
                <?php foreach (\App\Services\DashboardService::PERIODS as $months) : ?>
                    <a class="segmented__item" href="?period=<?= e($months) ?>"<?= $months === $period ? ' aria-current="page"' : '' ?>><?= e($months) ?> months</a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="card__body">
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
        </div>
    </section>
    <?php if ($trend !== null) : ?>
        <div class="grid grid--2 dashboard-section">
            <section class="card" aria-labelledby="dashboard-by-month">
                <div class="card__header"><h2 class="card__title card__title--icon" id="dashboard-by-month"><?= icon('list') ?>Month by month</h2></div>
                <div class="card__body">
                    <div class="table-wrap">
                        <table class="table table--compact">
                            <thead><tr><th scope="col">Month</th><th scope="col" class="num">Received</th><th scope="col" class="num">Approved</th><th scope="col" class="num">Rejected</th><th scope="col" class="num">Approval rate</th></tr></thead>
                            <tbody>
                                <?php foreach (array_reverse(array_keys($trend['received'])) as $month) : ?>
                                    <?php $decided = $trend['approved'][$month] + $trend['rejected'][$month]; ?>
                                    <tr>
                                        <th scope="row"><?= e($month) ?></th>
                                        <td class="num"><?= e($trend['received'][$month]) ?></td>
                                        <td class="num"><?= e($trend['approved'][$month]) ?></td>
                                        <td class="num"><?= e($trend['rejected'][$month]) ?></td>
                                        <td class="num"><?= $decided === 0 ? '–' : e(round($trend['approved'][$month] / $decided * 100)) . '%' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <?php $decidedAll = array_sum($trend['approved']) + array_sum($trend['rejected']); ?>
                                <tr>
                                    <th scope="row">Total</th>
                                    <td class="num"><?= e(array_sum($trend['received'])) ?></td>
                                    <td class="num"><?= e(array_sum($trend['approved'])) ?></td>
                                    <td class="num"><?= e(array_sum($trend['rejected'])) ?></td>
                                    <td class="num"><?= $decidedAll === 0 ? '–' : e(round(array_sum($trend['approved']) / $decidedAll * 100)) . '%' ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </section>
            <section class="card" aria-labelledby="dashboard-insights">
                <div class="card__header"><h2 class="card__title card__title--icon" id="dashboard-insights"><?= icon('activity') ?>What the numbers say</h2></div>
                <div class="card__body">
                    <?php if ($insights === []) : ?>
                        <p class="text-muted">Insights appear here once applications come in.</p>
                    <?php else : ?>
                        <ul class="insights">
                            <?php foreach ($insights as $insight) : ?>
                                <li class="insights__item insights__item--<?= e($insight['tone']) ?>">
                                    <?= icon(['up' => 'arrow-up', 'down' => 'arrow-down', 'alert' => 'alert', 'info' => 'info'][$insight['tone']] ?? 'info') ?>
                                    <span><?= e($insight['text']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="insights__note">Written from the counts on this page, for the last <?= e($period) ?> months.</p>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php
// The other figures are labelled bars, easier to read than a chart: rankings largest first, statuses in their order.
$styles = [
    'Officers by committee' => ['scale' => 'max', 'rank' => true, 'tone' => 'primary', 'icon' => 'users-round'],
    'Welfare cases by status' => ['scale' => 'total', 'rank' => false, 'tone' => 'info', 'icon' => 'activity'],
    'Welfare cases by category' => ['scale' => 'max', 'rank' => true, 'tone' => 'gold', 'icon' => 'hand-heart'],
];
?>
<div class="chart-grid">
    <?php foreach (array_values($charts) as $index => $chart) : ?>
        <?php $style = $styles[$chart['title']] ?? ['scale' => 'max', 'rank' => true, 'tone' => 'primary', 'icon' => 'chart']; ?>
        <section class="card" aria-labelledby="chart-title-<?= e($index) ?>">
            <div class="card__header"><h2 class="card__title card__title--icon" id="chart-title-<?= e($index) ?>"><?= icon($style['icon']) ?><?= e($chart['title']) ?></h2></div>
            <div class="card__body">
                <?php if (array_sum($chart['values']) === 0) : ?>
                    <p class="text-muted">No <?= e($chart['unit']) ?> to show yet.</p>
                <?php else : ?>
                    <?php
                    $rows = [];
                    foreach ($chart['labels'] as $i => $name) {
                        $rows[] = ['label' => $name, 'count' => (int) $chart['values'][$i], 'tone' => $style['tone']];
                    }
                    ?>
                    <?= $this->partial('dashboard/_bars', ['rows' => $rows, 'label' => $chart['title'], 'scale' => $style['scale'], 'rank' => $style['rank']]) ?>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>
