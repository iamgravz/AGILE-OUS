<?php
/**
 * Stat cards. Counts come straight from DashboardService. The bar is drawn only when the card's status has a real total to compare with.
 *
 * @var list<array{label: string, value: int, url?: string}> $cards
 * @var array<string, int> $applicationStatuses (optional)
 */
$statuses = $applicationStatuses ?? [];
$totalApplications = array_sum($statuses);
$shares = ['New applications', 'Under review'];
// One icon per figure, so a card can be found at a glance. A label not listed here gets the chart icon.
$icons = [
    'Applications this month' => 'inbox', 'Members' => 'users', 'Active officers' => 'award',
    'Applications being processed' => 'clipboard', 'Open vacancies' => 'briefcase', 'Slots filled' => 'user-check',
    'Welfare cases not closed' => 'hand-heart', 'Applications to decide' => 'clipboard-check',
    'IDs and certificates to approve' => 'id-card', 'New accounts to approve' => 'user-check',
    'HR requests to decide' => 'users-round', 'Appointments to approve' => 'calendar-check',
    'Content to approve' => 'megaphone', 'Failed emails' => 'mail', 'Emails that failed' => 'mail',
    'New applications' => 'inbox', 'Under review' => 'eye', 'Waitlisted' => 'list',
    'Documents to verify' => 'file-check', 'Interviews this week' => 'calendar', 'Appointments to prepare' => 'calendar-check',
    'HR requests waiting' => 'send', 'HR requests returned to me' => 'inbox', 'My open vacancies' => 'briefcase',
    'My welfare cases' => 'hand-heart', 'Open positions' => 'briefcase', 'Active accounts' => 'users',
    'Locked accounts' => 'lock', 'Scheduled jobs late' => 'activity',
];
?>
<?php
// The four main figures are cards; any more go in one "More figures" card after them, so a busy role's page stays calm.
$main = array_slice($cards, 0, 4);
$more = array_slice($cards, 4);
?>
<?php if ($cards !== []) : ?>
    <div class="stat-grid">
        <?php foreach ($main as $card) : ?>
            <?php
            // A count with somewhere to go is waiting on someone; a zero is clear. A figure for a period (with a comparison) is just a count.
            $state = isset($card['previous']) ? 'count' : ((int) $card['value'] === 0 ? 'clear' : (isset($card['url']) ? 'waiting' : 'count'));
            ?>
            <div class="stat-card stat-card--<?= e($state) ?>">
                <div class="stat-card__top">
                    <p class="stat-card__label"><?= e($card['label']) ?></p>
                    <span class="stat-card__icon"><?= icon($icons[$card['label']] ?? 'chart') ?></span>
                </div>
                <p class="stat-card__value"><?= e($card['value']) ?></p>
                <?php if ($state === 'waiting') : ?><p class="stat-card__sub stat-card__sub--waiting">Waiting for action</p><?php endif; ?>
                <?php if (isset($card['previous'])) : ?>
                    <?php $change = (int) $card['value'] - (int) $card['previous']; ?>
                    <p class="stat-card__compare">
                        <span class="chip <?= $change > 0 ? 'chip--up' : ($change < 0 ? 'chip--down' : 'chip--flat') ?>"><?php if ($change !== 0) : ?><?= icon($change > 0 ? 'arrow-up' : 'arrow-down') ?><?php endif; ?><?= e($change === 0 ? 'Same' : abs($change)) ?><span class="sr-only"><?= $change > 0 ? ' more than' : ($change < 0 ? ' fewer than' : ' as') ?></span></span>
                        <span>vs <?= e($card['previous']) ?> <?= e($card['previousLabel']) ?></span>
                    </p>
                <?php endif; ?>
                <?php if ($state === 'clear') : ?><p class="stat-card__sub stat-card__sub--clear"><?= icon('check') ?> Nothing waiting</p><?php endif; ?>
                <?php if (in_array($card['label'], $shares, true) && $totalApplications > 0) : ?>
                    <p class="stat-card__sub"><?= e($card['value']) ?> of <?= e($totalApplications) ?> applications</p>
                    <progress class="progress" value="<?= e($card['value']) ?>" max="<?= e($totalApplications) ?>" aria-hidden="true"></progress>
                <?php endif; ?>
                <?php if (isset($card['url'])) : ?>
                    <a class="card__link" href="<?= e($card['url']) ?>">View<span class="sr-only"> <?= e($card['label']) ?></span> <?= icon('arrow-right') ?></a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if ($more !== []) : ?>
            <section class="card stat-more" aria-labelledby="dashboard-more-figures">
                <div class="card__header"><h2 class="card__title" id="dashboard-more-figures">More figures</h2></div>
                <div class="card__body">
                    <dl class="stat-more__list">
                        <?php foreach ($more as $card) : ?>
                            <div>
                                <dt><?php if (isset($card['url'])) : ?><a href="<?= e($card['url']) ?>"><?= e($card['label']) ?></a><?php else : ?><?= e($card['label']) ?><?php endif; ?></dt>
                                <dd><?= e($card['value']) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </div>
            </section>
        <?php endif; ?>
    </div>
<?php endif; ?>
