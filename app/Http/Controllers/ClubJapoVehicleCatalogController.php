<?php

namespace App\Http\Controllers;

use App\Services\ClubJapoVehicleCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Read-only proxy onto Studio's local vehicle catalog, so the "add a car"
 * flow here offers the same make → model → generation → engine pickers as
 * Studio instead of free-text fields. The catalog itself has no owner or
 * secrets, so every method here only needs the caller to be a signed-in
 * ClubJapo member (not vehicle ownership).
 */
class ClubJapoVehicleCatalogController extends Controller
{
    private function requireEnabled(Request $request): void
    {
        abort_unless(config('clubjapo.enabled'), 404);
        abort_unless($request->user() && $request->user()->discourse_user_id, 403);
    }

    private function year(Request $request): ?int
    {
        $year = $request->query('year');

        return $year !== null && $year !== '' ? (int) $year : null;
    }

    private function fail(RuntimeException $exception, string $context): JsonResponse
    {
        Log::warning('clubjapo_vehicle_catalog_failed', [
            'context' => $context,
            'reason' => $exception->getMessage(),
        ]);

        return response()->json([
            'message' => 'No hemos podido consultar el catálogo. Inténtalo de nuevo en unos minutos.',
        ], 503);
    }

    public function makes(Request $request, ClubJapoVehicleCollection $collection): JsonResponse
    {
        $this->requireEnabled($request);

        try {
            return response()->json(['data' => $collection->catalogMakes($this->year($request))]);
        } catch (RuntimeException $exception) {
            return $this->fail($exception, 'makes');
        }
    }

    public function models(Request $request, ClubJapoVehicleCollection $collection): JsonResponse
    {
        $this->requireEnabled($request);
        $make = trim((string) $request->query('make'));
        abort_if($make === '', 400, 'make es obligatorio');

        try {
            return response()->json(['data' => $collection->catalogModels($make, $this->year($request))]);
        } catch (RuntimeException $exception) {
            return $this->fail($exception, 'models');
        }
    }

    public function generations(Request $request, ClubJapoVehicleCollection $collection): JsonResponse
    {
        $this->requireEnabled($request);
        $make = trim((string) $request->query('make'));
        $model = trim((string) $request->query('model'));
        abort_if($make === '' || $model === '', 400, 'make y model son obligatorios');

        try {
            return response()->json(['data' => $collection->catalogGenerations($make, $model, $this->year($request))]);
        } catch (RuntimeException $exception) {
            return $this->fail($exception, 'generations');
        }
    }

    public function engines(Request $request, ClubJapoVehicleCollection $collection): JsonResponse
    {
        $this->requireEnabled($request);
        $make = trim((string) $request->query('make'));
        $model = trim((string) $request->query('model'));
        $generation = trim((string) $request->query('generation'));
        abort_if($make === '' || $model === '' || $generation === '', 400, 'make, model y generation son obligatorios');

        try {
            return response()->json(['data' => $collection->catalogEngines($make, $model, $generation)]);
        } catch (RuntimeException $exception) {
            return $this->fail($exception, 'engines');
        }
    }
}
