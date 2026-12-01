<?php

declare(strict_types=1);

use App\Services\CredentialService;
use PHPUnit\Framework\TestCase;

/** "Download PDF" and "Print" on My Account: an uploaded picture becomes one PDF page at the card's real size. */
final class CredentialPdfTest extends TestCase
{
    private string $file = '';

    protected function tearDown(): void
    {
        if ($this->file !== '' && is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testAPictureOfAnIdBecomesOneCardSizedPage(): void
    {
        $pdf = (new CredentialService())->asPdf($this->picture(1011, 639), 'digital_id');

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(1, preg_match_all('#/Type\s*/Page[^s]#', $pdf), 'One page.');
        // 85.6 mm wide (242.65 pt); the height follows the picture: 242.65 x 639 / 1011 = 153.37 pt.
        $this->assertMatchesRegularExpression('#MediaBox \[0\.000 0\.000 242\.650 153\.3\d\d\]#', $pdf);
    }

    public function testAPortraitPictureKeepsItsShapeOnAnA4Page(): void
    {
        $pdf = (new CredentialService())->asPdf($this->picture(600, 848), 'certificate');

        // The long side is A4's (841.89 pt) and stands upright: nothing is stretched into landscape.
        $this->assertMatchesRegularExpression('#MediaBox \[0\.000 0\.000 595\.\d+ 841\.890\]#', $pdf);
    }

    public function testAPdfIsReturnedAsItIs(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'cred') . '.pdf';
        file_put_contents($this->file, "%PDF-1.4\n% made by the test\n");

        $this->assertSame("%PDF-1.4\n% made by the test\n", (new CredentialService())->asPdf($this->file, 'certificate'));
    }

    private function picture(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 128, 0, 0));
        $this->file = tempnam(sys_get_temp_dir(), 'cred') . '.png';
        imagepng($image, $this->file);

        return $this->file;
    }
}
