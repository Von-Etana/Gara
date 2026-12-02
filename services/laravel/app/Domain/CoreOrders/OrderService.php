<?php

namespace App\Domain\CoreOrders;

use App\Domain\Notifications\NotificationDispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function syncQuote(
        string $quoteId,
        object $operator,
        array $details,
        array $quote,
        array $pickupCoords,
        array $destCoords,
        ?array $stopCoords = null,
    ): void {
        $isDelivery = in_array($details['category'], ['Flexi', 'Economy Delivery', 'Swift'], true);
        DB::table('pricing_quotes')->insertOrIgnore([
            'id' => $quoteId,
            'order_id' => null,
            'workspace' => $operator->workspace,
            'creator_id' => $operator->id,
            'category' => $details['category'],
            'distance_km' => $quote['distance'],
            'fare' => $quote['fare'],
            'base_fare' => $quote['base'],
            'distance_fare' => $quote['distanceFare'],
            'size_fee' => $quote['sizeFee'] ?? 0,
            'handling_fee' => $quote['handlingFee'] ?? 0,
            'commission' => $quote['commission'],
            'partner_earnings' => $quote['earnings'],
            'service_credit' => $quote['serviceCredit'] ?? 0,
            'grace_minutes' => $quote['grace'],
            'waiting_rate' => $quote['waiting'],
            'wait_limit' => $quote['waitLimit'] ?? 30,
            'tariff_id' => $quote['rule'] ?? null,
            'expires_at' => now()->addMinutes(10),
            'payload' => json_encode([
                'order_type' => $isDelivery ? 'delivery' : 'ride',
                'details' => $details,
                'pickup_coords' => $pickupCoords,
                'destination_coords' => $destCoords,
                'stop_coords' => $stopCoords,
            ]),
            'created_at' => now(),
        ]);
    }

    public function syncTransition(
        string $orderId,
        object $operator,
        string $role,
        string $fromStatus,
        string $toStatus,
        ?string $note = null,
        ?object $jobRow = null,
    ): void {
        if ($toStatus === 'Requested') {
            $quote = DB::table('pricing_quotes')->where('id', $orderId)->first();
            if ($quote) {
                $payload = json_decode($quote->payload, true) ?: [];
                $details = $payload['details'] ?? [];
                $isDelivery = ($payload['order_type'] ?? 'ride') === 'delivery';
                $orderCode = 'GAR-NG-'.strtoupper(substr(str_replace('-', '', $orderId), 0, 8));

                DB::table('pricing_quotes')->where('id', $orderId)->update([
                    'order_id' => $orderId,
                    'accepted_at' => now(),
                ]);

                DB::table('service_orders')->insertOrIgnore([
                    'id' => $orderId,
                    'order_code' => $orderCode,
                    'workspace' => $quote->workspace,
                    'order_type' => $isDelivery ? 'delivery' : 'ride',
                    'channel' => ($details['booked_as'] ?? 'Customer') === 'Service Partner' ? 'service_partner' : 'self',
                    'category' => $quote->category,
                    'status' => 'Requested',
                    'creator_id' => $quote->creator_id,
                    'assignee_id' => null,
                    'schedule_minutes' => (int) ($details['schedule'] ?? 0),
                    'scheduled_at' => $details['scheduled_at'] ?? null,
                    'customer_ref' => $details['customer'] ?? null,
                    'notes' => $details['notes'] ?? null,
                    'metadata' => json_encode($details),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('order_participants')->insertOrIgnore([
                    'order_id' => $orderId,
                    'operator_id' => $quote->creator_id,
                    'role' => $details['booked_as'] ?? 'Customer',
                    'joined_at' => now(),
                ]);

                $stops = [
                    [
                        'order_id' => $orderId,
                        'sequence' => 1,
                        'stop_type' => 'pickup',
                        'address' => $details['pickup'] ?? '',
                        'lat' => $payload['pickup_coords'][0] ?? null,
                        'lon' => $payload['pickup_coords'][1] ?? null,
                    ],
                ];
                if (! empty($details['stop'])) {
                    $stops[] = [
                        'order_id' => $orderId,
                        'sequence' => 2,
                        'stop_type' => 'stop',
                        'address' => $details['stop'],
                        'lat' => $payload['stop_coords'][0] ?? null,
                        'lon' => $payload['stop_coords'][1] ?? null,
                    ];
                }
                $stops[] = [
                    'order_id' => $orderId,
                    'sequence' => ! empty($details['stop']) ? 3 : 2,
                    'stop_type' => 'destination',
                    'address' => $details['destination'] ?? '',
                    'lat' => $payload['destination_coords'][0] ?? null,
                    'lon' => $payload['destination_coords'][1] ?? null,
                ];

                if (! DB::table('order_stops')->where('order_id', $orderId)->exists()) {
                    DB::table('order_stops')->insert($stops);
                }

                DB::table('charge_snapshots')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'order_id' => $orderId,
                    'quote_id' => $quote->id,
                    'base_fare' => $quote->base_fare,
                    'distance_fare' => $quote->distance_fare,
                    'waiting_fee' => 0,
                    'handling_fee' => $quote->handling_fee,
                    'package_surcharge' => $quote->size_fee,
                    'peak_pricing' => 0,
                    'discounts' => 0,
                    'taxes' => 0,
                    'total_charge' => $quote->fare,
                    'partner_credit' => $quote->partner_earnings,
                    'platform_commission' => $quote->commission,
                    'service_credit' => $quote->service_credit,
                    'currency' => 'NGN',
                    'created_at' => now(),
                ]);

                if ($isDelivery) {
                    app(\App\Domain\Deliveries\DeliveryService::class)->syncPackageOnOrderConfirm($orderId, [
                        ...$details,
                        'category' => $quote->category,
                    ]);
                }
            }
        }

        if (DB::table('service_orders')->where('id', $orderId)->exists()) {
            $updates = ['status' => $toStatus, 'updated_at' => now()];
            if ($toStatus === 'Accepted') {
                $updates['assignee_id'] = $operator->id;
                DB::table('order_participants')->insertOrIgnore([
                    'order_id' => $orderId,
                    'operator_id' => $operator->id,
                    'role' => $role,
                    'joined_at' => now(),
                ]);
            }
            DB::table('service_orders')->where('id', $orderId)->update($updates);

            if ($toStatus === 'Arrived') {
                DB::table('order_stops')->where(['order_id' => $orderId, 'stop_type' => 'pickup'])->update(['arrived_at' => now()]);
            } elseif ($toStatus === 'At destination') {
                DB::table('order_stops')->where(['order_id' => $orderId, 'stop_type' => 'destination'])->update(['arrived_at' => now()]);
            }

            DB::table('order_status_history')->insert([
                'order_id' => $orderId,
                'actor_id' => $operator->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'note' => $note,
                'created_at' => now(),
            ]);

            if ($toStatus === 'Completed' && $jobRow) {
                $this->settleLedger($orderId, $jobRow);
            }

            $this->dispatchLifecycleNotification($orderId, $toStatus);
        }
    }

    private function dispatchLifecycleNotification(string $orderId, string $status): void
    {
        $order = DB::table('service_orders')->where('id', $orderId)->first();
        if (! $order) {
            return;
        }
        $notifier = app(NotificationDispatcher::class);
        $messages = [
            'Requested' => [$order->creator_id, 'BookingConfirmed', 'Booking confirmed', "{$order->order_code} ({$order->category}) is awaiting a partner."],
            'Accepted' => [$order->creator_id, 'PartnerAssigned', 'Partner assigned', "A partner accepted {$order->order_code}."],
            'Arrived' => [$order->creator_id, 'PartnerArrived', 'Partner has arrived', "Confirm arrival for {$order->order_code} to begin free waiting."],
            'In progress' => [$order->creator_id, 'TripStarted', 'Trip in progress', "{$order->order_code} is now underway."],
            'At destination' => [$order->creator_id, 'ArrivedAtDestination', 'Arrived at drop-off', "Your Pilot arrived at the destination for {$order->order_code}."],
            'Completed' => [$order->creator_id, 'OrderCompleted', 'Booking completed', "{$order->order_code} is completed. Rate your experience."],
            'Delivery failed' => [$order->creator_id, 'DeliveryFailed', 'Delivery exception', "Delivery failed on {$order->order_code}."],
            'Cancelled' => [$order->assignee_id ?: $order->creator_id, 'OrderCancelled', 'Booking cancelled', "{$order->order_code} was cancelled."],
        ];

        if (isset($messages[$status])) {
            [$recipientId, $event, $title, $body] = $messages[$status];
            if ($recipientId) {
                $notifier->send((int) $recipientId, $event, $title, $body, $orderId);
            }
        }
    }

    public function settleLedger(string $orderId, object $jobRow): void
    {
        if (DB::table('ledger_entries')->where('order_id', $orderId)->exists()) {
            return;
        }

        $quote = json_decode($jobRow->quote);
        $waitFee = (int) ($jobRow->wait_fee ?? 0);
        $waitCredit = (int) ($jobRow->wait_credit ?? 0);
        $totalCharge = (int) ($quote->fare ?? 0) + $waitFee;
        $partnerCredit = (int) ($quote->earnings ?? 0) + $waitCredit;
        $serviceCredit = (int) ($quote->serviceCredit ?? 0);
        $platformNet = $totalCharge - $partnerCredit - $serviceCredit;

        DB::table('charge_snapshots')->where('order_id', $orderId)->update([
            'waiting_fee' => $waitFee,
            'total_charge' => $totalCharge,
            'partner_credit' => $partnerCredit,
            'platform_commission' => max(0, $platformNet),
            'service_credit' => $serviceCredit,
        ]);

        $ref = 'ORD-'.strtoupper(substr(str_replace('-', '', $orderId), 0, 8));
        $now = now();
        $entries = [
            ['account_type' => 'customer_receivable', 'account_id' => $jobRow->creator, 'direction' => 'debit', 'component' => 'base', 'amount' => (int) ($quote->base ?? 0)],
            ['account_type' => 'customer_receivable', 'account_id' => $jobRow->creator, 'direction' => 'debit', 'component' => 'distance', 'amount' => (int) ($quote->distanceFare ?? 0)],
        ];
        if (! empty($quote->sizeFee)) {
            $entries[] = ['account_type' => 'customer_receivable', 'account_id' => $jobRow->creator, 'direction' => 'debit', 'component' => 'surcharge', 'amount' => (int) $quote->sizeFee];
        }
        if (! empty($quote->handlingFee)) {
            $entries[] = ['account_type' => 'customer_receivable', 'account_id' => $jobRow->creator, 'direction' => 'debit', 'component' => 'handling', 'amount' => (int) $quote->handlingFee];
        }
        if ($waitFee > 0) {
            $entries[] = ['account_type' => 'customer_receivable', 'account_id' => $jobRow->creator, 'direction' => 'debit', 'component' => 'waiting', 'amount' => $waitFee];
        }
        if ($partnerCredit > 0 && $jobRow->assignee) {
            $entries[] = ['account_type' => 'partner_payable', 'account_id' => $jobRow->assignee, 'direction' => 'credit', 'component' => 'payout', 'amount' => $partnerCredit];
        }
        if ($serviceCredit > 0) {
            $entries[] = ['account_type' => 'service_partner_payable', 'account_id' => $jobRow->creator, 'direction' => 'credit', 'component' => 'service_credit', 'amount' => $serviceCredit];
        }
        if ($platformNet > 0) {
            $entries[] = ['account_type' => 'platform_revenue', 'account_id' => null, 'direction' => 'credit', 'component' => 'commission', 'amount' => $platformNet];
        }

        foreach ($entries as &$entry) {
            if ($entry['amount'] <= 0) {
                continue;
            }
            $entry += [
                'order_id' => $orderId,
                'currency' => 'NGN',
                'reference' => $ref,
                'created_at' => $now,
            ];
        }

        $nonZero = array_values(array_filter($entries, fn ($e) => $e['amount'] > 0));
        if ($nonZero) {
            DB::table('ledger_entries')->insert($nonZero);
        }
    }

    public function presentOrder(string $orderId): ?array
    {
        $order = DB::table('service_orders')->where('id', $orderId)->first();
        if (! $order) {
            return null;
        }

        return [
            'id' => $order->id,
            'order_code' => $order->order_code,
            'order_type' => $order->order_type,
            'channel' => $order->channel,
            'category' => $order->category,
            'status' => $order->status,
            'schedule_minutes' => $order->schedule_minutes,
            'scheduled_at' => $order->scheduled_at,
            'customer_ref' => $order->customer_ref,
            'notes' => $order->notes,
            'stops' => DB::table('order_stops')->where('order_id', $orderId)->orderBy('sequence')->get()->all(),
            'participants' => DB::table('order_participants')->where('order_id', $orderId)->get()->all(),
            'history' => DB::table('order_status_history')->where('order_id', $orderId)->orderBy('id')->get()->all(),
            'charge_snapshot' => DB::table('charge_snapshots')->where('order_id', $orderId)->first(),
            'ledger_entries' => DB::table('ledger_entries')->where('order_id', $orderId)->get()->all(),
            'created_at' => $order->created_at,
            'updated_at' => $order->updated_at,
        ];
    }
}
