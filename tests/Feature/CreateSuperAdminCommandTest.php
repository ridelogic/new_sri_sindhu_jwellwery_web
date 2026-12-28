<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class CreateSuperAdminCommandTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
    }

    public function test_creates_a_super_admin_with_matching_password_confirmation(): void
    {
        $this->artisan('admin:create-super-admin')
            ->expectsQuestion('Super Admin email', 'owner@sindhu.local')
            ->expectsQuestion('Super Admin name', 'Shop Owner')
            ->expectsQuestion('Super Admin password (min 8 characters)', 'CorrectPassword123')
            ->expectsQuestion('Confirm password', 'CorrectPassword123')
            ->expectsOutputToContain('Super Admin created successfully')
            ->assertExitCode(0);

        $admin = Admin::where('email', 'owner@sindhu.local')->first();

        $this->assertNotNull($admin);
        $this->assertSame('super_admin', $admin->role);
        $this->assertSame(1, (int) $admin->status);
        $this->assertTrue(Hash::check('CorrectPassword123', $admin->password));
    }

    public function test_mismatched_password_confirmation_is_rejected(): void
    {
        $this->artisan('admin:create-super-admin')
            ->expectsQuestion('Super Admin email', 'mismatch@sindhu.local')
            ->expectsQuestion('Super Admin name', 'Mismatch')
            ->expectsQuestion('Super Admin password (min 8 characters)', 'CorrectPassword123')
            ->expectsQuestion('Confirm password', 'TypoPassword123')
            ->expectsOutputToContain('Passwords do not match.')
            ->assertExitCode(1);

        $this->assertNull(Admin::where('email', 'mismatch@sindhu.local')->first());
    }

    public function test_short_password_is_rejected_by_validation(): void
    {
        $this->artisan('admin:create-super-admin', [
            '--email' => 'short@sindhu.local',
            '--name' => 'Short Pass',
            '--password' => 'short',
        ])->assertExitCode(1);

        $this->assertNull(Admin::where('email', 'short@sindhu.local')->first());
    }

    public function test_duplicate_email_is_rejected_without_creating_a_second_row(): void
    {
        Admin::create([
            'name' => 'Existing Admin',
            'email' => 'srisindhu@gmail.com',
            'password' => Hash::make('whatever-existing-hash'),
            'role' => 'admin',
            'status' => 1,
        ]);

        $this->artisan('admin:create-super-admin', [
            '--email' => 'srisindhu@gmail.com',
            '--name' => 'Attempted Duplicate',
            '--password' => 'NewPassword123',
        ])->assertExitCode(1);

        $this->assertSame(1, Admin::where('email', 'srisindhu@gmail.com')->count());
        $this->assertSame('admin', Admin::where('email', 'srisindhu@gmail.com')->first()->role);
    }

    public function test_warns_and_requires_confirmation_when_a_super_admin_already_exists(): void
    {
        Admin::create([
            'name' => 'First Super Admin',
            'email' => 'first@sindhu.local',
            'password' => Hash::make('whatever-existing-hash'),
            'role' => 'super_admin',
            'status' => 1,
        ]);

        // Declining the confirmation must not create the second account.
        $this->artisan('admin:create-super-admin', [
            '--email' => 'second@sindhu.local',
            '--name' => 'Second Super Admin',
            '--password' => 'NewPassword123',
        ])
            ->expectsConfirmation('Create another Super Admin account anyway?', 'no')
            ->assertExitCode(1);

        $this->assertNull(Admin::where('email', 'second@sindhu.local')->first());

        // Accepting the confirmation does create it.
        $this->artisan('admin:create-super-admin', [
            '--email' => 'second@sindhu.local',
            '--name' => 'Second Super Admin',
            '--password' => 'NewPassword123',
        ])
            ->expectsConfirmation('Create another Super Admin account anyway?', 'yes')
            ->assertExitCode(0);

        $this->assertNotNull(Admin::where('email', 'second@sindhu.local')->first());
    }

    public function test_force_flag_skips_the_existing_super_admin_warning(): void
    {
        Admin::create([
            'name' => 'First Super Admin',
            'email' => 'first@sindhu.local',
            'password' => Hash::make('whatever-existing-hash'),
            'role' => 'super_admin',
            'status' => 1,
        ]);

        $this->artisan('admin:create-super-admin', [
            '--email' => 'second@sindhu.local',
            '--name' => 'Second Super Admin',
            '--password' => 'NewPassword123',
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertNotNull(Admin::where('email', 'second@sindhu.local')->first());
    }

    public function test_password_is_hashed_not_stored_in_plain_text(): void
    {
        $this->artisan('admin:create-super-admin', [
            '--email' => 'hash-check@sindhu.local',
            '--name' => 'Hash Check',
            '--password' => 'PlainTextPassword123',
        ])->assertExitCode(0);

        $admin = Admin::where('email', 'hash-check@sindhu.local')->first();

        $this->assertNotSame('PlainTextPassword123', $admin->password);
        $this->assertTrue(Hash::check('PlainTextPassword123', $admin->password));
    }

    public function test_command_output_never_contains_the_plain_text_password(): void
    {
        $result = $this->artisan('admin:create-super-admin', [
            '--email' => 'no-leak@sindhu.local',
            '--name' => 'No Leak',
            '--password' => 'SuperSecretValue999',
        ]);

        $result->assertExitCode(0);
        $result->doesntExpectOutputToContain('SuperSecretValue999');
    }

    public function test_existing_admin_login_still_works_after_super_admin_creation(): void
    {
        Admin::create([
            'name' => 'Existing Admin',
            'email' => 'srisindhu@gmail.com',
            'password' => Hash::make('ExistingAdminPass1'),
            'role' => 'admin',
            'status' => 1,
        ]);

        $this->artisan('admin:create-super-admin', [
            '--email' => 'owner2@sindhu.local',
            '--name' => 'Owner',
            '--password' => 'OwnerPassword123',
        ])->assertExitCode(0);

        $response = $this->post('/admin/login', [
            'email' => 'srisindhu@gmail.com',
            'password' => 'ExistingAdminPass1',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertSame('admin', session('admin.role'));
    }

    public function test_new_super_admin_can_log_in_and_access_super_admin_only_pages(): void
    {
        $this->artisan('admin:create-super-admin', [
            '--email' => 'owner3@sindhu.local',
            '--name' => 'Owner',
            '--password' => 'OwnerPassword123',
        ])->assertExitCode(0);

        $response = $this->post('/admin/login', [
            'email' => 'owner3@sindhu.local',
            'password' => 'OwnerPassword123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertSame('super_admin', session('admin.role'));

        // Super-admin-only routes are reachable in the same browser session.
        $this->get('/admin/rates')->assertOk();
    }
}
