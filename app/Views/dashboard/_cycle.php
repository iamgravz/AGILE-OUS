<?php
/**
 * The recruitment cycle (dashboard v3, Dec 7, 2026): how many applications are at each step, in the order an
 * application moves. Counts only. What the signed-in person must do is in "Needs your action", so nothing here repeats it.
 *
 * @var list<array{key: string, label: string, count: int, note: string, url: ?string}> $cycle
 * @var array{open: int, filled: int} $vacancies
 * @var string|null $semester
 */
?>
<section class="cycle" aria-labelledby="dashboard-cycle">
    <div class="cycle__band">
        <h2 class="cycle__title" id="dashboard-cycle">Recruitment<?= $semester === null ? '' : ' · AY ' . e($semester) ?></h2>
        <p class="cycle__summary"><?= e($vacancies['open']) ?> open <?= $vacancies['open'] === 1 ? 'vacancy' : 'vacancies' ?> · <?= e($vacancies['filled']) ?> <?= $vacancies['filled'] === 1 ? 'slot' : 'slots' ?> filled</p>
    </div>
    <ol class="cycle__steps">
        <?php foreach ($cycle as $index => $step) : ?>
            <li class="cycle__step<?= $step['count'] > 0 && in_array($step['key'], ['submitted', 'under_review', 'interview'], true) ? ' cycle__step--active' : '' ?>">
                <a class="cycle__link" href="<?= e($step['url']) ?>">
                    <span class="cycle__label"><span class="cycle__number" aria-hidden="true"><?= e($index + 1) ?></span><?= e($step['label']) ?></span>
                    <span class="cycle__count"><?= e($step['count']) ?><span class="sr-only"> <?= $step['count'] === 1 ? 'application' : 'applications' ?></span></span>
                    <span class="cycle__note"><?= e($step['note']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
