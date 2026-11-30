<?php
/**
 * Quick actions beside the dashboard greeting: the things this person does most, and only what their role allows
 * (each link's route checks the same permission). At most three, the main one last and filled.
 */
$actions = [];

if (can('report.export')) {
    $actions[] = ['Reports', route('reports'), null];
}

if (can('welfare.view')) {
    $actions[] = ['Welfare queue', route('welfare.queue'), null];
}

if (can('vacancy.manage')) {
    $actions[] = ['Create vacancy', route('vacancies.create'), 'plus'];
} elseif (can('hr_request.submit')) {
    $actions[] = ['New HR request', route('hr_requests.create'), 'plus'];
}

// The Administrator: the system's own pages.
if (can('admin.users')) {
    $actions[] = ['Users', route('admin.users'), null];
}

if (can('admin.settings')) {
    $actions[] = ['Settings', route('admin.settings'), null];
}

if (can('backup.manage')) {
    $actions[] = ['System health', route('admin.system_health'), null];
}

// A member with no staff tools: their ID, and help.
if ($actions === []) {
    $actions[] = ['My ID and certificate', route('account'), null];

    if (can('welfare.submit')) {
        $actions[] = ['Ask for help', route('welfare.new'), 'heart'];
    }
}

$actions = array_slice($actions, -3);
$last = count($actions) - 1;
?>
<?php foreach ($actions as $index => [$label, $url, $icon]) : ?>
    <a class="btn <?= $index === $last ? 'btn--primary' : 'btn--secondary' ?> btn--sm" href="<?= e($url) ?>"><?= $icon !== null ? icon($icon) . ' ' : '' ?><?= e($label) ?></a>
<?php endforeach; ?>
