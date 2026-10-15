<?php

namespace App\Http\Controllers;

use App\Services\ClubJapoVehicleCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ClubJapoVehicleController extends Controller
{
    /**
     * Creates a vehicle in Studio's canonical collection on behalf of the
     * authenticated ClubJapo member. This endpoint deliberately has no vehicle
     * ownership fields: those are derived from the current Discourse identity.
     */
    public function store(Request $request, ClubJapoVehicleCollection $collection): JsonResponse
    {
        abort_unless(config('clubjapo.enabled'), 404);

        $user = $request->user();
        abort_unless($user && $user->discourse_user_id, 403);

        $data = $request->validate([
            'make' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:80'],
            'generation' => ['nullable', 'string', 'max:80'],
            'trim' => ['nullable', 'string', 'max:80'],
            'year' => ['nullable', 'integer', 'between:1900,'.(now()->year + 1)],
            // Set only by the catalog picker (make/model/generation double as the
            // lookup context Studio needs to confirm the entry) — never typed by
            // hand, so it stays out of the manual "no lo encuentro" fallback path.
            'catalog_entry_id' => ['nullable', 'string', 'max:200'],
        ]);
        if (! empty($data['catalog_entry_id'])) {
            $data['catalogEntryId'] = $data['catalog_entry_id'];
        }

        try {
            $vehicle = $collection->createForUser($user, $data);
        } catch (RuntimeException $exception) {
            Log::warning('clubjapo_vehicle_create_failed', [
                'user_id' => $user->id,
                'reason' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'No hemos podido guardar tu coche. Inténtalo de nuevo en unos minutos.',
            ], 503);
        }

        return response()->json(['data' => $vehicle], 201);
    }
}
