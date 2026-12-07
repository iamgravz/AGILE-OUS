<?php
/**
 * An MSW Committee member's dashboard, v3 (Dec 7, 2026): the recruitment cycle across the top, then what needs this
 * person's action beside what is coming up, and the latest applications. Each count appears once.
 *
 * @var \App\Core\View $this
 * @var array<string, mixed> $user
 * @var array<string, mixed> $dash
 * @var string $greeting
 */
?>
<?php $this->start('title') ?>Applications and interviews to process<?php $this->end() ?>
<?php $this->start('page_eyebrow') ?>Applications and interviews to process<?php $this->end() ?>
<?php $this->start('page_actions') ?><?= $this->partial('dashboard/_actions') ?><?php $this->end() ?>
<?php $this->start('page_title') ?><?= e($greeting) ?><?php $this->end() ?>
<?= $this->partial('dashboard/_cards', ['user' => $user, 'dash' => $dash, 'v3' => true]) ?>
<?= $this->partial('dashboard/_cycle', ['cycle' => $dash['cycle'], 'vacancies' => $dash['vacancySummary'], 'semester' => $dash['semester']]) ?>
<?= $this->partial('dashboard/_tasks', ['tasks' => $dash['tasks'], 'isInternal' => true]) ?>
<?= $this->partial('dashboard/_this_week', ['interviews' => $dash['interviews'], 'events' => $dash['events'] ?? []]) ?>
<?= $this->partial('dashboard/_latest_applications', ['applications' => $dash['latestApplications']]) ?>
<?= $this->partial('dashboard/_feeds', ['dash' => $dash, 'withEvents' => false]) ?>
