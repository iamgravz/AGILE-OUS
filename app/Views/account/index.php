<?php
/**
 * @var \App\Core\View $this
 * @var array<string, mixed> $account
 * @var array<string, mixed>|null $membership
 * @var array<string, array<string, bool>> $notificationChoices category => channel => on
 * @var bool $listedOfficer the About page lists this person, so they may show their photo there
 * @var list<array{id: int, browser: string, created_at: string, last_used_at: ?string, expires_at: string, current: bool}> $browsers
 * @var bool $usesLoginCode this account enters an emailed code at sign-in, so it can trust browsers
 */
$showBrowsers = $usesLoginCode || $browsers !== [];
// One subject per tab. A member opens on their ID and certificate; anyone else on their profile.
$tabs = array_merge(
    $membership === null ? [] : ['credentials' => 'ID and certificate'],
    ['profile' => 'Profile', 'notifications' => 'Notifications', 'password' => $showBrowsers ? 'Password and browsers' : 'Password'],
    $membership === null ? [] : ['history' => 'Membership history', 'applications' => 'Applications'],
);
$firstTab = array_key_first($tabs);
$memberPart = static fn (array $parts): array => $membership + ['withDownloads' => true, 'headingLevel' => 2, 'parts' => $parts];
?>
<?php $this->start('title') ?>My account<?php $this->end() ?>
<?php $this->start('page_title') ?>My account<?php $this->end() ?>
<?php if ($listedOfficer) : ?>
<?php $this->start('head') ?>
<script src="<?= e(asset('js/about-photo.js')) ?>" defer></script>
<?php $this->end() ?>
<?php endif; ?>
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
    <?php if ($listedOfficer) : ?>
        <?php
        $photoPublic = (int) ($account['photo_public'] ?? 0) === 1;
        $hasPhoto = $account['photo_path'] !== null;
        $initials = strtoupper(mb_substr((string) $account['first_name'], 0, 1) . mb_substr((string) $account['last_name'], 0, 1));
        $ownPhoto = $hasPhoto ? route('files.show', ['type' => 'avatar', 'id' => $account['user_id']]) : null;
        ?>
        <section class="card about-photo" id="about-photo" aria-labelledby="about-photo-title" data-about-photo>
            <div class="card__header"><h2 class="card__title" id="about-photo-title">Photo on the About page</h2></div>
            <div class="card__body">
                <p class="about-photo__lead">The public About page lists you as an officer. It shows your initials unless you choose to show your profile photo. You can change this at any time, and the page goes back to your initials when your term ends.</p>
                <form class="about-photo__form" method="post" action="<?= e(route('account.photo_public')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="photo_public" value="0">
                    <label class="switch">
                        <input class="switch__input" type="checkbox" role="switch" name="photo_public" value="1"<?= $photoPublic ? ' checked' : '' ?><?= $hasPhoto ? '' : ' disabled' ?> aria-describedby="about-photo-note">
                        <span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span>
                        <span class="switch__label">Show my photo on the About page</span>
                    </label>
                    <p class="field__help" id="about-photo-note"><?= $hasPhoto ? 'Anyone visiting the site can see it while this is on.' : 'Upload a profile photo first.' ?></p>
                    <button type="submit" class="btn btn--secondary btn--sm about-photo__save" data-about-photo-save>Save</button>
                    <p class="about-photo__status" role="status" data-about-photo-status></p>
                </form>
                <figure class="about-photo__preview" aria-labelledby="about-photo-caption">
                    <ul class="officers about-photo__card" role="list">
                        <li class="officer">
                            <?php if ($ownPhoto !== null) : ?>
                                <img class="officer__initials officer__photo" src="<?= e($ownPhoto) ?>" alt="" width="48" height="48" data-about-photo-img<?= $photoPublic ? '' : ' hidden' ?>>
                            <?php endif; ?>
                            <span class="officer__initials" aria-hidden="true" data-about-photo-initials<?= $photoPublic && $ownPhoto !== null ? ' hidden' : '' ?>><?= e($initials) ?></span>
                            <span class="officer__text"><b class="officer__name"><?= e(trim($account['first_name'] . ' ' . $account['last_name'])) ?></b><span class="officer__title">How the About page shows you</span></span>
                        </li>
                    </ul>
                    <figcaption class="about-photo__caption" id="about-photo-caption">Preview: <span data-about-photo-caption><?= $photoPublic && $ownPhoto !== null ? 'your photo' : 'your initials' ?></span></figcaption>
                </figure>
            </div>
        </section>
    <?php endif; ?>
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
    <?php if ($showBrowsers) : ?>
    <section class="card account-narrow" aria-labelledby="trusted-browsers-title" id="trusted-browsers">
        <div class="card__header"><h2 class="card__title" id="trusted-browsers-title">Trusted browsers</h2></div>
        <div class="card__body">
            <p class="field__help">These browsers sign in with your password alone, without the emailed code, until the date shown. We email you each time a new one is added. Remove any you do not recognise, then change your password.</p>
            <?php if ($browsers === []) : ?>
                <p>No browser is trusted. Every sign-in asks for a code. To trust one, tick "Trust this browser" when you enter the code.</p>
            <?php else : ?>
                <div class="table-wrap">
                    <table class="table table--stack">
                        <caption class="sr-only">Trusted browsers</caption>
                        <thead><tr><th scope="col">Browser</th><th scope="col">Trusted on</th><th scope="col">Last used</th><th scope="col">Trusted until</th><th scope="col"><span class="sr-only">Action</span></th></tr></thead>
                        <tbody>
                            <?php foreach ($browsers as $browser) : ?>
                                <tr>
                                    <td data-label="Browser"><strong><?= e($browser['browser']) ?></strong><?php if ($browser['current']) : ?> <span class="badge badge--info">This browser</span><?php endif; ?></td>
                                    <td data-label="Trusted on"><?= e(date_ph($browser['created_at'])) ?></td>
                                    <td data-label="Last used"><?= e($browser['last_used_at'] === null ? 'Not yet' : date_ph($browser['last_used_at'])) ?></td>
                                    <td data-label="Trusted until"><?= e(date_ph($browser['expires_at'])) ?></td>
                                    <td data-label="Action">
                                        <form method="post" action="<?= e(route('account.browser.remove', ['id' => $browser['id']])) ?>" data-confirm="It will ask for a sign-in code at its next sign-in." data-confirm-title="Remove <?= e($browser['browser']) ?>?" data-confirm-action="Remove browser">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn--secondary btn--sm" aria-label="Remove <?= e($browser['browser']) ?><?= $browser['current'] ? ' (this browser)' : '' ?>, trusted on <?= e(date_ph($browser['created_at'])) ?>">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <form method="post" action="<?= e(route('account.browsers.remove_all')) ?>" data-confirm="Every browser, this one too, will ask for a sign-in code at its next sign-in. You stay signed in now." data-confirm-title="Remove all trusted browsers?" data-confirm-action="Remove all">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--secondary">Remove all trusted browsers</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>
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
