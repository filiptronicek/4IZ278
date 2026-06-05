<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_pages(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $this->actingAs($user)
            ->get(route('admin.channels'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.users'))
            ->assertForbidden();
    }

    public function test_admin_can_search_channels_and_open_management_links(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $this->markUserSetUp($admin);

        $match = Channel::query()->create([
            'name' => 'Searchable Studio',
            'slug' => 'searchable-studio',
        ]);

        $other = Channel::query()->create([
            'name' => 'Hidden Channel',
            'slug' => 'hidden-channel',
        ]);

        $match->members()->attach($admin->id, [
            'id' => (string) Str::uuid7(),
            'role' => 'owner',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.channels', ['q' => 'Searchable']))
            ->assertOk()
            ->assertSee('Searchable Studio')
            ->assertSee(route('channel.edit', $match), false)
            ->assertDontSee('Hidden Channel');
    }

    public function test_admin_can_search_users_and_update_another_user_role(): void
    {
        $admin = User::factory()->create([
            'username' => 'admin_user',
            'email' => 'admin@example.test',
            'role' => 'admin',
        ]);
        $this->markUserSetUp($admin);

        $user = User::factory()->create([
            'username' => 'target_user',
            'email' => 'target@example.test',
            'role' => 'user',
        ]);

        User::factory()->create([
            'username' => 'other_user',
            'email' => 'other@example.test',
            'role' => 'user',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users', ['q' => 'target']))
            ->assertOk()
            ->assertSee('target_user')
            ->assertDontSee('other_user');

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), [
                'role' => 'admin',
            ])
            ->assertRedirect(route('admin.users'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_cannot_remove_their_own_admin_role(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->put(route('admin.users.update', $admin), [
                'role' => 'user',
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
        ]);
    }
}
