<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TrialAndPlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_trial_creates_an_owner_and_workspace_that_expire_after_three_days(): void
    {
        $this->get('/trial')->assertOk()->assertSee('Your own private workspace');
        $trialStart = now();

        $this->post('/trial', [
            'name' => 'Trial Owner',
            'business_name' => 'A Jewellers',
            'email' => 'owner@example.test',
            'password' => 'strong-trial-password',
            'password_confirmation' => 'strong-trial-password',
        ])->assertRedirect('/dashboard');

        $owner = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertSame('owner', $owner->role);
        $this->assertTrue($owner->is_active);
        $this->assertNotNull($owner->tenant_id);
        $this->assertSame('A Jewellers', $owner->tenant->name);
        $this->assertEqualsWithDelta($trialStart->addDays(3)->timestamp, $owner->tenant->trial_ends_at->timestamp, 2);
        $this->assertAuthenticatedAs($owner);
        $this->assertSame(2, Customer::count());

        $this->travel(4)->days();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_each_signup_gets_a_separate_workspace_and_cannot_read_another_customers(): void
    {
        $this->post('/trial', [
            'name' => 'Owner A',
            'business_name' => 'A Jewellers',
            'email' => 'owner-a@example.test',
            'password' => 'strong-trial-password',
            'password_confirmation' => 'strong-trial-password',
        ])->assertRedirect('/dashboard');

        $ownerA = User::where('email', 'owner-a@example.test')->firstOrFail();
        $tenantA = $ownerA->tenant_id;

        Customer::create([
            'customer_code' => 'PRIVATE-A-001',
            'name' => 'A Private Customer',
            'phone' => '9000000001',
        ]);

        $this->post('/logout')->assertRedirect('/login');

        $this->post('/trial', [
            'name' => 'Owner B',
            'business_name' => 'B Jewellers',
            'email' => 'owner-b@example.test',
            'password' => 'strong-trial-password',
            'password_confirmation' => 'strong-trial-password',
        ])->assertRedirect('/dashboard');

        $ownerB = User::where('email', 'owner-b@example.test')->firstOrFail();
        $this->assertNotSame($tenantA, $ownerB->tenant_id);
        $this->assertSame('B Jewellers', $ownerB->tenant->name);
        $this->assertFalse(Customer::where('name', 'A Private Customer')->exists());
        $this->assertSame(2, Customer::count());

        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', [
            'email' => 'owner-a@example.test',
            'password' => 'strong-trial-password',
        ])->assertRedirect('/dashboard');

        $this->assertTrue(Customer::where('name', 'A Private Customer')->exists());
        $this->assertSame(3, Customer::count());
    }

    public function test_legacy_owner_is_not_overwritten_when_a_new_workspace_signs_up(): void
    {
        $legacyOwner = User::factory()->create([
            'role' => 'owner',
            'name' => 'Existing Demo Owner',
            'email' => 'demo-owner@example.test',
            'trial_ends_at' => null,
            'tenant_id' => null,
        ]);

        $this->post('/trial', [
            'name' => 'New Trial Owner',
            'email' => 'new-owner@example.test',
            'password' => 'strong-trial-password',
            'password_confirmation' => 'strong-trial-password',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', [
            'id' => $legacyOwner->id,
            'name' => 'Existing Demo Owner',
            'email' => 'demo-owner@example.test',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'new-owner@example.test',
            'role' => 'owner',
        ]);
    }

    public function test_platform_admin_can_customize_app_and_renew_one_workspace(): void
    {
        config(['administrator.password_hash' => Hash::make('private-admin-password')]);

        $tenant = Tenant::create([
            'name' => 'Renewal Jewellers',
            'status' => 'trial',
            'trial_ends_at' => now()->addDay(),
        ]);
        $account = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'owner',
            'trial_ends_at' => $tenant->trial_ends_at,
        ]);

        $this->get('/yug@admin')->assertOk()->assertSee('Administrator password');
        $this->post('/yug@admin/authenticate', ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');
        $this->post('/yug@admin/authenticate', ['password' => 'private-admin-password'])
            ->assertRedirect('/yug@admin');

        $this->post('/yug@admin/branding', [
            'business_name' => 'Northern Gems',
            'tagline' => 'Crafted with care',
        ])->assertSessionHas('status');

        $this->assertSame('Northern Gems', Setting::get('business_name'));
        $this->assertSame('Crafted with care', Setting::get('tagline'));

        $newExpiry = now()->addDays(30)->format('Y-m-d\TH:i');
        $this->post('/yug@admin/accounts/' . $account->id, [
            'is_active' => '1',
            'trial_ends_at' => $newExpiry,
        ])->assertSessionHas('status');

        $this->assertEqualsWithDelta(
            now()->addDays(30)->timestamp,
            $tenant->fresh()->trial_ends_at->timestamp,
            60
        );
        $this->assertTrue($account->fresh()->is_active);
    }
}
