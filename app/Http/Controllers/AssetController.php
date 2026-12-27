<?php

namespace App\Http\Controllers;

use App\Utils\ImageUtils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AssetController extends Controller
{
    /** Serve only objects from the dedicated public-assets bucket via the application domain. */
    public function show(Request $request, string $path): Response
    {
        abort_unless(config('filesystems.default') === 'gcs' && $path !== '' && ! str_contains($path, '..'), 404);

        abort_unless(Storage::disk('gcs')->exists($path), 404);

        $headers = ['Cache-Control' => 'public, max-age=31536000, immutable'];

        // Light copy of a flyer. The original stays in the bucket, and the CDN keeps
        // the copy, so it is converted only when the CDN does not have it.
        if ($request->query('w') === (string) ImageUtils::LIGHT_WIDTH && ImageUtils::hasLightCopy($path)) {
            $jpeg = ImageUtils::lightJpeg(Storage::disk('gcs')->get($path));
            if ($jpeg !== null) {
                return response($jpeg, 200, $headers + ['Content-Type' => 'image/jpeg']);
            }
        }

        return Storage::disk('gcs')->response($path, null, $headers);
    }
}
