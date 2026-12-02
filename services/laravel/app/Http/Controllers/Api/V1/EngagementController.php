<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\AuthService;
use App\Domain\Notifications\NotificationDispatcher;
use App\Domain\Payments\PaymentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EngagementController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly PaymentService $payments,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function initializePayment(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        $d = $r->validate([
            'order_id' => 'required|uuid',
            'provider' => 'sometimes|in:paystack,flutterwave,wallet,cash',
        ]);

        return ['transaction' => $this->payments->initializeOrderPayment($op, $d['order_id'], $d['provider'] ?? 'paystack')];
    }

    public function paymentWebhook(Request $r, string $provider)
    {
        $signature = $r->header('x-paystack-signature') ?? $r->header('verif-hash');

        return $this->payments->handleWebhook($provider, $r->getContent(), $signature, $r->all());
    }

    public function wallet(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        $wallet = $this->payments->getOrCreateWallet($op->id);
        $txs = DB::table('wallet_transactions')
            ->where('wallet_id', $wallet->id)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return ['wallet' => $wallet, 'transactions' => $txs];
    }

    public function topUpWallet(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        $d = $r->validate([
            'amount' => 'required|integer|min:100|max:5000000',
            'reference' => 'nullable|string|max:80',
        ]);

        $ref = $d['reference'] ?? 'TOPUP-'.strtoupper(Str::random(10));
        $wallet = $this->payments->topUpWallet($op->id, (int) $d['amount'], $ref);

        return ['wallet' => $wallet];
    }

    public function rateOrder(Request $r, string $id)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        $order = DB::table('service_orders')->where('id', $id)->first();
        abort_unless($order, 404, 'Order not found.');
        abort_unless($order->status === 'Completed', 409, 'Only completed orders can be rated.');
        abort_unless($order->creator_id === $op->id || $order->assignee_id === $op->id, 403);

        $d = $r->validate([
            'score' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:240',
        ]);

        $rateeId = $order->creator_id === $op->id ? $order->assignee_id : $order->creator_id;
        DB::table('order_ratings')->upsert(
            [
                [
                    'order_id' => $id,
                    'rater_id' => $op->id,
                    'ratee_id' => $rateeId,
                    'score' => $d['score'],
                    'comment' => $d['comment'] ?? null,
                    'created_at' => now(),
                ],
            ],
            ['order_id', 'rater_id'],
            ['score', 'comment'],
        );

        return ['rated' => true, 'score' => $d['score']];
    }

    public function triggerSos(Request $r, string $id)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        $order = DB::table('service_orders')->where('id', $id)->first();
        abort_unless($order, 404, 'Order not found.');
        abort_unless($order->creator_id === $op->id || $order->assignee_id === $op->id, 403);

        $d = $r->validate([
            'lat' => 'nullable|numeric|between:-90,90',
            'lon' => 'nullable|numeric|between:-180,180',
            'message' => 'nullable|string|max:240',
        ]);

        $sosId = DB::table('sos_alerts')->insertGetId([
            'order_id' => $id,
            'operator_id' => $op->id,
            'lat' => $d['lat'] ?? null,
            'lon' => $d['lon'] ?? null,
            'message' => $d['message'] ?? 'Emergency SOS triggered during active trip.',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['sos_id' => $sosId, 'status' => 'open'], 201);
    }

    public function registerPushToken(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        $d = $r->validate([
            'platform' => 'required|in:ios,android,web',
            'token' => 'required|string|min:8|max:240',
        ]);

        $this->notifications->registerToken($op->id, $d['platform'], $d['token']);

        return ['registered' => true];
    }

    public function notifications(Request $r)
    {
        $op = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($op, 401, 'Sign in to continue.');

        return ['notifications' => $this->notifications->listForOperator($op->id)];
    }
}
