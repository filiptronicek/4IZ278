<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasskeyAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_create_an_account_and_is_redirected_to_passkey_setup(): void
    {
        $response = $this->post(route('register.store'), [
            'username' => 'passkey_builder',
            'email' => 'passkey-builder@example.test',
        ]);

        $user = User::query()->where('email', 'passkey-builder@example.test')->firstOrFail();

        $response->assertRedirect(route('passkeys.manage'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', [
            'username' => 'passkey_builder',
            'email' => 'passkey-builder@example.test',
        ]);
    }

    public function test_guest_can_request_passkey_login_options(): void
    {
        $this->getJson(route('passkey.login-options'))
            ->assertOk()
            ->assertJsonStructure([
                'options' => ['challenge'],
            ]);
    }

    public function test_authenticated_user_can_open_passkey_management_and_request_registration_options(): void
    {
        $user = User::factory()->create([
            'username' => 'passkey_owner',
            'email' => 'passkey-owner@example.test',
        ]);

        $this->actingAs($user)
            ->get(route('passkeys.manage'))
            ->assertOk()
            ->assertSee('Register your first passkey.');

        $this->actingAs($user)
            ->getJson(route('passkey.registration-options'))
            ->assertOk()
            ->assertJsonStructure([
                'options' => [
                    'challenge',
                    'user' => ['id', 'name', 'displayName'],
                ],
            ]);
    }

    public function test_passkey_origins_follow_the_current_browser_origin(): void
    {
        $user = User::factory()->create([
            'username' => 'preview_user',
            'email' => 'preview-user@example.test',
        ]);

        $previewHost = '8000--workspace.example.test';
        $previewOrigin = 'https://'.$previewHost;

        $this->actingAs($user)
            ->withHeader('Origin', $previewOrigin)
            ->withServerVariables([
                'HTTP_HOST' => $previewHost,
                'HTTP_X_FORWARDED_HOST' => $previewHost,
                'HTTP_X_FORWARDED_PROTO' => 'https',
                'HTTP_X_FORWARDED_PORT' => '443',
            ])
            ->getJson(route('passkey.registration-options', absolute: false))
            ->assertOk();

        $this->assertSame($previewHost, config('passkeys.relying_party_id'));
        $this->assertContains($previewOrigin, config('passkeys.allowed_origins'));
    }
}
