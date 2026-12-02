<?php

namespace App\Domain\Dispatch;

use App\Domain\CoreOrders\OrderService;
use App\Domain\Maps\NigeriaMapsProvider;
use App\Domain\Notifications\NotificationDispatcher;
use App\Services\Dispatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DispatchEngine
{
    public function __construct(
        private readonly NigeriaMapsProvider $maps,
        private readonly NotificationDispatcher $notifications,
        private readonly OrderService $orders,
    ) {}

    public function updatePresence(
        object $operator,
        string $role,
        bool $isOnline,
        ?float $lat = null,
        ?float $lon = null,
        ?float $heading = null,
        ?float $accuracy = null,
        ?string $city = null,
    ): object {
        $resolvedCity = $city ?: ($lat !== null && $lon !== null
            ? ($this->maps->reverseGeocode($lat, $lon)['nearest_hub'] ?? 'Nigeria')
            : 'Nigeria');

        DB::table('partner_presence')->upsert(
            [
                [
                    'operator_id' => $operator->id,
                    'role' => $role,
                    'is_online' => $isOnline,
                    'lat' => $lat,
                    'lon' => $lon,
                    'heading' => $heading,
                    'accuracy' => $accuracy,
                    'city' => Str::limit($resolvedCity, 60, ''),
                    'updated_at' => now(),
                ],
            ],
            ['operator_id'],
            ['role', 'is_online', 'lat', 'lon', 'heading', 'accuracy', 'city', 'updated_at'],
        );

        return DB::table('partner_presence')->where('operator_id', $operator->id)->first();
    }

    public function recordOrderLocation(
        string $orderId,
        object $operator,
        float $lat,
        float $lon,
        ?float $heading = null,
        ?float $speedMps = null,
        ?float $accuracy = null,
    ): void {
        $order = DB::table('service_orders')->where('id', $orderId)->first();
        abort_unless($order, 404, 'Order not found.');
        abort_unless(
            $order->assignee_id === $operator->id || $order->creator_id === $operator->id,
            403,
            'Only order participants may stream location.',
        );

        DB::table('order_location_events')->insert([
            'order_id' => $orderId,
            'operator_id' => $operator->id,
            'lat' => $lat,
            'lon' => $lon,
            'heading' => $heading,
            'speed_mps' => $speedMps,
            'accuracy' => $accuracy,
            'recorded_at' => now(),
            'created_at' => now(),
        ]);

        if ($order->assignee_id === $operator->id) {
            $role = $order->order_type === 'delivery' ? 'Pilot' : 'Mobility Partner';
            $this->updatePresence($operator, $role, true, $lat, $lon, $heading, $accuracy);
        }
    }

    public function offerNearestPartner(string $orderId): ?object
    {
        return DB::transaction(function () use ($orderId) {
            $order = DB::table('service_orders')->where('id', $orderId)->lockForUpdate()->first();
            abort_unless($order, 404, 'Order not found.');
            if ($order->status !== 'Requested') {
                return null;
            }

            // Expire timed-out pending offers
            DB::table('dispatch_offers')
                ->where('order_id', $orderId)
                ->where('status', 'pending')
                ->where('expires_at', '<=', now())
                ->update(['status' => 'expired', 'responded_at' => now()]);

            $existingPending = DB::table('dispatch_offers')
                ->where('order_id', $orderId)
                ->where('status', 'pending')
                ->first();
            if ($existingPending) {
                return $existingPending;
            }

            $excludedIds = DB::table('dispatch_offers')
                ->where('order_id', $orderId)
                ->whereIn('status', ['declined', 'expired'])
                ->pluck('partner_id')
                ->all();

            $targetRole = $order->order_type === 'delivery' ? 'Pilot' : 'Mobility Partner';
            $pickup = DB::table('order_stops')->where(['order_id' => $orderId, 'stop_type' => 'pickup'])->first();
            $pickupLat = (float) ($pickup->lat ?? 6.447);
            $pickupLon = (float) ($pickup->lon ?? 3.472);

            $job = DB::table('gara_jobs')->where('id', $orderId)->first();
            $details = $job ? json_decode($job->details) : json_decode($order->metadata ?? '{}');

            $candidates = DB::table('partner_presence')
                ->join('operators', 'operators.id', '=', 'partner_presence.operator_id')
                ->where('operators.workspace', $order->workspace)
                ->where('partner_presence.is_online', true)
                ->where('partner_presence.role', $targetRole)
                ->when($excludedIds, fn ($q) => $q->whereNotIn('partner_presence.operator_id', $excludedIds))
                ->get(['partner_presence.*', 'operators.roles', 'operators.name']);

            $scored = $candidates
                ->filter(function ($cand) use ($targetRole, $job, $details) {
                    $roles = json_decode($cand->roles, true) ?: [];
                    if (! in_array($targetRole, $roles, true)) {
                        return false;
                    }
                    if ($targetRole === 'Mobility Partner') {
                        $hasApprovedVehicle = DB::table('vehicles')
                            ->where(['operator_id' => $cand->operator_id, 'status' => 'Approved', 'category' => $details->category ?? 'Economy Ride'])
                            ->exists();
                        if (! $hasApprovedVehicle) {
                            return false;
                        }
                    }
                    if ($job) {
                        try {
                            $fakeAccount = (object) ['id' => $cand->operator_id];
                            Dispatch::check($fakeAccount, $job, $details);
                        } catch (\Throwable) {
                            return false;
                        }
                    }

                    return true;
                })
                ->map(function ($cand) use ($pickupLat, $pickupLon) {
                    $dist = ($cand->lat !== null && $cand->lon !== null)
                        ? round($this->maps->haversineKm($pickupLat, $pickupLon, (float) $cand->lat, (float) $cand->lon), 2)
                        : 5.0;
                    $cand->distance_km = $dist;

                    return $cand;
                })
                ->sortBy('distance_km')
                ->values();

            $best = $scored->first();
            if (! $best) {
                return null;
            }

            $attempt = DB::table('dispatch_offers')->where('order_id', $orderId)->count() + 1;
            $offerId = (string) Str::uuid();
            DB::table('dispatch_offers')->insert([
                'id' => $offerId,
                'order_id' => $orderId,
                'partner_id' => $best->operator_id,
                'attempt' => $attempt,
                'status' => 'pending',
                'distance_km' => $best->distance_km,
                'expires_at' => now()->addSeconds(45),
                'created_at' => now(),
            ]);

            $this->notifications->send(
                $best->operator_id,
                'DispatchOfferCreated',
                'New dispatch offer',
                "{$order->category} · {$best->distance_km} km away",
                $orderId,
                ['offer_id' => $offerId, 'order_id' => $orderId],
            );

            return DB::table('dispatch_offers')->where('id', $offerId)->first();
        });
    }

    public function respondToOffer(string $offerId, object $operator, string $decision): array
    {
        $result = DB::transaction(function () use ($offerId, $operator, $decision) {
            $offer = DB::table('dispatch_offers')->where('id', $offerId)->lockForUpdate()->first();
            abort_unless($offer, 404, 'Dispatch offer not found.');
            abort_unless($offer->partner_id === $operator->id, 403, 'This offer belongs to another partner.');
            abort_unless($offer->status === 'pending', 409, 'This offer is no longer pending.');

            if ($decision === 'decline') {
                DB::table('dispatch_offers')->where('id', $offerId)->update([
                    'status' => 'declined',
                    'responded_at' => now(),
                ]);

                return ['status' => 'declined', 'cascade' => true, 'order_id' => $offer->order_id];
            }

            $job = DB::table('gara_jobs')->where('id', $offer->order_id)->lockForUpdate()->first();
            abort_unless($job && $job->status === 'Requested', 409, 'Order was already assigned or cancelled.');
            $d = json_decode($job->details);
            Dispatch::check($operator, $job, $d);

            $role = $job->role;
            DB::table('gara_jobs')->where('id', $job->id)->update([
                'status' => 'Accepted',
                'assignee' => $operator->id,
                'updated_at' => now(),
            ]);
            DB::table('job_events')->insert([
                'job_id' => $job->id,
                'actor' => $operator->id,
                'status' => 'Accepted',
                'note' => 'Accepted via dispatch offer',
                'created_at' => now(),
            ]);

            $updatedJob = DB::table('gara_jobs')->where('id', $job->id)->first();
            $this->orders->syncTransition($job->id, $operator, $role, 'Requested', 'Accepted', 'Accepted via dispatch offer', $updatedJob);

            DB::table('dispatch_offers')->where('id', $offerId)->update([
                'status' => 'accepted',
                'responded_at' => now(),
            ]);

            $this->notifications->send(
                $job->creator,
                'PartnerAssigned',
                'Partner assigned',
                "{$operator->name} is on the way for your {$d->category} booking.",
                $job->id,
                ['partner_id' => $operator->id],
            );

            return ['status' => 'accepted', 'cascade' => false, 'order_id' => $job->id];
        });

        if ($result['cascade']) {
            $next = $this->offerNearestPartner($result['order_id']);

            return ['status' => 'declined', 'reassigned_offer' => $next];
        }

        return ['status' => 'accepted', 'order' => $this->orders->presentOrder($result['order_id'])];
    }

    public function manualAssign(string $orderId, int $partnerId, string $adminActor, string $reason): void
    {
        DB::transaction(function () use ($orderId, $partnerId, $adminActor, $reason) {
            $job = DB::table('gara_jobs')->where('id', $orderId)->lockForUpdate()->first();
            abort_unless($job && $job->status === 'Requested', 409, 'Order is not open for assignment.');

            $partner = DB::table('operators')->where('id', $partnerId)->first();
            abort_unless($partner, 404, 'Partner account not found.');

            $d = json_decode($job->details);
            Dispatch::check($partner, $job, $d);

            DB::table('dispatch_offers')
                ->where('order_id', $orderId)
                ->where('status', 'pending')
                ->update(['status' => 'expired', 'responded_at' => now()]);

            DB::table('dispatch_offers')->insert([
                'id' => (string) Str::uuid(),
                'order_id' => $orderId,
                'partner_id' => $partnerId,
                'attempt' => DB::table('dispatch_offers')->where('order_id', $orderId)->count() + 1,
                'status' => 'manual',
                'distance_km' => 0,
                'expires_at' => now(),
                'responded_at' => now(),
                'created_at' => now(),
            ]);

            DB::table('gara_jobs')->where('id', $orderId)->update([
                'status' => 'Accepted',
                'assignee' => $partnerId,
                'updated_at' => now(),
            ]);
            DB::table('job_events')->insert([
                'job_id' => $orderId,
                'actor' => $partnerId,
                'status' => 'Accepted',
                'note' => "Manual dispatch by {$adminActor}: {$reason}",
                'created_at' => now(),
            ]);

            $updatedJob = DB::table('gara_jobs')->where('id', $orderId)->first();
            $this->orders->syncTransition($orderId, $partner, $job->role, 'Requested', 'Accepted', "Manual dispatch: {$reason}", $updatedJob);

            DB::table('admin_audit_logs')->insert([
                'actor' => $adminActor,
                'action' => 'dispatch.manual_assign',
                'entity_type' => 'service_order',
                'entity_id' => $orderId,
                'previous_value' => json_encode(['status' => 'Requested', 'assignee' => null]),
                'new_value' => json_encode(['status' => 'Accepted', 'assignee' => $partnerId]),
                'reason' => $reason,
                'created_at' => now(),
            ]);

            $this->notifications->send(
                $partnerId,
                'PartnerAssigned',
                'Manual dispatch assignment',
                "Admin assigned you to {$d->category} ({$d->pickup} → {$d->destination}).",
                $orderId,
            );
        });
    }
}
