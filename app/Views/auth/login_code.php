<?php
/**
 * Log in, step 2: the 6-digit code emailed to staff and officer accounts (LoginCodeService).
 *
 * @var \App\Core\View $this
 * @var string $maskedEmail
 * @var int $resendIn seconds until a new code may be asked for
 */
?>
<?php $this->start('title') ?>Enter your sign-in code<?php $this->end() ?>
<?php ob_start(); ?>
<div class="card glass robot-card">
    <div class="card__body">
        <form method="post" action="<?= e(route('login.code')) ?>">
            <?= csrf_field() ?>
            <?= $this->partial('partials/form_field', ['name' => 'code', 'label' => 'Sign-in code', 'autocomplete' => 'one-time-code', 'help' => 'The 6 digits from the email. It expires in 10 minutes.']) ?>
            <div class="field">
                <label class="check">
                    <input type="checkbox" name="trust_device" value="1">
                    <span>Trust this browser for 30 days. Only on your own computer or phone, never a shared one.</span>
                </label>
            </div>
            <button type="submit" class="btn btn--primary btn--block">Confirm and log in</button>
        </form>
        <div class="login-page__links">
            <form method="post" action="<?= e(route('login.code.resend')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost btn--sm"><?= $resendIn > 0 ? e("Send a new code (wait {$resendIn} s)") : 'Send a new code' ?></button>
            </form>
            <form method="post" action="<?= e(route('login.code.cancel')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost btn--sm">Use a different account</button>
            </form>
        </div>
    </div>
</div>
<?php $form = (string) ob_get_clean(); ?>
<?= $this->partial('auth/_robot_page', [
    'heading' => 'Enter your sign-in code',
    'lead' => "Your password is correct. For your account's safety, we sent a 6-digit code to {$maskedEmail}.",
    'bubble' => 'One more step. Check your email for the code!',
    'form' => $form,
]) ?>
