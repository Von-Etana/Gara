<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ConfigureAdmin extends Command
{
    protected $signature = 'gara:configure-admin';

    protected $description = 'Set the local Gara dashboard administrator';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Administrator name'));
        $password = (string) $this->secret('Password (at least 12 characters)');
        if (! preg_match('/^[A-Za-z0-9_.@-]{1,80}$/', $name) || strlen($password) < 12) {
            $this->error('Use an administrator identifier and a password of at least 12 characters.');

            return 1;
        }
        $path = app()->environmentFilePath();
        $env = file_get_contents($path);
        $env = preg_replace('/^GARA_ADMIN_(?:NAME|HASH)=.*\R?/m', '', $env);
        $env = rtrim($env)."\nGARA_ADMIN_NAME='".$name."'\nGARA_ADMIN_HASH='".password_hash($password, PASSWORD_DEFAULT)."'\n";
        if (! file_put_contents($path, $env, LOCK_EX)) {
            $this->error('Could not save configuration.');

            return 1;
        }
        $this->callSilent('config:clear');
        $this->info('Administrator configured.');

        return 0;
    }
}
