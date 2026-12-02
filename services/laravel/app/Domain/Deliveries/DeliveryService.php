<?php

namespace App\Domain\Deliveries;

use App\Domain\Notifications\NotificationDispatcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeliveryService
{
    public function __construct(private readonly NotificationDispatcher $notifications) {}

    public function syncPackageOnOrderConfirm(string $orderId, array $details): void
    {
        if (DB::table('packages')->where('order_id', $orderId)->exists()) {
            return;
        }

        $short = strtoupper(substr(str_replace('-', '', $orderId), 0, 8));
        $pickupOtp = (string) random_int(1000, 9999);
        $recipientOtp = (string) random_int(1000, 9999);

        $length = (int) ($details['length'] ?? 20);
        $width = (int) ($details['width'] ?? 15);
        $height = (int) ($details['height'] ?? 10);
        $litres = round(($length * $width * $height) / 1000, 2);

        DB::table('packages')->insert([
            'id' => (string) Str::uuid(),
            'order_id' => $orderId,
            'tracking_code' => 'GAR-PKG-'.$short,
            'barcode_value' => 'GARA-BC-'.$short,
            'speed_tier' => $details['category'] ?? 'Economy Delivery',
            'handling' => $details['handling'] ?? 'Handy',
            'weight_kg' => (float) ($details['weight'] ?? 1),
            'length_cm' => $length,
            'width_cm' => $width,
            'height_cm' => $height,
            'litres' => $litres,
            'declared_value' => (int) ($details['declared_value'] ?? 0),
            'pickup_otp_hash' => hash('sha256', $orderId.'|pickup|'.$pickupOtp),
            'recipient_otp_hash' => hash('sha256', $orderId.'|delivery|'.$recipientOtp),
            'pickup_otp_preview' => $pickupOtp,
            'recipient_otp_preview' => $recipientOtp,
            'status' => 'created',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function getPackageForOrder(string $orderId, object $viewer): array
    {
        $order = DB::table('service_orders')->where('id', $orderId)->first();
        abort_unless($order && $order->order_type === 'delivery', 404, 'Delivery package not found.');
        abort_unless($order->creator_id === $viewer->id || $order->assignee_id === $viewer->id, 403);

        $pkg = DB::table('packages')->where('order_id', $orderId)->first();
        abort_unless($pkg, 404, 'Package record missing.');

        $isCreator = $order->creator_id === $viewer->id;

        return [
            'id' => $pkg->id,
            'order_id' => $pkg->order_id,
            'tracking_code' => $pkg->tracking_code,
            'barcode_value' => $pkg->barcode_value,
            'speed_tier' => $pkg->speed_tier,
            'handling' => $pkg->handling,
            'weight_kg' => (float) $pkg->weight_kg,
            'dimensions_cm' => [$pkg->length_cm, $pkg->width_cm, $pkg->height_cm],
            'litres' => (float) $pkg->litres,
            'declared_value' => $pkg->declared_value,
            'batch_id' => $pkg->batch_id,
            'batch_sequence' => $pkg->batch_sequence,
            'status' => $pkg->status,
            'pickup_otp' => $isCreator ? $pkg->pickup_otp_preview : null,
            'recipient_otp' => $isCreator ? $pkg->recipient_otp_preview : null,
            'proofs' => DB::table('delivery_proofs')->where('package_id', $pkg->id)->orderBy('id')->get()->all(),
            'exceptions' => DB::table('delivery_exceptions')->where('package_id', $pkg->id)->orderBy('id')->get()->all(),
        ];
    }

    public function assignToFlexiBatch(object $pilot, string $orderId): array
    {
        return DB::transaction(function () use ($pilot, $orderId) {
            $order = DB::table('service_orders')->where('id', $orderId)->lockForUpdate()->first();
            abort_unless($order && $order->order_type === 'delivery', 404, 'Delivery order not found.');
            abort_unless($order->category === 'Flexi', 422, 'Only Flexi deliveries can be added to a Flexi batch.');
            abort_unless($order->assignee_id === $pilot->id, 403, 'Accept this delivery before adding it to your batch.');

            $pkg = DB::table('packages')->where('order_id', $orderId)->lockForUpdate()->first();
            abort_unless($pkg, 404, 'Package not found.');
            if ($pkg->batch_id) {
                return [
                    'batch' => DB::table('delivery_batches')->where('id', $pkg->batch_id)->first(),
                    'package' => $pkg,
                ];
            }

            $policy = DB::table('dispatch_policies')->latest('id')->first();
            $maxPackages = min(10, max(1, (int) ($policy->flexi_limit ?? 5)));

            $batch = DB::table('delivery_batches')
                ->where('pilot_id', $pilot->id)
                ->where('workspace', $order->workspace)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if (! $batch) {
                $batchId = (string) Str::uuid();
                DB::table('delivery_batches')->insert([
                    'id' => $batchId,
                    'batch_code' => 'FLEXI-'.strtoupper(Str::random(6)),
                    'pilot_id' => $pilot->id,
                    'workspace' => $order->workspace,
                    'status' => 'open',
                    'max_packages' => $maxPackages,
                    'total_weight_kg' => 0,
                    'total_litres' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $batch = DB::table('delivery_batches')->where('id', $batchId)->lockForUpdate()->first();
            }

            $currentCount = DB::table('packages')->where('batch_id', $batch->id)->count();
            abort_if($currentCount >= $maxPackages, 409, "Flexi batch limit ({$maxPackages} packages) reached.");
            abort_if(
                ($batch->total_weight_kg + $pkg->weight_kg) > ($policy->max_kg ?? 12),
                409,
                'Batch weight limit exceeded.',
            );
            abort_if(
                ($batch->total_litres + $pkg->litres) > ($policy->max_litres ?? 45),
                409,
                'Batch volume limit exceeded.',
            );

            $seq = $currentCount + 1;
            DB::table('packages')->where('id', $pkg->id)->update([
                'batch_id' => $batch->id,
                'batch_sequence' => $seq,
                'status' => 'batched',
                'updated_at' => now(),
            ]);

            DB::table('delivery_batches')->where('id', $batch->id)->update([
                'total_weight_kg' => round($batch->total_weight_kg + $pkg->weight_kg, 2),
                'total_litres' => round($batch->total_litres + $pkg->litres, 2),
                'updated_at' => now(),
            ]);

            return [
                'batch' => DB::table('delivery_batches')->where('id', $batch->id)->first(),
                'package' => DB::table('packages')->where('id', $pkg->id)->first(),
            ];
        });
    }

    public function recordProof(
        string $orderId,
        object $pilot,
        string $stage,
        array $data,
        ?UploadedFile $photo = null,
    ): array {
        return DB::transaction(function () use ($orderId, $pilot, $stage, $data, $photo) {
            $order = DB::table('service_orders')->where('id', $orderId)->lockForUpdate()->first();
            abort_unless($order && $order->order_type === 'delivery', 404, 'Delivery order not found.');
            abort_unless($order->assignee_id === $pilot->id, 403, 'Only the assigned Pilot can submit handover proof.');

            $pkg = DB::table('packages')->where('order_id', $orderId)->lockForUpdate()->first();
            abort_unless($pkg, 404, 'Package not found.');

            $otpCode = trim((string) ($data['otp_code'] ?? ''));
            $barcode = trim((string) ($data['barcode_scanned'] ?? ''));
            $otpVerified = false;

            if ($stage === 'pickup') {
                if ($otpCode !== '') {
                    $expected = hash('sha256', $orderId.'|pickup|'.$otpCode);
                    abort_unless(hash_equals($pkg->pickup_otp_hash, $expected), 422, 'Invalid pickup OTP.');
                    $otpVerified = true;
                }
                if ($barcode !== '') {
                    abort_unless(hash_equals($pkg->barcode_value, $barcode) || hash_equals($pkg->tracking_code, $barcode), 422, 'Scanned barcode does not match this package.');
                }
                abort_if(! $otpVerified && $barcode === '', 422, 'Provide pickup OTP or scan package barcode.');
            } elseif ($stage === 'delivery') {
                if ($otpCode !== '') {
                    $expected = hash('sha256', $orderId.'|delivery|'.$otpCode);
                    abort_unless(hash_equals($pkg->recipient_otp_hash, $expected), 422, 'Invalid recipient delivery OTP.');
                    $otpVerified = true;
                }
                abort_if(
                    ! $otpVerified && empty($data['recipient_name']) && empty($data['signature_text']) && ! $photo,
                    422,
                    'Verify recipient OTP or provide recipient name, signature, or photo proof.',
                );
            }

            $photoPath = $photo ? $photo->store("proofs/{$orderId}", 'local') : null;

            $proofId = DB::table('delivery_proofs')->insertGetId([
                'order_id' => $orderId,
                'package_id' => $pkg->id,
                'pilot_id' => $pilot->id,
                'stage' => $stage,
                'otp_verified' => $otpVerified,
                'barcode_scanned' => $barcode ?: null,
                'recipient_name' => $data['recipient_name'] ?? null,
                'condition_note' => $data['condition_note'] ?? null,
                'photo_path' => $photoPath,
                'signature_text' => $data['signature_text'] ?? null,
                'recorded_at' => now(),
            ]);

            $nextPkgStatus = match ($stage) {
                'pickup' => 'picked_up',
                'delivery' => 'delivered',
                'return' => 'returned',
            };
            DB::table('packages')->where('id', $pkg->id)->update([
                'status' => $nextPkgStatus,
                'updated_at' => now(),
            ]);

            $this->notifications->send(
                $order->creator_id,
                'DeliveryProofRecorded',
                ucfirst($stage).' proof recorded',
                "{$pkg->tracking_code}: {$stage} verified".(! empty($data['recipient_name']) ? " ({$data['recipient_name']})" : '').'.',
                $orderId,
                ['stage' => $stage, 'tracking_code' => $pkg->tracking_code],
            );

            return [
                'proof' => DB::table('delivery_proofs')->where('id', $proofId)->first(),
                'package_status' => $nextPkgStatus,
            ];
        });
    }

    public function recordException(
        string $orderId,
        object $pilot,
        string $reasonCode,
        string $notes,
        ?string $redeliveryAt = null,
        bool $initiateReturn = false,
    ): array {
        return DB::transaction(function () use ($orderId, $pilot, $reasonCode, $notes, $redeliveryAt, $initiateReturn) {
            $order = DB::table('service_orders')->where('id', $orderId)->lockForUpdate()->first();
            abort_unless($order && $order->order_type === 'delivery', 404, 'Delivery order not found.');
            abort_unless($order->assignee_id === $pilot->id, 403, 'Only the assigned Pilot can report an exception.');

            $pkg = DB::table('packages')->where('order_id', $orderId)->lockForUpdate()->first();
            abort_unless($pkg, 404, 'Package not found.');

            $exceptionId = DB::table('delivery_exceptions')->insertGetId([
                'order_id' => $orderId,
                'package_id' => $pkg->id,
                'pilot_id' => $pilot->id,
                'reason_code' => $reasonCode,
                'notes' => $notes,
                'redelivery_at' => $redeliveryAt,
                'return_initiated' => $initiateReturn,
                'created_at' => now(),
            ]);

            $nextPkgStatus = $initiateReturn ? 'returned' : 'failed';
            DB::table('packages')->where('id', $pkg->id)->update([
                'status' => $nextPkgStatus,
                'updated_at' => now(),
            ]);

            $this->notifications->send(
                $order->creator_id,
                $initiateReturn ? 'ReturnInitiated' : 'DeliveryException',
                $initiateReturn ? 'Return to sender initiated' : 'Delivery attempt unsuccessful',
                "{$pkg->tracking_code}: {$reasonCode} — {$notes}",
                $orderId,
                ['reason_code' => $reasonCode, 'return_initiated' => $initiateReturn],
            );

            return [
                'exception' => DB::table('delivery_exceptions')->where('id', $exceptionId)->first(),
                'package_status' => $nextPkgStatus,
            ];
        });
    }

    public function getPilotManifest(object $pilot): array
    {
        $batch = DB::table('delivery_batches')
            ->where('pilot_id', $pilot->id)
            ->where('workspace', $pilot->workspace)
            ->whereIn('status', ['open', 'in_progress'])
            ->latest('created_at')
            ->first();

        if ($batch) {
            $batch->package_count = DB::table('packages')->where('batch_id', $batch->id)->count();
        }

        $assignedOrders = DB::table('service_orders')
            ->join('packages', 'packages.order_id', '=', 'service_orders.id')
            ->where('service_orders.workspace', $pilot->workspace)
            ->where('service_orders.assignee_id', $pilot->id)
            ->where('service_orders.order_type', 'delivery')
            ->whereNotIn('service_orders.status', ['Completed', 'Cancelled', 'Returned'])
            ->orderByRaw("CASE WHEN service_orders.category = 'Swift' THEN 0 WHEN packages.batch_sequence IS NOT NULL THEN packages.batch_sequence ELSE 99 END")
            ->get([
                'service_orders.id as order_id',
                'service_orders.order_code',
                'service_orders.category',
                'service_orders.status as order_status',
                'packages.tracking_code',
                'packages.barcode_value',
                'packages.handling',
                'packages.weight_kg',
                'packages.litres',
                'packages.batch_id',
                'packages.batch_sequence',
                'packages.status as package_status',
            ])
            ->map(function ($row) {
                $row->stops = DB::table('order_stops')
                    ->where('order_id', $row->order_id)
                    ->orderBy('sequence')
                    ->get(['stop_type', 'address'])
                    ->all();

                return $row;
            })
            ->values()
            ->all();

        $policy = DB::table('dispatch_policies')->latest('id')->first();

        return [
            'batch' => $batch,
            'max_flexi_packages' => min(10, max(1, (int) ($policy->flexi_limit ?? 5))),
            'max_kg' => (int) ($policy->max_kg ?? 12),
            'max_litres' => (int) ($policy->max_litres ?? 45),
            'items' => $assignedOrders,
        ];
    }
}
