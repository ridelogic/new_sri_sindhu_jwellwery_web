<?php

namespace Tests\Feature\Audit;

use App\Models\Admin;
use App\Models\Scheme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Phase 7 audit: for every protected admin route, confirm the ACTUAL
 * HTTP result (guest / plain admin / super_admin) matches what the
 * route's own middleware grouping in routes/web.php promises. A route
 * inside `role:super_admin` must 403 a plain admin. A route inside
 * `admin.auth` only must be reachable by both roles. A route with no
 * middleware at all must be reachable by a guest.
 */
class PermissionMatrixAuditTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacyTables();
    }

    protected function guestSession(): array
    {
        return [];
    }

    protected function adminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Plain Admin', 'email' => 'admin@sindhu.local', 'role' => 'admin'],
        ];
    }

    protected function superAdminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 2, 'name' => 'Super Admin', 'email' => 'super@sindhu.local', 'role' => 'super_admin'],
        ];
    }

    /**
     * @return array<string, array{0:string,1:string,2:int,3:int,4:int,5:string}>
     *   method, uri, expectedGuestStatusClass(2xx/3xx/4xx as literal code),
     *   expectedAdminStatus, expectedSuperAdminStatus, note
     */
    public static function routeProvider(): array
    {
        $schemeId = 1;
        $userId = 1;

        return [
            // ===== no middleware at all (public auth routes) =====
            'login form' => ['GET', '/admin/login', 200, 302, 302, 'no middleware (302 when already-logged-in = app redirects to dashboard, by design)'],

            // ===== admin.auth only (shared admin + super_admin) =====
            'dashboard' => ['GET', '/admin/dashboard', 302, 200, 200, 'admin.auth only'],
            'website-settings view' => ['GET', '/admin/website-settings', 302, 200, 200, 'admin.auth only'],
            'website-settings update' => ['PUT', '/admin/website-settings', 302, 302, 302, 'admin.auth only (302=validation redirect back, proves not 403)'],
            'schemes list' => ['GET', '/admin/schemes', 302, 200, 200, 'admin.auth only'],
            'scheme view' => ['GET', "/admin/admin/schemes/{$schemeId}/view", 302, 200, 200, 'admin.auth only — note doubled admin/admin in real URI'],
            'reports users' => ['GET', '/admin/reports/users', 302, 200, 200, 'admin.auth only'],
            'reports profile' => ['GET', "/admin/users/{$userId}/profile", 302, 200, 200, 'admin.auth only'],
            'users toggle-status' => ['POST', '/admin/users/status', 302, 302, 302, 'admin.auth only (302=validation redirect back, proves not 403)'],
            'customer-schemes list' => ['GET', '/admin/customer-schemes', 302, 200, 200, 'admin.auth only'],
            'payment-history' => ['GET', '/admin/payment-history', 302, 200, 200, 'admin.auth only'],
            'pay-by-shop' => ['POST', '/admin/pay-by-shop', 302, 302, 302, 'admin.auth only (302=validation redirect back, proves not 403)'],
            'customers create form' => ['GET', '/admin/customers/create', 302, 200, 200, 'admin.auth only'],
            'customers store' => ['POST', '/admin/customers', 302, 302, 302, 'admin.auth only (302=validation redirect back)'],
            'customers enroll form' => ['GET', '/admin/customers/enroll', 302, 200, 200, 'admin.auth only'],
            'customers enroll store' => ['POST', '/admin/customers/enroll', 302, 302, 302, 'admin.auth only (302=validation redirect back)'],
            'customers cash-payment form' => ['GET', '/admin/customers/cash-payment', 302, 200, 200, 'admin.auth only'],
            'exchange-approval list' => ['GET', '/admin/exchange-approval', 302, 200, 200, 'admin.auth only'],
            'push-notification form' => ['GET', '/admin/push-notification', 302, 200, 200, 'admin.auth only'],

            // ===== role:super_admin (must 403 plain admin) =====
            'rates view' => ['GET', '/admin/rates', 302, 403, 200, 'role:super_admin'],
            'rates gold22k update' => ['POST', '/admin/rates/gold-22k', 302, 403, 302, 'role:super_admin (302=validation redirect for super admin, proves not blocked)'],
            'rates gold24k update' => ['POST', '/admin/rates/gold-24k', 302, 403, 302, 'role:super_admin'],
            'rates silver update' => ['POST', '/admin/rates/silver', 302, 403, 302, 'role:super_admin'],
            'dashboard rates update' => ['PUT', '/admin/dashboard/rates', 302, 403, 302, 'role:super_admin (302=validation redirect back)'],
            'dashboard siteinfo update' => ['PUT', '/admin/dashboard/siteinfo', 302, 403, 302, 'role:super_admin'],
            'dashboard selling-price update' => ['PUT', '/admin/dashboard/selling-price', 302, 403, 302, 'role:super_admin'],
            'schemes add form' => ['GET', '/admin/schemes/add', 302, 403, 200, 'role:super_admin'],
            'schemes store' => ['POST', '/admin/schemes/store', 302, 403, 302, 'role:super_admin (302=validation redirect for super admin)'],
            'schemes edit form' => ['GET', "/admin/schemes/edit/{$schemeId}", 302, 403, 200, 'role:super_admin'],
            'schemes update' => ['PUT', "/admin/schemes/update/{$schemeId}", 302, 403, 302, 'role:super_admin'],
            'exchange approve' => ['POST', "/admin/exchange-approve/{$userId}", 302, 403, 404, 'role:super_admin (middleware passes first; 404=no matching user_scheme row, not a permission failure)'],
            'exchange reject' => ['POST', "/admin/exchange-reject/{$userId}", 302, 403, 404, 'role:super_admin (middleware passes first; 404=no matching row)'],
            'payments verify' => ['POST', "/admin/payments/{$userId}/verify", 302, 403, 404, 'role:super_admin (middleware passes first; 404=no matching scheme_payment row)'],
            'admins list' => ['GET', '/admin/admins', 302, 403, 200, 'role:super_admin'],
            'admins store' => ['POST', '/admin/admins', 302, 403, 302, 'role:super_admin (302=validation redirect)'],
            'admins toggle-status' => ['POST', "/admin/admins/{$userId}/status", 302, 403, 302, 'role:super_admin'],
        ];
    }

    /** @dataProvider routeProvider */
    public function test_route_permission_matches_middleware_grouping(
        string $method,
        string $uri,
        int $expectedGuest,
        int $expectedAdmin,
        int $expectedSuperAdmin,
        string $note
    ): void {
        // Seed one scheme + one user so GET/show routes don't 404 before
        // the permission check even matters (404 vs 403 both prove "not
        // allowed through", but we want a clean signal).
        Scheme::unguarded(function () {
            Scheme::create([
                'plan_name' => 'Permission Probe Plan',
                'scheme_type' => 'Saving',
                'saving_frequency' => 'Daily',
                'min_amount' => 100,
                'max_amount' => 1000,
                'plan_tenure' => 6,
                'plan_tenure_unit' => 'Months',
                'output_type' => 'Gold',
                'plan_status' => 'Active',
            ]);
        });
        User::create(['mobile_no' => '9000000001', 'first_name' => 'Probe']);

        $guest = $this->call($method, $uri);
        self::assertSame(
            $expectedGuest,
            $guest->getStatusCode(),
            "GUEST {$method} {$uri} ({$note}): expected {$expectedGuest}, got {$guest->getStatusCode()}"
        );

        $admin = $this->withSession($this->adminSession())->call($method, $uri);
        self::assertSame(
            $expectedAdmin,
            $admin->getStatusCode(),
            "ADMIN {$method} {$uri} ({$note}): expected {$expectedAdmin}, got {$admin->getStatusCode()}"
        );

        $superAdmin = $this->withSession($this->superAdminSession())->call($method, $uri);
        self::assertSame(
            $expectedSuperAdmin,
            $superAdmin->getStatusCode(),
            "SUPER_ADMIN {$method} {$uri} ({$note}): expected {$expectedSuperAdmin}, got {$superAdmin->getStatusCode()}"
        );
    }

    public function test_ensure_admin_role_middleware_lets_super_admin_pass_every_gate_directly(): void
    {
        // Direct unit-level confirmation of the documented behavior in
        // app/Http/Middleware/EnsureAdminRole.php: a super_admin always
        // passes, whatever role string the route demands.
        $middleware = new \App\Http\Middleware\EnsureAdminRole();
        $request = \Illuminate\Http\Request::create('/admin/rates', 'GET');
        $request->setLaravelSession(app('session.store'));
        session(['admin.role' => 'super_admin']);

        $called = false;
        $response = $middleware->handle($request, function ($req) use (&$called) {
            $called = true;
            return new \Illuminate\Http\Response('ok');
        }, 'super_admin');

        self::assertTrue($called, 'super_admin must pass a role:super_admin gate');
        self::assertSame(200, $response->getStatusCode());
    }

    public function test_plain_admin_is_rejected_by_role_super_admin_gate_directly(): void
    {
        $middleware = new \App\Http\Middleware\EnsureAdminRole();
        $request = \Illuminate\Http\Request::create('/admin/rates', 'GET');
        $request->setLaravelSession(app('session.store'));
        session(['admin.role' => 'admin']);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $middleware->handle($request, function ($req) {
            return new \Illuminate\Http\Response('ok');
        }, 'super_admin');
    }

    public function test_guest_route_login_form_has_no_admin_auth_middleware_and_is_reachable(): void
    {
        $response = $this->get('/admin/login');
        $response->assertOk();
    }

    public function test_test_fcm_route_is_completely_unauthenticated_security_finding(): void
    {
        // routes/web.php defines Route::get('/test-fcm', ...) at the very
        // bottom of the file, OUTSIDE the admin prefix group and with NO
        // middleware at all. It calls App\Services\FirebaseService::send()
        // with a hardcoded device token. A complete guest can hit it.
        $response = $this->get('/test-fcm');

        // It is reachable (not redirected to login, not 403/404) — proving
        // it is a live, unauthenticated endpoint that triggers an external
        // push-notification send attempt. We do not assert a specific
        // status beyond "not blocked by any admin middleware", since the
        // actual Firebase call will fail in the test environment (no real
        // credentials/network) — that failure itself is not the point;
        // the point is that NOTHING stops a guest from invoking it.
        self::assertNotSame(302, $response->getStatusCode(), 'test-fcm should not redirect to admin login — it has no admin.auth middleware at all');
        self::assertNotSame(403, $response->getStatusCode(), 'test-fcm should not 403 — it has no role middleware at all');
    }
}
