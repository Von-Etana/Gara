<?php

namespace App\Console\Commands;

use App\Http\Controllers\Operations;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IssueAccess extends Command
{
    protected $signature = 'gara:issue-access {name} {workspace} {roles*} {--referral=}';

    protected $description = 'Issue a private access key for explicitly approved Gara workspaces';

    public function handle(): int
    {
        $roles = array_values(array_unique($this->argument('roles')));
        if (array_diff($roles, Operations::ROLES)) {
            $this->error('Unknown role. Use the exact Gara role titles.');

            return 1;
        }
        $referrer = null;
        if ($code = $this->option('referral')) {
            $referrer = DB::table('operators')->where('workspace', $this->argument('workspace'))->where('referral_code', $code)->value('id');
            if (! $referrer) {
                $this->error('Unknown referral for this workspace.');

                return 1;
            }
        }
        $token = Str::random(60);
        DB::table('operators')->insert(['name' => $this->argument('name'), 'workspace' => $this->argument('workspace'), 'roles' => json_encode($roles), 'referred_by' => $referrer, 'referral_code' => Str::upper(Str::random(10)), 'token_hash' => hash('sha256', $token), 'created_at' => now(), 'updated_at' => now()]);
        $this->line($token);

        return 0;
    }
}
