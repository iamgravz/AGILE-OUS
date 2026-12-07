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
    [$firstMonth, $firstYear] = explode(' ', $lead['labels'][0]) + ['', ''];
    [$lastMonth, $lastYear] = explode(' ', (string) end($lead['labels'])) + ['', ''];
    $range = $firstYear === $lastYear ? "{$firstMonth}–{$lastMonth} {$lastYear}" : "{$firstMonth} {$firstYear}–{$lastMonth} {$lastYear}";
    ?>
    <section class="card dashboard-section" aria-labelledby="chart-title-lead">
        <div class="card__header">
            <h2 class="card__title" id="chart-title-lead">Applications received and approved, <?= e($range) ?></h2>
            <?= $this->partial('dashboard/_period_switch', ['period' => $period]) ?>
        </div>
        <div class="card__body">
            <?= $this->partial('dashboard/_applications_chart', ['lead' => $lead]) ?>
        </div>
    </section>
    <?php if ($trend !== null) : ?>
        <div class="grid grid--2 dashboard-section">
            <section class="card" aria-labelledby="dashboard-by-month">
                <div class="card__header"><h2 class="card__title card__title--icon" id="dashboard-by-month"><?= icon('list') ?>Month by month</h2></div>
                <div class="card__body"><?= $this->partial('dashboard/_trend_table', ['trend' => $trend]) ?></div>
            </section>
            <section class="card" aria-labelledby="dashboard-insights">
                <div class="card__header"><h2 class="card__title card__title--icon" id="dashboard-insights"><?= icon('activity') ?>What the numbers say</h2></div>
                <div class="card__body"><?= $this->partial('dashboard/_insights', ['insights' => $insights, 'period' => $period]) ?></div>
            </section>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php $icons = ['Officers by committee' => 'users-round', 'Welfare cases by status' => 'activity', 'Welfare cases by category' => 'hand-heart']; ?>
<div class="chart-grid">
    <?php foreach (array_values($charts) as $index => $chart) : ?>
        <section class="card" aria-labelledby="chart-title-<?= e($index) ?>">
            <div class="card__header"><h2 class="card__title card__title--icon" id="chart-title-<?= e($index) ?>"><?= icon($icons[$chart['title']] ?? 'chart') ?><?= e($chart['title']) ?></h2></div>
            <div class="card__body"><?= $this->partial('dashboard/_chart_bars', ['chart' => $chart]) ?></div>
        </section>
    <?php endforeach; ?>
</div>
