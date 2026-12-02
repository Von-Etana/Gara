<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Dispatch
{
    public static function check(object $account, object $job, object $d): void
    {
        DB::table('operators')->where('id', $account->id)->lockForUpdate()->first();
        $policy = DB::table('dispatch_policies')->latest('id')->first();
        $active = DB::table('gara_jobs')->where('assignee', $account->id)->whereNotIn('status', ['Completed', 'Cancelled', 'Returned'])->get();
        $details = $active->map(fn ($j) => json_decode($j->details));
        if ($d->category === 'Flexi') {
            abort_if(now('Africa/Lagos')->toDateString() !== now('Africa/Lagos')->addMinutes($d->schedule ?? 0)->addHours(5)->toDateString() || strtotime($job->created_at) + 18000 < now()->timestamp, 409, 'Choose a different same-day delivery option.');
            $recent = DB::table('job_events')->join('gara_jobs', 'gara_jobs.id', '=', 'job_events.job_id')->where('job_events.actor', $account->id)->where('job_events.status', 'Accepted')->where('gara_jobs.details->category', 'Flexi')->where('job_events.created_at', '>', now()->subHours(5))->count();
            abort_if($recent >= $policy->flexi_limit || $active->count() >= $policy->flexi_limit, 409, 'The batch is full.');
        } elseif (! $d->shared) {
            abort_if($active->isNotEmpty(), 409, 'Finish the current job first.');
        }
        foreach ($details as $other) {
            abort_if($other->category !== $d->category || $other->pickup !== $d->pickup || $other->destination !== $d->destination || ($other->stop ?? null) !== ($d->stop ?? null) || ($other->schedule ?? 0) || ($d->schedule ?? 0), 409, 'This job needs a different route or time.');
            abort_if($d->shared && ! $other->shared, 409, 'This passenger requested a private ride.');
        }
        if ($active->isNotEmpty()) {
            abort_if($active->contains(fn ($j) => $j->status !== 'Accepted'), 409, 'Pickup has already started.');
        }
        if ($job->role === 'Pilot') {
            abort_if($d->weight + $details->sum('weight') > $policy->max_kg || $d->litres + $details->sum('litres') > $policy->max_litres || max($d->length, $d->width, $d->height) > $policy->max_side_cm, 409, 'This package exceeds carrying capacity.');
        } else {
            $count = $d->passengers + $details->sum('passengers');
            abort_if($d->shared && $count > $policy->shared_seats, 409, 'The shared ride has insufficient seats.');
            $eligible = DB::table('vehicles')->where(['operator_id' => $account->id, 'status' => 'Approved', 'category' => $d->category])->where('seats', '>=', $count)->where('bags', '>=', $d->bags + $details->sum('bags'))->exists();
            abort_unless($eligible,409,'An approved vehicle with the requested category and capacity is required.');
        }
    }
}
