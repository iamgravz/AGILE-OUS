<?php
/**
 * Log in (AGILE-OUS Modern Redesign, Dec 7, 2026), on the split layout: a greeting, the form with Forgot password
 * beside the password label, and the note for approved applicants. Iskobot stands on the form card (css/robot.css).
 * login.js adds the show / hide password button.
 *
 * @var \App\Core\View $this
 */
$emailError = field_error('email');
$passwordError = field_error('password');
?>
<?php $this->start('title') ?>Log in<?php $this->end() ?>
<?php $this->start('description') ?>Log in to your AGILE member or officer account.<?php $this->end() ?>
<?php $this->start('head') ?>
<link rel="stylesheet" href="<?= e(asset('css/robot.css')) ?>">
<script src="<?= e(asset('js/login.js')) ?>" defer></script>
<?php $this->end() ?>
<div class="signin login-page" data-icons="<?= e(asset('img/icons.svg')) ?>">
    <p class="signin__kicker">Mabuhay! Welcome back</p>
    <h1 class="signin__title">Log in to AGILE</h1>
    <p class="signin__lead">For AGILE members and officers. Use the email and password of your AGILE account.</p>

    <div class="robot-stage signin__stage">
    <?= $this->partial('partials/robot', ['bubble' => "Hi, I'm Iskobot! Glad you're back."]) ?>
    <form class="signin__form signin__card robot-card" method="post" action="<?= e(route('login')) ?>">
        <?= csrf_field() ?>
        <div class="signin__field<?= $emailError !== null ? ' field--error' : '' ?>">
            <label for="email">Email</label>
            <input class="input" id="email" name="email" type="email" value="<?= e((string) old('email')) ?>" placeholder="you@example.com" autocomplete="username" required<?= $emailError !== null ? ' aria-invalid="true" aria-describedby="email-error"' : '' ?>>
            <?php if ($emailError !== null) : ?><p class="field__error" id="email-error"><?= icon('alert') ?> <?= e($emailError) ?></p><?php endif; ?>
        </div>
        <div class="signin__field<?= $passwordError !== null ? ' field--error' : '' ?>">
            <div class="signin__label-row">
                <label for="password">Password</label>
                <a href="<?= e(route('password.forgot')) ?>">Forgot password?</a>
            </div>
            <input class="input" id="password" name="password" type="password" autocomplete="current-password" required<?= $passwordError !== null ? ' aria-invalid="true" aria-describedby="password-error"' : '' ?>>
            <?php if ($passwordError !== null) : ?><p class="field__error" id="password-error"><?= icon('alert') ?> <?= e($passwordError) ?></p><?php endif; ?>
        </div>
        <button type="submit" class="signin__submit">Log in</button>
    </form>
    </div>

    <p class="signin__note">Approved applicant? <a href="<?= e(route('register')) ?>">Create your account</a> with your student number.</p>
</div>
