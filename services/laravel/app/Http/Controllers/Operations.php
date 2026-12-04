<?php

namespace App\Http\Controllers;

use App\Domain\CoreOrders\OrderService;
use App\Domain\Identity\AuthService;
use App\Services\Dispatch;
use App\Services\Referrals;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class Operations extends Controller
{
    const ROLES = ['Customer', 'Mobility Partner', 'Pilot', 'Service Partner'];

    const PLACES = [
        'Lekki Phase 1' => [6.447, 3.472],
        'Victoria Island' => [6.428, 3.422],
        'Ikoyi' => [6.454, 3.435],
        'Oniru' => [6.427, 3.448],
        'Ikeja, Lagos' => [6.6018, 3.3515],
        'Wuse II, Abuja' => [9.0765, 7.4760],
        'Maitama, Abuja' => [9.0882, 7.4934],
        'Garki, Abuja' => [9.0339, 7.4892],
        'GRA Phase 2, Port Harcourt' => [4.8242, 7.0037],
        'Bodija, Ibadan' => [7.4193, 3.9068],
        'Nassarawa, Kano' => [11.9964, 8.5453],
        'New Haven, Enugu' => [6.4584, 7.5142],
        'GRA, Benin City' => [6.3176, 5.6145],
        'Ewet Housing, Uyo' => [5.0211, 7.9344],
        'Oke-Ilewo, Abeokuta' => [7.1364, 3.3441],
    ];

    const DELIVERY = ['Flexi', 'Economy Delivery', 'Swift'];

    public function preview()
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        $token = Str::random(60);
        $id = DB::table('operators')->insertGetId(['workspace' => 'preview-'.Str::uuid(), 'referral_code' => Str::upper(Str::random(10)), 'name' => 'Preview account', 'roles' => json_encode(self::ROLES), 'token_hash' => hash('sha256', $token), 'created_at' => now(), 'updated_at' => now()]);
        foreach (DB::table('models')->get() as $m) {
            DB::table('vehicles')->insert(['operator_id' => $id, 'make' => $m->make, 'model' => $m->model, 'year' => max(2022, $m->min_year), 'registration' => 'PREVIEW-'.$m->id, 'seats' => 4, 'bags' => 2, 'condition' => 'Preview fixture', 'category' => $m->category, 'status' => 'Approved', 'files' => '{}', 'reviewer' => 'Preview fixture', 'reviewed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }

        return ['token' => $token];
    }

    protected function account(Request $r)
    {
        $a = app(AuthService::class)->resolveFromBearer($r->bearerToken());
        abort_unless($a, 401, 'Sign in to continue.');

        return $a;
    }

    public function identity(Request $r)
    {
        $a = $this->account($r);

        return ['name' => $a->name, 'roles' => json_decode($a->roles)];
    }

    protected function role(Request $r, $a)
    {
        $role = $r->header('X-Gara-Role', 'Customer');
        abort_unless(in_array($role, json_decode($a->roles), true), 403, 'This role is unavailable.');

        return $role;
    }

    public function workspace(Request $r)
    {
        $a = $this->account($r);
        $role = $this->role($r, $a);
        $jobs = DB::table('gara_jobs')->where('workspace', $a->workspace)->where('status', '!=', 'Quote');
        if (in_array($role, ['Pilot', 'Mobility Partner'])) {
            $jobs->where('role', $role)->where(fn ($q) => $q->where('status', 'Requested')->orWhere('assignee', $a->id));
        } else {
            $jobs->where('creator', $a->id)->where('details->booked_as', $role);
        }
        $rows = $jobs->latest('created_at')->get()->map(fn ($j) => $this->present($j));
        $rows = $rows->sortBy(fn ($j) => ($j['details']->category ?? null) === 'Swift' ? 0 : 1)->values();
        $finished = $rows->where('status', 'Completed');
        $earnings = ['completed' => $finished->count(), 'net' => $finished->sum(fn ($j) => $role === 'Service Partner' ? ($j['quote']->serviceCredit ?? 0) : $j['quote']->earnings + $j['waitCredit']),
            'commission' => $finished->sum(fn ($j) => $j['quote']->commission + $j['waitFee'] - $j['waitCredit'])];

        return ['earnings' => $earnings, 'preview' => str_starts_with($a->workspace, 'preview-'), 'vehicles' => $role === 'Mobility Partner' ? DB::table('vehicles')->where('operator_id', $a->id)->get(['make', 'model', 'status', 'category']) : [], 'roles' => json_decode($a->roles), 'places' => array_keys(self::PLACES), 'jobs' => $rows, 'name' => $a->name, 'profile' => $a->profile ? json_decode($a->profile, true) : [], 'referrals' => Referrals::summary($a)];
    }

    private function present($j)
    {
        return ['id' => $j->id, 'status' => $j->status, 'details' => json_decode($j->details), 'quote' => json_decode($j->quote), 'waitingStages' => DB::table('wait_receipts')->where('job_id', $j->id)->get(['stage', 'seconds', 'fee', 'credit', 'reason']), 'reports' => DB::table('support_reports')->where('job_id', $j->id)->get(['status', 'message', 'reply']), 'updated' => $j->updated_at, 'arrival' => $j->arrived_at, 'waitStart' => $j->wait_start, 'waitSeconds' => $j->wait_seconds, 'waitFee' => $j->wait_fee, 'waitCredit' => $j->wait_credit, 'waitReason' => $j->wait_reason];
    }

    private function resolveCoords(string $place, ?array $supplied = null): array
    {
        if (isset(self::PLACES[$place])) {
            return self::PLACES[$place];
        }
        if (is_array($supplied) && isset($supplied['lat'], $supplied['lon']) && is_numeric($supplied['lat']) && is_numeric($supplied['lon'])) {
            return [(float) $supplied['lat'], (float) $supplied['lon']];
        }
        $lower = strtolower($place);
        foreach (self::PLACES as $name => $coords) {
            $city = strtolower(trim(explode(',', $name)[1] ?? $name));
            $area = strtolower(trim(explode(',', $name)[0]));
            if (str_contains($lower, $area) || str_contains($lower, $city)) {
                $h = crc32($lower);
                $dLat = (($h % 100) - 50) * 0.0008;
                $dLon = ((($h >> 8) % 100) - 50) * 0.0008;

                return [$coords[0] + $dLat, $coords[1] + $dLon];
            }
        }
        $h = crc32($lower);

        return [6.45 + (($h % 120) - 60) * 0.001, 3.42 + ((($h >> 8) % 120) - 60) * 0.001];
    }

    public function quote(Request $r)
    {
        $a = $this->account($r);
        $role = $this->role($r, $a);
        abort_unless(in_array($role, ['Customer', 'Service Partner']), 403);
        $d = $r->validate([
            'pickup' => 'required|string|min:2|max:120',
            'destination' => 'required|string|min:2|max:120|different:pickup',
            'category' => ['required', Rule::in(array_merge(self::DELIVERY, ['Economy Ride', 'VIP', 'First Class']))],
            'passengers' => 'required|integer|min:1|max:4', 'bags' => 'required|integer|min:0|max:2', 'shared' => 'required|boolean',
            'handling' => ['required', Rule::in(['Handy', 'Bulky', 'Fragile'])],
            'schedule' => 'sometimes|integer|min:0|max:43200',
            'scheduled_at' => 'nullable|string|max:60',
            'stop' => 'nullable|string|min:2|max:120|different:pickup|different:destination',
            'pickup_coords' => 'nullable|array',
            'pickup_coords.lat' => 'nullable|numeric|between:-90,90',
            'pickup_coords.lon' => 'nullable|numeric|between:-180,180',
            'destination_coords' => 'nullable|array',
            'destination_coords.lat' => 'nullable|numeric|between:-90,90',
            'destination_coords.lon' => 'nullable|numeric|between:-180,180',
            'stop_coords' => 'nullable|array',
            'stop_coords.lat' => 'nullable|numeric|between:-90,90',
            'stop_coords.lon' => 'nullable|numeric|between:-180,180',
            'weight' => 'sometimes|numeric|min:0.1|max:100', 'length' => 'sometimes|integer|min:1|max:200', 'width' => 'sometimes|integer|min:1|max:200', 'height' => 'sometimes|integer|min:1|max:200', 'notes' => 'nullable|string|max:240', 'customer' => 'nullable|string|max:80',
        ]);
        $d['pickup'] = trim($d['pickup']);
        $d['destination'] = trim($d['destination']);
        $d['stop'] = isset($d['stop']) && trim((string) $d['stop']) !== '' ? trim((string) $d['stop']) : null;
        abort_if(strcasecmp($d['pickup'], $d['destination']) === 0, 422, 'The destination and pickup must be different.');
        abort_if($d['stop'] && (strcasecmp($d['stop'], $d['pickup']) === 0 || strcasecmp($d['stop'], $d['destination']) === 0), 422, 'The stop must differ from pickup and destination.');
        abort_if($role === 'Service Partner' && empty($d['customer']), 422, 'Enter the customer reference.');
        $delivery = in_array($d['category'], self::DELIVERY);
        abort_if($d['shared'] && $d['category'] !== 'Economy Ride', 422, 'Sharing is available only for Economy rides.');
        abort_if($d['category'] === 'Flexi' && $d['handling'] !== 'Handy', 422, 'Choose Economy Delivery for extra handling.');
        $d += ['weight' => 1, 'length' => 20, 'width' => 15, 'height' => 10, 'schedule' => 0, 'stop' => null];
        $d['litres'] = $d['length'] * $d['width'] * $d['height'] / 1000;
        $policy = DB::table('dispatch_policies')->latest('id')->first();
        abort_if($delivery && ($d['weight'] > $policy->max_kg || $d['litres'] > $policy->max_litres || max($d['length'], $d['width'], $d['height']) > $policy->max_side_cm), 422, 'Reduce the package load or arrange a suitable vehicle.');
        abort_if($d['category'] === 'Flexi' && now('Africa/Lagos')->toDateString() !== now('Africa/Lagos')->addMinutes($d['schedule'])->addHours(5)->toDateString(), 422, 'The five-hour Flexi window ends after midnight. Choose another category.');
        $d['booked_as'] = $role;
        $rule = DB::table('tariffs')->where('category', $d['category'])->where('effective_at', '<=', now())->orderByDesc('effective_at')->orderByDesc('id')->firstOrFail();
        [$lat,$lon] = $this->resolveCoords($d['pickup'], $d['pickup_coords'] ?? null);
        [$endLat,$endLon] = $this->resolveCoords($d['destination'], $d['destination_coords'] ?? null);
        $km = max(1, round(hypot(($endLat - $lat) * 111, ($endLon - $lon) * 110) * 1.35, 1));
        if ($d['stop']) {
            [$midLat,$midLon] = $this->resolveCoords($d['stop'], $d['stop_coords'] ?? null);
            $km = max(1, round(1.35 * (hypot(($midLat - $lat) * 111, ($midLon - $lon) * 110) + hypot(($endLat - $midLat) * 111, ($endLon - $midLon) * 110)), 1));
        }
        $sizeFee = $delivery ? round($d['weight'] * $rule->per_kg + $d['litres'] * $rule->per_litre) : 0;
        $handlingFee = $delivery && $d['handling'] !== 'Handy' ? $rule->handling : 0;
        $fare = $rule->base + round($rule->per_km * $km) + $sizeFee + $handlingFee;
        $commission = round($fare * $rule->commission / 100);
        $quote = ['fare' => $fare, 'waitLimit' => $policy->wait_limit, 'serviceCredit' => $role === 'Service Partner' ? min($commission, round($fare * $policy->service_percent / 100)) : 0, 'base' => $rule->base, 'distance' => $km, 'sizeFee' => $sizeFee, 'handlingFee' => $handlingFee, 'distanceFare' => round($rule->per_km * $km), 'commission' => $commission, 'earnings' => $fare - $commission, 'grace' => $rule->grace, 'waiting' => $rule->waiting, 'commissionPercent' => $rule->commission, 'rule' => $rule->id, 'eta' => $d['category'] === 'Flexi' ? 'Within 5 hours' : (ceil($km * 3) + 10).'–'.(ceil($km * 3) + 25).' min', 'pickupEta' => '5–12 min'];
        $id = (string) Str::uuid();
        DB::table('gara_jobs')->insert(['id' => $id, 'workspace' => $a->workspace, 'creator' => $a->id, 'role' => $delivery ? 'Pilot' : 'Mobility Partner', 'status' => 'Quote', 'details' => json_encode($d), 'quote' => json_encode($quote), 'created_at' => now(), 'updated_at' => now()]);
        app(OrderService::class)->syncQuote(
            $id,
            $a,
            $d,
            $quote,
            [$lat, $lon],
            [$endLat, $endLon],
            isset($midLat, $midLon) ? [$midLat, $midLon] : null,
        );

        return ['id' => $id, 'quote' => $quote];
    }

    public function report(Request $r, string $id)
    {
        $a = $this->account($r);
        $role = $this->role($r, $a);
        $j = DB::table('gara_jobs')->where(['id' => $id, 'workspace' => $a->workspace])->first();
        abort_unless($j && (($j->creator === $a->id && json_decode($j->details)->booked_as === $role) || ($j->assignee === $a->id && $role === $j->role)), 403);
        $message = $r->validate(['message' => 'required|string|min:3|max:240'])['message'];
        $report = DB::table('support_reports')->insertGetId(['job_id' => $id, 'actor' => $a->id, 'message' => $message, 'created_at' => now(), 'updated_at' => now()]);

        return ['report' => $report];
    }

    public function transition(Request $r, string $id)
    {
        $a = $this->account($r);
        $role = $this->role($r, $a);
        $r->validate(['action' => 'required|string', 'note' => 'nullable|string|max:240']);

        return DB::transaction(function () use ($r, $a, $role, $id) {
            $j = DB::table('gara_jobs')->where(['id' => $id, 'workspace' => $a->workspace])->lockForUpdate()->first();
            abort_unless($j, 404);
            $action = $r->input('action');
            $d = json_decode($j->details);
            if (in_array($action, ['Acknowledge arrival', 'Waive waiting'])) {
                abort_unless($role === $d->booked_as && $j->creator === $a->id && in_array($j->status, ['Arrived', 'At destination']), 403);
                abort_if($j->wait_reason || ($action === 'Acknowledge arrival' && $j->wait_start), 409, 'Waiting has already been recorded.');
                $values = $action === 'Acknowledge arrival' ? ['wait_start' => now()] : ['wait_reason' => trim((string) $r->input('note')), 'wait_start' => null];
                abort_if($action === 'Waive waiting' && ! $values['wait_reason'], 422, 'Enter the reason for the adjustment.');
                DB::table('gara_jobs')->where('id', $id)->update($values);
                DB::table('job_events')->insert(['job_id' => $id, 'actor' => $a->id, 'status' => $action, 'note' => $r->input('note'), 'created_at' => now()]);

                return ['status' => $j->status];
            }
            if (in_array($action, ['Requested', 'Cancelled'])) {
                abort_unless($j->creator === $a->id && $role === $d->booked_as, 403);
                $allowed = $action === 'Requested' ? ['Quote'] : ['Requested', 'Accepted'];
                abort_if($action === 'Requested' && strtotime($j->created_at) < now()->timestamp - 600, 409, 'Quote expired. Request a fresh estimate.');
            } else {
                abort_unless($role === $j->role && (! $j->assignee || $j->assignee === $a->id), 403);
                $allowed = match ($action) {
                    'Accepted' => ['Requested'],'Arrived' => ['Accepted'],'In progress' => ['Arrived'],'At destination' => $role === 'Pilot' ? ['In progress'] : [],'Completed' => ['In progress', 'At destination'],'Delivery failed' => $role === 'Pilot' ? ['In progress', 'At destination'] : [],'Returned' => ['Delivery failed'],default => []
                };
                if ($action === 'Accepted') {
                    Dispatch::check($a, $j, $d);
                }
                if ($role === 'Pilot' && in_array($action, ['In progress', 'Completed', 'Delivery failed', 'Returned'])) {
                    abort_unless(trim((string) $r->input('note')), 422, 'Add pickup, delivery or return evidence.');
                }
            }
            abort_unless(in_array($j->status, $allowed), 409, 'This booking has changed. Refresh its status.');
            $changes = ['status' => $action, 'updated_at' => now()];
            if (in_array($action, ['Arrived', 'At destination'])) {
                if (! str_starts_with($a->workspace, 'preview-')) {
                    $gps = $r->validate(['lat' => 'required|numeric|between:-90,90', 'lon' => 'required|numeric|between:-180,180', 'accuracy' => 'required|numeric|between:0,60']);
                    $place = $action === 'Arrived' ? $d->pickup : $d->destination;
                    $supplied = $action === 'Arrived' ? (array) ($d->pickup_coords ?? []) : (array) ($d->destination_coords ?? []);
                    [$lat,$lon] = $this->resolveCoords($place, $supplied);
                    abort_if(hypot(($gps['lat'] - $lat) * 111000, ($gps['lon'] - $lon) * 110000) > 120, 422, 'Move to the agreed pickup point to mark arrival.');
                }
                $changes += ['arrived_at' => now(), 'wait_start' => null, 'wait_reason' => null];
            }
            if (in_array($j->status, ['Arrived', 'At destination']) && in_array($action, ['In progress', 'Completed', 'Delivery failed'])) {
                $quote = json_decode($j->quote);
                $seconds = $j->wait_start && ! $j->wait_reason ? max(0, now()->timestamp - strtotime($j->wait_start)) : 0;
                $chargeable = min($quote->waitLimit ?? 30, max(0, floor($seconds / 60) - $quote->grace));
                $fee = $chargeable * $quote->waiting;
                $credit = $fee - round($fee * $quote->commissionPercent / 100);
                DB::table('wait_receipts')->insert(['job_id' => $id, 'stage' => $j->status === 'Arrived' ? 'Pickup' : 'Delivery', 'seconds' => $seconds, 'fee' => $fee, 'credit' => $credit, 'reason' => $j->wait_reason, 'created_at' => now()]);
                $changes += ['wait_seconds' => $j->wait_seconds + $seconds, 'wait_fee' => $j->wait_fee + $fee, 'wait_credit' => $j->wait_credit + $credit, 'wait_start' => null];
            }
            if ($action === 'Accepted') {
                $changes['assignee'] = $a->id;
            }
            abort_unless(DB::table('gara_jobs')->where(['id' => $id, 'status' => $j->status])->update($changes), 409);
            DB::table('job_events')->insert(['job_id' => $id, 'actor' => $a->id, 'status' => $action, 'note' => $r->input('note'), 'created_at' => now()]);
            $updatedJob = DB::table('gara_jobs')->where('id', $id)->first();
            app(OrderService::class)->syncTransition($id, $a, $role, $j->status, $action, $r->input('note'), $updatedJob);
            if ($action === 'Completed') {
                Referrals::completed($j);
            }

            return ['status' => $action];
        }, 3);
    }
}
