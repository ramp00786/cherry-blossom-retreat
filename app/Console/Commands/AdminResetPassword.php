<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Lost password and no recovery codes left. The live server has no SSH, so this
 * runs on the developer's computer and prints an SQL statement to paste into
 * phpMyAdmin. The admin must choose a new password at the next sign-in.
 */
class AdminResetPassword extends Command
{
    protected $signature = 'cms:admin-reset {username=admin} {--apply : Also change it in the local database}';
    protected $description = 'Make a new temporary admin password (prints SQL for phpMyAdmin)';

    public function handle(): int
    {
        $user = (string) $this->argument('username');
        if (! preg_match('/^[A-Za-z0-9._-]{3,40}$/', $user)) {
            $this->error('Invalid username.');
            return self::FAILURE;
        }
        $password = DatabaseSeeder::temporaryPassword();
        $hash = Hash::make($password);

        $this->newLine();
        $this->warn("  Temporary password for '$user':  $password");
        $this->line('  Give it to the owner privately. They must change it at the next sign-in.');
        $this->newLine();
        $this->line('  Paste this in phpMyAdmin → your database → SQL → Go:');
        $this->newLine();
        $this->line("UPDATE admins SET password = '$hash', must_change_password = 1, failed_attempts = 0, locked_until = NULL, session_id = NULL WHERE username = '$user';");
        $this->newLine();

        if ($this->option('apply')) {
            $n = Admin::where('username', $user)->update([
                'password' => $hash, 'must_change_password' => true, 'failed_attempts' => 0, 'locked_until' => null, 'session_id' => null,
            ]);
            $this->info($n ? '  Applied to the local database.' : '  No such admin in the local database.');
        }
        return self::SUCCESS;
    }
}
