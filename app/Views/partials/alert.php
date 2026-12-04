<?php
/**
 * @var string $tone success, warning, danger or info
 * @var string $message
 * @var bool $dismissible optional: only one-time messages (flash) get a close button. A message that explains the
 *                        page stays, or closing it would leave an empty card.
 */
$dismissible ??= false;
$icons = ['success' => 'check-circle', 'warning' => 'alert', 'danger' => 'x-circle', 'info' => 'info'];
?>
<div class="alert alert--<?= e($tone) ?>" role="<?= $tone === 'danger' || $tone === 'warning' ? 'alert' : 'status' ?>">
    <?= icon($icons[$tone]) ?>
    <p class="alert__text"><?= e($message) ?></p>
    <?php if ($dismissible) : ?><button type="button" class="icon-btn" data-dismiss aria-label="Dismiss"><?= icon('close') ?></button><?php endif; ?>
</div>
