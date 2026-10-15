<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ClubJapoVehicleCollection
{
    /** @return array<int, array{publicId:string,make:string,model:string,generation:?string,trim:?string,year:?int}> */
    public function forUser(User $user): array
    {
        $subject = (string) $user->discourse_user_id;
        $secret = trim((string) config('clubjapo.studio_vehicles_secret'));
        $url = (string) config('clubjapo.studio_api_url');
        if ($subject === '' || $secret === '' || $url === '') {
            throw new RuntimeException('ClubJapo vehicle collection is not configured for this account');
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-Eventschedule-Vehicles-Secret' => $secret])
                ->timeout(4)
                ->get(rtrim($url, '/').'/api/integrations/eventschedule/vehicles', [
                    'discourse_user_id' => $subject,
                ]);
        } catch (\Throwable $exception) {
            report($exception);
            throw new RuntimeException('ClubJapo vehicle collection is temporarily unavailable', 0, $exception);
        }

        if (! $response->successful() || ! is_array($response->json('data'))) {
            throw new RuntimeException('ClubJapo vehicle collection returned an invalid response');
        }

        return collect($response->json('data'))
            ->filter(fn ($vehicle) => is_array($vehicle)
                && is_string($vehicle['publicId'] ?? null)
                && is_string($vehicle['make'] ?? null)
                && is_string($vehicle['model'] ?? null)
                && $vehicle['publicId'] !== ''
                && $vehicle['make'] !== ''
                && $vehicle['model'] !== '')
            ->map(fn ($vehicle) => [
                'publicId' => $vehicle['publicId'],
                'make' => $vehicle['make'],
                'model' => $vehicle['model'],
                'generation' => $vehicle['generation'] ?? null,
                'trim' => $vehicle['trim'] ?? null,
                'year' => isset($vehicle['year']) ? (int) $vehicle['year'] : null,
            ])
            ->values()
            ->all();
    }

    /** @return array{publicId:string,make:string,model:string,generation:?string,trim:?string,year:?int}|null */
    public function findForUser(User $user, string $publicId): ?array
    {
        foreach ($this->forUser($user) as $vehicle) {
            if (hash_equals($vehicle['publicId'], $publicId)) {
                return $vehicle;
            }
        }

        return null;
    }

    /** @return array<int, array{make:string,yearStart:?int,yearEnd:?int}> */
    public function catalogMakes(?int $year): array
    {
        return $this->catalogGet('makes', $year ? ['year' => $year] : []);
    }

    /** @return array<int, string> */
    public function catalogModels(string $make, ?int $year): array
    {
        $query = ['make' => $make];
        if ($year) {
            $query['year'] = $year;
        }

        return $this->catalogGet('models', $query);
    }

    /** @return array<int, array{generation:string,yearStart:?int,yearEnd:?int,bodyType:?string}> */
    public function catalogGenerations(string $make, string $model, ?int $year): array
    {
        $query = ['make' => $make, 'model' => $model];
        if ($year) {
            $query['year'] = $year;
        }

        return $this->catalogGet('generations', $query);
    }

    /** @return array<int, array<string, mixed>> */
    public function catalogEngines(string $make, string $model, string $generation): array
    {
        return $this->catalogGet('engines', ['make' => $make, 'model' => $model, 'generation' => $generation]);
    }

    /** @return array<int, mixed> */
    private function catalogGet(string $path, array $query): array
    {
        $secret = trim((string) config('clubjapo.studio_vehicles_secret'));
        $url = (string) config('clubjapo.studio_api_url');
        if ($secret === '' || $url === '') {
            throw new RuntimeException('ClubJapo vehicle collection is not configured for this account');
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-Eventschedule-Vehicles-Secret' => $secret])
                ->timeout(4)
                ->get(rtrim($url, '/').'/api/integrations/eventschedule/vehicle-catalog/'.$path, $query);
        } catch (\Throwable $exception) {
            report($exception);
            throw new RuntimeException('ClubJapo vehicle catalog is temporarily unavailable', 0, $exception);
        }

        if (! $response->successful() || ! is_array($response->json('data'))) {
            throw new RuntimeException('ClubJapo vehicle catalog returned an invalid response');
        }

        return $response->json('data');
    }

    /**
     * Add a minimal vehicle to the member's canonical Studio collection.
     *
     * The browser never talks to Studio directly: Event Schedule identifies the
     * signed-in Discourse subject and calls Studio with the shared server secret.
     * This makes the new vehicle immediately available to Garage and Studio too.
     *
     * @param array{make:string,model:string,generation?:?string,trim?:?string,year?:?int,catalogEntryId?:?string} $attributes
     * @return array{publicId:string,make:string,model:string,generation:?string,trim:?string,year:?int}
     */
    public function createForUser(User $user, array $attributes): array
    {
        $subject = (string) $user->discourse_user_id;
        $secret = trim((string) config('clubjapo.studio_vehicles_secret'));
        $url = (string) config('clubjapo.studio_api_url');
        if ($subject === '' || $secret === '' || $url === '') {
            throw new RuntimeException('ClubJapo vehicle collection is not configured for this account');
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-Eventschedule-Vehicles-Secret' => $secret])
                ->timeout(5)
                ->post(rtrim($url, '/').'/api/integrations/eventschedule/vehicles', [
                    'discourse_user_id' => $subject,
                    'owner_email' => $user->email,
                    'make' => $attributes['make'],
                    'model' => $attributes['model'],
                    'generation' => $attributes['generation'] ?? null,
                    'trim' => $attributes['trim'] ?? null,
                    'year' => $attributes['year'] ?? null,
                    'catalog_entry_id' => $attributes['catalogEntryId'] ?? null,
                ]);
        } catch (\Throwable $exception) {
            report($exception);
            throw new RuntimeException('ClubJapo vehicle collection is temporarily unavailable', 0, $exception);
        }

        if (! $response->successful() || ! is_array($response->json('data'))) {
            throw new RuntimeException('ClubJapo vehicle collection could not create the vehicle');
        }

        $vehicle = $response->json('data');
        if (! is_string($vehicle['publicId'] ?? null)
            || ! is_string($vehicle['make'] ?? null)
            || ! is_string($vehicle['model'] ?? null)
            || $vehicle['publicId'] === ''
            || $vehicle['make'] === ''
            || $vehicle['model'] === '') {
            throw new RuntimeException('ClubJapo vehicle collection returned an invalid vehicle');
        }

        return [
            'publicId' => $vehicle['publicId'],
            'make' => $vehicle['make'],
            'model' => $vehicle['model'],
            'generation' => $vehicle['generation'] ?? null,
            'trim' => $vehicle['trim'] ?? null,
            'year' => isset($vehicle['year']) ? (int) $vehicle['year'] : null,
        ];
    }
}
