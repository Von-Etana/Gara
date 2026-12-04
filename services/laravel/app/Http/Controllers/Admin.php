<?php

namespace App\Http\Controllers;

use App\Domain\Dispatch\DispatchEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class Admin extends Controller
{
    public function loginForm()
    {
        return view('admin.login', [
            'adminConfigured' => (bool) (config('gara.admin_name') && config('gara.admin_hash')),
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $adminName = (string) config('gara.admin_name', '');
        $adminHash = (string) config('gara.admin_hash', '');

        if (! $adminName || ! $adminHash || ! hash_equals($adminName, $credentials['name']) || ! password_verify($credentials['password'], $adminHash)) {
            return back()->withErrors(['credentials' => 'Those sign-in details did not match an administrator account.'])->onlyInput('name');
        }

        $request->session()->regenerate();
        $request->session()->put('gara_admin', $adminName);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'You have been securely signed out.');
    }

    public function users(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $users = DB::table('operators')->leftJoin('wallet_accounts', 'wallet_accounts.operator_id', '=', 'operators.id')
            ->select('operators.*', 'wallet_accounts.balance as wallet_balance')->latest('operators.id')->paginate(40);
        return view('admin.users', compact('actor', 'users'));
    }

    public function finance(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $payments = DB::table('payment_transactions')->leftJoin('operators', 'operators.id', '=', 'payment_transactions.operator_id')
            ->select('payment_transactions.*', 'operators.name as operator_name')->latest('payment_transactions.created_at')->paginate(40);
        $payoutRequests = DB::table('partner_withdrawal_requests')->leftJoin('operators', 'operators.id', '=', 'partner_withdrawal_requests.operator_id')
            ->select('partner_withdrawal_requests.*', 'operators.name as partner_name')->latest('partner_withdrawal_requests.id')->paginate(30, ['*'], 'payout_page');
        $summary = [
            'captured' => (int) DB::table('payment_transactions')->where('status', 'captured')->sum('amount'),
            'authorized' => (int) DB::table('payment_transactions')->where('status', 'authorized')->sum('amount'),
            'failed' => (int) DB::table('payment_transactions')->where('status', 'failed')->sum('amount'),
            'payouts' => (int) DB::table('wallet_transactions')->where('direction', 'credit')->sum('amount'),
        ];
        return view('admin.finance', compact('actor', 'payments', 'payoutRequests', 'summary'));
    }

    public function reviewPayout(Request $r, int $id)
    {
        $actor = $this->authorizeOperator($r);
        $data = $r->validate([
            'status' => ['required', Rule::in(['Approved', 'Paid', 'Rejected'])],
            'review_note' => 'nullable|string|max:240',
        ]);

        return DB::transaction(function () use ($actor, $data, $id) {
            $request = DB::table('partner_withdrawal_requests')->where('id', $id)->lockForUpdate()->first();
            abort_unless($request, 404, 'Payout request not found.');
            $allowed = match ($request->status) {
                'Pending review' => ['Approved', 'Rejected'],
                'Approved' => ['Paid', 'Rejected'],
                default => [],
            };
            abort_unless(in_array($data['status'], $allowed, true), 409, 'This payout request has already been reviewed.');
            abort_if($data['status'] === 'Rejected' && trim((string) ($data['review_note'] ?? '')) === '', 422, 'Add a reason when rejecting a payout request.');

            $next = ['status' => $data['status'], 'review_note' => trim((string) ($data['review_note'] ?? '')) ?: null, 'reviewed_at' => now(), 'updated_at' => now()];
            DB::table('partner_withdrawal_requests')->where('id', $id)->update($next);
            $this->audit($actor, 'partner.payout.reviewed', 'partner_withdrawal_request', $id, (array) $request, $next, $next['review_note']);

            return redirect('/admin/finance')->with('saved', 'Partner payout request updated.');
        }, 3);
    }

    public function orders(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $filters = $r->validate([
            'type' => ['nullable', Rule::in(['ride', 'delivery'])],
            'status' => ['nullable', 'string', 'max:32'],
            'assignment' => ['nullable', Rule::in(['assigned', 'unassigned'])],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $query = DB::table('service_orders')
            ->leftJoin('operators as customers', 'customers.id', '=', 'service_orders.creator_id')
            ->leftJoin('operators as partners', 'partners.id', '=', 'service_orders.assignee_id')
            ->select('service_orders.*', 'customers.name as customer_name', 'partners.name as partner_name')
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('service_orders.order_type', $type))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('service_orders.status', $status))
            ->when(($filters['assignment'] ?? null) === 'assigned', fn ($q) => $q->whereNotNull('service_orders.assignee_id'))
            ->when(($filters['assignment'] ?? null) === 'unassigned', fn ($q) => $q->whereNull('service_orders.assignee_id')->where('service_orders.status', 'Requested'))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('service_orders.created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('service_orders.created_at', '<=', $date))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(function ($search) use ($like) {
                    $search->where('service_orders.order_code', 'like', $like)
                        ->orWhere('service_orders.id', 'like', $like)
                        ->orWhere('service_orders.category', 'like', $like)
                        ->orWhere('customers.name', 'like', $like)
                        ->orWhere('partners.name', 'like', $like)
                        ->orWhereExists(function ($stops) use ($like) {
                            $stops->selectRaw('1')->from('order_stops')
                                ->whereColumn('order_stops.order_id', 'service_orders.id')
                                ->where('order_stops.address', 'like', $like);
                        });
                });
            });
        $filteredTotal = (clone $query)->count('service_orders.id');
        $summary = [
            'total' => DB::table('service_orders')->count(),
            'rides' => DB::table('service_orders')->where('order_type', 'ride')->count(),
            'deliveries' => DB::table('service_orders')->where('order_type', 'delivery')->count(),
            'unassigned' => DB::table('service_orders')->whereNull('assignee_id')->where('status', 'Requested')->count(),
            'filtered' => $filteredTotal,
        ];
        $orders = $query->latest('service_orders.created_at')->paginate(40)->withQueryString();
        $dispatchableIds = DB::table('gara_jobs')->whereIn('id', $orders->getCollection()->pluck('id'))->pluck('id')->all();
        $orders->getCollection()->transform(function ($order) use ($dispatchableIds) {
            $order->can_manual_assign = in_array($order->id, $dispatchableIds, true);
            return $order;
        });
        $candidatePartners = DB::table('operators')->get(['id', 'name', 'roles', 'workspace']);
        $mobilityPartners = $candidatePartners->filter(fn ($partner) => in_array('Mobility Partner', json_decode($partner->roles, true) ?: [], true))->values();
        $pilotPartners = $candidatePartners->filter(fn ($partner) => in_array('Pilot', json_decode($partner->roles, true) ?: [], true))->values();
        $statuses = DB::table('service_orders')->select('status')->distinct()->orderBy('status')->pluck('status');
        return view('admin.orders', compact('actor', 'orders', 'summary', 'statuses', 'filters', 'mobilityPartners', 'pilotPartners'));
    }

    public function deliveries(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $packages = DB::table('packages')->join('service_orders', 'service_orders.id', '=', 'packages.order_id')->leftJoin('operators', 'operators.id', '=', 'service_orders.assignee_id')
            ->select('packages.*', 'service_orders.category', 'service_orders.status as order_status', 'operators.name as pilot_name')->latest('packages.created_at')->paginate(40);
        $exceptions = DB::table('delivery_exceptions')->latest('created_at')->limit(30)->get();
        return view('admin.deliveries', compact('actor', 'packages', 'exceptions'));
    }

    public function fleet(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $vehicles = DB::table('vehicles')->leftJoin('operators', 'operators.id', '=', 'vehicles.operator_id')
            ->select('vehicles.*', 'operators.name as partner_name')->latest('vehicles.id')->paginate(30);
        $models = DB::table('models')->latest('id')->get();
        $summary = [
            ['Pending review', DB::table('vehicles')->where('status', 'Pending review')->count()],
            ['Approved vehicles', DB::table('vehicles')->where('status', 'Approved')->count()],
            ['Declined applications', DB::table('vehicles')->where('status', 'Declined')->count()],
            ['Eligible models', $models->count()],
        ];

        return view('admin.fleet', compact('actor', 'vehicles', 'models', 'summary'));
    }

    public function support(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $reports = DB::table('support_reports')->leftJoin('operators', 'operators.id', '=', 'support_reports.actor')
            ->select('support_reports.*', 'operators.name as reporter_name')->latest('support_reports.id')->paginate(30, ['*'], 'reports_page');
        $alerts = DB::table('sos_alerts')->leftJoin('operators', 'operators.id', '=', 'sos_alerts.operator_id')
            ->select('sos_alerts.*', 'operators.name as operator_name')->latest('sos_alerts.id')->paginate(30, ['*'], 'alerts_page');
        $summary = [
            ['Open support reports', DB::table('support_reports')->where('status', 'Open')->count()],
            ['Open SOS alerts', DB::table('sos_alerts')->where('status', 'open')->count()],
            ['Resolved reports', DB::table('support_reports')->where('status', 'Resolved')->count()],
            ['Recent incidents', DB::table('sos_alerts')->count()],
        ];

        return view('admin.support', compact('actor', 'reports', 'alerts', 'summary'));
    }

    public function pricing(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $tariffs = DB::table('tariffs')->latest('id')->paginate(30, ['*'], 'tariffs_page');
        $policy = DB::table('dispatch_policies')->latest('id')->first();
        $campaigns = DB::table('campaigns')->latest('id')->paginate(20, ['*'], 'campaigns_page');

        return view('admin.pricing', compact('actor', 'tariffs', 'policy', 'campaigns'));
    }

    public function auditTrail(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $auditLogs = DB::table('admin_audit_logs')->latest('id')->paginate(50, ['*'], 'admin_page');
        $jobEvents = DB::table('job_events')->latest('id')->paginate(50, ['*'], 'events_page');

        return view('admin.audit', compact('actor', 'auditLogs', 'jobEvents'));
    }
    private function authorizeOperator(Request $r): string
    {
        $name = config('gara.admin_name');
        $secret = config('gara.admin_hash');
        abort_unless($name && $secret, 503, 'Configure the Gara administration account to open this dashboard.');
        abort_unless($r->session()->get('gara_admin') === $name, 401, 'Sign in with an administration account.');

        return $name;
    }

    public function index(Request $r)
    {
        $actor = $this->authorizeOperator($r);

        $range = $r->query('range', '7d');
        $allowedRanges = ['today', '7d', '30d', 'all'];
        if (! in_array($range, $allowedRanges, true)) {
            $range = '7d';
        }
        $today = today();
        $rangeStart = match ($range) {
            'today' => $today->copy()->startOfDay(),
            '30d' => $today->copy()->subDays(29)->startOfDay(),
            'all' => null,
            default => $today->copy()->subDays(6)->startOfDay(),
        };

        $operators = DB::table('operators')->get()->keyBy('id');
        $orderRows = DB::table('service_orders as so')
            ->leftJoin('operators as customers', 'customers.id', '=', 'so.creator_id')
            ->leftJoin('operators as partners', 'partners.id', '=', 'so.assignee_id')
            ->leftJoin('pricing_quotes as pq', 'pq.order_id', '=', 'so.id')
            ->leftJoin('charge_snapshots as cs', 'cs.order_id', '=', 'so.id')
            ->select('so.*', 'customers.name as creator_name', 'partners.name as assignee_name',
                'pq.distance_km', 'pq.fare as quoted_fare', 'pq.commission as quoted_commission',
                'pq.partner_earnings', 'cs.waiting_fee', 'cs.total_charge', 'cs.partner_credit', 'cs.platform_commission')
            ->when($rangeStart, fn ($query) => $query->where('so.created_at', '>=', $rangeStart))
            ->latest('so.created_at')
            ->get();
        $displayOrderIds = $orderRows->take(40)->pluck('id');
        $stopsByOrder = DB::table('order_stops')->whereIn('order_id', $displayOrderIds)
            ->orderBy('sequence')->get(['order_id', 'stop_type', 'address'])->groupBy('order_id');
        $allJobs = $orderRows->map(function ($order) use ($stopsByOrder) {
                $details = json_decode($order->metadata ?? '{}', true) ?: [];
                $stops = $stopsByOrder->get($order->id, collect());
                $details['pickup'] = $details['pickup'] ?? optional($stops->firstWhere('stop_type', 'pickup'))->address;
                $details['destination'] = $details['destination'] ?? optional($stops->firstWhere('stop_type', 'destination'))->address;
                $details['stop'] = $details['stop'] ?? optional($stops->firstWhere('stop_type', 'stop'))->address;
                $details['category'] = $details['category'] ?? $order->category;
                $details['schedule'] = $details['schedule'] ?? (int) $order->schedule_minutes;
                $details['scheduled_at'] = $details['scheduled_at'] ?? $order->scheduled_at;
                $waitFee = (int) ($order->waiting_fee ?? 0);
                $fare = $order->quoted_fare !== null
                    ? (int) $order->quoted_fare
                    : max(0, (int) ($order->total_charge ?? 0) - $waitFee);
                $quote = [
                    'fare' => $fare,
                    'distance' => (float) ($order->distance_km ?? 0),
                    'commission' => (int) ($order->quoted_commission ?? $order->platform_commission ?? 0),
                    'earnings' => (int) ($order->partner_earnings ?? $order->partner_credit ?? 0),
                ];

                return [
                    'id' => $order->id,
                    'code' => $order->order_code,
                    'status' => $order->status,
                    'role' => $order->order_type === 'delivery' ? 'Pilot' : 'Mobility Partner',
                    'details' => $details,
                    'quote' => $quote,
                    'creator_id' => $order->creator_id,
                    'creator_name' => $order->creator_name ?? ('Account #'.$order->creator_id),
                    'assignee_id' => $order->assignee_id,
                    'assignee_name' => $order->assignee_name,
                    'wait_fee' => $waitFee,
                    'wait_credit' => max(0, (int) ($order->partner_credit ?? 0) - (int) ($order->partner_earnings ?? 0)),
                    'created_at' => $order->created_at,
                ];
            });

        if ($r->query('export') === 'csv') {
            $filename = 'gara-operations-'.$range.'-'.$today->format('Ymd').'.csv';

            return response()->streamDownload(function () use ($allJobs) {
                $output = fopen('php://output', 'w');
                fputcsv($output, ['Order code', 'Status', 'Service', 'Category', 'Customer', 'Partner', 'Fare (NGN)', 'Commission (NGN)', 'Created at']);
                foreach ($allJobs as $job) {
                    fputcsv($output, [
                        $job['code'], $job['status'], $job['role'], $job['details']['category'] ?? '',
                        $job['creator_name'], $job['assignee_name'] ?? '', $job['quote']['fare'] ?? 0,
                        $job['quote']['commission'] ?? 0, $job['created_at'],
                    ]);
                }
                fclose($output);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $completedJobs = $allJobs->where('status', 'Completed');
        $grossVolume = $completedJobs->sum(fn ($j) => ($j['quote']['fare'] ?? 0) + $j['wait_fee']);
        $totalCommission = $completedJobs->sum(fn ($j) => ($j['quote']['commission'] ?? 0) + $j['wait_fee'] - $j['wait_credit']);
        $partnerPayouts = $completedJobs->sum(fn ($j) => ($j['quote']['earnings'] ?? 0) + $j['wait_credit']);

        $categories = ['Economy Ride', 'VIP', 'First Class', 'Flexi', 'Economy Delivery', 'Swift'];
        $categoryStats = [];
        foreach ($categories as $cat) {
            $catJobs = $allJobs->filter(fn ($j) => ($j['details']['category'] ?? '') === $cat);
            $categoryStats[$cat] = [
                'count' => $catJobs->count(),
                'revenue' => $catJobs->where('status', 'Completed')->sum(fn ($j) => ($j['quote']['fare'] ?? 0) + $j['wait_fee']),
                'commission' => $catJobs->where('status', 'Completed')->sum(fn ($j) => ($j['quote']['commission'] ?? 0)),
            ];
        }

        $topOperators = $completedJobs
            ->filter(fn ($j) => ! empty($j['assignee_id']))
            ->groupBy('assignee_id')
            ->map(function ($group, $opId) use ($operators) {
                return [
                    'name' => $operators[$opId]->name ?? ('Partner #'.$opId),
                    'jobs' => $group->count(),
                    'earnings' => $group->sum(fn ($j) => ($j['quote']['earnings'] ?? 0) + $j['wait_credit']),
                ];
            })
            ->sortByDesc('earnings')
            ->take(6)
            ->values();

        $allVehicles = DB::table('vehicles')->latest('id')->get();
        $reports = DB::table('support_reports')->latest('id')->limit(50)->get();
        $campaigns = DB::table('campaigns')->latest('id')->get();
        $models = DB::table('models')->latest('id')->get();
        $policy = DB::table('dispatch_policies')->latest('id')->first();
        $partnerRoles = ['Mobility Partner', 'Pilot', 'Service Partner'];
        $rolesByOperator = $operators->mapWithKeys(fn ($operator) => [$operator->id => json_decode($operator->roles, true) ?: []]);
        $mobilityPartners = $operators->filter(fn ($operator) => in_array('Mobility Partner', $rolesByOperator[$operator->id] ?? [], true));
        $pilots = $operators->filter(fn ($operator) => in_array('Pilot', $rolesByOperator[$operator->id] ?? [], true));
        $customers = $operators->filter(fn ($operator) => in_array('Customer', $rolesByOperator[$operator->id] ?? [], true));
        $partners = $operators->filter(fn ($operator) => count(array_intersect($partnerRoles, $rolesByOperator[$operator->id] ?? [])) > 0);
        $recentPartners = $partners
            ->sortByDesc('created_at')->take(6)->values();
        $onlinePartners = DB::table('partner_presence')
            ->join('operators', 'operators.id', '=', 'partner_presence.operator_id')
            ->where('partner_presence.is_online', true)
            ->get(['partner_presence.*', 'operators.name']);
        $trendDays = $range === 'today' ? 1 : ($range === '30d' ? 30 : 7);
        $trendStart = $rangeStart ?? $today->copy()->subDays(6)->startOfDay();
        $trendLabel = ['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'all' => 'Last 7 days'][$range];
        $jobsByDay = DB::table('service_orders')
            ->where('created_at', '>=', $trendStart)
            ->selectRaw('date(created_at) as activity_date, COUNT(*) as job_count')
            ->groupBy('activity_date')
            ->pluck('job_count', 'activity_date');
        $revenueByDay = DB::table('service_orders as so')
            ->leftJoin('charge_snapshots as cs', 'cs.order_id', '=', 'so.id')
            ->leftJoin('pricing_quotes as pq', 'pq.order_id', '=', 'so.id')
            ->where('so.created_at', '>=', $trendStart)
            ->where('so.status', 'Completed')
            ->selectRaw('date(so.created_at) as activity_date, SUM(COALESCE(cs.total_charge, pq.fare, 0)) as revenue_total')
            ->groupBy('activity_date')
            ->pluck('revenue_total', 'activity_date');
        $dailyActivity = collect(range($trendDays - 1, 0))->map(function ($daysAgo) use ($today, $jobsByDay, $revenueByDay) {
            $day = $today->copy()->subDays($daysAgo);
            $dateKey = $day->toDateString();

            return [
                'label' => $day->format('D'),
                'date' => $day->format('d M'),
                'jobs' => (int) ($jobsByDay[$dateKey] ?? 0),
                'revenue' => (int) ($revenueByDay[$dateKey] ?? 0),
            ];
        });
        $verifiedPartnerIds = $allVehicles->where('status', 'Approved')->pluck('operator_id')->unique();
        $unassignedJobs = $allJobs->filter(fn ($job) => empty($job['assignee_id']) && $job['status'] === 'Requested');
        $unassignedBacklogCount = DB::table('service_orders')->whereNull('assignee_id')->where('status', 'Requested')->count();

        $stats = [
            'requested' => $allJobs->where('status', 'Requested')->count(),
            'accepted' => $allJobs->where('status', 'Accepted')->count(),
            'active' => $allJobs->whereIn('status', ['Arrived', 'In progress', 'At destination'])->count(),
            'scheduled' => $allJobs->filter(fn ($j) => ($j['details']['schedule'] ?? 0) > 0 && ! in_array($j['status'], ['Completed', 'Cancelled', 'Returned'], true))->count(),
            'cancelled' => $allJobs->whereIn('status', ['Cancelled', 'Delivery failed', 'Returned'])->count(),
            'completed' => $completedJobs->count(),
            'totalJobs' => $allJobs->count(),
            'unassignedJobs' => $unassignedJobs->count(),
            'unassignedBacklog' => $unassignedBacklogCount,
            'rideJobs' => $allJobs->where('role', 'Mobility Partner')->count(),
            'deliveryJobs' => $allJobs->where('role', 'Pilot')->count(),
            'approvedVehicles' => $allVehicles->where('status', 'Approved')->count(),
            'pendingVehicles' => $allVehicles->where('status', 'Pending review')->count(),
            'totalOperators' => $operators->count(),
            'openReports' => $reports->where('status', 'Open')->count(),
            'openDeliveryExceptions' => DB::table('delivery_exceptions')->whereNull('resolved_at')->count(),
            'activeCampaigns' => $campaigns->count(),
            'eligibleModels' => $models->count(),
            'customers' => $customers->count(),
            'mobilityPartners' => $mobilityPartners->count(),
            'pilots' => $pilots->count(),
            'partnerAccounts' => $partners->count(),
            'onlinePartners' => $onlinePartners->count(),
            'verifiedPartners' => $verifiedPartnerIds->count(),
            'unverifiedPartners' => max(0, $partners->count() - $verifiedPartnerIds->count()),
            'openSos' => DB::table('sos_alerts')->where('status', 'open')->count(),
            'grossVolume' => $grossVolume,
            'totalCommission' => $totalCommission,
            'partnerPayouts' => $partnerPayouts,
        ];
        $visibleUnassignedJobs = $allJobs->take(40)
            ->filter(fn ($job) => empty($job['assignee_id']) && $job['status'] === 'Requested')
            ->count();

        return view('operations', [
            'actor' => $actor,
            'range' => $range,
            'rangeLabel' => ['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'all' => 'All time'][$range],
            'trendDays' => $trendDays,
            'trendLabel' => $trendLabel,
            'stats' => $stats,
            'categoryStats' => $categoryStats,
            'dailyActivity' => $dailyActivity,
            'recentPartners' => $recentPartners,
            'partnerRoles' => $partnerRoles,
            'verifiedPartnerIds' => $verifiedPartnerIds,
            'today' => $today,
            'topOperators' => $topOperators,
            'jobs' => $allJobs->take(40),
            'visibleUnassignedJobs' => $visibleUnassignedJobs,
            'reports' => $reports,
            'vehicles' => $allVehicles->where('status', 'Pending review')->values(),
            'allVehicles' => $allVehicles->take(30),
            'rules' => DB::table('tariffs')->latest('id')->get(),
            'models' => $models,
            'campaigns' => $campaigns,
            'policy' => $policy,
            'events' => DB::table('job_events')->latest('id')->limit(50)->get(),
            'sosAlerts' => DB::table('sos_alerts')->latest('id')->limit(20)->get(),
            'onlinePartners' => $onlinePartners,
            'deliveryBatches' => DB::table('delivery_batches')
                ->leftJoin('packages', 'packages.batch_id', '=', 'delivery_batches.id')
                ->select('delivery_batches.*', DB::raw('COUNT(packages.id) as package_count'))
                ->groupBy('delivery_batches.id')
                ->latest('delivery_batches.created_at')
                ->limit(15)
                ->get(),
            'deliveryExceptions' => DB::table('delivery_exceptions')->latest('id')->limit(15)->get(),
            'auditLogs' => DB::table('admin_audit_logs')->latest('id')->limit(30)->get(),
        ]);
    }

    public function resolveSos(Request $r, int $id)
    {
        $actor = $this->authorizeOperator($r);
        abort_unless(DB::table('sos_alerts')->where(['id' => $id, 'status' => 'open'])->update([
            'status' => 'resolved',
            'resolved_by' => $actor,
            'updated_at' => now(),
        ]), 409);
        $this->audit($actor, 'sos.resolved', 'sos_alert', $id, ['status' => 'open'], ['status' => 'resolved']);

        return redirect('/admin/support')->with('saved', 'SOS alert marked resolved.');
    }

    public function manualAssign(Request $r, DispatchEngine $engine)
    {
        $actor = $this->authorizeOperator($r);
        $d = $r->validate([
            'order_id' => 'required|uuid',
            'partner_id' => 'required|integer',
            'reason' => 'required|string|max:200',
        ]);
        $order = DB::table('service_orders')->where('id', $d['order_id'])->first();
        abort_unless($order && $order->status === 'Requested', 409, 'This order is no longer awaiting assignment.');
        $partner = DB::table('operators')->where('id', $d['partner_id'])->first();
        abort_unless($partner, 404, 'Partner account not found.');
        abort_unless($partner->workspace === $order->workspace, 422, 'Choose a partner from the same operating workspace.');
        $requiredRole = $order->order_type === 'delivery' ? 'Pilot' : 'Mobility Partner';
        abort_unless(in_array($requiredRole, json_decode($partner->roles, true) ?: [], true), 422, 'Choose a partner with the correct service role.');
        try {
            $engine->manualAssign($d['order_id'], (int) $d['partner_id'], $actor, $d['reason']);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            return back()->withErrors(['dispatch' => $e->getMessage()]);
        }

        return redirect('/admin/orders')->with('saved', 'Partner manually assigned.');
    }

    private function audit(string $actor, string $action, string $entityType, string|int $entityId, ?array $prev, ?array $next, ?string $reason = null): void
    {
        DB::table('admin_audit_logs')->insert([
            'actor' => $actor,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => (string) $entityId,
            'previous_value' => $prev ? json_encode($prev) : null,
            'new_value' => $next ? json_encode($next) : null,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }

    public function dispatch(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $prev = (array) DB::table('dispatch_policies')->latest('id')->first();
        $d = $r->validate(['flexi_limit' => 'required|integer|between:1,10', 'max_kg' => 'required|integer|between:1,200', 'max_litres' => 'required|integer|between:1,200', 'max_side_cm' => 'required|integer|between:1,200', 'shared_seats' => 'required|integer|between:1,4', 'wait_limit' => 'required|integer|between:0,120', 'service_percent' => 'required|integer|between:0,100', 'reason' => 'required|string|max:200']);
        $id = DB::table('dispatch_policies')->insertGetId($d + ['actor' => $actor, 'created_at' => now()]);
        $this->audit($actor, 'dispatch.policy.updated', 'dispatch_policy', $id, $prev ?: null, $d, $d['reason']);

        return redirect('/admin/pricing')->with('saved', 'Dispatch limits updated.');
    }

    public function resolve(Request $r, int $id)
    {
        $actor = $this->authorizeOperator($r);
        $prev = (array) DB::table('support_reports')->where('id', $id)->first();
        $data = $r->validate(['reply' => 'required|string|max:240']);
        abort_unless(DB::table('support_reports')->where(['id' => $id, 'status' => 'Open'])->update($data + ['reviewer' => $actor, 'status' => 'Resolved', 'updated_at' => now()]), 409);
        $this->audit($actor, 'support.report.resolved', 'support_report', $id, $prev ?: null, $data + ['status' => 'Resolved'], $data['reply']);

        return redirect('/admin/support');
    }

    public function model(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $data = $r->validate(['make' => 'required|string|max:60', 'model' => 'required|string|max:60', 'min_year' => 'required|integer|min:1980|max:2100', 'category' => 'required|in:Economy Ride,VIP,First Class']);
        abort_if($data['category'] === 'First Class' && $data['min_year'] < 2022, 422);
        $id = DB::table('models')->insertGetId($data + ['actor' => $actor, 'created_at' => now()]);
        $this->audit($actor, 'vehicle_model.added', 'model', $id, null, $data);

        return redirect('/admin/fleet')->with('saved', 'Eligible vehicle model added.');
    }

    public function document(Request $r, int $id, string $type)
    {
        $this->authorizeOperator($r);
        $v = DB::table('vehicles')->find($id);
        abort_unless($v, 404);
        $path = json_decode($v->files, true)[$type] ?? null;
        abort_unless($path, 404);

        return Storage::disk('local')->download($path);
    }

    public function signedDocument(int $id, string $type)
    {
        $v = DB::table('vehicles')->find($id);
        abort_unless($v, 404);
        $path = json_decode($v->files, true)[$type] ?? null;
        abort_unless($path, 404);

        return Storage::disk('local')->download($path);
    }

    public function review(Request $r, int $id)
    {
        $actor = $this->authorizeOperator($r);
        $r->validate(['decision' => 'required|in:Approved,Declined']);
        $v = DB::table('vehicles')->where('status', 'Pending review')->find($id);
        abort_unless($v, 409);
        abort_if($r->decision === 'Approved' && $v->category === 'Unclassified', 422, 'Configure an eligible model and submit a new application.');
        DB::table('vehicles')->where('id', $id)->where('status', 'Pending review')->update(['status' => $r->decision, 'reviewer' => $actor, 'reviewed_at' => now(), 'updated_at' => now()]);
        $this->audit($actor, 'vehicle.reviewed', 'vehicle', $id, ['status' => $v->status], ['status' => $r->decision], $r->decision);

        return redirect('/admin/fleet');
    }

    public function campaign(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $data = $r->validate(['title' => 'required|string|max:100', 'target' => 'required|integer|min:1', 'reward' => 'required|integer|min:1', 'starts' => 'required|date', 'ends' => 'required|date|after:starts']);
        foreach (['starts', 'ends'] as $key) {
            $data[$key] = Carbon::parse($data[$key], 'UTC')->format('Y-m-d H:i:s');
        }
        $id = DB::table('campaigns')->insertGetId($data + ['actor' => $actor, 'created_at' => now()]);
        $this->audit($actor, 'campaign.created', 'campaign', $id, null, $data);

        return redirect('/admin/pricing')->with('saved', 'Referral campaign created.');
    }

    public function save(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $values = $r->validate(['category' => ['required', Rule::exists('tariffs', 'category')], 'base' => 'required|integer|min:1|max:1000000', 'per_km' => 'required|integer|min:0|max:100000', 'per_kg' => 'required|integer|min:0|max:10000', 'per_litre' => 'required|integer|min:0|max:10000', 'handling' => 'required|integer|min:0|max:100000', 'commission' => 'required|integer|min:0|max:100', 'grace' => 'required|integer|min:0|max:60', 'waiting' => 'required|integer|min:0|max:10000', 'effective_at' => 'required|date', 'reason' => 'required|string|max:200']);
        $values['effective_at'] = Carbon::parse($values['effective_at'], 'UTC')->utc()->format('Y-m-d H:i:s');
        $prev = (array) DB::table('tariffs')->where('category', $values['category'])->latest('id')->first();
        $id = DB::table('tariffs')->insertGetId($values + ['actor' => $actor]);
        $this->audit($actor, 'tariff.created', 'tariff', $id, $prev ?: null, $values, $values['reason']);

        return redirect('/admin/pricing')->with('saved', 'Tariff version saved.');
    }
}
