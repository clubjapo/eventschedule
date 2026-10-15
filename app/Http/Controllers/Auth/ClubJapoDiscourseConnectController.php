<?php

namespace App\Http\Controllers\Auth;

use App\ClubJapo\Auth\DiscourseConnectService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ClubJapoDiscourseConnectController extends Controller
{
    public function redirect(Request $request, DiscourseConnectService $service): RedirectResponse
    {
        // A ticket buyer may open the sign-in flow from a public event, and a
        // Garage visitor may open it from garage.clubjapo.com. Only an
        // app-local path or a fully-qualified URL on an explicitly trusted
        // ClubJapo host is retained, so the callback cannot be turned into an
        // open redirect by a crafted query string.
        $returnTo = $request->query('return_to');
        if (is_string($returnTo) && $this->isTrustedReturnTo($returnTo)) {
            $request->session()->put('url.intended', $returnTo);
        }

        try {
            return redirect()->away($service->start(route('auth.clubjapo.callback')));
        } catch (RuntimeException $exception) {
            Log::warning('clubjapo_sso_start_failed', ['reason' => $exception->getMessage()]);

            return redirect()->route('login')->withErrors(['email' => __('messages.invalid_request')]);
        }
    }

    public function callback(Request $request, DiscourseConnectService $service): RedirectResponse
    {
        $request->validate([
            'sso' => ['required', 'string', 'max:12000'],
            'sig' => ['required', 'string', 'size:64'],
        ]);

        try {
            $claims = $service->verify($request->string('sso')->toString(), $request->string('sig')->toString());
            $user = $this->provision($claims);
        } catch (RuntimeException|QueryException $exception) {
            Log::warning('clubjapo_sso_callback_failed', ['reason' => $exception->getMessage()]);

            return redirect()->route('login')->withErrors(['email' => __('messages.invalid_request')]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        AuditService::log(AuditService::AUTH_LOGIN, $user->id, 'User', $user->id, null, null, 'clubjapo_discourse_connect');

        return redirect()->intended(route('home', absolute: false));
    }

    private function isTrustedReturnTo(string $returnTo): bool
    {
        // Local app path: never protocol-relative ("//host/..." is a disguised
        // absolute URL, not a path).
        if (str_starts_with($returnTo, '/') && ! str_starts_with($returnTo, '//')) {
            return true;
        }

        $host = parse_url($returnTo, PHP_URL_HOST);
        $scheme = parse_url($returnTo, PHP_URL_SCHEME);

        return $scheme === 'https' && is_string($host) && in_array($host, config('clubjapo.trusted_return_hosts', []), true);
    }

    /** @param array{external_id:string,email:string,username:?string,name:?string,avatar_url:?string} $claims */
    private function provision(array $claims): User
    {
        $user = User::where('discourse_user_id', $claims['external_id'])->first();
        if ($user) {
            // Email is mutable contact data. Never let a colliding address overwrite another user.
            $emailOwner = User::where('email', $claims['email'])->where('id', '!=', $user->id)->exists();
            $updates = ['name' => $claims['name'] ?: $claims['username'] ?: $user->name];
            if (! $emailOwner) {
                $updates['email'] = $claims['email'];
                $updates['email_verified_at'] = now();
            }
            $user->fill($updates);
            if ($claims['avatar_url'] && ! $user->profile_image_url) {
                $user->profile_image_url = $claims['avatar_url'];
            }
            $user->save();

            return $user;
        }

        $emailOwner = User::where('email', $claims['email'])->first();
        if ($emailOwner) {
            // Deliberately no automatic linking: matching email alone is not proof of account control.
            throw new RuntimeException('email_collision_requires_manual_linking');
        }

        $user = User::create([
            'name' => $claims['name'] ?: $claims['username'] ?: 'ClubJapo user',
            'email' => $claims['email'],
            'email_verified_at' => now(),
            'password' => null,
            'discourse_user_id' => $claims['external_id'],
            'timezone' => 'Europe/Madrid',
            'language_code' => 'es',
            'use_24_hour_time' => true,
        ]);

        // profile_image_url is intentionally not mass assignable.
        $user->profile_image_url = $claims['avatar_url'];
        $user->save();

        return $user;
    }
}
