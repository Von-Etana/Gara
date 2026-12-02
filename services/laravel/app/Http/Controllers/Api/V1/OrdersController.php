<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\CoreOrders\OrderService;
use App\Domain\Identity\AuthService;
use App\Http\Controllers\Operations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrdersController extends Operations
{
    public function index(Request $r, OrderService $orders)
    {
        $a = $this->account($r);
        $role = $this->role($r, $a);

        $q = DB::table('service_orders')->where('workspace', $a->workspace);
        if (in_array($role, ['Pilot', 'Mobility Partner'], true)) {
            $type = $role === 'Pilot' ? 'delivery' : 'ride';
            $q->where('order_type', $type)->where(fn ($sub) => $sub->where('status', 'Requested')->orWhere('assignee_id', $a->id));
        } else {
            $q->where('creator_id', $a->id);
        }

        $rows = $q->latest('created_at')->limit(50)->get()
            ->map(fn ($o) => $orders->presentOrder($o->id))
            ->filter()
            ->values();

        return ['data' => $rows];
    }

    public function show(Request $r, string $id, OrderService $orders)
    {
        $a = $this->account($r);
        $order = DB::table('service_orders')->where(['id' => $id, 'workspace' => $a->workspace])->first();
        abort_unless($order, 404, 'Order not found.');
        abort_unless($order->creator_id === $a->id || $order->assignee_id === $a->id, 403);

        return ['data' => $orders->presentOrder($id)];
    }

    public function createQuote(Request $r)
    {
        $res = $this->quote($r);

        return response()->json([
            'id' => $res['id'],
            'quote' => $res['quote'],
            'record' => DB::table('pricing_quotes')->where('id', $res['id'])->first(),
        ], 201);
    }

    public function confirm(Request $r, string $id, OrderService $orders)
    {
        $r->merge(['action' => 'Requested']);
        $this->transition($r, $id);

        return ['data' => $orders->presentOrder($id)];
    }

    public function transitionOrder(Request $r, string $id, OrderService $orders)
    {
        $res = $this->transition($r, $id);

        return [
            'status' => $res['status'],
            'data' => $orders->presentOrder($id),
        ];
    }

    protected function account(Request $r)
    {
        $a = app(AuthService::class)->resolveFromBearer($r->bearerToken());
        abort_unless($a, 401, 'Sign in to continue.');

        return $a;
    }
}
