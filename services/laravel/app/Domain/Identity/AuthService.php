<?php

namespace App\Domain\Identity;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuthService
{
    public function normalizeIdentifier(string $channel, string $identifier): string
    {
        $clean = trim($identifier);
        if ($channel === 'email') {
            return strtolower($clean);
        }

        // Normalize Nigerian local phone numbers (080... -> +23480...) or E.164
        $digits = preg_replace('/[^\d+]/', '', $clean) ?? '';
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '+234'.substr($digits, 1);
        }
        if (! str_starts_with($digits, '+') && strlen($digits) === 10) {
            return '+234'.$digits;
        }

        return str_starts_with($digits, '+') ? $digits : '+'.$digits;
    }

    public function requestOtp(string $channel, string $identifier, string $purpose = 'login'): array
    {
        $normalized = $this->normalizeIdentifier($channel, $identifier);
        abort_if(strlen($normalized) < 5, 422, 'Enter a valid phone number or email address.');

        $code = (string) random_int(100000, 999999);
        $expires = now()->addMinutes(10);

        DB::table('otp_challenges')->insert([
            'channel' => $channel,
            'identifier' => $normalized,
            'code_hash' => hash('sha256', $normalized.'|'.$code),
            'purpose' => $purpose,
            'attempts' => 0,
            'expires_at' => $expires,
            'created_at' => now(),
        ]);

        $response = [
            'channel' => $channel,
            'identifier' => $this->maskIdentifier($channel, $normalized),
            'expires_in' => 600,
        ];

        if (app()->environment('local', 'testing')) {
            $response['dev_code'] = $code;
        }

        return $response;
    }

    public function verifyOtp(
        string $channel,
        string $identifier,
        string $code,
        ?string $name = null,
        string $deviceName = 'Gara Mobile',
        string $platform = 'mobile',
    ): array {
        $normalized = $this->normalizeIdentifier($channel, $identifier);

        return DB::transaction(function () use ($channel, $normalized, $code, $name, $deviceName, $platform) {
            $challenge = DB::table('otp_challenges')
                ->where('channel', $channel)
                ->where('identifier', $normalized)
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            abort_unless($challenge, 422, 'Request a new verification code.');
            abort_if(strtotime($challenge->expires_at) < now()->timestamp, 422, 'Verification code expired.');
            abort_if($challenge->attempts >= 5, 429, 'Too many verification attempts. Request a new code.');

            $expected = hash('sha256', $normalized.'|'.trim($code));
            if (! hash_equals($challenge->code_hash, $expected)) {
                DB::table('otp_challenges')
                    ->where('id', $challenge->id)
                    ->increment('attempts');
                abort(422, 'Invalid verification code.');
            }

            DB::table('otp_challenges')
                ->where('id', $challenge->id)
                ->update(['consumed_at' => now()]);

            $identity = DB::table('auth_identities')
                ->where('identifier', $normalized)
                ->first();

            if ($identity) {
                DB::table('auth_identities')
                    ->where('id', $identity->id)
                    ->update(['verified_at' => now(), 'updated_at' => now()]);
                $operator = DB::table('operators')->where('id', $identity->operator_id)->first();
            } else {
                $displayName = trim((string) $name) ?: ($channel === 'email' ? explode('@', $normalized)[0] : 'Gara Rider');
                $legacyToken = Str::random(60);
                $operatorId = DB::table('operators')->insertGetId([
                    'workspace' => 'ng-prod',
                    'referral_code' => Str::upper(Str::random(10)),
                    'name' => $displayName,
                    'roles' => json_encode(['Customer']),
                    'token_hash' => hash('sha256', $legacyToken),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('auth_identities')->insert([
                    'operator_id' => $operatorId,
                    'channel' => $channel,
                    'identifier' => $normalized,
                    'verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $operator = DB::table('operators')->where('id', $operatorId)->first();
            }

            return $this->issueSession($operator, $deviceName, $platform);
        });
    }

    public function refresh(string $refreshToken, ?string $deviceName = null): array
    {
        $hash = hash('sha256', $refreshToken);

        return DB::transaction(function () use ($hash, $deviceName) {
            $session = DB::table('user_sessions')
                ->where('refresh_token_hash', $hash)
                ->lockForUpdate()
                ->first();

            abort_unless($session, 401, 'Invalid refresh token.');
            abort_if($session->revoked_at !== null, 401, 'Session has been revoked.');
            abort_if(strtotime($session->refresh_expires_at) < now()->timestamp, 401, 'Refresh token expired.');

            $operator = DB::table('operators')->where('id', $session->operator_id)->first();
            abort_unless($operator, 401, 'Account unavailable.');

            $accessToken = 'gara_at_'.Str::random(54);
            $newRefresh = 'gara_rt_'.Str::random(54);
            $accessExpires = now()->addMinutes(60);
            $refreshExpires = now()->addDays(30);

            DB::table('user_sessions')->where('id', $session->id)->update([
                'device_name' => $deviceName ?: $session->device_name,
                'access_token_hash' => hash('sha256', $accessToken),
                'refresh_token_hash' => hash('sha256', $newRefresh),
                'access_expires_at' => $accessExpires,
                'refresh_expires_at' => $refreshExpires,
                'last_used_at' => now(),
            ]);

            return [
                'session_id' => $session->id,
                'token' => $accessToken,
                'access_token' => $accessToken,
                'refresh_token' => $newRefresh,
                'expires_in' => 3600,
                'account' => [
                    'id' => $operator->id,
                    'name' => $operator->name,
                    'workspace' => $operator->workspace,
                    'roles' => json_decode($operator->roles),
                ],
            ];
        });
    }

    public function resolveFromBearer(?string $bearerToken): ?object
    {
        if (! $bearerToken) {
            return null;
        }

        $hash = hash('sha256', $bearerToken);
        $session = DB::table('user_sessions')
            ->where('access_token_hash', $hash)
            ->first();

        if ($session) {
            if ($session->revoked_at !== null || strtotime($session->access_expires_at) < now()->timestamp) {
                return null;
            }
            $operator = DB::table('operators')->where('id', $session->operator_id)->first();
            if ($operator) {
                DB::table('user_sessions')->where('id', $session->id)->update(['last_used_at' => now()]);
                $operator->session_id = $session->id;
            }

            return $operator;
        }

        return DB::table('operators')->where('token_hash', $hash)->first();
    }

    public function listSessions(int $operatorId): array
    {
        return DB::table('user_sessions')
            ->where('operator_id', $operatorId)
            ->orderByDesc('created_at')
            ->get(['id', 'device_name', 'platform', 'last_used_at', 'revoked_at', 'access_expires_at', 'created_at'])
            ->all();
    }

    public function revokeSession(string $sessionId, int $operatorId): void
    {
        $updated = DB::table('user_sessions')
            ->where('id', $sessionId)
            ->where('operator_id', $operatorId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        abort_unless($updated, 404, 'Active session not found.');
    }

    public function revokeAll(int $operatorId): void
    {
        DB::table('user_sessions')
            ->where('operator_id', $operatorId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    private function issueSession(object $operator, string $deviceName, string $platform): array
    {
        $sessionId = (string) Str::uuid();
        $accessToken = 'gara_at_'.Str::random(54);
        $refreshToken = 'gara_rt_'.Str::random(54);

        DB::table('user_sessions')->insert([
            'id' => $sessionId,
            'operator_id' => $operator->id,
            'device_name' => Str::limit($deviceName, 120, ''),
            'platform' => Str::limit($platform, 40, ''),
            'access_token_hash' => hash('sha256', $accessToken),
            'refresh_token_hash' => hash('sha256', $refreshToken),
            'access_expires_at' => now()->addMinutes(60),
            'refresh_expires_at' => now()->addDays(30),
            'last_used_at' => now(),
            'created_at' => now(),
        ]);

        return [
            'session_id' => $sessionId,
            'token' => $accessToken,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in' => 3600,
            'account' => [
                'id' => $operator->id,
                'name' => $operator->name,
                'workspace' => $operator->workspace,
                'roles' => json_decode($operator->roles),
            ],
        ];
    }

    private function maskIdentifier(string $channel, string $value): string
    {
        if ($channel === 'email' && str_contains($value, '@')) {
            [$user, $domain] = explode('@', $value, 2);

            return substr($user, 0, min(2, strlen($user))).'***@'.$domain;
        }

        return strlen($value) > 6
            ? substr($value, 0, 4).'****'.substr($value, -3)
            : $value;
    }
}
