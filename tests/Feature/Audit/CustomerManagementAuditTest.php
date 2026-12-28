<?php

namespace Tests\Feature\Audit;

use App\Models\Scheme;
use App\Models\SchemePayment;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use App\Models\UserWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Audit-only. No fixes applied here. Reproduces, in an isolated sqlite
 * in-memory test database, every Phase 2 / Phase 7(customer-area) scenario
 * from the "Complete Admin Panel Functional QA" brief, including the gaps
 * that the automated suite does not already cover (edit, search/filter,
 * block enforcement, permission matrix).
 */
class CustomerManagementAuditTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacyTables();

        SiteInfo::create([
            'gold_rate' => 6500,
            'silver_rate' => 80,
            'gold_selling_price' => 6500,
            'silver_selling_price' => 80,
        ]);
    }

    protected function adminSession(string $role = 'admin'): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com', 'role' => $role],
        ];
    }

    protected function makeActiveSavingScheme(array $overrides = []): Scheme
    {
        return Scheme::unguarded(function () use ($overrides) {
            return Scheme::create(array_merge([
                'plan_name' => 'Audit Gold Plan',
                'scheme_type' => 'Saving',
                'saving_frequency' => 'Monthly',
                'min_amount' => 500,
                'max_amount' => 50000,
                'plan_tenure' => 12,
                'plan_tenure_unit' => 'Months',
                'max_tenure' => 12,
                'output_type' => 'Gold',
                'early_exit_allowed' => 'No',
                'plan_status' => 'Active',
            ], $overrides));
        });
    }

    // --- Item 2: edit customer -------------------------------------------------

    public function test_no_edit_customer_route_exists(): void
    {
        // routes/web.php has customers.create / customers.store / customers.enroll.*
        // / customers.cash-payment.form but no customers.edit or customers.update.
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.customers.edit'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.customers.update'));

        $user = User::create(['first_name' => 'Edit', 'last_name' => 'Me', 'mobile_no' => '9100000001', 'user_status' => 1, 'verified_status' => 1]);

        // Profile page is read-only: no "Edit Customer" affordance, and the
        // only <form> present is the layout's own admin-logout form in the
        // header chrome (present on every admin page) — not a customer edit
        // form.
        $content = $this->withSession($this->adminSession())
            ->get('/admin/users/' . $user->id . '/profile')
            ->assertOk()
            ->assertDontSee('Edit Customer')
            ->getContent();
        $this->assertSame(1, substr_count($content, '<form'));
        $this->assertStringContainsString("action=\"http://127.0.0.1:8000/admin/logout\"", $content);
    }

    // --- Item 4/5: search and filter --------------------------------------------

    public function test_filter_by_mobile_no_and_status_works_and_name_search_is_via_the_user_dropdown(): void
    {
        $alpha = User::create(['first_name' => 'Alpha', 'mobile_no' => '9100000002', 'user_status' => 1, 'verified_status' => 1]);
        User::create(['first_name' => 'Beta', 'mobile_no' => '9100000003', 'user_status' => 0, 'verified_status' => 1]);

        // Filter by mobile_no (partial match) narrows the result table to one row.
        // (The "User" select dropdown lists every user's name+mobile for its own
        // chosen.js client-side search, so it alone can't be used to prove table
        // filtering — assert on the row count instead of absence of "Beta".)
        $rowMarker = 'd-flex gap-1 flex-wrap'; // wraps each row's action buttons once per table row

        $byMobile = $this->withSession($this->adminSession())->get('/admin/reports/users?mobile_no=9100000002');
        $byMobile->assertOk()->assertSee('Alpha');
        $this->assertSame(1, substr_count($byMobile->getContent(), $rowMarker));

        // Filter by user_status narrows correctly too.
        $byStatus = $this->withSession($this->adminSession())->get('/admin/reports/users?user_status=0');
        $byStatus->assertOk()->assertSee('Beta');
        $this->assertSame(1, substr_count($byStatus->getContent(), $rowMarker));

        // Name search exists, but only as the "User" chosen.js dropdown
        // (id=user_id), which filters server-side once a specific user is
        // picked — there is no free-text name query param on the table itself.
        $byUserId = $this->withSession($this->adminSession())->get('/admin/reports/users?user_id=' . $alpha->id);
        $byUserId->assertOk()->assertSee('Alpha');
        $this->assertSame(1, substr_count($byUserId->getContent(), $rowMarker));
    }

    // --- Items 6/7/8/15: block / unblock and whether it is actually enforced ---

    public function test_block_toggle_persists_and_is_reflected_on_profile(): void
    {
        $user = User::create(['first_name' => 'Toggle', 'mobile_no' => '9100000004', 'user_status' => 1, 'verified_status' => 1]);

        $this->withSession($this->adminSession())->postJson('/admin/users/status', [
            'id' => $user->id,
            'status' => 0,
        ])->assertOk();

        $this->assertEquals(0, $user->fresh()->user_status);

        $this->withSession($this->adminSession())
            ->get('/admin/users/' . $user->id . '/profile')
            ->assertOk()
            ->assertSee('Inactive');

        // Unblock
        $this->withSession($this->adminSession())->postJson('/admin/users/status', [
            'id' => $user->id,
            'status' => 1,
        ])->assertOk();
        $this->assertEquals(1, $user->fresh()->user_status);
    }

    /**
     * FIXED in Phase 11 (see tests/Feature/Phase11SecurityFixesTest.php for
     * the full regression suite): blocking a customer (user_status = 0) used
     * to be a pure display flag — neither enrollStore() nor payByShop()
     * checked it server-side. User::isBlocked() is now consulted at both
     * entry points. This test is updated to confirm the fix rather than the
     * bug it replaced.
     */
    public function test_blocked_customer_can_no_longer_be_enrolled_or_paid_server_side(): void
    {
        $scheme = $this->makeActiveSavingScheme();
        $user = User::create(['first_name' => 'Blocked', 'mobile_no' => '9100000005', 'user_status' => 0, 'verified_status' => 1]);
        $this->assertEquals(0, $user->user_status);

        $enroll = $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
        ]);
        $enroll->assertSessionHas('error');
        $userScheme = UserScheme::where('user_id', $user->id)->where('scheme_id', $scheme->id)->first();
        $this->assertNull($userScheme, 'Enrollment for a blocked customer must now be rejected.');

        // Confirm payByShop independently also rejects a blocked customer,
        // using a scheme the customer was already enrolled in before being
        // blocked (the realistic sequence: a fraud flag raised mid-scheme).
        $activeAtJoinTime = User::create(['first_name' => 'WasActive', 'mobile_no' => '9100000015', 'user_status' => 1, 'verified_status' => 1]);
        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $activeAtJoinTime->id,
            'scheme_id' => $scheme->id,
        ]);
        $existingUserScheme = UserScheme::where('user_id', $activeAtJoinTime->id)->first();
        $activeAtJoinTime->update(['user_status' => 0]);

        $pay = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $existingUserScheme->id,
            'amount' => 1000,
            'idempotency_key' => 'audit-blocked-customer-pay',
        ]);
        $pay->assertSessionHas('error');
        $this->assertEquals(0, SchemePayment::where('user_id', $activeAtJoinTime->id)->count(), 'A cash payment for a blocked customer must now be rejected.');
    }

    // --- Item 12/13: payment history / wallet balance NOT on the profile page --

    public function test_profile_page_does_not_show_payment_history_or_wallet_balance(): void
    {
        $scheme = $this->makeActiveSavingScheme();
        $user = User::create(['first_name' => 'HasHistory', 'mobile_no' => '9100000006', 'user_status' => 1, 'verified_status' => 1]);

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
        ]);
        $userScheme = UserScheme::where('user_id', $user->id)->first();
        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 1000,
            'idempotency_key' => 'audit-profile-page-wallet',
        ]);

        $wallet = UserWallet::where('user_id', $user->id)->first();
        $this->assertNotNull($wallet);
        $this->assertGreaterThan(0, (float) $wallet->gold_balance);

        // PARTIAL: resources/views/admin/reports/profile.blade.php (read in full)
        // shows only personal/KYC/nominee details — no payment table, no
        // scheme list, no wallet balance figure anywhere on this page. An
        // admin must separately visit Payment History / Customer Schemes and
        // manually filter by this user to see the same information. (The
        // sidebar nav label "User Payment History" is present on every admin
        // page, so it is not used as the discriminating assertion here.)
        $this->withSession($this->adminSession())
            ->get('/admin/users/' . $user->id . '/profile')
            ->assertOk()
            ->assertDontSee((string) $wallet->gold_balance)
            ->assertDontSee('Wallet Balance')
            ->assertDontSee('Credited Grams')
            ->assertDontSee('SAVINGS RANGE'); // no enrollment card either
    }

    // --- Item 9/10: duplicate prevention (confirms real unique index + app check) --

    public function test_duplicate_mobile_and_email_prevention(): void
    {
        User::create(['first_name' => 'First', 'mobile_no' => '9100000007', 'email' => 'dup@example.com', 'user_status' => 1, 'verified_status' => 1]);

        // Duplicate mobile -> redirected to existing, no new row, no 500.
        $byMobile = $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Second',
            'mobile_no' => '9100000007',
        ]);
        $byMobile->assertSessionHas('info');
        $this->assertEquals(1, User::where('mobile_no', '9100000007')->count());

        // Duplicate email (different mobile) -> validation error (unique:users,email).
        $byEmail = $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Third',
            'mobile_no' => '9100000008',
            'email' => 'dup@example.com',
        ]);
        $byEmail->assertSessionHasErrors('email');
        $this->assertEquals(0, User::where('mobile_no', '9100000008')->count());
    }

    // --- Item 16: permission matrix for every customer-area route ---------------

    public function test_permission_matrix_for_customer_routes(): void
    {
        $user = User::create(['first_name' => 'Perm', 'mobile_no' => '9100000009', 'user_status' => 1, 'verified_status' => 1]);
        $scheme = $this->makeActiveSavingScheme();

        $routes = [
            ['GET', '/admin/customers/create'],
            ['GET', '/admin/reports/users'],
            ['GET', '/admin/users/' . $user->id . '/profile'],
            ['GET', '/admin/customers/enroll'],
            ['GET', '/admin/customers/cash-payment'],
        ];

        // NOTE: Laravel's test client keeps the session cookie across calls
        // within one test method, so all guest checks must run before any
        // withSession() call, or an earlier logged-in cookie would leak into
        // a later "guest" request. Three separate passes avoid that.
        foreach ($routes as [$method, $uri]) {
            $guest = $this->call($method, $uri);
            $this->assertTrue(
                in_array($guest->getStatusCode(), [302, 401]),
                "Guest should be redirected from $uri, got {$guest->getStatusCode()}"
            );
        }

        foreach ($routes as [$method, $uri]) {
            // Plain admin: allowed (these routes carry no role:super_admin gate).
            $asAdmin = $this->withSession($this->adminSession('admin'))->call($method, $uri);
            $this->assertEquals(200, $asAdmin->getStatusCode(), "Plain admin should reach $uri");
        }

        foreach ($routes as [$method, $uri]) {
            // Super admin: also allowed (super_admin passes every gate).
            $asSuper = $this->withSession($this->adminSession('super_admin'))->call($method, $uri);
            $this->assertEquals(200, $asSuper->getStatusCode(), "Super admin should reach $uri");
        }

        // Mutating customer-area actions are also admin+super_admin shared
        // (no role:super_admin wrapper) — confirmed via routes/web.php lines 65-70.
        $storeAsAdmin = $this->withSession($this->adminSession('admin'))->post('/admin/customers', [
            'first_name' => 'ByAdmin', 'mobile_no' => '9100000010',
        ]);
        $storeAsAdmin->assertSessionHas('success');

        $toggleAsAdmin = $this->withSession($this->adminSession('admin'))->postJson('/admin/users/status', [
            'id' => $user->id, 'status' => 0,
        ]);
        $toggleAsAdmin->assertOk();
    }
}
