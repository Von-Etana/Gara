<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Dispatch\DispatchEngine;
use App\Domain\Identity\AuthService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DispatchController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly DispatchEngine $dispatch,
    ) {}

    public function updatePresence(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');
        $role = $r->header('X-Gara-Role', 'Mobility Partner');
        abort_unless(in_array($role, ['Mobility Partner', 'Pilot'], true), 403);
        abort_unless(in_array($role, json_decode($op->roles), true), 403);

        $d = $r->validate([
            'is_online' => 'required|boolean',
            'lat' => 'nullable|numeric|between:-90,90',
            'lon' => 'nullable|numeric|between:-180,180',
            'heading' => 'nullable|numeric|between:0,360',
            'accuracy' => 'nullable|numeric|between:0,500',
            'city' => 'nullable|string|max:60',
        ]);

        $presence = $this->dispatch->updatePresence(
            $op,
            $role,
            (bool) $d['is_online'],
            isset($d['lat']) ? (float) $d['lat'] : null,
            isset($d['lon']) ? (float) $d['lon'] : null,
            isset($d['heading']) ? (float) $d['heading'] : null,
            isset($d['accuracy']) ? (float) $d['accuracy'] : null,
            $d['city'] ?? null,
        );

        return ['presence' => $presence];
    }

    public function recordLocation(Request $r, string $id)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        $d = $r->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
            'heading' => 'nullable|numeric|between:0,360',
            'speed_mps' => 'nullable|numeric|min:0|max:80',
            'accuracy' => 'nullable|numeric|between:0,500',
        ]);

        $this->dispatch->recordOrderLocation(
            $id,
            $op,
            (float) $d['lat'],
            (float) $d['lon'],
            isset($d['heading']) ? (float) $d['heading'] : null,
            isset($d['speed_mps']) ? (float) $d['speed_mps'] : null,
            isset($d['accuracy']) ? (float) $d['accuracy'] : null,
        );

        return ['recorded' => true];
    }

    public function dispatchOrder(Request $r, string $id)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        $order = DB::table('service_orders')->where(['id' => $id, 'workspace' => $op->workspace])->first();
        abort_unless($order, 404, 'Order not found.');
        abort_unless($order->creator_id === $op->id, 403);

        $offer = $this->dispatch->offerNearestPartner($id);

        return ['offer' => $offer];
    }

    public function respondOffer(Request $r, string $offerId)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        $d = $r->validate(['decision' => 'required|in:accept,decline']);

        return $this->dispatch->respondToOffer($offerId, $op, $d['decision']);
    }
}
