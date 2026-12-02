<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = trim((string) $request->header('Idempotency-Key', ''));
        if ($key === '' || ! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        $scope = $request->bearerToken()
            ? 'tok:'.hash('sha256', $request->bearerToken())
            : 'ip:'.($request->ip() ?? 'unknown');
        $keyHash = hash('sha256', $key);
        $path = '/'.ltrim($request->path(), '/');
        $requestHash = hash('sha256', $request->getContent());

        $existing = DB::table('idempotency_keys')
            ->where('scope', $scope)
            ->where('key_hash', $keyHash)
            ->where('method', $request->method())
            ->where('path', $path)
            ->first();

        if ($existing) {
            if (! hash_equals($existing->request_hash, $requestHash)) {
                return response()->json([
                    'code' => 'ERR_IDEMPOTENCY_CONFLICT',
                    'message' => 'Idempotency-Key was reused with a different request payload.',
                ], 409);
            }

            return response()->json(
                json_decode($existing->response_body, true),
                $existing->status_code,
                ['X-Idempotency-Replay' => 'true']
            );
        }

        $response = $next($request);
        $status = $response->getStatusCode();
        if ($status >= 200 && $status < 500) {
            $decoded = json_decode((string) $response->getContent(), true);
            if (is_array($decoded)) {
                DB::table('idempotency_keys')->insertOrIgnore([
                    'scope' => $scope,
                    'key_hash' => $keyHash,
                    'method' => $request->method(),
                    'path' => $path,
                    'request_hash' => $requestHash,
                    'status_code' => $status,
                    'response_body' => json_encode($decoded),
                    'created_at' => now(),
                ]);
            }
        }

        return $response;
    }
}
