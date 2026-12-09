<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\FileStorageService;
use App\Services\OfficerPhotoService;

/**
 * Public images: content post images (only the "media" folder, by its random 128-bit id), and the photos officers
 * chose to show on the About page.
 */
final class MediaController
{
    public function show(Request $request, string $id): Response
    {
        $files = new FileStorageService();
        $storedPath = $files->findMedia($id);

        return $storedPath === null
            ? Response::error(Response::HTTP_NOT_FOUND)
            : $files->stream($storedPath, basename($storedPath), true);
    }

    /** An officer's profile photo, for the About page. A 404 unless its owner chose to show it and is a listed officer now. */
    public function officerPhoto(Request $request, string $id): Response
    {
        $storedPath = ctype_digit($id) ? (new OfficerPhotoService())->publicPhoto((int) $id) : null;

        return $storedPath === null
            ? Response::error(Response::HTTP_NOT_FOUND)
            : (new FileStorageService())->stream($storedPath, 'officer.jpg', true);
    }
}
