<?php
/**
 * The seven standing committees (Article V), then The Source Code apart as the publication staff.
 *
 * @var \App\Core\View $this
 * @var array{standing: list<array<string, mixed>>, sourceCode: array<string, mixed>|null} $cards
 * @var array{members: int, committees: int, officers: int, open: int} $facts
 * The page is a numbered directory (css/site.css), not a grid of cards.
 */
$hiring = count(array_filter($cards['standing'], static fn (array $c): bool => $c['slots'] > 0));
?>
<?php $this->start('title') ?>Committees<?php $this->end() ?>
<?php $this->start('description') ?>AGILE's seven standing committees and The Source Code: what each does, who leads it, and where slots are open.<?php $this->end() ?>
<?php $this->start('hero') ?>
<?php $slots = array_sum(array_column($cards['standing'], 'slots')); ?>
<?= $this->partial('portal/_masthead', [
    'kicker' => 'Committees',
    'title' => 'Find where you fit',
    'lead' => 'Seven standing committees run AGILE day to day. Each is led by a Committee Head and a Deputy, and takes Committee Members every semester.',
    'note' => $hiring === 0 ? 'No committee is taking members right now.' : "{$hiring} of {$facts['committees']} committees are taking members this semester, with {$slots} " . ($slots === 1 ? 'slot' : 'slots') . ' open.',
    'action' => $hiring === 0 ? null : ['See open positions', route('positions')],
]) ?>
<?php $this->end() ?>

<section class="directory" aria-labelledby="standing">
    <h2 class="directory__heading" id="standing">Standing committees</h2>
    <?php if ($cards['standing'] === []) : ?>
        <p class="directory__empty">The committee list appears here once the MSW Committee adds it.</p>
    <?php else : ?>
        <ol class="directory__list">
            <?php foreach ($cards['standing'] as $index => $committee) : ?>
                <li class="directory__row">
                    <span class="directory__number" aria-hidden="true"><?= e(sprintf('%02d', $index + 1)) ?></span>
                    <div class="directory__body">
                        <h3 class="directory__name"><a href="<?= e(route('committees.show', ['id' => $committee['committee_id']])) ?>"><?= e($committee['name']) ?></a></h3>
                        <p class="directory__text"><?= e($committee['description']) ?></p>
                        <p class="directory__meta"><?= $committee['head'] !== null ? 'Led by ' . e($committee['head']) : 'Head to be named' ?> · <?= e($committee['members']) ?> <?= $committee['members'] === 1 ? 'member' : 'members' ?></p>
                    </div>
                    <span class="directory__status<?= $committee['slots'] > 0 ? ' directory__status--open' : '' ?>">
                        <?= $committee['slots'] > 0 ? e($committee['slots']) . ' ' . ($committee['slots'] === 1 ? 'slot' : 'slots') . ' open' : 'Not hiring' ?>
                    </span>
                    <?= icon('arrow-right', 'directory__arrow') ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>

<?php if ($cards['sourceCode'] !== null) : ?>
    <?php $tsc = $cards['sourceCode']; ?>
    <section class="nameplate" aria-labelledby="the-source-code">
        <div class="nameplate__text">
            <p class="nameplate__kicker">AGILE's student publication</p>
            <h2 class="nameplate__title" id="the-source-code">The Source Code</h2>
            <p>Writers, editors, cartoonists, photojournalists and video editors.<?= $tsc['head'] !== null ? ' Led by ' . e($tsc['head']) . '.' : '' ?></p>
        </div>
        <a class="btn btn--dark" href="<?= e(route('committees.show', ['id' => $tsc['committee_id']])) ?>"><?= $tsc['slots'] > 0 ? 'Join the staff' : 'Meet the staff' ?></a>
    </section>
<?php endif; ?>
