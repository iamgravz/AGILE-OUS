<?php
/**
 * The welfare queue, counts only, never a case (dashboard v3, Dec 7, 2026), placed beside the figures on the MSW
 * Committee Head's dashboard. Failed emails show here too, when there are some.
 *
 * @var \App\Core\View $this
 * @var array{priorities: array<string, int>, overdue: int} $queue
 * @var list<array{label: string, value: int}> $failed
 */
$tones = ['Urgent' => 'danger', 'High' => 'warning', 'Medium' => 'info', 'Low' => 'slate'];
$parts = [];

foreach ($queue['priorities'] as $label => $count) {
    $parts[] = ['label' => $label . ' priority', 'count' => (int) $count, 'tone' => $tones[$label] ?? 'neutral'];
}
?>
<section class="card dashboard-section welfare-counts" aria-labelledby="dashboard-welfare">
    <div class="card__header"><h2 class="card__title card__title--icon" id="dashboard-welfare"><?= icon('life-buoy') ?>Welfare queue</h2></div>
    <div class="card__body">
        <p class="text-muted welfare-counts__intro">Open cases by priority. Counts only.</p>
        <?= $this->partial('dashboard/_bars', ['rows' => $parts, 'label' => 'Open welfare cases by priority']) ?>
        <p class="breakdown__note<?= $queue['overdue'] > 0 ? ' breakdown__note--alert' : '' ?>"><?= $queue['overdue'] === 0 ? 'Every case was acknowledged within 24 hours' : e($queue['overdue']) . ' not acknowledged after 24 hours' ?></p>
        <?php foreach ($failed as $card) : ?>
            <p class="breakdown__note breakdown__note--alert"><?= e($card['value']) ?> <?= $card['value'] === 1 ? 'email' : 'emails' ?> failed to send</p>
        <?php endforeach; ?>
        <p class="card__foot"><a href="<?= e(route('welfare.queue')) ?>">Open the welfare queue <?= icon('arrow-right') ?></a></p>
    </div>
</section>
