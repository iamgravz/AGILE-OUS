<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\CommitteeRepository;
use App\Models\EmailDraftAttachmentRepository;
use App\Models\EmailDraftRepository;
use DomainException;

/** Announcement emails, for email.compose. Sending queues one notification per recipient. */
final class EmailDraftService
{
    public const GROUPS = ['all_members' => 'All members', 'officers' => 'Officers', 'applicants' => 'Applicants being processed'];

    /** Attachments go with every copy, so they stay small: Gmail refuses an email over 25 MB. */
    public const MAX_ATTACHMENTS = 5;
    public const MAX_ATTACHMENTS_MB = 10;
    public const ATTACHMENT_TYPES = ['pdf', 'jpg', 'jpeg', 'png'];

    public function __construct(
        private readonly EmailDraftRepository $drafts = new EmailDraftRepository(),
        private readonly NotificationService $notifications = new NotificationService(),
    ) {
    }

    /**
     * A photo for an announcement, stored with the other public media (JPG or PNG, the usual size limit). The email
     * shows it from the site's own address, which TemplateRenderer makes absolute when the email is built.
     *
     * @param array<string, mixed> $file
     */
    public function uploadImage(array $file): string
    {
        authorize('email.compose');

        $path = (new FileStorageService())->store($file, 'media', ['jpg', 'jpeg', 'png'])['stored_path'];
        AuditService::log('email_draft.image_uploaded', 'email_draft');

        return media_url($path);
    }

    /** @return list<array<string, mixed>> */
    public function attachments(int $draftId): array
    {
        authorize('email.compose');

        return (new EmailDraftAttachmentRepository())->forDraft($draftId);
    }

    /**
     * Adds files to a draft that has not been sent, and removes the ones asked for. All or nothing: a file that is
     * refused, or one too many, leaves the draft's attachments as they were.
     *
     * @param list<array<string, mixed>> $uploads entries shaped like $_FILES
     * @param list<int> $remove attachment ids
     */
    public function changeAttachments(int $draftId, array $uploads, array $remove): void
    {
        authorize('email.compose');

        if ($uploads === [] && $remove === []) {
            return;
        }

        $this->assertDraft($this->find($draftId));
        $repository = new EmailDraftAttachmentRepository();
        $files = new FileStorageService();
        $kept = array_values(array_filter($repository->forDraft($draftId), static fn (array $a): bool => !in_array((int) $a['attachment_id'], $remove, true)));

        if (count($kept) + count($uploads) > self::MAX_ATTACHMENTS) {
            throw new DomainException('An email can have up to ' . self::MAX_ATTACHMENTS . ' attachments.');
        }

        $checked = array_map(static fn (array $upload): array => $files->validate($upload, self::ATTACHMENT_TYPES), $uploads);
        $total = array_sum(array_column($kept, 'size_bytes')) + array_sum(array_column($checked, 'size_bytes'));

        if ($total > self::MAX_ATTACHMENTS_MB * 1024 * 1024) {
            throw new DomainException('Attachments can total up to ' . self::MAX_ATTACHMENTS_MB . ' MB, because every person receives a copy.');
        }

        Database::transaction(function () use ($draftId, $uploads, $remove, $repository, $files): void {
            foreach ($repository->forDraft($draftId) as $attachment) {
                if (in_array((int) $attachment['attachment_id'], $remove, true)) {
                    $repository->delete((int) $attachment['attachment_id']);
                    AuditService::log('email_draft.attachment_removed', 'email_draft', $draftId, ['name' => $attachment['original_name']]);
                }
            }

            foreach ($uploads as $upload) {
                $stored = $files->store($upload, 'email', self::ATTACHMENT_TYPES);
                $repository->insert(['draft_id' => $draftId] + $stored);
                AuditService::log('email_draft.attachment_added', 'email_draft', $draftId, ['name' => $stored['original_name']]);
            }
        });
    }

