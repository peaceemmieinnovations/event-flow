<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthLegalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect_uri' => 'https://soirra.test/auth/google/callback',
        ]);
    }

    private function fakeGoogle(array $profile): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'token']),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response($profile),
        ]);
    }

    public function test_google_button_and_redirect(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Continue with Google');
        $this->get(route('auth.google'))
            ->assertRedirectContains('accounts.google.com/o/oauth2/v2/auth');
    }

    public function test_google_callback_creates_account(): void
    {
        $this->fakeGoogle([
            'sub' => 'g-1', 'email' => 'New@Example.test', 'email_verified' => true,
            'name' => 'New Person', 'picture' => 'https://example.test/p.jpg',
        ]);

        $this->withSession(['google_oauth_state' => 'state-1'])
            ->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'state-1']))
            ->assertRedirect(route('dashboard'));

        $user = User::sole();
        $this->assertSame('new@example.test', $user->email);
        $this->assertSame('g-1', $user->google_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_links_existing_account_by_verified_email(): void
    {
        $existing = User::factory()->create(['email' => 'peace@example.test']);
        $this->fakeGoogle([
            'sub' => 'g-2', 'email' => 'peace@example.test', 'email_verified' => true,
            'name' => 'Peace',
        ]);

        $this->withSession(['google_oauth_state' => 's'])
            ->get(route('auth.google.callback', ['code' => 'abc', 'state' => 's']))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('g-2', $existing->fresh()->google_id);
    }

    public function test_unverified_google_email_is_refused(): void
    {
        $this->fakeGoogle([
            'sub' => 'g-3', 'email' => 'x@example.test', 'email_verified' => false, 'name' => 'X',
        ]);

        $this->withSession(['google_oauth_state' => 's'])
            ->get(route('auth.google.callback', ['code' => 'abc', 'state' => 's']))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_privacy_and_terms_pages(): void
    {
        $this->get(route('privacy'))->assertOk()->assertSee('Privacy policy');
        $this->get(route('terms'))->assertOk()->assertSee('Terms of service');
    }
}
