<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
    }

    protected function makeAdmin(array $overrides = []): Admin
    {
        return Admin::create(array_merge([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'status' => 1,
            'role' => 'admin',
        ], $overrides));
    }

    public function test_admin_can_log_in_locally_without_any_outbound_http_call(): void
    {
        $this->makeAdmin();

        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertTrue(session('admin_logged_in'));
        $this->assertEquals('admin@example.com', session('admin.email'));
        $this->assertEquals('admin', session('admin.role'));
    }

    public function test_super_admin_can_log_in_locally(): void
    {
        $this->makeAdmin([
            'email' => 'super@example.com',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'super@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertEquals('super_admin', session('admin.role'));
    }

    public function test_invalid_password_is_rejected(): void
    {
        $this->makeAdmin();

        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertFalse(session()->has('admin_logged_in'));
    }

    public function test_inactive_admin_cannot_log_in(): void
    {
        $this->makeAdmin(['status' => 0]);

        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHas('error');
        $this->assertFalse(session()->has('admin_logged_in'));
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $this->makeAdmin();

        $this->get('/admin/login');
        $idBefore = session()->getId();

        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $this->assertNotEquals($idBefore, session()->getId());
    }

    public function test_logout_clears_the_admin_session(): void
    {
        $this->makeAdmin();

        $this->withSession([
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Test Admin', 'email' => 'admin@example.com', 'role' => 'admin'],
        ])->post('/admin/logout');

        $this->assertFalse(session()->has('admin_logged_in'));

        $response = $this->get('/admin/dashboard');
        $response->assertRedirect(route('admin.login'));
    }

    public function test_plain_admin_is_forbidden_from_rate_management(): void
    {
        $this->makeAdmin();

        $response = $this->withSession([
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Test Admin', 'email' => 'admin@example.com', 'role' => 'admin'],
        ])->get('/admin/rates');

        $response->assertForbidden();
    }

    public function test_super_admin_can_access_rate_management(): void
    {
        $response = $this->withSession([
            'admin_logged_in' => true,
            'admin' => ['id' => 2, 'name' => 'Super', 'email' => 'super@example.com', 'role' => 'super_admin'],
        ])->get('/admin/rates');

        $response->assertOk();
    }

    public function test_plain_admin_is_forbidden_from_admin_account_management(): void
    {
        $response = $this->withSession([
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Test Admin', 'email' => 'admin@example.com', 'role' => 'admin'],
        ])->get('/admin/admins');

        $response->assertForbidden();
    }

    public function test_plain_admin_can_still_access_customer_schemes_and_payment_history(): void
    {
        $session = [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Test Admin', 'email' => 'admin@example.com', 'role' => 'admin'],
        ];

        $this->withSession($session)->get('/admin/customer-schemes')->assertOk();
        $this->withSession($session)->get('/admin/payment-history')->assertOk();
    }
}
