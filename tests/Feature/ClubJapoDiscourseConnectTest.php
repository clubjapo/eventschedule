<?php

namespace Tests\Feature;

use App\ClubJapo\Auth\DiscourseConnectService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClubJapoDiscourseConnectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'clubjapo.enabled' => true,
            'clubjapo.base_url' => 'https://foro.clubjapo.com',
            'clubjapo.secret' => 'test-discourse-connect-secret',
        ]);
    }

    public function test_valid_payload_provisions_and_logs_in_a_new_user(): void
    {
        $response = $this->get($this->callbackUrl('42', 'member@clubjapo.test', 'member'));

        $response->assertRedirect(route('clubjapo.access.pending', absolute: false));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'discourse_user_id' => '42',
            'email' => 'member@clubjapo.test',
        ]);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $url = $this->callbackUrl('42', 'member@clubjapo.test', 'member', '0'.str_repeat('0', 63));

        $this->get($url)->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_sign_in_can_return_a_ticket_buyer_to_the_public_event(): void
    {
        $returnTo = '/yptzpslg/example-event/3uRvsN?buy=1';

        $this->get(route('auth.clubjapo', ['return_to' => $returnTo]))
            ->assertRedirectContains('https://foro.clubjapo.com/session/sso_provider');

        $this->assertSame($returnTo, session('url.intended'));
    }

    public function test_sign_in_rejects_an_external_return_url(): void
    {
        $this->get(route('auth.clubjapo', ['return_to' => '//attacker.example']))
            ->assertRedirectContains('https://foro.clubjapo.com/session/sso_provider');

        $this->assertNull(session('url.intended'));
    }

    public function test_sign_in_rejects_a_return_url_on_an_untrusted_host(): void
    {
        $this->get(route('auth.clubjapo', ['return_to' => 'https://attacker.example/steal']))
            ->assertRedirectContains('https://foro.clubjapo.com/session/sso_provider');

        $this->assertNull(session('url.intended'));
    }

    public function test_sign_in_can_return_a_garage_visitor_to_garage_clubjapo_com(): void
    {
        $returnTo = 'https://garage.clubjapo.com/CJ-313019';

        $this->get(route('auth.clubjapo', ['return_to' => $returnTo]))
            ->assertRedirectContains('https://foro.clubjapo.com/session/sso_provider');

        $this->assertSame($returnTo, session('url.intended'));
    }

    public function test_header_partial_is_served_without_an_account_slot_for_garage_public(): void
    {
        $response = $this->get('/partials/clubjapo-header');

        $response->assertOk();
        $response->assertSee('cj-forum-header', false);
        $response->assertDontSee('cj-forum-header__account', false);
        $response->assertDontSee('Entrar con ClubJapo');
    }

    public function test_header_partial_is_not_found_when_clubjapo_mode_is_disabled(): void
    {
        config(['clubjapo.enabled' => false]);

        $this->get('/partials/clubjapo-header')->assertNotFound();
    }

    public function test_clubjapo_homepage_opens_the_public_clubjapo_schedule(): void
    {
        $this->get('/')
            ->assertRedirect(route('role.view_guest', ['subdomain' => 'yptzpslg'], absolute: false));
    }

    public function test_nonce_cannot_be_replayed(): void
    {
        $url = $this->callbackUrl('42', 'member@clubjapo.test', 'member');

        $this->get($url)->assertRedirect(route('clubjapo.access.pending', absolute: false));
        $this->post(route('logout'));
        $this->get($url)->assertRedirect(route('login'));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_existing_external_identity_keeps_the_same_account_when_email_changes(): void
    {
        $user = User::factory()->create([
            'discourse_user_id' => '42',
            'email' => 'before@clubjapo.test',
        ]);

        $this->get($this->callbackUrl('42', 'after@clubjapo.test', 'member'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'after@clubjapo.test']);
    }

    public function test_email_collision_with_unlinked_account_is_rejected(): void
    {
        User::factory()->create(['email' => 'member@clubjapo.test']);

        $this->get($this->callbackUrl('42', 'member@clubjapo.test', 'member'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_regular_clubjapo_member_cannot_access_the_organizer_application(): void
    {
        $member = User::factory()->create(['is_admin' => false]);

        $this->actingAs($member)
            ->get(route('home'))
            ->assertRedirect(route('clubjapo.access.pending', absolute: false));
    }

    public function test_clubjapo_administrator_can_access_the_organizer_application(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertRedirect(route('getting-started', absolute: false));
    }

    private function callbackUrl(string $externalId, string $email, string $username, ?string $signature = null): string
    {
        $start = app(DiscourseConnectService::class)->start(route('auth.clubjapo.callback'));
        parse_str((string) parse_url($start, PHP_URL_QUERY), $requestQuery);
        parse_str((string) base64_decode($requestQuery['sso'], true), $requestPayload);

        $sso = base64_encode(http_build_query([
            'nonce' => $requestPayload['nonce'],
            'external_id' => $externalId,
            'email' => $email,
            'username' => $username,
        ], '', '&', PHP_QUERY_RFC3986));
        $signature ??= hash_hmac('sha256', $sso, 'test-discourse-connect-secret');

        return route('auth.clubjapo.callback', ['sso' => $sso, 'sig' => $signature]);
    }
}
