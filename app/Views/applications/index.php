<?php
/**
 * @var \App\Core\View $this
 * @var array{data: list<array<string, mixed>>, page: int, lastPage: int, total: int} $result
 * @var array<string, string> $filters
 * @var string $sort
 * @var string $direction
 * @var list<array<string, mixed>> $vacancies
 * @var array<string, int> $stages status => count, with this list's scope and other filters
 */
$query = array_filter($filters, static fn (string $value): bool => $value !== '');

// The recruitment pipeline: each step is a status filter, kept with the other filters.
$base = array_diff_key($query, ['status' => true]);
$stageUrl = static fn (array $extra): string => route('applications') . ($base + $extra === [] ? '' : '?' . http_build_query($base + $extra));
$tabs = [['label' => 'All', 'url' => $stageUrl([]), 'count' => array_sum($stages), 'current' => $filters['status'] === '', 'group' => '']];

foreach (['submitted', 'under_review', 'for_revision', 'waitlisted'] as $status) {
    $tabs[] = ['label' => status_label($status), 'url' => $stageUrl(['status' => $status]), 'count' => $stages[$status] ?? 0, 'current' => $filters['status'] === $status, 'group' => 'In progress'];
}

foreach (['approved', 'rejected', 'withdrawn'] as $status) {
    $tabs[] = ['label' => status_label($status), 'url' => $stageUrl(['status' => $status]), 'count' => $stages[$status] ?? 0, 'current' => $filters['status'] === $status, 'group' => 'Decided'];
}
$sortLink = static function (string $column, string $label) use ($query, $sort, $direction): string {
    $isCurrent = $sort === $column;
    $next = $isCurrent && $direction === 'asc' ? 'desc' : 'asc';
    $url = route('applications') . '?' . http_build_query($query + ['sort' => $column, 'dir' => $next]);
    $state = $isCurrent ? ($direction === 'asc' ? ' (ascending)' : ' (descending)') : '';

    return sprintf('<a class="sort-link" href="%s">%s%s</a>', e($url), e($label), e($state));
};
$ariaSort = static fn (string $column): string => $sort === $column ? ' aria-sort="' . ($direction === 'asc' ? 'ascending' : 'descending') . '"' : '';
?>
<?php $this->start('title') ?>Applications<?php $this->end() ?>
<?php $this->start('page_title') ?>Applications for review<?php $this->end() ?>
<?php $this->start('head') ?><script src="<?= e(asset('js/applications.js')) ?>" defer></script><?php $this->end() ?>

<?php if (!can('application.update_status')) : ?>
    <p class="text-muted">You can review applications that are approved or already evaluated. This list is read-only.</p>
<?php endif; ?>

<?= $this->partial('partials/view_tabs', ['label' => 'Recruitment pipeline', 'variant' => 'pipeline', 'tabs' => $tabs]) ?>

<form class="list-toolbar" method="get" action="<?= e(route('applications')) ?>" data-no-guard>
    <div class="field list-toolbar__search">
        <label class="field__label" for="q">Name, email or code</label>
        <input class="input" id="q" name="q" type="search" value="<?= e($filters['q']) ?>">
    </div>
    <?php if ($filters['status'] !== '') : ?>
        <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <?php endif; ?>
    <div class="field">
        <label class="field__label" for="type">Applying for</label>
        <select class="select" id="type" name="type">
            <option value="">All applications</option>
            <option value="general"<?= $filters['type'] === 'general' ? ' selected' : '' ?>>General Membership</option>
            <option value="position"<?= $filters['type'] === 'position' ? ' selected' : '' ?>>A position, without a vacancy</option>
            <?php foreach ($vacancies as $vacancy) : ?>
                <option value="<?= e($vacancy['vacancy_id']) ?>"<?= $filters['type'] === (string) $vacancy['vacancy_id'] ? ' selected' : '' ?>><?= e($vacancy['title']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label class="field__label" for="from">Submitted from</label>
        <input class="input" id="from" name="from" type="date" value="<?= e($filters['from']) ?>">
    </div>
    <div class="field">
        <label class="field__label" for="to">Submitted to</label>
        <input class="input" id="to" name="to" type="date" value="<?= e($filters['to']) ?>">
    </div>
    <div class="list-toolbar__actions">
        <button type="submit" class="btn btn--secondary">Apply filters</button>
        <?php if ($query !== []) : ?>
            <a class="btn btn--ghost" href="<?= e(route('applications')) ?>">Clear</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($result['data'] === []) : ?>
    <div class="empty-state">
        <p class="empty-state__text">Applications appear here after applicants submit them.</p>
        <a class="btn btn--secondary btn--sm" href="<?= e(route('applications')) ?>">Clear the filters</a>
    </div>
<?php else : ?>
    <p class="text-muted applications-count"><?= e($result['total']) ?> <?= $result['total'] === 1 ? 'application' : 'applications' ?></p>
    <div class="table-wrap">
        <table class="table table--stack">
            <caption class="sr-only">Applications</caption>
            <thead>
                <tr>
                    <th scope="col"<?= $ariaSort('applicant') ?>><?= $sortLink('applicant', 'Applicant') ?></th>
                    <th scope="col">Applying for</th>
                    <th scope="col"<?= $ariaSort('tracking_code') ?>><?= $sortLink('tracking_code', 'Tracking code') ?></th>
                    <th scope="col"<?= $ariaSort('status') ?>><?= $sortLink('status', 'Status') ?></th>
                    <th scope="col"<?= $ariaSort('submitted_at') ?>><?= $sortLink('submitted_at', 'Submitted') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['data'] as $application) : ?>
                    <?php $id = (int) $application['application_id']; ?>
                    <tr class="application-row">
                        <td data-label="Applicant">
                            <a href="<?= e(route('applications.show', ['id' => $id])) ?>" data-row-link><?= e($application['first_name'] . ' ' . $application['last_name']) ?></a>
                            <span class="application-row__email"><?= e($application['email']) ?></span>
                        </td>
                        <td data-label="Applying for"><span class="truncate" title="<?= e($application['vacancy_title'] ?? 'General Membership') ?>"><?= e($application['vacancy_title'] ?? 'General Membership') ?></span></td>
                        <td data-label="Tracking code"><code><?= e($application['tracking_code']) ?></code></td>
                        <td data-label="Status"><?= status_badge($application['status']) ?></td>
                        <td data-label="Submitted">
                            <?php if ($application['submitted_at'] !== null) : ?>
                                <?= e(date_ph($application['submitted_at'])) ?>
                                <?php if (in_array($application['status'], ['submitted', 'under_review', 'for_revision', 'waitlisted'], true)) : ?>
                                    <span class="cell-meta"><?= e(waiting_label($application['submitted_at'])) ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="portal-pagination">
        <?= $this->partial('partials/pagination', ['page' => $result['page'], 'lastPage' => $result['lastPage'], 'url' => route('applications'), 'query' => $query + ['sort' => $sort, 'dir' => $direction]]) ?>
    </div>
<?php endif; ?>

