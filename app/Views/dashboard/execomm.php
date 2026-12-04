<?php
/**
 * @var \App\Core\View $this
 * @var array<string, mixed> $user
 * @var array<string, mixed> $dash
 * @var string $greeting
 */
?>
<?php $this->start('title') ?>AGILE this semester<?php $this->end() ?>
<?php $this->start('page_eyebrow') ?>AGILE this semester<?php $this->end() ?>
<?php $this->start('page_title') ?><?= e($greeting) ?><?php $this->end() ?>
<?php $this->start('page_actions') ?><span class="badge badge--gold">View only</span><?= $this->partial('dashboard/_actions') ?><?php $this->end() ?>
<?php $this->start('head') ?>
<script src="<?= e(asset('vendor/chartjs/chart.umd.js')) ?>" defer></script>
<script src="<?= e(asset('js/dashboards.js')) ?>" defer></script>
<?php $this->end() ?>
<?= $this->partial('dashboard/_cards', ['user' => $user, 'dash' => $dash]) ?>
<?= $this->partial('dashboard/_charts', ['charts' => $dash['charts'], 'trend' => $dash['trend'] ?? null, 'insights' => $dash['insights'] ?? [], 'period' => $dash['period'] ?? 6]) ?>
<?= $this->partial('dashboard/_overview', ['dash' => $dash]) ?>
<?= $this->partial('dashboard/_feeds', ['dash' => $dash]) ?>
