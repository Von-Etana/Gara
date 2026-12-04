@extends('admin.layout')
@php($title='Orders & Dispatch')
@section('content')
<div class="page-head">
  <div><div class="eyebrow">Operations control</div><h1 class="h1">Orders &amp; dispatch</h1><div class="muted">Search and filter the same service orders used by the Gara apps and dashboard.</div></div>
  <a class="btn btn-light" href="/">← Overview</a>
</div>

<div class="cards">
  <a class="metric-card" href="/admin/orders"><div class="metric-label">All orders</div><div class="metric">{{ number_format($summary['total']) }}</div><div class="metric-note">Across rides and deliveries</div></a>
  <a class="metric-card" href="/admin/orders?type=ride"><div class="metric-label">Rides</div><div class="metric">{{ number_format($summary['rides']) }}</div><div class="metric-note">Mobility partner bookings</div></a>
  <a class="metric-card" href="/admin/orders?type=delivery"><div class="metric-label">Deliveries</div><div class="metric">{{ number_format($summary['deliveries']) }}</div><div class="metric-note">Pilot deliveries</div></a>
  <a class="metric-card" href="/admin/orders?assignment=unassigned"><div class="metric-label">Awaiting assignment</div><div class="metric">{{ number_format($summary['unassigned']) }}</div><div class="metric-note">New requests without a partner</div></a>
</div>

@if(session('saved'))<div class="panel" role="status" style="border-color:#a6e2c1;color:#18794e">{{ session('saved') }}</div>@endif
@foreach($errors->all() as $error)<div class="panel" role="alert" style="border-color:#f2c1bd;color:#b42318">{{ $error }}</div>@endforeach

<section class="panel">
  <div class="panel-head"><h2 class="panel-title">Order activity</h2><span class="muted">{{ number_format($summary['filtered']) }} matching orders · latest first</span></div>
  <form class="toolbar" method="get" action="/admin/orders" style="flex-wrap:wrap">
    <input class="search" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Order code, customer, partner or category" aria-label="Search orders">
    <select class="search" name="type" aria-label="Filter by service type" style="min-width:130px">
      <option value="">All services</option><option value="ride" @selected(($filters['type'] ?? '') === 'ride')>Rides</option><option value="delivery" @selected(($filters['type'] ?? '') === 'delivery')>Deliveries</option>
    </select>
    <select class="search" name="status" aria-label="Filter by order status" style="min-width:150px">
      <option value="">All statuses</option>
      @foreach($statuses as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>@endforeach
    </select>
    <select class="search" name="assignment" aria-label="Filter by assignment" style="min-width:150px">
      <option value="">All assignments</option><option value="assigned" @selected(($filters['assignment'] ?? '') === 'assigned')>Assigned</option><option value="unassigned" @selected(($filters['assignment'] ?? '') === 'unassigned')>Unassigned</option>
    </select>
    <label class="muted" for="orders-from">From</label><input class="search" type="date" id="orders-from" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="Orders created from">
    <label class="muted" for="orders-to">To</label><input class="search" type="date" id="orders-to" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="Orders created through">
    <button class="btn" type="submit">Apply filters</button>
    @if(collect($filters)->filter()->isNotEmpty())<a class="btn btn-light" href="/admin/orders">Clear</a>@endif
  </form>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Order</th><th>Type / tier</th><th>Customer</th><th>Assigned partner</th><th>Status</th><th>Created</th><th>Dispatch</th></tr></thead>
    <tbody>
      @forelse($orders as $o)
        <tr>
          <td><strong>{{ $o->order_code }}</strong><div class="muted">{{ substr($o->id,0,8) }}</div></td>
          <td><span class="pill">{{ ucfirst($o->order_type) }}</span> {{ $o->category }}</td>
          <td>{{ $o->customer_name ?: 'Account #'.$o->creator_id }}</td>
          <td>{{ $o->partner_name ?: 'Unassigned' }}</td>
          <td><span class="pill {{ $o->status==='Completed'?'green':(in_array($o->status,['Cancelled','Returned','Delivery failed'])?'red':'amber') }}">{{ $o->status }}</span></td>
          <td>{{ \Illuminate\Support\Carbon::parse($o->created_at)->format('d M Y, H:i') }}</td>
          <td>
            @if($o->status === 'Requested' && $o->can_manual_assign)
              @php($orderPartners = ($o->order_type === 'delivery' ? $pilotPartners : $mobilityPartners)->where('workspace', $o->workspace))
              @if($orderPartners->isNotEmpty())
                <details>
                  <summary style="cursor:pointer;color:var(--green);font-weight:700">Assign partner</summary>
                  <form method="post" action="/dispatch/assign" style="display:grid;gap:8px;min-width:220px;padding:10px 0">
                    @csrf<input type="hidden" name="order_id" value="{{ $o->id }}">
                    <select name="partner_id" required class="search" style="min-width:220px">
                      <option value="">Select {{ $o->order_type === 'delivery' ? 'Pilot' : 'Mobility Partner' }}</option>
                      @foreach($orderPartners as $partner)<option value="{{ $partner->id }}">{{ $partner->name }} · #{{ $partner->id }}</option>@endforeach
                    </select>
                    <input class="search" name="reason" maxlength="200" required placeholder="Reason for manual assignment">
                    <button type="submit" class="btn">Confirm assignment</button>
                  </form>
                </details>
              @else<span class="muted">No matching role accounts</span>@endif
            @elseif($o->status === 'Requested')<span class="muted" title="This record has no matching legacy dispatch job">No dispatch action</span>
            @else<span class="muted">—</span>@endif
          </td>
        </tr>
      @empty<tr><td colspan="7" class="empty">No orders match these filters.</td>@endforelse
    </tbody>
  </table></div>
  <div class="pagination">{{ $orders->links() }}</div>
</section>
@endsection
