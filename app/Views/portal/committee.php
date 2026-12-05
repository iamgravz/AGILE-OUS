<?php
/**
 * One committee: what it does, who leads it, and the positions open in it now (css/site.css).
 *
 * @var \App\Core\View $this
 * @var array<string, mixed> $committee from PortalService::committeeCard()
 */
$isSourceCode = $committee['name'] === 'The Source Code';
?>
<?php $this->start('title') ?><?= e($committee['name']) ?><?php $this->end() ?>
<?php $this->start('description') ?><?= e($committee['description']) ?><?php $this->end() ?>
<?php $this->start('hero') ?>
<?= $this->partial('portal/_masthead', [
    'kicker' => $isSourceCode ? 'Publication staff' : 'Committee',
    'title' => $committee['name'],
    'lead' => (string) $committee['description'],
    'note' => $committee['members'] . ' ' . ($committee['members'] === 1 ? 'member' : 'members') . ($committee['slots'] > 0 ? ', ' . $committee['slots'] . ' ' . ($committee['slots'] === 1 ? 'slot' : 'slots') . ' open this semester.' : '. Not taking members right now.'),
    'action' => ['All committees', route('committees')],
]) ?>
<?php $this->end() ?>

<div class="article-layout">
    <section class="openings openings--flush" aria-labelledby="open-here">
        <h2 class="directory__heading" id="open-here">Positions open in this <?= $isSourceCode ? 'staff' : 'committee' ?></h2>
        <?php if ($committee['open'] === []) : ?>
            <div class="directory__empty">
                <p>Nothing is open here right now. The MSW Committee opens positions each semester.</p>
                <a class="btn btn--secondary btn--sm" href="<?= e(route('positions')) ?>">See all open positions</a>
            </div>
        <?php else : ?>
            <div class="roster-wrap">
                <table class="roster">
                    <caption class="sr-only">Positions open in <?= e($committee['name']) ?></caption>
                    <thead><tr><th scope="col">Position</th><th scope="col">Slots</th><th scope="col"><span class="sr-only">Apply</span></th></tr></thead>
                    <tbody>
                        <?php foreach ($committee['open'] as $position) : ?>
                            <tr>
                                <th scope="row" class="roster__name"><?= e($position['title']) ?></th>
                                <td class="roster__slots">
                                    <?php if ($position['target_slots'] !== null) : ?>
                                        <b><?= e($position['remaining']) ?> left</b> <span><?= e($position['filled']) ?> of <?= e($position['target_slots']) ?> filled</span>
                                    <?php else : ?>
                                        <span>Open, no set number</span>
                                    <?php endif; ?>
                                </td>
                                <td class="roster__action"><a class="btn btn--dark btn--sm" href="<?= e(route('apply')) ?>?position=<?= e($position['position_id']) ?>">Apply<span class="sr-only">: <?= e($position['title']) ?></span></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="openings__note">Every application needs your current COR and your previous semester copy of grades.</p>
        <?php endif; ?>
    </section>

    <aside class="article-layout__side" aria-label="Who leads it">
        <section class="side-panel" aria-labelledby="leads">
            <h2 class="side-panel__title" id="leads">Who leads it</h2>
            <dl class="side-panel__facts">
                <div><dt><?= $isSourceCode ? 'Editor-in-Chief' : 'Committee Head' ?></dt><dd><?= e($committee['head'] ?? 'To be named') ?></dd></div>
                <?php if (!$isSourceCode) : ?>
                    <div><dt>Deputy Committee Head</dt><dd><?= e($committee['deputy'] ?? 'To be named') ?></dd></div>
                <?php endif; ?>
                <div><dt>Members</dt><dd><?= e($committee['members']) ?></dd></div>
            </dl>
        </section>
    </aside>
</div>
