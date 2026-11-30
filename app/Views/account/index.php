<?php
/**
 * @var \App\Core\View $this
 * @var array<string, mixed> $account
 * @var array<string, mixed>|null $membership
 * @var array<string, array<string, bool>> $notificationChoices category => channel => on
 */
// One subject per tab. A member opens on their ID and certificate; anyone else on their profile.
$tabs = array_merge(
    $membership === null ? [] : ['credentials' => 'ID and certificate'],
    ['profile' => 'Profile', 'notifications' => 'Notifications', 'password' => 'Password'],
    $membership === null ? [] : ['history' => 'Membership history', 'applications' => 'Applications'],
);
$firstTab = array_key_first($tabs);
$memberPart = static fn (array $parts): array => $membership + ['withDownloads' => true, 'headingLevel' => 2, 'parts' => $parts];
?>
<?php $this->start('title') ?>My account<?php $this->end() ?>
<?php $this->start('page_title') ?>My account<?php $this->end() ?>
<?php
$fullName = trim($account['first_name'] . ' ' . $account['last_name']);
$member = $membership['member'] ?? null;
?>
<div class="account-page">
    <?php
    $facts = [
        ['Email', e($account['email'])],
        ['Student number', e($account['student_no'] ?? 'Not set')],
        ['Role', e($account['role_name'])],
    ];
    if ($member !== null) {
        $facts[] = ['Member number', '<code>' . e($member['member_no']) . '</code>'];
        $facts[] = ['Joined', e(date_ph($member['joined_at']))];
    }
    if (!empty($account['last_login_at'])) {
        $facts[] = ['Last login', e(datetime_ph($account['last_login_at']))];
    }
    ?>
    <?= $this->partial('partials/profile_hero', [
        'name' => $fullName,
        'photoUrl' => $account['photo_path'] !== null ? route('files.show', ['type' => 'avatar', 'id' => $account['user_id']]) : null,
        'headingId' => 'account-details',
        'lines' => array_filter([e($membership['roleLabel'] ?? $account['role_name']), $member !== null ? status_badge($member['status']) : null]),
        'facts' => $facts,
        'note' => 'To correct your name, email or student number, ask the MSW Committee Head (Administration, Users).',
    ]) ?>

    <div data-tabs class="account-tabs">
        <div class="tabs__list" role="tablist" aria-label="Account sections">
            <?php foreach ($tabs as $key => $label) : ?>
                <button type="button" class="tabs__tab" role="tab" id="tab-<?= e($key) ?>" aria-selected="<?= $key === $firstTab ? 'true' : 'false' ?>" aria-controls="panel-<?= e($key) ?>"<?= $key === $firstTab ? '' : ' tabindex="-1"' ?>><?= e($label) ?></button>
            <?php endforeach; ?>
        </div>
        <?php if ($membership !== null) : ?>
        <div class="tabs__panel" role="tabpanel" id="panel-credentials" aria-labelledby="tab-credentials"<?= $firstTab === 'credentials' ? '' : ' hidden' ?>>
            <section class="card" id="membership" aria-label="Digital ID and certificate">
                <div class="card__body">
                    <?= $this->partial('members/_profile', $memberPart(['credentials'])) ?>
                </div>
            </section>
            <?php if (\App\Services\CredentialService::manual()) : ?>
                <?= $this->partial('account/_credential_requests', ['requests' => $credentialRequests]) ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="tabs__panel" role="tabpanel" id="panel-profile" aria-labelledby="tab-profile"<?= $firstTab === 'profile' ? '' : ' hidden' ?>>
            <div class="account-columns">
    <section class="card" aria-labelledby="account-photo">
        <div class="card__header"><h2 class="card__title" id="account-photo">Profile photo</h2></div>
        <div class="card__body">
            <form method="post" action="<?= e(route('account.photo')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <?= $this->partial('partials/upload_field', [
                    'name' => 'photo',
                    'label' => 'New photo',
                    'types' => ['jpg', 'jpeg', 'png'],
                    'maxMb' => 5,
                    'help' => 'JPG or PNG, up to 5 MB. Your photo is cropped to a square.',
                ]) ?>
                <button type="submit" class="btn btn--primary">Upload photo</button>
            </form>
        </div>
    </section>
    <section class="card" aria-labelledby="account-contact">
        <div class="card__header"><h2 class="card__title" id="account-contact">Year, section and contact number</h2></div>
        <div class="card__body">
            <form method="post" action="<?= e(route('account.contact')) ?>">
                <?= csrf_field() ?>
                <?= $this->partial('partials/student_details', ['values' => ['year_level' => $account['year_level'] ?? '', 'section' => $account['section'] ?? '', 'contact_no' => $account['contact_no']]]) ?>
                <button type="submit" class="btn btn--primary">Save</button>
            </form>
        </div>
    </section>
            </div>
        </div>
        <div class="tabs__panel" role="tabpanel" id="panel-notifications" aria-labelledby="tab-notifications"<?= $firstTab === 'notifications' ? '' : ' hidden' ?>>
    <section class="card account-narrow" aria-labelledby="account-notifications" id="notifications">
        <div class="card__header"><h2 class="card__title" id="account-notifications">Notifications</h2></div>
        <div class="card__body">
            <p class="field__help">Choose which optional notices you get. Sign-in codes, passwords, decisions on your application, your welfare concerns and your ID or certificate always reach you.</p>
            <form method="post" action="<?= e(route('account.notifications')) ?>">
                <?= csrf_field() ?>
                <div class="table-wrap">
                    <table class="table table--stack notification-prefs">
                        <caption class="sr-only">Notification preferences</caption>
                        <thead><tr><th scope="col">Notice</th><?php foreach (\App\Services\NotificationPreferenceService::CHANNEL_LABELS as $label) : ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?></tr></thead>
                        <tbody>
                            <?php foreach (\App\Services\NotificationPreferenceService::CATEGORIES as $key => [$label, $help, , $optional]) : ?>
                                <tr>
                                    <td data-label="Notice"><strong><?= e($label) ?></strong><span class="timeline__meta"><?= e($help) ?></span></td>
                                    <?php foreach (\App\Services\NotificationPreferenceService::CHANNEL_LABELS as $channel => $channelLabel) : ?>
                                        <td data-label="<?= e($channelLabel) ?>">
                                            <?php if (in_array($channel, $optional, true)) : ?>
                                                <label class="check"><input type="checkbox" name="notify[<?= e($key) ?>][<?= e($channel) ?>]" value="1"<?= $notificationChoices[$key][$channel] ? ' checked' : '' ?>> <span>On</span></label>
                                            <?php else : ?>
                                                <span class="text-muted">Always on</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn--primary">Save notification preferences</button>
            </form>
        </div>
    </section>
        </div>
        <div class="tabs__panel" role="tabpanel" id="panel-password" aria-labelledby="tab-password"<?= $firstTab === 'password' ? '' : ' hidden' ?>>
    <section class="card account-narrow" aria-labelledby="account-password">
        <div class="card__header"><h2 class="card__title" id="account-password">Change password</h2></div>
        <div class="card__body">
            <form method="post" action="<?= e(route('account.password')) ?>">
                <?= csrf_field() ?>
                <?= $this->partial('partials/form_field', ['name' => 'current_password', 'label' => 'Current password', 'type' => 'password', 'autocomplete' => 'current-password']) ?>
                <?= $this->partial('partials/form_field', ['name' => 'new_password', 'label' => 'New password', 'type' => 'password', 'autocomplete' => 'new-password', 'help' => 'At least 8 characters, with letters and numbers.']) ?>
                <?= $this->partial('partials/form_field', ['name' => 'new_password_confirmation', 'label' => 'Confirm new password', 'type' => 'password', 'autocomplete' => 'new-password']) ?>
                <button type="submit" class="btn btn--primary">Change password</button>
            </form>
        </div>
    </section>
        </div>
        <?php if ($membership !== null) : ?>
            <div class="tabs__panel" role="tabpanel" id="panel-history" aria-labelledby="tab-history" hidden>
                <section class="card"><div class="card__body"><?= $this->partial('members/_profile', $memberPart(['history'])) ?></div></section>
            </div>
            <div class="tabs__panel" role="tabpanel" id="panel-applications" aria-labelledby="tab-applications" hidden>
                <section class="card"><div class="card__body"><?= $this->partial('members/_profile', $memberPart(['applications'])) ?></div></section>
            </div>
        <?php endif; ?>
    </div>
</div>
