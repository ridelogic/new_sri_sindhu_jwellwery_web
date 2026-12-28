<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Local-only Super Admin provisioning. There is deliberately no web route
 * or UI for this — a Super Admin account is created exclusively from the
 * command line by whoever has local/server access.
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'admin:create-super-admin
        {--email= : Email address for the Super Admin}
        {--name= : Display name for the Super Admin}
        {--password= : Password (prompted securely, with confirmation, if omitted)}
        {--force : Skip the warning/confirmation when a Super Admin already exists}';

    protected $description = 'Create a Super Admin account (local-only, no public registration page)';

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('Super Admin email');
        $name = $this->option('name') ?: $this->ask('Super Admin name');

        if ($this->option('password')) {
            $password = $this->option('password');
        } else {
            $password = $this->secret('Super Admin password (min 8 characters)');
            $confirmPassword = $this->secret('Confirm password');

            if ($password !== $confirmPassword) {
                $this->error('Passwords do not match.');
                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            compact('email', 'name', 'password'),
            [
                'email' => 'required|email',
                'name' => 'required|string|max:100',
                'password' => 'required|string|min:8',
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        $existing = Admin::where('email', $email)->first();

        if ($existing) {
            // Prevent accidental duplicate creation — surface the existing
            // account instead of silently creating a second row for the
            // same email (the column is also unique at the DB level).
            $this->error("An admin account with email [{$email}] already exists (id={$existing->id}, role={$existing->role}).");
            $this->line('Use a different email, or update that account directly if you intended to promote it.');
            return self::FAILURE;
        }

        // Prevent an *accidental* second Super Admin: warn and ask for
        // confirmation (instead of silently proceeding) when one or more
        // Super Admin accounts already exist under a different email.
        $otherSuperAdmins = Admin::where('role', 'super_admin')->get(['id', 'name', 'email']);

        if ($otherSuperAdmins->isNotEmpty() && !$this->option('force')) {
            $this->warn('A Super Admin account already exists:');
            foreach ($otherSuperAdmins as $existingSuperAdmin) {
                $this->line("  - id={$existingSuperAdmin->id}, email={$existingSuperAdmin->email}, name={$existingSuperAdmin->name}");
            }

            if (!$this->confirm('Create another Super Admin account anyway?', false)) {
                $this->line('Cancelled. No account was created.');
                return self::FAILURE;
            }
        }

        $admin = Admin::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'super_admin',
            'status' => 1,
        ]);

        $this->info("Super Admin created successfully: id={$admin->id}, email={$admin->email}");

        return self::SUCCESS;
    }
}
