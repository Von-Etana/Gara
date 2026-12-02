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
        $summary = [
            'captured' => (int) DB::table('payment_transactions')->where('status', 'captured')->sum('amount'),
            'authorized' => (int) DB::table('payment_transactions')->where('status', 'authorized')->sum('amount'),
            'failed' => (int) DB::table('payment_transactions')->where('status', 'failed')->sum('amount'),
            'payouts' => (int) DB::table('wallet_transactions')->where('direction', 'credit')->sum('amount'),
        ];
        return view('admin.finance', compact('actor', 'payments', 'summary'));
    }

    public function orders(Request $r)
    {
        $actor = $this->authorizeOperator($r);
        $orders = DB::table('service_orders')->leftJoin('operators as customers', 'customers.id', '=', 'service_orders.creator_id')->leftJoin('operators as partners', 'partners.id', '=', 'service_orders.assignee_id')
            ->select('service_orders.*', 'customers.name as customer_name', 'partners.name as partner_name')->latest('service_orders.created_at')->paginate(40);
        return view('admin.orders', compact('actor', 'orders'));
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

        $operators = DB::table('operators')->get()->keyBy('id');
        $allJobs = DB::table('gara_jobs')
            ->where('status', '!=', 'Quote')
            ->latest('created_at')
            ->get()
            ->map(function ($j) use ($operators) {
                $details = json_decode($j->details, true) ?: [];
                $quote = json_decode($j->quote, true) ?: [];

                return [
                    'id' => $j->id,
                    'status' => $j->status,
                    'role' => $j->role,
                    'details' => $details,
                    'quote' => $quote,
                    'creator_id' => $j->creator,
                    'creator_name' => $operators[$j->creator]->name ?? ('Account #'.$j->creator),
                    'assignee_id' => $j->assignee,
                    'assignee_name' => $j->assignee ? ($operators[$j->assignee]->name ?? ('Partner #'.$j->assignee)) : null,
                    'wait_fee' => (int) ($j->wait_fee ?? 0),
                    'wait_credit' => (int) ($j->wait_credit ?? 0),
                    'created_at' => $j->created_at,
                ];
            });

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
        $today = today();
        $trendStart = $today->copy()->subDays(6)->startOfDay();
        $jobsByDay = DB::table('gara_jobs')
            ->where('created_at', '>=', $trendStart)
            ->where('status', '!=', 'Quote')
            ->selectRaw('date(created_at) as activity_date, COUNT(*) as job_count')
            ->groupBy('activity_date')
            ->pluck('job_count', 'activity_date');
        $revenueByDay = DB::table('gara_jobs')
            ->where('created_at', '>=', $trendStart)
            ->where('status', 'Completed')
            ->selectRaw("date(created_at) as activity_date, SUM(CAST(json_extract(quote, '$.fare') AS INTEGER) + COALESCE(wait_fee, 0)) as revenue_total")
            ->groupBy('activity_date')
            ->pluck('revenue_total', 'activity_date');
        $dailyActivity = collect(range(6, 0))->map(function ($daysAgo) use ($today, $jobsByDay, $revenueByDay) {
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

        $stats = [
            'requested' => $allJobs->where('status', 'Requested')->count(),
            'accepted' => $allJobs->where('status', 'Accepted')->count(),
            'active' => $allJobs->whereIn('status', ['Arrived', 'In progress', 'At destination'])->count(),
            'scheduled' => $allJobs->filter(fn ($j) => ($j['details']['schedule'] ?? 0) > 0 && ! in_array($j['status'], ['Completed', 'Cancelled', 'Returned'], true))->count(),
            'cancelled' => $allJobs->whereIn('status', ['Cancelled', 'Delivery failed', 'Returned'])->count(),
            'completed' => $completedJobs->count(),
            'totalJobs' => $allJobs->count(),
            'rideJobs' => $allJobs->where('role', 'Mobility Partner')->count(),
            'deliveryJobs' => $allJobs->where('role', 'Pilot')->count(),
            'approvedVehicles' => $allVehicles->where('status', 'Approved')->count(),
            'pendingVehicles' => $allVehicles->where('status', 'Pending review')->count(),
            'totalOperators' => $operators->count(),
            'openReports' => $reports->where('status', 'Open')->count(),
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

        return view('operations', [
            'actor' => $actor,
            'stats' => $stats,
            'categoryStats' => $categoryStats,
            'dailyActivity' => $dailyActivity,
            'recentPartners' => $recentPartners,
            'partnerRoles' => $partnerRoles,
            'verifiedPartnerIds' => $verifiedPartnerIds,
            'today' => $today,
            'topOperators' => $topOperators,
            'jobs' => $allJobs->take(40),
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
        $engine->manualAssign($d['order_id'], (int) $d['partner_id'], $actor, $d['reason']);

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
