<?php

namespace App\ClubJapo\Auth;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DiscourseConnectService
{
    public function start(string $returnUrl): string
    {
        $this->ensureConfigured();

        $nonce = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $now = now();

        DB::table('discourse_connect_nonces')->insert([
            'nonce_hash' => hash('sha256', $nonce),
            'expires_at' => $now->copy()->addMinutes($this->nonceTtl()),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = http_build_query([
            'nonce' => $nonce,
            'return_sso_url' => $returnUrl,
        ], '', '&', PHP_QUERY_RFC3986);
        $sso = base64_encode($payload);
        $sig = hash_hmac('sha256', $sso, $this->secret());

        return $this->baseUrl().'/session/sso_provider?'.http_build_query([
            'sso' => $sso,
            'sig' => $sig,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return array{external_id:string,email:string,username:?string,name:?string,avatar_url:?string}
     */
    public function verify(string $sso, string $signature): array
    {
        $this->ensureConfigured();

        if (! preg_match('/\A[a-f0-9]{64}\z/', $signature)
            || ! hash_equals(hash_hmac('sha256', $sso, $this->secret()), $signature)) {
            throw new RuntimeException('invalid_signature');
        }

        $decoded = base64_decode($sso, true);
        if ($decoded === false || $decoded === '' || strlen($decoded) > 8192) {
            throw new RuntimeException('invalid_payload');
        }

        $payload = $this->parsePayload($decoded);
        if (($payload['failed'] ?? null) === 'true') {
            throw new RuntimeException('authentication_failed');
        }

        $nonce = $payload['nonce'] ?? null;
        $externalId = $payload['external_id'] ?? null;
        $email = $payload['email'] ?? null;
        if (! is_string($nonce) || ! preg_match('/\A[-_A-Za-z0-9]{40,64}\z/', $nonce)
            || ! is_string($externalId) || $externalId === '' || strlen($externalId) > 191
            || ! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            throw new RuntimeException('invalid_claims');
        }

        // Atomic consume: a nonce cannot be accepted twice, including concurrent callbacks.
        $consumed = DB::table('discourse_connect_nonces')
            ->where('nonce_hash', hash('sha256', $nonce))
            ->whereNull('consumed_at')
            ->where('expires_at', '>=', now())
            ->update(['consumed_at' => now(), 'updated_at' => now()]);

        if ($consumed !== 1) {
            throw new RuntimeException('invalid_or_replayed_nonce');
        }

        return [
            'external_id' => $externalId,
            'email' => Str::lower($email),
            'username' => $this->optional($payload, 'username', 255),
            'name' => $this->optional($payload, 'name', 255),
            'avatar_url' => $this->optionalUrl($payload, 'avatar_url'),
        ];
    }

    private function parsePayload(string $query): array
    {
        $result = [];
        foreach (explode('&', $query) as $pair) {
            [$rawKey, $rawValue] = array_pad(explode('=', $pair, 2), 2, '');
            $key = rawurldecode($rawKey);
            if ($key === '' || isset($result[$key])) {
                throw new RuntimeException('invalid_payload');
            }
            $result[$key] = rawurldecode($rawValue);
        }

        return $result;
    }

    private function optional(array $payload, string $key, int $max): ?string
    {
        $value = $payload[$key] ?? null;

        return is_string($value) && $value !== '' && strlen($value) <= $max ? $value : null;
    }

    private function optionalUrl(array $payload, string $key): ?string
    {
        $value = $this->optional($payload, $key, 2048);

        return $value && filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }

    private function ensureConfigured(): void
    {
        if (! config('clubjapo.enabled') || $this->baseUrl() === '' || $this->secret() === '') {
            throw new RuntimeException('discourse_connect_not_configured');
        }
    }

    private function baseUrl(): string
    {
        return (string) config('clubjapo.base_url');
    }

    private function secret(): string
    {
        return (string) config('clubjapo.secret');
    }

    private function nonceTtl(): int
    {
        return max(1, min(30, (int) config('clubjapo.nonce_ttl_minutes', 10)));
    }
}
