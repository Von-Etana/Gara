<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Referrals
{
    public static function completed(object $job): void
    {
        $participants = [$job->assignee];
        if (json_decode($job->details)->booked_as === 'Service Partner') {
            $participants[] = $job->creator;
        }
        $campaigns = DB::table('campaigns')->where('starts', '<=', now())->where('ends', '>=', now())->get();
        foreach (array_unique($participants) as $participant) {
            $account = DB::table('operators')->where('id', $participant)->lockForUpdate()->first();
            if (! $account || ! $account->referred_by) {
                continue;
            }
            foreach ($campaigns as $campaign) {
                $scope = ['campaign' => $campaign->id, 'participant' => $participant, 'referrer' => $account->referred_by];
                DB::table('referral_progress')->insertOrIgnore($scope + ['job' => $job->id, 'created_at' => now()]);
                if (DB::table('referral_progress')->where($scope)->count() >= $campaign->target) {
                    DB::table('reward_ledger')->insertOrIgnore($scope + ['amount' => $campaign->reward, 'created_at' => now()]);
                }
            }
        }
    }

    public static function summary(object $account): array
    {
        return ['code' => $account->referral_code, 'qualifying' => DB::table('referral_progress')->where('referrer', $account->id)->distinct()->count('job'),
            'earned' => DB::table('reward_ledger')->where('referrer', $account->id)->sum('amount'),
            'campaigns' => DB::table('campaigns')->where('starts', '<=', now())->where('ends', '>=', now())->get(['title', 'target', 'reward'])];
    }
}
