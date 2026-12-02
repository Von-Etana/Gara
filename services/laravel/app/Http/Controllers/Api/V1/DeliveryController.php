<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Deliveries\DeliveryService;
use App\Domain\Identity\AuthService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly DeliveryService $deliveries,
    ) {}

    public function manifest(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');
        abort_unless(in_array('Pilot', json_decode($op->roles), true), 403);

        return $this->deliveries->getPilotManifest($op);
    }

    public function showPackage(Request $r, string $id)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        return ['package' => $this->deliveries->getPackageForOrder($id, $op)];
    }

    public function batchOrder(Request $r, string $id)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');
        abort_unless(in_array('Pilot', json_decode($op->roles), true), 403);

        return $this->deliveries->assignToFlexiBatch($op, $id);
    }

    public function submitProof(Request $r, string $id)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');
        abort_unless(in_array('Pilot', json_decode($op->roles), true), 403);

        $d = $r->validate([
            'stage' => 'required|in:pickup,delivery,return',
            'otp_code' => 'nullable|string|max:12',
            'barcode_scanned' => 'nullable|string|max:64',
            'recipient_name' => 'nullable|string|max:120',
            'condition_note' => 'nullable|string|max:240',
            'signature_text' => 'nullable|string|max:120',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png|max:5120',
        ]);

        return $this->deliveries->recordProof($id, $op, $d['stage'], $d, $r->file('photo'));
    }

    public function reportException(Request $r, string $id)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');
        abort_unless(in_array('Pilot', json_decode($op->roles), true), 403);

        $d = $r->validate([
            'reason_code' => 'required|in:recipient_unavailable,wrong_address,damaged,refused,security_hold',
            'notes' => 'required|string|min:3|max:240',
            'redelivery_at' => 'nullable|date',
            'initiate_return' => 'sometimes|boolean',
        ]);

        return $this->deliveries->recordException(
            $id,
            $op,
            $d['reason_code'],
            $d['notes'],
            $d['redelivery_at'] ?? null,
            (bool) ($d['initiate_return'] ?? false),
        );
    }
}
