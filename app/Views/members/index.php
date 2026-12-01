<?php
/**
 * @var \App\Core\View $this
 * @var array{data: list<array<string, mixed>>, page: int, lastPage: int, total: int} $result
 * @var array<string, string> $filters
 * @var list<array<string, mixed>> $committees
 * @var array{all: int, general: int, officer: int, active: int, expired: int, unregistered: int} $stages
 */
$query = array_filter($filters, static fn (string $value): bool => $value !== '');

// The member lifecycle: each stage is one of the list's own filters, kept with the search and committee.
$base = array_intersect_key($query, ['q' => true, 'committee' => true]);
$stageFilters = [
    'all' => ['All members', []],
    'general' => ['General members', ['type' => 'general']],
    'officer' => ['Officers', ['type' => 'officer']],
    'active' => ['Role active', ['role_status' => 'active']],
    'expired' => ['Role expired', ['role_status' => 'expired']],
    'unregistered' => ['Not yet registered', ['registration' => 'unregistered']],
];
$current = array_diff_key($query, $base);
$tabs = [];

foreach ($stageFilters as $key => [$label, $extra]) {
    $tabs[] = [
        'label' => $label,
        'url' => route('members') . ($base + $extra === [] ? '' : '?' . http_build_query($base + $extra)),
        'count' => $stages[$key],
        'current' => $current == $extra,
    ];
}
?>
<?php $this->start('title') ?>Members<?php $this->end() ?>
<?php $this->start('page_title') ?>Member records<?php $this->end() ?>
<?php if (can('report.export')) : ?>
    <?php
    // Every matching member, with the filters on this page, not just the 20 shown.
    $exportUrl = static fn (array $extra): string => route('members.export') . '?' . http_build_query($query + $extra);
    ?>
    <?php $this->start('page_actions') ?>
        <a class="btn btn--secondary" href="<?= e($exportUrl(['format' => 'csv'])) ?>"><?= icon('file') ?> Download CSV</a>
        <a class="btn btn--secondary" href="<?= e($exportUrl(['format' => 'pdf'])) ?>"><?= icon('file') ?> Download PDF</a>
        <a class="btn btn--primary" href="<?= e($exportUrl(['format' => 'pdf', 'inline' => '1'])) ?>" target="_blank" rel="noopener" data-print-url="<?= e($exportUrl(['format' => 'pdf', 'inline' => '1'])) ?>">Print</a>
    <?php $this->end() ?>
<?php endif; ?>

<?= $this->partial('partials/view_tabs', ['label' => 'Member lifecycle', 'variant' => 'stages', 'tabs' => $tabs]) ?>

<form class="list-toolbar" method="get" action="<?= e(route('members')) ?>" data-no-guard>
    <?php foreach ($current as $name => $value) : ?>
        <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
    <?php endforeach; ?>
    <div class="field list-toolbar__search">
        <label class="field__label" for="q">Search by name, member number or student number</label>
        <input class="input" id="q" name="q" type="search" value="<?= e($filters['q']) ?>">
    </div>
    <div class="field">
        <label class="field__label" for="committee">Committee</label>
        <select class="select" id="committee" name="committee">
            <option value="">All committees</option>
            <?php foreach ($committees as $committee) : ?>
                <option value="<?= e($committee['committee_id']) ?>"<?= $filters['committee'] === (string) $committee['committee_id'] ? ' selected' : '' ?>><?= e($committee['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="list-toolbar__actions">
        <button type="submit" class="btn btn--secondary">Search</button>
        <?php if ($query !== []) : ?>
            <a class="btn btn--ghost" href="<?= e(route('members')) ?>">Clear</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($result['data'] === []) : ?>
    <div class="empty-state">
        <p class="empty-state__text">People appear here after their application is approved.</p>
        <a class="btn btn--secondary btn--sm" href="<?= e(route('members')) ?>">Clear the filters</a>
    </div>
<?php else : ?>
    <p class="text-muted applications-count"><?= e($result['total']) ?> <?= $result['total'] === 1 ? 'member' : 'members' ?>, by last name</p>
    <div class="table-wrap">
        <table class="table table--stack">
            <caption class="sr-only">Members</caption>
            <thead>
                <tr>
                    <th scope="col">Member</th>
                    <th scope="col">Student number</th>
                    <th scope="col">Role and position</th>
                    <th scope="col">Role status</th>
                    <th scope="col">Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['data'] as $member) : ?>
                    <tr>
                        <td data-label="Member">
                            <div class="person-cell">
                                <?= initials_avatar($member['first_name'] . ' ' . $member['last_name']) ?>
                                <div class="person-cell__text">
                                    <a class="person-cell__name" href="<?= e(route('members.show', ['id' => (int) $member['member_id']])) ?>"><?= e($member['first_name'] . ' ' . $member['last_name']) ?></a>
                                    <code class="person-cell__meta"><?= e($member['member_no']) ?></code>
                                </div>
                            </div>
                        </td>
                        <td data-label="Student number"><?= e($member['student_no'] ?? '') ?></td>
                        <td data-label="Role and position"><span class="truncate" title="<?= e(\App\Services\MembershipService::roleLabel($member)) ?>"><?= e(\App\Services\MembershipService::roleLabel($member)) ?></span></td>
                        <td data-label="Role status"><?= $member['role_status'] === null ? 'None' : status_badge($member['role_status']) ?></td>
                        <td data-label="Joined"><?= e(date_ph($member['joined_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="portal-pagination">
        <?= $this->partial('partials/pagination', ['page' => $result['page'], 'lastPage' => $result['lastPage'], 'url' => route('members'), 'query' => $query]) ?>
    </div>
<?php endif; ?>
