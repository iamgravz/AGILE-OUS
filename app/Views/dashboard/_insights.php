<?php
/**
 * Sentences written from the same counts the page shows (DashboardService::insights()).
 *
 * @var list<array{tone: string, text: string}> $insights
 * @var int $period
 */
?>
<?php if ($insights === []) : ?>
    <p class="text-muted">Insights appear here once applications come in.</p>
<?php else : ?>
    <ul class="insights">
        <?php foreach ($insights as $insight) : ?>
            <li class="insights__item insights__item--<?= e($insight['tone']) ?>">
                <?= icon(['up' => 'arrow-up', 'down' => 'arrow-down', 'alert' => 'alert', 'info' => 'info'][$insight['tone']] ?? 'info') ?>
                <span><?= e($insight['text']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="insights__note">Written from the counts on this page, for the last <?= e($period) ?> months.</p>
<?php endif; ?>
