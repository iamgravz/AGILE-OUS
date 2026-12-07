<?php
/**
 * One figures card with tabs (dashboard v3, Dec 7, 2026), instead of a wall of cards of equal weight. The first tab is
 * applications: received and approved for the chosen period, the month-by-month table and what the numbers say. The
 * others are the labelled bar lists. Without JavaScript every panel shows, one after another.
 *
 * @var \App\Core\View $this
 * @var list<array{title: string, unit: string, labels: list<string>, values: list<int>, approved?: list<int>}> $charts
 * @var array{received: array<string, int>, approved: array<string, int>, rejected: array<string, int>, previousReceived: int}|null $trend
 * @var list<array{tone: string, text: string}> $insights
 * @var int $period
 */
$trend ??= null;
$insights ??= [];
$period ??= 6;
$short = [
    'Applications per month' => 'Applications',
    'Officers by committee' => 'Officers',
    'Welfare cases by status' => 'Welfare',
    'Welfare cases by category' => 'Concerns',
];
?>
<section class="card dashboard-section figures" aria-labelledby="dashboard-figures" data-figures>
    <div class="card__header">
        <h2 class="card__title card__title--icon" id="dashboard-figures"><?= icon('chart') ?>Figures</h2>
        <div class="figures__tabs" role="tablist" aria-label="Figure shown" hidden data-figures-tabs>
            <?php foreach ($charts as $index => $chart) : ?>
                <button type="button" class="figures__tab" role="tab" id="figure-tab-<?= e($index) ?>" aria-controls="figure-<?= e($index) ?>" aria-selected="<?= $index === 0 ? 'true' : 'false' ?>" tabindex="<?= $index === 0 ? '0' : '-1' ?>"><?= e($short[$chart['title']] ?? $chart['title']) ?></button>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="card__body">
        <?php foreach ($charts as $index => $chart) : ?>
            <div class="figures__panel" id="figure-<?= e($index) ?>" role="tabpanel" aria-labelledby="figure-tab-<?= e($index) ?>" data-figure-panel>
                <h3 class="figures__title"><?= e($chart['title']) ?></h3>
                <?php if ($chart['title'] === 'Applications per month') : ?>
                    <div class="figures__toolbar"><?= $this->partial('dashboard/_period_switch', ['period' => $period]) ?></div>
                    <?= $this->partial('dashboard/_applications_chart', ['lead' => $chart]) ?>
                    <?php if ($trend !== null) : ?>
                        <div class="figures__split">
                            <div>
                                <h4 class="figures__subhead">Month by month</h4>
                                <?= $this->partial('dashboard/_trend_table', ['trend' => $trend]) ?>
                            </div>
                            <div>
                                <h4 class="figures__subhead">What the numbers say</h4>
                                <?= $this->partial('dashboard/_insights', ['insights' => $insights, 'period' => $period]) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php else : ?>
                    <?= $this->partial('dashboard/_chart_bars', ['chart' => $chart]) ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
