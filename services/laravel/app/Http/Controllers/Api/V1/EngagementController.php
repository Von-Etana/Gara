<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\AuthService;
use App\Domain\Notifications\NotificationDispatcher;
use App\Domain\Payments\PaymentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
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

    private function partnerContext(Request $r): array
    {
        $operator = $this->auth->resolveFromBearer($r->bearerToken());
        abort_unless($operator, 401, 'Sign in to continue.');
        $role = $r->header('X-Gara-Role', 'Customer');
        abort_unless(in_array($role, ['Pilot', 'Mobility Partner', 'Service Partner'], true), 403, 'Partner access is required.');
        abort_unless(in_array($role, json_decode($operator->roles, true) ?: [], true), 403, 'This role is unavailable.');

        return [$operator, $role];
    }

    private function partnerAvailableEarnings(object $operator, string $role): int
    {
        $jobs = DB::table('gara_jobs')->where('workspace', $operator->workspace)->where('status', 'Completed');
        if ($role === 'Service Partner') {
            $jobs->where('creator', $operator->id);
        } else {
            $jobs->where('role', $role)->where('assignee', $operator->id);
        }

        return (int) $jobs->get(['quote', 'wait_credit', 'details'])->sum(function ($job) use ($role) {
            $quote = json_decode($job->quote ?: '{}');
            if ($role === 'Service Partner') {
                $details = json_decode($job->details ?: '{}');
                return ($details->booked_as ?? null) === $role ? (int) ($quote->serviceCredit ?? 0) : 0;
            }
            return (int) ($quote->earnings ?? 0) + (int) ($job->wait_credit ?? 0);
        });
    }

    public function partnerPayouts(Request $r)
    {
        [$operator, $role] = $this->partnerContext($r);
        $account = DB::table('partner_payout_accounts')->where('operator_id', $operator->id)->first();
        $requests = DB::table('partner_withdrawal_requests')->where('operator_id', $operator->id)
            ->where('role', $role)->latest('id')->limit(20)
            ->get(['id', 'role', 'amount', 'currency', 'status', 'bank_name', 'account_name', 'account_number_last4', 'review_note', 'reviewed_at', 'created_at']);
        $reserved = (int) DB::table('partner_withdrawal_requests')->where('operator_id', $operator->id)
            ->where('role', $role)
            ->whereIn('status', ['Pending review', 'Approved', 'Paid'])->sum('amount');
        $earned = $this->partnerAvailableEarnings($operator, $role);

        return [
            'account' => $account ? ['bank_name' => $account->bank_name, 'account_name' => $account->account_name, 'account_last4' => substr(Crypt::decryptString($account->account_number_encrypted), -4)] : null,
            'requests' => $requests,
            'earned' => $earned,
            'reserved' => $reserved,
            'available' => max(0, $earned - $reserved),
        ];
    }

    public function savePayoutAccount(Request $r)
    {
        [$operator] = $this->partnerContext($r);
        $data = $r->validate([
            'bank_name' => 'required|string|min:2|max:100',
            'account_name' => 'required|string|min:2|max:120',
            'account_number' => 'required|string|regex:/^[0-9]{10,20}$/',
        ]);
        $values = [
            'bank_name' => trim($data['bank_name']),
            'account_name' => trim($data['account_name']),
            'account_number_encrypted' => Crypt::encryptString($data['account_number']),
            'updated_at' => now(),
        ];
        DB::table('partner_payout_accounts')->updateOrInsert(['operator_id' => $operator->id], $values + ['created_at' => now()]);

        return ['saved' => true, 'account' => ['bank_name' => $values['bank_name'], 'account_name' => $values['account_name'], 'account_last4' => substr($data['account_number'], -4)]];
    }

    public function requestWithdrawal(Request $r)
    {
        [$operator, $role] = $this->partnerContext($r);
        $amount = $r->validate(['amount' => 'required|integer|min:1000|max:5000000'])['amount'];

        return DB::transaction(function () use ($operator, $role, $amount) {
            DB::table('operators')->where('id', $operator->id)->lockForUpdate()->first();
            $account = DB::table('partner_payout_accounts')->where('operator_id', $operator->id)->first();
            abort_unless($account, 422, 'Add bank details before requesting a payout.');
            $reserved = (int) DB::table('partner_withdrawal_requests')->where('operator_id', $operator->id)
                ->where('role', $role)
                ->whereIn('status', ['Pending review', 'Approved', 'Paid'])->sum('amount');
            $available = max(0, $this->partnerAvailableEarnings($operator, $role) - $reserved);
            abort_if($amount > $available, 422, 'The request is greater than your available earnings.');
            $id = DB::table('partner_withdrawal_requests')->insertGetId([
                'operator_id' => $operator->id, 'role' => $role, 'amount' => $amount, 'status' => 'Pending review',
                'bank_name' => $account->bank_name, 'account_name' => $account->account_name,
                'account_number_last4' => substr(Crypt::decryptString($account->account_number_encrypted), -4),
                'account_number_encrypted' => $account->account_number_encrypted,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return ['request' => DB::table('partner_withdrawal_requests')->where('id', $id)->first(), 'available' => $available - $amount];
        }, 3);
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
