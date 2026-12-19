<?php

namespace Tests\\Feature;

use App\\Models\\Setting;
use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Facades\\Hash;
use Tests\\TestCase;

class TrialAndPlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_trial_creates_an_owner_that_expires_after_three_days(): void
    {
        $this->get('/trial')->assertOk()->assertSee('Start your 3-day trial');
        $trialStart = now();

        $this->post('/trial', [
            'name' => 'Trial Owner',
            'email' => 'owner@example.test',
            'password' => 'strong-trial-password',
            'password_confirmation' => 'strong-trial-password',
        ])->assertRedirect('/dashboard');

        $owner = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertSame('owner', $owner->role);
        $this->assertTrue($owner->is_active);
        $this->assertEqualsWithDelta($trialStart->addDays(3)->timestamp, $owner->trial_ends_at->timestamp, 2);
        $this->assertAuthenticatedAs($owner);

        $this->travel(4)->days();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_legacy_owner_without_trial_can_complete_signup_and_activate_trial(): void
    {
        $legacyOwner = User::factory()->create([
            'role' => 'owner',
            'name' => 'Old Test Owner',
            'email' => 'old-owner@example.test',
            'trial_ends_at' => null,
        ]);

        $this->get('/trial')
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false);

        $this->post('/trial', [
            'name' => 'New Trial Owner',
            'email' => 'new-owner@example.test',
            'password' => 'strong-trial-password',
            'password_confirmation' => 'strong-trial-password',
        ])->assertRedirect('/dashboard');

        $legacyOwner->refresh();
        $this->assertSame('New Trial Owner', $legacyOwner->name);
        $this->assertSame('new-owner@example.test', $legacyOwner->email);
        $this->assertNotNull($legacyOwner->trial_ends_at);
        $this->assertEqualsWithDelta(now()->addDays(3)->timestamp, $legacyOwner->trial_ends_at->timestamp, 2);
        $this->assertAuthenticatedAs($legacyOwner);
    }

    public function test_seeded_staff_accounts_do_not_block_first_owner_trial_but_existing_owner_does(): void
    {
        User::factory()->create(['role' => 'admin']);

        $this->get('/trial')
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);

        $this->post('/trial', [
            'name' => 'First Owner',
            'email' => 'first-owner@example.test',
            'password' => 'strong-trial-password',
            'password_confirmation' => 'strong-trial-password',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', ['email' => 'first-owner@example.test', 'role' => 'owner']);

        $this->get('/trial')->assertOk()->assertSee('A trial has already been started');
        $this->post('/trial', [
            'name' => 'Another Owner',
            'email' => 'another@example.test',
            'password' => 'strong-trial-password',
            'password_confirmation' => 'strong-trial-password',
        ])->assertRedirect('/login');

        $this->assertDatabaseMissing('users', ['email' => 'another@example.test']);
        $this->get('/signup')->assertNotFound();
        $this->post('/signup')->assertNotFound();
    }

    public function test_platform_admin_requires_a_configured_hashed_password_and_can_customize_app(): void
    {
        config(['administrator.password_hash' => Hash::make('private-admin-password')]);

        $this->get('/yug@admin')->assertOk()->assertSee('Administrator password');
        $this->post('/yug@admin/authenticate', ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');
        $this->post('/yug@admin/authenticate', ['password' => 'private-admin-password'])
            ->assertRedirect('/yug@admin');

        $this->post('/yug@admin/branding', [
            'business_name' => 'Northern Gems',
            'tagline' => 'Crafted in the mountains',
        ])->assertSessionHas('status');

        $this->assertSame('Northern Gems', Setting::get('business_name'));
        $this->assertSame('Crafted in the mountains', Setting::get('tagline'));

        $account = User::factory()->create(['trial_ends_at' => now()->subDay(), 'is_active' => false]);
        $this->post('/yug@admin/accounts/' . $account->id, [
            'is_active' => '1',
            'clear_trial_expiry' => '1',
        ])->assertSessionHas('status');
        $this->assertTrue($account->fresh()->is_active);
        $this->assertNull($account->fresh()->trial_ends_at);
    }
}
