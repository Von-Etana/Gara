<?php

namespace App\Domain\Payments;

use App\Domain\Notifications\NotificationDispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private readonly NotificationDispatcher $notifications) {}

    public function getOrCreateWallet(int $operatorId): object
    {
        DB::table('wallet_accounts')->insertOrIgnore([
            'operator_id' => $operatorId,
            'balance' => 0,
            'currency' => 'NGN',
            'updated_at' => now(),
        ]);

        return DB::table('wallet_accounts')->where('operator_id', $operatorId)->first();
    }

    public function topUpWallet(int $operatorId, int $amount, string $reference, string $reason = 'Wallet top-up'): object
    {
        return DB::transaction(function () use ($operatorId, $amount, $reference, $reason) {
            $wallet = $this->getOrCreateWallet($operatorId);
            $locked = DB::table('wallet_accounts')->where('id', $wallet->id)->lockForUpdate()->first();

            $inserted = DB::table('wallet_transactions')->insertOrIgnore([
                'wallet_id' => $locked->id,
                'order_id' => null,
                'direction' => 'credit',
                'amount' => $amount,
                'reason' => $reason,
                'reference' => $reference,
                'created_at' => now(),
            ]);

            if ($inserted) {
                DB::table('wallet_accounts')->where('id', $locked->id)->update([
                    'balance' => $locked->balance + $amount,
                    'updated_at' => now(),
                ]);
            }

            return DB::table('wallet_accounts')->where('id', $locked->id)->first();
        });
    }

    public function initializeOrderPayment(object $operator, string $orderId, string $provider = 'paystack'): object
    {
        $order = DB::table('service_orders')->where('id', $orderId)->first();
        abort_unless($order, 404, 'Order not found.');
        abort_unless($order->creator_id === $operator->id, 403);

        $snapshot = DB::table('charge_snapshots')->where('order_id', $orderId)->first();
        abort_unless($snapshot, 409, 'Order charge snapshot missing.');

        $amount = (int) $snapshot->total_charge;
        $ref = 'GARA-PAY-'.strtoupper(Str::random(12));

        if ($provider === 'wallet') {
            return DB::transaction(function () use ($operator, $orderId, $amount, $ref) {
                $wallet = $this->getOrCreateWallet($operator->id);
                $locked = DB::table('wallet_accounts')->where('id', $wallet->id)->lockForUpdate()->first();
                abort_if($locked->balance < $amount, 422, 'Insufficient wallet balance.');

                DB::table('wallet_transactions')->insert([
                    'wallet_id' => $locked->id,
                    'order_id' => $orderId,
                    'direction' => 'debit',
                    'amount' => $amount,
                    'reason' => 'Order payment',
                    'reference' => $ref,
                    'created_at' => now(),
                ]);
                DB::table('wallet_accounts')->where('id', $locked->id)->update([
                    'balance' => $locked->balance - $amount,
                    'updated_at' => now(),
                ]);

                $txId = (string) Str::uuid();
                DB::table('payment_transactions')->insert([
                    'id' => $txId,
                    'order_id' => $orderId,
                    'operator_id' => $operator->id,
                    'provider' => 'wallet',
                    'reference' => $ref,
                    'amount' => $amount,
                    'currency' => 'NGN',
                    'status' => 'captured',
                    'webhook_verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $this->notifications->send(
                    $operator->id,
                    'PaymentCaptured',
                    'Payment confirmed',
                    "₦{$amount} paid from Gara Wallet.",
                    $orderId,
                    ['reference' => $ref],
                );

                return DB::table('payment_transactions')->where('id', $txId)->first();
            });
        }

        $authUrl = null;
        if ($provider === 'paystack' && config('services.payments.paystack_secret')) {
            try {
                $res = Http::withToken(config('services.payments.paystack_secret'))
                    ->timeout(5)
                    ->post('https://api.paystack.co/transaction/initialize', [
                        'amount' => $amount * 100,
                        'email' => "operator-{$operator->id}@gara.ng",
                        'reference' => $ref,
                    ]);
                $authUrl = $res->json('data.authorization_url');
            } catch (\Throwable) {
                $authUrl = null;
            }
        }

        $txId = (string) Str::uuid();
        DB::table('payment_transactions')->insert([
            'id' => $txId,
            'order_id' => $orderId,
            'operator_id' => $operator->id,
            'provider' => $provider,
            'reference' => $ref,
            'amount' => $amount,
            'currency' => 'NGN',
            'status' => 'initialized',
            'authorization_url' => $authUrl ?: "https://checkout.gara.ng/pay/{$ref}",
            'metadata' => json_encode(['order_code' => $order->order_code]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('payment_transactions')->where('id', $txId)->first();
    }

    public function handleWebhook(string $provider, string $rawPayload, ?string $signature, array $payload): array
    {
        if ($provider === 'paystack' && config('services.payments.paystack_secret')) {
            $expected = hash_hmac('sha512', $rawPayload, (string) config('services.payments.paystack_secret'));
            abort_unless($signature && hash_equals($expected, $signature), 401, 'Invalid Paystack signature.');
        }

        $reference = (string) ($payload['data']['reference'] ?? $payload['reference'] ?? '');
        $event = (string) ($payload['event'] ?? 'charge.success');
        abort_if($reference === '', 422, 'Missing payment reference.');

        return DB::transaction(function () use ($reference, $event) {
            $tx = DB::table('payment_transactions')->where('reference', $reference)->lockForUpdate()->first();
            abort_unless($tx, 404, 'Payment reference not found.');

            if ($tx->status === 'captured') {
                return ['status' => 'already_captured', 'reference' => $reference];
            }

            $nextStatus = str_contains($event, 'success') ? 'captured' : 'failed';
            DB::table('payment_transactions')->where('id', $tx->id)->update([
                'status' => $nextStatus,
                'webhook_verified_at' => now(),
                'updated_at' => now(),
            ]);

            $this->notifications->send(
                $tx->operator_id,
                $nextStatus === 'captured' ? 'PaymentCaptured' : 'PaymentFailed',
                $nextStatus === 'captured' ? 'Payment received' : 'Payment failed',
                $nextStatus === 'captured'
                    ? "Your payment of ₦{$tx->amount} ({$reference}) succeeded."
                    : "Your payment ({$reference}) failed. Try another method.",
                $tx->order_id,
            );

            return ['status' => $nextStatus, 'reference' => $reference];
        });
    }
}
