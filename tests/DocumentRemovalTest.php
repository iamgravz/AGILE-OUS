<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\UserRepository;
use App\Services\ApplicationDocumentService;
use App\Services\FileStorageService;
use App\Services\MembershipService;
use PHPUnit\Framework\TestCase;

/**
 * Removing a document takes its earlier versions and every file with it. Files live in the test's temporary storage
 * folder (STORAGE_DIR), never in the project's storage/. Database rows roll back.
 */
final class DocumentRemovalTest extends TestCase
{
    public function testADocumentGoesWithItsVersionsAndTheirFiles(): void
    {
        $files = new FileStorageService();
        $current = $files->storeContents('%PDF-1.4 current', 'applications', 'pdf');
        $older = $files->storeContents('%PDF-1.4 older', 'applications', 'pdf');
        $this->assertStringContainsString('agile_test_storage_', $files->path($current), 'The test writes only to its temporary folder.');

        $sentinel = new RuntimeException('Roll back the test.');

        try {
            Database::transaction(function () use ($current, $older, $files, $sentinel): void {
                $db = Database::connection();
                $userId = (int) (new UserRepository())->findByEmail('nomember@agile.test')['user_id'];
                $db->prepare("INSERT INTO membership_applications (user_id, tracking_code, status, wizard_step) VALUES (?, ?, 'draft', 5)")
                    ->execute([$userId, MembershipService::generateTrackingCode()]);
                $applicationId = (int) $db->lastInsertId();
                $db->prepare("INSERT INTO application_documents (application_id, doc_type, original_name, stored_path, mime_type, size_bytes, version_no) VALUES (?, 'cor', 'cor.pdf', ?, 'application/pdf', 16, 2)")
                    ->execute([$applicationId, $current]);
                $documentId = (int) $db->lastInsertId();
                $db->prepare("INSERT INTO document_versions (document_id, version_no, original_name, stored_path, mime_type, size_bytes, verification_status, uploaded_at) VALUES (?, 1, 'cor.pdf', ?, 'application/pdf', 14, 'needs_correction', NOW())")
                    ->execute([$documentId, $older]);
                $_SESSION['user_id'] = $userId;

                (new ApplicationDocumentService())->remove($db->query("SELECT * FROM application_documents WHERE document_id = {$documentId}")->fetch(PDO::FETCH_ASSOC));

                $this->assertSame(0, (int) $db->query("SELECT COUNT(*) FROM application_documents WHERE document_id = {$documentId}")->fetchColumn());
                $this->assertSame(0, (int) $db->query("SELECT COUNT(*) FROM document_versions WHERE document_id = {$documentId}")->fetchColumn());
                $this->assertFileDoesNotExist($files->path($current));
                $this->assertFileDoesNotExist($files->path($older));

                throw $sentinel;
            });
        } catch (RuntimeException $exception) {
            if ($exception !== $sentinel) {
                throw $exception;
            }
        } finally {
            unset($_SESSION['user_id']);
        }
    }
}