    /** @return array{data: list<array<string, mixed>>, total: int, page: int, perPage: int, lastPage: int} */
    public function list(int $page): array
    {
        authorize('email.compose');

        return $this->drafts->listWithAuthors($page);
    }

    /** @return array<string, mixed> */
    public function find(int $id): array
    {
        authorize('email.compose');

        return $this->drafts->find($id) ?? throw new DomainException('This draft no longer exists.');
    }

    /** @return array<string, string> target value => name */
    public function targets(): array
    {
        $targets = self::GROUPS;

        foreach ((new CommitteeRepository())->options() as $committee) {
            $targets['committee:' . (int) $committee['committee_id']] = $committee['name'] . ' Committee';
        }

        return $targets;
    }

    public function targetLabel(string $target): string
    {
        return $this->targets()[$target] ?? $target;
    }

    public function create(string $subject, string $body, string $target): int
    {
        authorize('email.compose');
        [$subject, $body] = $this->validated($subject, $body, $target);

        $id = $this->drafts->insert(['subject' => $subject, 'body_html' => $body, 'target_group' => $target, 'status' => 'draft', 'created_by' => current_user_id()]);
        AuditService::log('email_draft.created', 'email_draft', $id, ['target' => $target]);

        return $id;
    }

    public function update(int $id, string $subject, string $body, string $target): void
    {
        authorize('email.compose');
        [$subject, $body] = $this->validated($subject, $body, $target);

        $this->assertDraft($this->find($id));
        $this->drafts->update($id, ['subject' => $subject, 'body_html' => $body, 'target_group' => $target]);
        AuditService::log('email_draft.updated', 'email_draft', $id, ['target' => $target]);
    }

    public function recipientCount(string $target): int
    {
        authorize('email.compose');

        return count($this->drafts->recipients($target));
    }

    /** @return int How many emails were queued. */
    public function send(int $id): int
    {
        authorize('email.compose');

        return Database::transaction(function () use ($id): int {
            $draft = $this->drafts->findForUpdate($id) ?? throw new DomainException('This draft no longer exists.');
            $this->assertDraft($draft);
            $recipients = $this->drafts->recipients($draft['target_group']);

            if ($recipients === []) {
                throw new DomainException('This group has no one to email yet.');
            }

            // The queue adds the draft's attachments to each copy (EmailQueueService::attachmentsFor()).
            $payload = ['subject' => $draft['subject'], 'body_html' => $draft['body_html'], 'announcement' => true, 'draft_id' => $id];

            foreach ($recipients as $person) {
                if ($person['user_id'] !== null) {
                    $this->notifications->notify((int) $person['user_id'], 'ANNOUNCEMENT', $payload, null, ['email']);
                } else {
                    $this->notifications->notifyEmail($person['email'], 'ANNOUNCEMENT', $payload + ['name' => $person['first_name']]);
                }
            }

            $this->drafts->update($id, ['status' => 'sent', 'sent_at' => date('Y-m-d H:i:s')]);
            AuditService::log('email_draft.sent', 'email_draft', $id, ['target' => $draft['target_group'], 'recipients' => count($recipients)]);

            return count($recipients);
        });
    }

    /** @return array{0: string, 1: string} */
    private function validated(string $subject, string $body, string $target): array
    {
        $subject = trim($subject);
        $body = (new HtmlSanitizer())->clean($body);

        if ($subject === '' || mb_strlen($subject) > 200) {
            throw new DomainException('Please write a subject of up to 200 characters.');
        }

        if (trim(strip_tags($body)) === '' && !str_contains($body, '<img')) {
            throw new DomainException('Please write the message.');
        }

        if (!array_key_exists($target, $this->targets())) {
            throw new DomainException('Please choose who to send this to.');
        }

        return [$subject, $body];
    }

    /** @param array<string, mixed> $draft */
    private function assertDraft(array $draft): void
    {
        if ($draft['status'] !== 'draft') {
            throw new DomainException('This email was already sent, so it cannot be changed or sent again.');
        }
    }
}
