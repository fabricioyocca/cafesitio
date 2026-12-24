<?php

namespace App\Http\Controllers;

use App\Services\BackupManager;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The route is registered inside the admin panel, so only administrators reach it.
 */
class BackupDownloadController extends Controller
{
    public function __invoke(string $name, BackupManager $backups): BinaryFileResponse
    {
        $backup = $backups->all()->firstWhere('name', $name) ?? abort(404);

        return response()->download($backup['path'], headers: ['Cache-Control' => 'no-store, private']);
    }
}
