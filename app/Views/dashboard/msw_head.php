<?php
/**
 * @var \App\Core\View $this
 * @var array<string, mixed> $user
 * @var array<string, mixed> $dash
 * @var string $greeting
 */
// "Needs your action" already lists what is waiting and for how long, so only counts above zero get a card, in one grid.
// Interviews have their own section further down.
$dash['cards'] = array_values(array_filter(
    [...$dash['cards'], ...$dash['staffCards']],
    static fn (array $card): bool => $card['value'] > 0 && $card['label'] !== 'Interviews this week',
));
?>
<?php $this->start('title') ?>Waiting for your decision<?php $this->end() ?>
<?php $this->start('page_eyebrow') ?>Waiting for your decision<?php $this->end() ?>
<?php $this->start('page_actions') ?><?= $this->partial('dashboard/_actions') ?><?php $this->end() ?>
<?php $this->start('page_title') ?><?= e($greeting) ?><?php $this->end() ?>
<?php $this->start('head') ?>
<script src="<?= e(asset('vendor/chartjs/chart.umd.js')) ?>" defer></script>
<script src="<?= e(asset('js/dashboards.js')) ?>" defer></script>
<?php $this->end() ?>
<?= $this->partial('dashboard/_cards', ['user' => $user, 'dash' => $dash]) ?>
<?= $this->partial('dashboard/_charts', ['charts' => $dash['charts'], 'trend' => $dash['trend'] ?? null, 'insights' => $dash['insights'] ?? [], 'period' => $dash['period'] ?? 6]) ?>
<?= $this->partial('dashboard/_overview', ['dash' => $dash]) ?>
<div class="grid grid--2 dashboard-section">
    <section class="card" aria-labelledby="dashboard-by-status">
        <div class="card__header"><h2 class="card__title card__title--icon" id="dashboard-by-status"><?= icon('clipboard-check') ?>Applications by status</h2><span class="card__hint">Click a status to open the list</span></div>
        <div class="card__body">
            <?php if ($dash['applicationStatuses'] === []) : ?>
                <p class="text-muted">No applications yet.</p>
            <?php else : ?>
                <?php
                $tones = ['submitted' => 'info', 'under_review' => 'gold', 'for_revision' => 'warning', 'waitlisted' => 'slate', 'approved' => 'success', 'rejected' => 'danger', 'withdrawn' => 'neutral'];
                $parts = [];
                foreach ($dash['applicationStatuses'] as $status => $count) {
                    $parts[] = ['label' => status_label($status), 'count' => (int) $count, 'tone' => $tones[$status] ?? 'neutral', 'url' => route('applications') . '?status=' . $status];
                }
                ?>
                <?= $this->partial('dashboard/_bars', ['rows' => $parts, 'label' => 'Applications by status']) ?>
            <?php endif; ?>
        </div>
    </section>
    <section class="card" aria-labelledby="dashboard-interviews">
        <div class="card__header"><h2 class="card__title card__title--icon" id="dashboard-interviews"><?= icon('calendar-check') ?>Interviews this week</h2></div>
        <div class="card__body">
            <?php if ($dash['interviews'] === []) : ?>
                <p class="text-muted">No interviews this week.</p>
            <?php else : ?>
                <ul class="case-list case-list--rows">
                    <?php foreach ($dash['interviews'] as $interview) : ?>
                        <li>
                            <a href="<?= e(route('applications.show', ['id' => (int) $interview['application_id']])) ?>?tab=interviews"><?= e($interview['applicant_name']) ?></a>
                            <span class="timeline__meta"><?= e(datetime_ph($interview['scheduled_at'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</div>
<?= $this->partial('dashboard/_latest_applications', ['applications' => $dash['latestApplications']]) ?>
<?= $this->partial('dashboard/_feeds', ['dash' => $dash]) ?>
