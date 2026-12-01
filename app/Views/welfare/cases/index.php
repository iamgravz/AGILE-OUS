<?php
/**
 * @var \App\Core\View $this
 * @var array{data: list<array<string, mixed>>, page: int, lastPage: int, total: int} $result
 * @var array<string, string> $filters
 * @var list<array<string, mixed>> $categories
 * @var array{open: int, urgent: int, unassigned: int, overdue: int} $summary
 */
use App\Services\WelfareService;

$query = array_filter($filters, static fn (string $value): bool => $value !== '');
// The rarer filters fold away, and stay open while one of them is in use.
$moreFilters = array_intersect_key($query, ['category' => true, 'assigned' => true, 'from' => true, 'to' => true]) !== [];
$open = static fn (array $case): bool => !in_array($case['status'], ['resolved', 'closed'], true);
?>
<?php $this->start('title') ?>Welfare cases to handle<?php $this->end() ?>
<?php $this->start('page_title') ?>Welfare cases to handle<?php $this->end() ?>

<div class="welfare-confidential" role="note">
    <?= icon('lock') ?>
    <p><strong>Confidential.</strong> Only the MSW Committee Head and the President see these cases, and every case opened is recorded in the audit log. Details stay on these pages; dashboards show counts only.</p>
</div>

<dl class="welfare-summary" aria-label="Open cases at a glance">
    <div class="welfare-summary__item">
        <dt>Open cases</dt>
        <dd><?= e($summary['open']) ?></dd>
    </div>
    <div class="welfare-summary__item<?= $summary['urgent'] > 0 ? ' welfare-summary__item--attention' : '' ?>">
        <dt>Urgent</dt>
        <dd><?= e($summary['urgent']) ?></dd>
    </div>
    <div class="welfare-summary__item">
        <dt><a href="<?= e(route('welfare.queue') . '?assigned=unassigned') ?>">Unassigned</a></dt>
        <dd><?= e($summary['unassigned']) ?></dd>
    </div>
    <div class="welfare-summary__item<?= $summary['overdue'] > 0 ? ' welfare-summary__item--alert' : '' ?>">
        <dt>Not acknowledged in time</dt>
        <dd><?= e($summary['overdue']) ?></dd>
    </div>
</dl>

<form class="list-toolbar" method="get" action="<?= e(route('welfare.queue')) ?>" data-no-guard>
    <div class="field list-toolbar__search">
        <label class="field__label" for="q">Search by case code or subject</label>
        <input class="input" id="q" name="q" type="search" value="<?= e($filters['q']) ?>">
    </div>
    <div class="field">
        <label class="field__label" for="status">Status</label>
        <select class="select" id="status" name="status">
            <option value="">All statuses</option>
            <?php foreach (WelfareService::STATUSES as $status) : ?>
                <option value="<?= e($status) ?>"<?= $filters['status'] === $status ? ' selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $status))) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label class="field__label" for="priority">Priority</label>
        <select class="select" id="priority" name="priority">
            <option value="">All priorities</option>
            <?php foreach (WelfareService::PRIORITIES as $priority) : ?>
                <option value="<?= e($priority) ?>"<?= $filters['priority'] === $priority ? ' selected' : '' ?>><?= e(ucfirst($priority)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <details class="list-toolbar__more"<?= $moreFilters ? ' open' : '' ?>>
        <summary>More filters</summary>
        <div class="list-toolbar__more-fields">
            <div class="field">
                <label class="field__label" for="category">Category</label>
                <select class="select" id="category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category) : ?>
                        <option value="<?= e($category['category_id']) ?>"<?= $filters['category'] === (string) $category['category_id'] ? ' selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label class="field__label" for="assigned">Handler</label>
                <select class="select" id="assigned" name="assigned">
                    <option value="">Anyone</option>
                    <option value="me"<?= $filters['assigned'] === 'me' ? ' selected' : '' ?>>Assigned to me</option>
                    <option value="unassigned"<?= $filters['assigned'] === 'unassigned' ? ' selected' : '' ?>>Unassigned</option>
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
        </div>
    </details>
    <div class="list-toolbar__actions">
        <button type="submit" class="btn btn--secondary">Apply filters</button>
        <?php if ($query !== []) : ?>
            <a class="btn btn--ghost" href="<?= e(route('welfare.queue')) ?>">Clear</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($result['data'] === []) : ?>
    <div class="empty-state">
        <p class="empty-state__text">New concerns appear here as soon as they are submitted.</p>
        <a class="btn btn--secondary btn--sm" href="<?= e(route('welfare.queue')) ?>">Clear the filters</a>
    </div>
<?php else : ?>
    <p class="text-muted applications-count"><?= e($result['total']) ?> <?= $result['total'] === 1 ? 'case' : 'cases' ?>, most urgent first, then oldest</p>
    <div class="table-wrap">
        <table class="table table--stack table--quiet">
            <caption class="sr-only">Welfare cases</caption>
            <thead>
                <tr>
                    <th scope="col">Case code</th>
                    <th scope="col">Subject</th>
                    <th scope="col">Category</th>
                    <th scope="col">Priority</th>
                    <th scope="col">Status</th>
                    <th scope="col">Handler</th>
                    <th scope="col">Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['data'] as $case) : ?>
                    <tr>
                        <td data-label="Case code"><a href="<?= e(route('welfare.show', ['id' => (int) $case['case_id']])) ?>"><code><?= e($case['case_code']) ?></code></a></td>
                        <td data-label="Subject"><span class="truncate" title="<?= e($case['subject']) ?>"><?= e($case['subject']) ?></span></td>
                        <td data-label="Category"><?= e($case['category_name']) ?></td>
                        <td data-label="Priority">
                            <?php if (in_array($case['priority'], ['high', 'urgent'], true)) : ?>
                                <?= status_badge($case['priority']) ?>
                            <?php else : ?>
                                <span class="text-muted"><?= e(ucfirst($case['priority'])) ?></span>
                            <?php endif; ?>
                            <?php if ($case['overdue']) : ?>
                                <?= status_badge('overdue') ?>
                            <?php endif; ?>
                        </td>
                        <td data-label="Status"><?= status_badge($case['status']) ?></td>
                        <td data-label="Handler"><?= e($case['handler_name'] ?? 'Unassigned') ?></td>
                        <td data-label="Submitted">
                            <?= e(date_ph($case['submitted_at'])) ?>
                            <?php if ($open($case)) : ?>
                                <span class="cell-meta"><?= e(waiting_label($case['submitted_at'])) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="portal-pagination">
        <?= $this->partial('partials/pagination', ['page' => $result['page'], 'lastPage' => $result['lastPage'], 'url' => route('welfare.queue'), 'query' => $query]) ?>
    </div>
<?php endif; ?>
