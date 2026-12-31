<?php

namespace Tests\Feature;

use App\Models\GoldenFamilyCustomer;
use App\Models\GoldenFamilyMember;
use App\Models\GoldenFamilyPointsLedger;
use App\Models\GoldenFamilyRedemptionRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Golden Family Club — customer-facing API (GoldenFamilyCustomerApiController).
 *
 * Same baseline caveat as the other GoldenFamilyClub* test files in this
 * project (see GoldenFamilyClubCustomerIndependenceTest's own doc comment):
 * RefreshDatabase runs every real migration against sqlite, and a pre-existing,
 * unrelated migration tries to ALTER TABLE scheme_payments before any
 * migration CREATEs it (scheme_payments is one of this project's "legacy"
 * tables, only created by CreatesLegacyTables — too late for the earlier
 * migration). That failure blocks RefreshDatabase for every Feature test in
 * this suite, not just this file. Written and ready to run once that's
 * fixed; see the final report for the live verification performed instead
 * against the real local MySQL database.
 */
class GoldenFamilyCustomerApiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacyTables();
    }

    /**
     * Creates a Scheme user, a GFC customer with the same mobile number, an
     * active GFC membership for that customer, and returns [User, GoldenFamilyMember, token].
     */
    protected function makeAuthenticatedMember(string $mobile, bool $memberActive = true): array
    {
        $user = User::create([
            'first_name' => 'Test',
            'last_name' => 'Customer',
            'mobile_no' => $mobile,
            'user_status' => 1,
            'verified_status' => 1,
            'api_token' => bin2hex(random_bytes(32)),
        ]);

        $customer = GoldenFamilyCustomer::create([
            'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
            'customer_name' => 'Test Customer',
            'mobile_number' => $mobile,
            'status' => true,
        ]);

        $member = GoldenFamilyMember::create([
            'golden_family_customer_id' => $customer->id,
            'membership_code' => GoldenFamilyMember::nextMembershipCode(),
            'status' => $memberActive,
        ]);

        return [$user, $member, $user->api_token];
    }

    protected function creditPoints(GoldenFamilyMember $member, int $points): void
    {
        GoldenFamilyPointsLedger::create([
            'golden_family_member_id' => $member->id,
            'golden_family_customer_id' => $member->golden_family_customer_id,
            'transaction_type' => 'credit',
            'points' => $points,
            'balance_after' => $points,
            'description' => 'Test credit',
        ]);
    }

    public function test_authenticated_customer_can_fetch_own_membership(): void
    {
        [$user, $member, $token] = $this->makeAuthenticatedMember('9100000101');
        $this->creditPoints($member, 500);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/gfc/membership');

        $response->assertOk()
            ->assertJsonPath('is_member', true)
            ->assertJsonPath('data.membership_id', $member->membership_code)
            ->assertJsonPath('data.available_points', 500);
    }

    public function test_customer_cannot_access_another_customers_membership_by_changing_nothing_client_side(): void
    {
        // There is no client-supplied id for this endpoint at all — the
        // regression this guards against is a future change that starts
        // trusting one. Confirm customer B's own token never returns
        // customer A's data, no matter what.
        [, $memberA, $tokenA] = $this->makeAuthenticatedMember('9100000102');
        $this->creditPoints($memberA, 999);

        [, $memberB, $tokenB] = $this->makeAuthenticatedMember('9100000103');
        $this->creditPoints($memberB, 111);

        $responseB = $this->withHeader('Authorization', 'Bearer ' . $tokenB)->getJson('/api/gfc/membership');

        $responseB->assertOk()
            ->assertJsonPath('data.membership_id', $memberB->membership_code)
            ->assertJsonMissing(['data' => ['membership_id' => $memberA->membership_code]]);
        $this->assertSame(111, $responseB->json('data.available_points'));
    }

    public function test_customer_can_fetch_own_points_balance(): void
    {
        [, $member, $token] = $this->makeAuthenticatedMember('9100000104');
        $this->creditPoints($member, 750);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/gfc/points-balance');

        $response->assertOk()->assertJsonPath('available_points', 750);
    }

    public function test_customer_can_fetch_own_purchase_history(): void
    {
        [, $member, $token] = $this->makeAuthenticatedMember('9100000105');
        $member->purchases()->create([
            'golden_family_customer_id' => $member->golden_family_customer_id,
            'bill_number' => 'BILL-API-1',
            'purchase_date' => now()->toDateString(),
            'purchase_amount' => 2000,
            'reward_percentage_applied' => 5,
            'points_awarded' => 100,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/gfc/purchases');

        $response->assertOk()->assertJsonFragment(['bill_number' => 'BILL-API-1']);
    }

    public function test_customer_can_fetch_redemption_rules(): void
    {
        [, , $token] = $this->makeAuthenticatedMember('9100000106');
        GoldenFamilyRedemptionRule::create(['points_required' => 500, 'discount_amount' => 100, 'is_active' => true]);
        GoldenFamilyRedemptionRule::create(['points_required' => 999, 'discount_amount' => 1, 'is_active' => false]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/gfc/redemption-rules');

        $response->assertOk()
            ->assertJsonFragment(['points_required' => 500, 'discount_amount' => 100])
            ->assertJsonMissing(['points_required' => 999]);
    }

    public function test_customer_can_redeem_eligible_points(): void
    {
        [, $member, $token] = $this->makeAuthenticatedMember('9100000107');
        $this->creditPoints($member, 500);
        $rule = GoldenFamilyRedemptionRule::create(['points_required' => 500, 'discount_amount' => 100, 'is_active' => true]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->postJson('/api/gfc/redeem', [
            'golden_family_redemption_rule_id' => $rule->id,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 1)
            ->assertJsonPath('data.available_points', 0)
            ->assertJsonPath('data.discount_value', 100);

        $this->assertDatabaseHas('golden_family_redemptions', [
            'golden_family_member_id' => $member->id,
            'points_redeemed' => 500,
        ]);
    }

    public function test_insufficient_balance_is_rejected(): void
    {
        [, $member, $token] = $this->makeAuthenticatedMember('9100000108');
        $this->creditPoints($member, 100);
        $rule = GoldenFamilyRedemptionRule::create(['points_required' => 500, 'discount_amount' => 100, 'is_active' => true]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->postJson('/api/gfc/redeem', [
            'golden_family_redemption_rule_id' => $rule->id,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertStatus(422)->assertJsonPath('status', 0);
        $this->assertDatabaseCount('golden_family_redemptions', 0);
    }

    public function test_inactive_membership_redemption_is_rejected(): void
    {
        [, $member, $token] = $this->makeAuthenticatedMember('9100000109', memberActive: false);
        $this->creditPoints($member, 1000);
        $rule = GoldenFamilyRedemptionRule::create(['points_required' => 500, 'discount_amount' => 100, 'is_active' => true]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->postJson('/api/gfc/redeem', [
            'golden_family_redemption_rule_id' => $rule->id,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertStatus(422)->assertJsonPath('status', 0);
        $this->assertDatabaseCount('golden_family_redemptions', 0);
    }

    public function test_duplicate_idempotency_key_does_not_deduct_points_twice(): void
    {
        [, $member, $token] = $this->makeAuthenticatedMember('9100000110');
        $this->creditPoints($member, 500);
        $rule = GoldenFamilyRedemptionRule::create(['points_required' => 500, 'discount_amount' => 100, 'is_active' => true]);
        $key = (string) Str::uuid();

        $first = $this->withHeader('Authorization', 'Bearer ' . $token)->postJson('/api/gfc/redeem', [
            'golden_family_redemption_rule_id' => $rule->id,
            'idempotency_key' => $key,
        ]);
        $second = $this->withHeader('Authorization', 'Bearer ' . $token)->postJson('/api/gfc/redeem', [
            'golden_family_redemption_rule_id' => $rule->id,
            'idempotency_key' => $key,
        ]);

        $first->assertOk();
        $second->assertOk()->assertJsonPath('duplicate', true);
        $this->assertDatabaseCount('golden_family_redemptions', 1);
        $this->assertSame(0, $member->fresh()->pointsBalance());
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/gfc/membership');
        $response->assertStatus(401);

        $response = $this->withHeader('Authorization', 'Bearer not-a-real-token')->getJson('/api/gfc/membership');
        $response->assertStatus(401);
    }

    public function test_customer_with_no_gfc_account_gets_friendly_not_a_member_response_not_an_error(): void
    {
        $user = User::create([
            'first_name' => 'Scheme',
            'last_name' => 'OnlyNoGfc',
            'mobile_no' => '9100000111',
            'user_status' => 1,
            'verified_status' => 1,
            'api_token' => bin2hex(random_bytes(32)),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $user->api_token)->getJson('/api/gfc/membership');

        $response->assertOk()
            ->assertJsonPath('status', 0)
            ->assertJsonPath('is_member', false);
    }
}
