<?php

namespace App\Domain\Notifications;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class NotificationDispatcher
{
    public function send(
        int $operatorId,
        string $eventType,
        string $title,
        string $body,
        ?string $orderId = null,
        array $payload = [],
    ): int {
        $id = DB::table('notification_outbox')->insertGetId([
            'operator_id' => $operatorId,
            'order_id' => $orderId,
            'event_type' => $eventType,
            'title' => $title,
            'body' => $body,
            'payload' => json_encode($payload),
            'channel' => 'fcm',
            'status' => 'queued',
            'created_at' => now(),
        ]);

        $profile = json_decode(DB::table('operators')->where('id', $operatorId)->value('profile') ?? '{}', true) ?: [];
        if (($profile['notifications'] ?? true) === false) {
            DB::table('notification_outbox')->where('id', $id)->update([
                'channel' => 'in_app',
                'status' => 'suppressed',
            ]);

            return $id;
        }

        $tokens = DB::table('device_push_tokens')
            ->where('operator_id', $operatorId)
            ->pluck('token')
            ->all();

        $webhook = config('services.fcm.webhook_url');
        if ($webhook && $tokens) {
            try {
                Http::timeout(3)->post($webhook, [
                    'tokens' => $tokens,
                    'event_type' => $eventType,
                    'title' => $title,
                    'body' => $body,
                    'order_id' => $orderId,
                    'data' => $payload,
                ]);
                DB::table('notification_outbox')->where('id', $id)->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
            } catch (\Throwable) {
                DB::table('notification_outbox')->where('id', $id)->update([
                    'status' => 'failed',
                ]);
            }
        }

        return $id;
    }

    public function registerToken(int $operatorId, string $platform, string $token): void
    {
        DB::table('device_push_tokens')->upsert(
            [
                [
                    'operator_id' => $operatorId,
                    'platform' => $platform,
                    'token' => $token,
                    'updated_at' => now(),
                ],
            ],
            ['token'],
            ['operator_id', 'platform', 'updated_at'],
        );
    }

    public function listForOperator(int $operatorId): array
    {
        return DB::table('notification_outbox')
            ->where('operator_id', $operatorId)
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->all();
    }
}
