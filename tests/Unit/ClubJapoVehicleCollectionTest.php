<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\ClubJapoVehicleCollection;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ClubJapoVehicleCollectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'clubjapo.studio_api_url' => 'https://studio.clubjapo.test',
            'clubjapo.studio_vehicles_secret' => 'test-shared-secret',
        ]);
    }

    public function test_uses_forum_subject_and_returns_only_the_selected_owned_vehicle(): void
    {
        Http::fake([
            'studio.clubjapo.test/*' => Http::response(['data' => [
                ['publicId' => 'CJ-123456', 'make' => 'Honda', 'model' => 'Civic', 'year' => 2003],
                ['publicId' => 'CJ-654321', 'make' => 'Toyota', 'model' => 'Supra', 'year' => 1998],
            ]]),
        ]);
        $user = new User;
        $user->discourse_user_id = '42';

        $vehicle = app(ClubJapoVehicleCollection::class)->findForUser($user, 'CJ-654321');

        $this->assertSame('Toyota', $vehicle['make']);
        Http::assertSent(fn ($request) => $request->url() ===
            'https://studio.clubjapo.test/api/integrations/eventschedule/vehicles?discourse_user_id=42'
            && $request->hasHeader('X-Eventschedule-Vehicles-Secret', 'test-shared-secret'));
        $this->assertNull(app(ClubJapoVehicleCollection::class)->findForUser($user, 'CJ-000000'));
    }

    public function test_does_not_fall_back_to_email_when_forum_identity_is_missing(): void
    {
        Http::fake();
        $user = new User;
        $user->email = 'someone@clubjapo.test';

        $this->expectException(RuntimeException::class);
        app(ClubJapoVehicleCollection::class)->forUser($user);
    }

    public function test_api_failure_does_not_turn_into_an_empty_collection(): void
    {
        Http::fake(['studio.clubjapo.test/*' => Http::response(['error' => 'unavailable'], 503)]);
        $user = new User;
        $user->discourse_user_id = '42';

        $this->expectException(RuntimeException::class);
        app(ClubJapoVehicleCollection::class)->forUser($user);
    }

    public function test_creates_a_vehicle_in_the_canonical_collection_for_the_forum_subject(): void
    {
        Http::fake([
            'studio.clubjapo.test/*' => Http::response(['data' => [
                'publicId' => 'CJ-456789',
                'make' => 'Mazda',
                'model' => 'MX-5',
                'generation' => 'NA',
                'year' => 1993,
            ]], 201),
        ]);
        $user = new User;
        $user->discourse_user_id = '42';
        $user->email = 'member@clubjapo.test';

        $vehicle = app(ClubJapoVehicleCollection::class)->createForUser($user, [
            'make' => 'Mazda',
            'model' => 'MX-5',
            'generation' => 'NA',
            'year' => 1993,
        ]);

        $this->assertSame('CJ-456789', $vehicle['publicId']);
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'https://studio.clubjapo.test/api/integrations/eventschedule/vehicles'
            && $request->hasHeader('X-Eventschedule-Vehicles-Secret', 'test-shared-secret')
            && $request['discourse_user_id'] === '42'
            && $request['owner_email'] === 'member@clubjapo.test'
            && $request['make'] === 'Mazda'
            && $request['model'] === 'MX-5');
    }

    public function test_creating_from_the_catalog_forwards_the_catalog_entry_id(): void
    {
        Http::fake([
            'studio.clubjapo.test/*' => Http::response(['data' => [
                'publicId' => 'CJ-111222',
                'make' => 'Honda',
                'model' => 'Civic',
                'generation' => 'EP3',
                'trim' => '2.0 Type R',
                'year' => 2003,
            ]], 201),
        ]);
        $user = new User;
        $user->discourse_user_id = '42';
        $user->email = 'member@clubjapo.test';

        $vehicle = app(ClubJapoVehicleCollection::class)->createForUser($user, [
            'make' => 'Honda',
            'model' => 'Civic',
            'generation' => 'EP3',
            'catalogEntryId' => 'honda:civic:ep3-hatchback-vii:k20a2-2-0-type-r',
        ]);

        $this->assertSame('CJ-111222', $vehicle['publicId']);
        Http::assertSent(fn ($request) => $request['catalog_entry_id'] === 'honda:civic:ep3-hatchback-vii:k20a2-2-0-type-r');
    }

    public function test_catalog_lookups_call_the_read_only_catalog_bridge(): void
    {
        Http::fake([
            'studio.clubjapo.test/api/integrations/eventschedule/vehicle-catalog/makes*' => Http::response(['data' => [['make' => 'Honda']]]),
            'studio.clubjapo.test/api/integrations/eventschedule/vehicle-catalog/models*' => Http::response(['data' => ['Civic']]),
            'studio.clubjapo.test/api/integrations/eventschedule/vehicle-catalog/generations*' => Http::response(['data' => [['generation' => 'EP3']]]),
            'studio.clubjapo.test/api/integrations/eventschedule/vehicle-catalog/engines*' => Http::response(['data' => [['id' => 'x', 'engine' => '2.0 Type R']]]),
        ]);

        $collection = app(ClubJapoVehicleCollection::class);
        $this->assertSame([['make' => 'Honda']], $collection->catalogMakes(2003));
        $this->assertSame(['Civic'], $collection->catalogModels('Honda', 2003));
        $this->assertSame([['generation' => 'EP3']], $collection->catalogGenerations('Honda', 'Civic', 2003));
        $this->assertSame([['id' => 'x', 'engine' => '2.0 Type R']], $collection->catalogEngines('Honda', 'Civic', 'EP3'));

        Http::assertSent(fn ($request) => str_contains($request->url(), '/vehicle-catalog/makes')
            && $request->hasHeader('X-Eventschedule-Vehicles-Secret', 'test-shared-secret'));
    }
}
