<?php
/**
 * One figure as labelled bars (dashboard/_bars.php): rankings largest first, statuses in their order and as shares.
 *
 * @var \App\Core\View $this
 * @var array{title: string, unit: string, labels: list<string>, values: list<int>} $chart
 */
$styles = [
    'Officers by committee' => ['scale' => 'max', 'rank' => true, 'tone' => 'primary'],
    'Welfare cases by status' => ['scale' => 'total', 'rank' => false, 'tone' => 'info'],
    'Welfare cases by category' => ['scale' => 'max', 'rank' => true, 'tone' => 'primary'],
];
$style = $styles[$chart['title']] ?? ['scale' => 'max', 'rank' => true, 'tone' => 'primary'];
$rows = [];

foreach ($chart['labels'] as $i => $name) {
    $rows[] = ['label' => $name, 'count' => (int) $chart['values'][$i], 'tone' => $style['tone']];
}
?>
<?php if (array_sum($chart['values']) === 0) : ?>
    <p class="text-muted">No <?= e($chart['unit']) ?> to show yet.</p>
<?php else : ?>
    <?= $this->partial('dashboard/_bars', ['rows' => $rows, 'label' => $chart['title'], 'scale' => $style['scale'], 'rank' => $style['rank']]) ?>
<?php endif; ?>
