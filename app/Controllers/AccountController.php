<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Services\FileRejectedException;
use App\Services\LoginCodeService;
use App\Services\MemberRecordsService;
use App\Services\OfficerPhotoService;
use App\Services\ProfileService;
use DomainException;

final class AccountController
{
    public function __construct(private readonly ProfileService $profile = new ProfileService())
    {
    }

    public function show(Request $request): Response
    {
        return Response::html(View::render('account/index', [
            'account' => current_user(),
            'membership' => (new MemberRecordsService())->ownProfile(),
            'credentialRequests' => (new \App\Services\CredentialRequestService())->mine(),
            'notificationChoices' => (new \App\Services\NotificationPreferenceService())->forUser((int) current_user_id()),
            'listedOfficer' => (new OfficerPhotoService())->isListed((int) current_user_id()),
            'browsers' => (new LoginCodeService())->devicesFor((int) current_user_id(), $request->cookie(LoginCodeService::DEVICE_COOKIE)),
            'usesLoginCode' => LoginCodeService::requiredFor((string) (current_user()['role_slug'] ?? '')),
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'My Account']],
        ], 'layouts/dashboard'));
    }

    public function updateContact(Request $request): Response
    {
        $details = \App\Services\StudentDetails::fromRequest($request);
        $errors = \App\Services\StudentDetails::errors($details);

        if ($errors !== []) {
            return $this->backWithErrors($errors, $details);
        }

        $this->profile->updateContact($details['contact_no'], $details['year_level'], $details['section']);
        flash('success', 'Your year level, section and contact number have been updated.');

        return redirect(route('account'));
    }

    /** Notification preferences: the optional notices, by channel. */
    public function updateNotifications(Request $request): Response
    {
        $submitted = $request->input('notify', []);
        (new \App\Services\NotificationPreferenceService())->save((int) current_user_id(), is_array($submitted) ? $submitted : []);
        flash('success', 'Your notification preferences were saved.');

        return redirect(route('account') . '#account-notifications');
    }

    public function updatePhoto(Request $request): Response
    {
        $file = $request->files('photo');

        try {
            $this->profile->updatePhoto(is_array($file) ? $file : []);
        } catch (FileRejectedException $exception) {
            return $this->backWithErrors(['photo' => $exception->getMessage()]);
        }

        flash('success', 'Your profile photo has been updated.');

        return redirect(route('account'));
    }

    /** Show or hide the photo on the About page. Answers in JSON for the switch's script, and redirects without it. */
    public function updatePhotoVisibility(Request $request): Response
    {
        $public = $request->input('photo_public') === '1';

        try {
            (new OfficerPhotoService())->setPublic($public);
        } catch (DomainException $exception) {
            return $request->isAjax()
                ? Response::json(['error' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE)
                : $this->backWithErrors(['photo_public' => $exception->getMessage()]);
        }

        $message = $public ? 'Your photo is now shown on the About page.' : 'The About page now shows your initials instead of your photo.';

        if ($request->isAjax()) {
            return Response::json(['public' => $public, 'message' => $message]);
        }

        flash('success', $message);

        return redirect(route('account') . '#about-photo');
    }

    public function changePassword(Request $request): Response
    {
        $data = [
            'current_password' => $request->text('current_password', false),
            'new_password' => $request->text('new_password', false),
            'new_password_confirmation' => $request->text('new_password_confirmation', false),
        ];

        $errors = Validator::check($data, [
            'current_password' => ['label' => 'Current password', 'rules' => ['required']],
            'new_password' => ['label' => 'New password', 'rules' => ['required', 'password']],
            'new_password_confirmation' => ['label' => 'Password confirmation', 'rules' => ['required', 'same:new_password']],
        ]);

        if ($errors !== []) {
            return $this->backWithErrors($errors);
        }

        if (!$this->profile->changePassword($data['current_password'], $data['new_password'])) {
            return $this->backWithErrors(['current_password' => 'Your current password is incorrect, or there were too many attempts. Please try again later.']);
        }

        flash('success', 'Your password has been changed.');

        return redirect(route('account'));
    }

    /** One trusted browser asks for a code again. Only the person's own browsers can be removed. */
    public function removeBrowser(Request $request, string $id): Response
    {
        if ((new LoginCodeService())->forgetDevice((int) current_user_id(), (int) $id)) {
            flash('success', 'That browser was removed. It will ask for a sign-in code next time.');
        } else {
            flash('warning', 'That browser was already removed.');
        }

        return redirect(route('account') . '#trusted-browsers');
    }

    public function removeAllBrowsers(Request $request): Response
    {
        (new LoginCodeService())->forgetDevices((int) current_user_id());
        flash('success', 'Every trusted browser was removed. Each one, this one too, will ask for a sign-in code next time.');

        return redirect(route('account') . '#trusted-browsers');
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $old Never include passwords.
     */
    private function backWithErrors(array $errors, array $old = []): Response
    {
        flash('_errors', $errors);
        flash('_old_input', $old);

        return redirect(route('account'));
    }
}
