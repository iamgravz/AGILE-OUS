<?php
/**
 * The action center: what is waiting, how long, and one button to open it. Oldest first (DashboardService).
 *
 * @var list<array<string, mixed>> $tasks
 * @var bool $isInternal
 */
?>
<?php if ($tasks !== [] || $isInternal) : ?>
    <section class="card dashboard-section" aria-labelledby="dashboard-tasks">
        <div class="card__header"><h2 class="card__title" id="dashboard-tasks"><?= $isInternal ? 'Needs your action' : 'Pending tasks' ?></h2></div>
        <div class="card__body">
            <?php if ($tasks === []) : ?>
                <p class="text-muted">Nothing needs your action right now.</p>
            <?php else : ?>
                <ul class="action-list">
                    <?php foreach ($tasks as $task) : ?>
                        <li class="action-list__item">
                            <span class="action-list__text">
                                <span class="action-list__title"><?= e($task['title'] ?? $task['label']) ?></span>
                                <?php if (($task['age'] ?? null) !== null) : ?><span class="action-list__age"><?= e($task['age']) ?></span><?php endif; ?>
                            </span>
                            <a class="btn btn--secondary btn--sm" href="<?= e($task['url']) ?>">Open<span class="sr-only">: <?= e($task['label']) ?></span></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
