<?php
/**
 * Open Positions (the "AGILE-OUS Modern Redesign" design, Dec 7, 2026): a large heading with three figures, role
 * filters and a search, then one card per open position with its committee, slots filled, what to prepare and Apply.
 * Vacancies with a deadline follow as rows. Styles in css/site.css (.openings-*).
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
?>
<?php $this->start('title') ?>Open Positions<?php $this->end() ?>
<?php $this->start('description') ?>Committee positions open for application at AGILE, with the slots left and what to prepare.<?php $this->end() ?>

<section class="lead-band" aria-labelledby="positions-title">
    <div class="lead-band__text">
        <p class="lead-band__kicker">Open positions</p>
        <h1 class="lead-band__title" id="positions-title">Build AGILE with us</h1>
        <p class="lead-band__lead">Committee and publication roles open this semester. Prepare your current COR and your previous semester copy of grades.</p>
    </div>
    <?php if ($allOpen !== []) : ?>
        <dl class="figure-tiles">
            <div class="figure-tile"><dt><?= count($allOpen) === 1 ? 'position' : 'positions' ?></dt><dd><?= e(count($allOpen)) ?></dd></div>
            <div class="figure-tile"><dt><?= $committees === 1 ? 'committee hiring' : 'committees hiring' ?></dt><dd><?= e($committees) ?></dd></div>
            <div class="figure-tile figure-tile--brand"><dt><?= $slots === 1 ? 'slot left' : 'slots left' ?></dt><dd><?= e($slots) ?></dd></div>
        </dl>
    <?php endif; ?>
</section>

<section class="openings-list" aria-labelledby="open-list">
    <h2 class="sr-only" id="open-list">Open for application</h2>
    <div class="openings-list__bar">
        <nav class="role-pills" aria-label="Filter by role">
            <a class="role-pill" href="<?= e(route('positions')) ?>"<?= $role === '' ? ' aria-current="page"' : '' ?>>All roles</a>
            <?php foreach ($roles as $key => $label) : ?>
                <a class="role-pill" href="<?= e(route('positions')) ?>?role=<?= e($key) ?>"<?= $role === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <label class="position-search" for="position-search" hidden data-position-search>
            <?= icon('search') ?>
            <span class="sr-only">Search positions</span>
            <input type="search" id="position-search" placeholder="Search positions" autocomplete="off">
        </label>
    </div>

    <?php if ($open === []) : ?>
        <div class="openings-empty">
            <p><?= $allOpen === [] ? 'Nothing is open for application right now. The MSW Committee opens positions each semester; watch the Announcements.' : 'No ' . e($roles[$role] ?? '') . ' positions are open this semester.' ?></p>
            <a class="role-pill" href="<?= e($allOpen === [] ? route('announcements') : route('positions')) ?>"><?= $allOpen === [] ? 'Go to Announcements' : 'Show all roles' ?></a>
        </div>
    <?php else : ?>
        <ul class="position-cards" data-position-cards>
            <?php foreach ($open as $position) : ?>
                <?php
                $target = $position['target_slots'];
                $share = $target === null || $target === 0 ? 0 : (int) round(100 * min((int) $position['filled'], (int) $target) / (int) $target);
                ?>
                <li class="position-card" data-search="<?= e(strtolower($position['committee_name'] . ' ' . $position['title'])) ?>">
                    <div>
                        <p class="position-card__committee"><?= e($position['committee_name']) ?></p>
                        <h3 class="position-card__title"><?= e($position['title']) ?></h3>
                    </div>
                    <div>
                        <?php if ($target !== null) : ?>
                            <svg class="position-card__meter" viewBox="0 0 100 1" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect x="0" y="0" width="<?= e(max(4, $share)) ?>" height="1"></rect></svg>
                            <p class="position-card__filled"><?= e($position['filled']) ?> of <?= e($target) ?> filled · <?= e($position['remaining']) ?> left</p>
                        <?php else : ?>
                            <p class="position-card__filled">Open, no set number of slots</p>
                        <?php endif; ?>
                    </div>
                    <p class="position-card__needs"><span>Current COR</span><span>Previous semester grades</span></p>
                    <a class="pill-btn" href="<?= e(route('apply')) ?>?position=<?= e($position['position_id']) ?>">Apply<span class="sr-only">: <?= e($position['title'] . ', ' . $position['committee_name']) ?></span></a>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="openings-empty" hidden data-position-none>No open position matches your search.</p>
    <?php endif; ?>
</section>

<?php if ($positions !== []) : ?>
    <section class="deadline-list" aria-labelledby="vacancies">
        <h2 class="deadline-list__title" id="vacancies">Also hiring, with a deadline</h2>
        <p class="deadline-list__lead">Vacancies a committee opened on its own schedule.</p>
        <ul class="deadline-list__rows">
            <?php foreach ($positions as $position) : ?>
                <?php $left = max(0, (int) $position['slots'] - (int) $position['slots_filled']); ?>
                <li class="deadline-row">
                    <div class="deadline-row__what">
                        <p class="deadline-row__title"><?= e($position['title']) ?></p>
                        <p class="deadline-row__meta"><?= e($position['committee_name'] ?? 'Executive') ?> · Required: current COR and previous semester grades</p>
                    </div>
                    <span class="deadline-row__slots"><?= e($left) ?> <?= $left === 1 ? 'slot' : 'slots' ?> left</span>
                    <span class="deadline-row__date">Apply by <strong><?= e(date('M j, Y', (int) strtotime((string) $position['closes_at']))) ?></strong></span>
                    <a class="pill-btn" href="<?= e(route('positions.show', ['id' => $position['vacancy_id']])) ?>">Apply<span class="sr-only">: <?= e($position['title']) ?></span></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<section class="process" aria-labelledby="how">
    <h2 class="deadline-list__title" id="how">From application to appointment</h2>
    <ol class="process__list">
        <li><b>Apply</b><span>Choose the position and upload your COR and grades. A 1st year in the 1st semester gives the COR only.</span></li>
        <li><b>Documents checked</b><span>The MSW Committee verifies your files and may ask you to fix one.</span></li>
        <li><b>Interview</b><span>The MSW team sets your interview date and emails you.</span></li>
        <li><b>Decision</b><span>The Committee Head approves or rejects; you see it on Track Status.</span></li>
    </ol>
    <p class="process__aside"><b>The Executive Board and the Year-Level Representatives are elected, not applied for.</b> Members file a candidacy when the election opens. <a href="<?= e(route('candidacy')) ?>">Run for office <?= icon('arrow-right') ?></a></p>
</section>
