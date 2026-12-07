<?php
/**
 * The top of every role dashboard: greeting, what needs action, eligibility notice, figures.
 *
 * @var \App\Core\View $this
 * @var array<string, mixed> $user
 * @var array<string, mixed> $dash
 * @var bool $v3 (optional) The MSW dashboards place "Needs your action" themselves, beside "This week", and show no
 *               number cards: the recruitment cycle carries the counts (dashboard v3, Dec 7, 2026).
 */
$v3 = $v3 ?? false;
$notice = $dash['eligibilityNotice'] ?? null;
$tasks = $dash['tasks'] ?? [];
$isInternal = ($user['role_slug'] ?? '') !== 'general_member';
$today = date('l, ') . date_ph(date('Y-m-d'));
$semester = $dash['semester'] ?? null;
?>
<p class="dashboard-intro"><?= e($today) ?><?= $semester === null ? '' : ' · AY ' . e($semester) ?> · <?= e($user['role_name'] ?? '') ?></p>
<?php
// One bar: the eligibility notice, then new notifications, rolling upward a line at a time.
$unread = $dash['unread'] ?? [];
$lines = [];

if ($notice !== null) {
    $lines[] = ['text' => (string) $notice['message'], 'url' => route('my_eligibility'), 'linkText' => 'My Eligibility'];
}

foreach (array_slice($unread, 0, 5) as $n) {
    $lines[] = ['text' => 'New: ' . $n['title'], 'url' => (string) ($n['link'] ?? '') !== '' ? (string) $n['link'] : route('notifications'), 'linkText' => null];
}

// A warning or problem with eligibility sets the colour; otherwise it is an information bar.
$tone = $notice !== null && in_array($notice['tone'], ['warning', 'danger'], true) ? $notice['tone'] : ($unread !== [] ? 'info' : ($notice['tone'] ?? 'info'));
?>
<?php if ($lines !== []) : ?>
    <?= $this->partial('partials/rolling_notice', [
        'tone' => $tone,
        'lines' => $lines,
        'asideUrl' => $unread !== [] ? route('account') . '#notifications' : null,
        'asideText' => $unread !== [] ? count($unread) . ' new · Settings' : null,
    ]) ?>
<?php endif; ?>
<?php if (!$v3) : ?>
    <?= $this->partial('dashboard/_tasks', ['tasks' => $tasks, 'isInternal' => $isInternal]) ?>
    <?= $this->partial('dashboard/_numbers', ['cards' => $dash['cards'] ?? [], 'applicationStatuses' => $dash['applicationStatuses'] ?? []]) ?>
<?php endif; ?>
