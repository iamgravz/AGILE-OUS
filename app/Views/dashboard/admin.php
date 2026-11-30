<?php
/**
 * The Administrator's dashboard: accounts and the system's health. Membership and welfare figures stay with the MSW.
 *
 * @var \App\Core\View $this
 * @var array<string, mixed> $user
 * @var array<string, mixed> $dash
 * @var string $greeting
 */
?>
<?php $this->start('title') ?>System administration<?php $this->end() ?>
<?php $this->start('page_eyebrow') ?>System administration<?php $this->end() ?>
<?php $this->start('page_actions') ?><?= $this->partial('dashboard/_actions') ?><?php $this->end() ?>
<?php $this->start('page_title') ?><?= e($greeting) ?><?php $this->end() ?>
<?= $this->partial('dashboard/_cards', ['user' => $user, 'dash' => $dash]) ?>
<?= $this->partial('dashboard/_feeds', ['dash' => $dash]) ?>
