<?php
/**
 * Open Positions: what the MSW Committee Head opened for application, with slots left, what to prepare, and Apply.
 * Vacancies raised by committee heads (HR requests) follow, when there are any. Both are compact tables (css/site.css).
 *
 * @var \App\Core\View $this
 * @var list<array<string, mixed>> $open the positions shown, after the role filter
 * @var list<array<string, mixed>> $allOpen every open position, for the numbers
 * @var array<string, string> $roles
 * @var string $role
 * @var list<array<string, mixed>> $positions open vacancies
 */
$slots = array_sum(array_map(static fn (array $p): int => $p['remaining'] ?? 1, $allOpen));
$committees = count(array_unique(array_column($allOpen, 'committee_name')));
$byCommittee = [];

foreach ($open as $position) {
    $byCommittee[$position['committee_name']][] = $position;
}
?>
<?php $this->start('title') ?>Open Positions<?php $this->end() ?>
<?php $this->start('description') ?>Committee positions open for application at AGILE, with the slots left and what to prepare.<?php $this->end() ?>
<?php $this->start('hero') ?>
<?= $this->partial('portal/_masthead', [
    'kicker' => 'Open Positions',
    'title' => 'Build AGILE with us',
    'lead' => 'These are the committee and publication roles open for application this semester. Every application needs your current COR and your previous semester copy of grades.',
    'note' => $allOpen === [] ? '' : count($allOpen) . ' ' . (count($allOpen) === 1 ? 'position' : 'positions') . " open in {$committees} " . ($committees === 1 ? 'committee' : 'committees') . ", with {$slots} " . ($slots === 1 ? 'slot' : 'slots') . ' left.',
]) ?>
<?php $this->end() ?>

<section class="openings" aria-labelledby="open-list">
    <div class="toolbar">
        <h2 class="directory__heading" id="open-list">Open for application</h2>
        <nav class="date-tabs" aria-label="Filter by role">
            <a class="date-tabs__item" href="<?= e(route('positions')) ?>"<?= $role === '' ? ' aria-current="page"' : '' ?>>All roles</a>
            <?php foreach ($roles as $key => $label) : ?>
                <a class="date-tabs__item" href="<?= e(route('positions')) ?>?role=<?= e($key) ?>"<?= $role === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>

    <?php if ($open === []) : ?>
        <div class="directory__empty">
            <p><?= $allOpen === [] ? 'Nothing is open for application right now. The MSW Committee opens positions each semester; watch the Announcements.' : 'Nothing open for this role. Try All roles.' ?></p>
            <a class="btn btn--secondary btn--sm" href="<?= e($allOpen === [] ? route('announcements') : route('positions')) ?>"><?= $allOpen === [] ? 'Go to Announcements' : 'Show all roles' ?></a>
        </div>
    <?php else : ?>
        <div class="roster-wrap">
            <table class="roster">
                <caption class="sr-only">Positions open for application, by committee</caption>
                <thead>
                    <tr><th scope="col">Position</th><th scope="col">Slots</th><th scope="col"><span class="sr-only">Apply</span></th></tr>
                </thead>
                <?php foreach ($byCommittee as $committee => $rows) : ?>
                    <tbody>
                        <tr class="roster__group"><th scope="colgroup" colspan="3"><?= e($committee) ?></th></tr>
                        <?php foreach ($rows as $position) : ?>
                            <tr>
                                <th scope="row" class="roster__name"><?= e($position['title']) ?></th>
                                <td class="roster__slots">
                                    <?php if ($position['target_slots'] !== null) : ?>
                                        <b><?= e($position['remaining']) ?> left</b> <span><?= e($position['filled']) ?> of <?= e($position['target_slots']) ?> filled</span>
                                    <?php else : ?>
                                        <span>Open, no set number</span>
                                    <?php endif; ?>
                                </td>
                                <td class="roster__action"><a class="btn btn--gold btn--sm" href="<?= e(route('apply')) ?>?position=<?= e($position['position_id']) ?>">Apply<span class="sr-only">: <?= e($position['title'] . ', ' . $committee) ?></span></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($positions !== []) : ?>
    <section class="openings" aria-labelledby="vacancies">
        <h2 class="directory__heading" id="vacancies">Also hiring, with a deadline</h2>
        <div class="roster-wrap">
            <table class="roster">
                <caption class="sr-only">Vacancies with an application deadline</caption>
                <thead>
                    <tr><th scope="col">Position</th><th scope="col">Slots</th><th scope="col">Apply by</th><th scope="col"><span class="sr-only">Details</span></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($positions as $position) : ?>
                        <?php $left = max(0, (int) $position['slots'] - (int) $position['slots_filled']); ?>
                        <tr>
                            <th scope="row" class="roster__name"><?= e($position['title']) ?><span><?= e($position['committee_name'] ?? 'Executive') ?></span></th>
                            <td class="roster__slots"><b><?= e($left) ?> left</b></td>
                            <td><?= e(date_ph($position['closes_at'])) ?></td>
                            <td class="roster__action"><a class="btn btn--gold btn--sm" href="<?= e(route('positions.show', ['id' => $position['vacancy_id']])) ?>">Apply<span class="sr-only">: <?= e($position['title']) ?></span></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<section class="process" aria-labelledby="how">
    <h2 class="directory__heading" id="how">From application to appointment</h2>
    <ol class="process__list">
        <li><b>Apply</b><span>Choose the position and upload your COR and grades. A 1st year in the 1st semester gives the COR only.</span></li>
        <li><b>Documents checked</b><span>The MSW Committee verifies your files and may ask you to fix one.</span></li>
        <li><b>Interview</b><span>The MSW team sets your interview date and emails you.</span></li>
        <li><b>Decision</b><span>The Committee Head approves or rejects; you see it on Track Status.</span></li>
    </ol>
    <p class="process__aside"><b>The Executive Board and the Year-Level Representatives are elected, not applied for.</b> Members file a candidacy when the election opens. <a href="<?= e(route('candidacy')) ?>">Run for office <?= icon('arrow-right') ?></a></p>
</section>
