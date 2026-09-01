<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    /** Serve only objects from the dedicated public-assets bucket via the application domain. */
    public function show(string $path): StreamedResponse
    {
        abort_unless(config('filesystems.default') === 'gcs' && $path !== '' && ! str_contains($path, '..'), 404);

        abort_unless(Storage::disk('gcs')->exists($path), 404);

        return Storage::disk('gcs')->response($path, null, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
