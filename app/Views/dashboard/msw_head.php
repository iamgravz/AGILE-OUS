<?php
/**
 * The MSW Committee Head's dashboard, v3 (Dec 7, 2026): the recruitment cycle across the top, then what needs this
 * person's action beside what is coming up, one figures card with tabs (applications with the period, month table and
 * insights; the bar lists), the welfare queue (counts only) and the latest applications. Each count appears once:
 * the cycle has the steps, "Needs your action" has the work.
 *
 * @var \App\Core\View $this
 * @var array<string, mixed> $user
 * @var array<string, mixed> $dash
 * @var string $greeting
 */
// Failed emails is the one figure that is in neither the cycle nor the action list; it shows only when there are some.
$failed = array_values(array_filter($dash['cards'], static fn (array $card): bool => $card['label'] === 'Failed emails' && $card['value'] > 0));
$eligibility = $dash['eligibility'] ?? null;
?>
<?php $this->start('title') ?>Waiting for your decision<?php $this->end() ?>
<?php $this->start('page_eyebrow') ?>Waiting for your decision<?php $this->end() ?>
<?php $this->start('page_actions') ?><?= $this->partial('dashboard/_actions') ?><?php $this->end() ?>
<?php $this->start('page_title') ?><?= e($greeting) ?><?php $this->end() ?>
<?php $this->start('head') ?>
<script src="<?= e(asset('vendor/chartjs/chart.umd.js')) ?>" defer></script>
<script src="<?= e(asset('js/dashboards.js')) ?>" defer></script>
<?php $this->end() ?>
<?= $this->partial('dashboard/_cards', ['user' => $user, 'dash' => $dash, 'v3' => true]) ?>
<?= $this->partial('dashboard/_cycle', ['cycle' => $dash['cycle'], 'vacancies' => $dash['vacancySummary'], 'semester' => $dash['semester']]) ?>
<?= $this->partial('dashboard/_tasks', ['tasks' => $dash['tasks'], 'isInternal' => true]) ?>
<?= $this->partial('dashboard/_this_week', ['interviews' => $dash['interviews'], 'events' => $dash['events'] ?? []]) ?>
<?= $this->partial('dashboard/_figures', ['charts' => $dash['charts'], 'trend' => $dash['trend'] ?? null, 'insights' => $dash['insights'] ?? [], 'period' => $dash['period'] ?? 6]) ?>
<?= $this->partial('dashboard/_welfare_queue', ['queue' => $dash['welfareQueue'], 'failed' => $failed]) ?>
<?php if ($eligibility !== null && $eligibility['total'] > 0) : ?>
    <?= $this->partial('dashboard/_overview', ['dash' => ['eligibility' => $eligibility]]) ?>
<?php endif; ?>
<?= $this->partial('dashboard/_latest_applications', ['applications' => $dash['latestApplications']]) ?>
<?= $this->partial('dashboard/_feeds', ['dash' => $dash, 'withEvents' => false]) ?>
