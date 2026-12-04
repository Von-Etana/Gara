<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\AuthService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function requestOtp(Request $r)
    {
        $d = $r->validate([
            'channel' => 'required|in:phone,email',
            'identifier' => 'required|string|min:4|max:160',
            'purpose' => 'sometimes|in:login,register,recovery',
        ]);

        return $this->auth->requestOtp($d['channel'], $d['identifier'], $d['purpose'] ?? 'login');
    }

    public function verifyOtp(Request $r)
    {
        $d = $r->validate([
            'channel' => 'required|in:phone,email',
            'identifier' => 'required|string|min:4|max:160',
            'code' => 'required|string|min:4|max:12',
            'name' => 'nullable|string|max:80',
            'device_name' => 'nullable|string|max:120',
            'platform' => 'nullable|string|max:40',
        ]);

        return $this->auth->verifyOtp(
            $d['channel'],
            $d['identifier'],
            $d['code'],
            $d['name'] ?? null,
            $d['device_name'] ?? 'Gara Mobile',
            $d['platform'] ?? 'mobile',
        );
    }

    public function refresh(Request $r)
    {
        $d = $r->validate([
            'refresh_token' => 'required|string|min:16',
            'device_name' => 'nullable|string|max:120',
        ]);

        return $this->auth->refresh($d['refresh_token'], $d['device_name'] ?? null);
    }

    public function me(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        return [
            'id' => $op->id,
            'name' => $op->name,
            'workspace' => $op->workspace,
            'roles' => json_decode($op->roles),
            'session_id' => $op->session_id ?? null,
            'profile' => $op->profile ? json_decode($op->profile, true) : [],
        ];
    }

    public function profile(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');
        return ['profile' => $op->profile ? json_decode($op->profile, true) : []];
    }

    public function updateProfile(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');
        $profile = $r->validate([
            'name' => 'sometimes|string|max:100',
            'email' => 'sometimes|nullable|email|max:160',
            'notifications' => 'sometimes|boolean',
            'language' => 'sometimes|string|max:30',
            'service_area' => 'sometimes|nullable|string|max:100',
            'working_hours' => 'sometimes|nullable|string|max:100',
            'safety_enabled' => 'sometimes|boolean',
            'saved_places' => 'sometimes|array|max:20',
            'emergency_contacts' => 'sometimes|array|max:5',
        ]);
        $current = $op->profile ? json_decode($op->profile, true) : [];
        $merged = array_replace($current ?: [], $profile);
        \Illuminate\Support\Facades\DB::table('operators')->where('id', $op->id)->update([
            'name' => $profile['name'] ?? $op->name,
            'profile' => json_encode($merged),
            'updated_at' => now(),
        ]);
        return ['profile' => $merged, 'name' => $profile['name'] ?? $op->name];
    }

    public function sessions(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        return ['sessions' => $this->auth->listSessions($op->id)];
    }

    public function revokeSession(Request $r, string $id)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');
        $this->auth->revokeSession($id, $op->id);

        return ['revoked' => true, 'session_id' => $id];
    }

    public function logout(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');
        if (! empty($op->session_id)) {
            $this->auth->revokeSession($op->session_id, $op->id);
        } else {
            $this->auth->revokeAll($op->id);
        }

        return ['logged_out' => true];
    }
}
