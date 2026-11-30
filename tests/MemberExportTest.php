<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\ForbiddenException;
use App\Services\MemberRecordsService;
use App\Services\RbacService;
use PHPUnit\Framework\TestCase;

/** Member records: Download CSV, Download PDF and Print. Personal data, so only those who may export reports. Needs the seeded database. */
final class MemberExportTest extends TestCase
{
    // Each export writes an audit entry; the transaction leaves the database as it was.
    protected function setUp(): void
    {
        Database::connection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (Database::connection()->inTransaction()) {
            Database::connection()->rollBack();
        }

        unset($_SESSION['user_id']);
        RbacService::clearCache();
    }

    public function testTheMswHeadGetsEveryMatchingMemberAsCsv(): void
    {
        $this->signIn('mswhead@agile.test');
        $all = (int) Database::connection()->query('SELECT COUNT(*) FROM members')->fetchColumn();

        $file = (new MemberRecordsService())->export([], 'csv');
        $lines = array_values(array_filter(explode("\n", trim($file['contents']))));

        $this->assertSame('text/csv; charset=UTF-8', $file['mime']);
        $this->assertStringStartsWith("\xEF\xBB\xBFName,\"Member number\",\"Student number\"", $file['contents'], 'A BOM for Excel, then the header row.');
        $this->assertCount($all + 1, $lines, 'Every member, not just the 20 on one page.');
    }

    public function testFiltersNarrowTheExportAndPdfWorks(): void
    {
        $this->signIn('mswhead@agile.test');
        $service = new MemberRecordsService();

        $officers = $service->export(['type' => 'officer'], 'csv');
        $everyone = $service->export([], 'csv');
        $this->assertLessThan(strlen($everyone['contents']), strlen($officers['contents']));
        $this->assertStringNotContainsString(',General,', $officers['contents'], 'Only officers.');

        $this->assertStringStartsWith('%PDF-', $service->export([], 'pdf')['contents']);
    }

    public function testStaffWhoOnlyViewMembersCannotExport(): void
    {
        $this->signIn('mswmember@agile.test');

        $this->expectException(ForbiddenException::class);
        (new MemberRecordsService())->export([], 'csv');
    }

    public function testOnlyCsvAndPdf(): void
    {
        $this->signIn('mswhead@agile.test');

        $this->expectException(DomainException::class);
        (new MemberRecordsService())->export([], 'xls');
    }

    private function signIn(string $email): void
    {
        $statement = Database::connection()->prepare('SELECT user_id FROM users WHERE email = ?');
        $statement->execute([$email]);
        $_SESSION['user_id'] = (int) $statement->fetchColumn();
        RbacService::clearCache();
    }
}
