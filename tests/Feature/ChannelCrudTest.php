<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChannelCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_a_channel_and_becomes_owner(): void
    {
        $user = User::factory()->create([
            'username' => 'channel_creator',
            'email' => 'channel-creator@example.test',
        ]);
        $this->markUserSetUp($user);

        $response = $this->actingAs($user)->post(route('channel.store'), [
            'name' => 'Studio Session',
            'slug' => '',
        ]);

        $channel = Channel::query()->where('slug', 'studio-session')->firstOrFail();

        $response->assertRedirect(route('channel.show', $channel));

        $this->assertDatabaseHas('channels', [
            'id' => $channel->id,
            'name' => 'Studio Session',
            'slug' => 'studio-session',
        ]);

        $this->assertDatabaseHas('channel_user', [
            'channel_id' => $channel->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);
    }

    public function test_channel_owner_can_update_and_delete_a_channel(): void
    {
        $owner = User::factory()->create([
            'username' => 'owner_user',
            'email' => 'owner-user@example.test',
        ]);

        $channel = Channel::query()->create([
            'name' => 'Weekly Review',
            'slug' => 'weekly-review',
        ]);

        $channel->members()->attach($owner->id, [
            'id' => (string) Str::uuid7(),
            'role' => 'owner',
            'created_at' => now(),
        ]);

        $updateResponse = $this->actingAs($owner)->put(route('channel.update', $channel), [
            'name' => 'Weekly Review Live',
            'slug' => 'weekly-review-live',
        ]);

        $channel->refresh();

        $updateResponse->assertRedirect(route('channel.show', $channel));

        $this->assertDatabaseHas('channels', [
            'id' => $channel->id,
            'name' => 'Weekly Review Live',
            'slug' => 'weekly-review-live',
        ]);

        $this->actingAs($owner)
            ->delete(route('channel.destroy', $channel))
            ->assertRedirect(route('home'));

        $this->assertDatabaseMissing('channels', [
            'id' => $channel->id,
        ]);
    }

    public function test_channel_member_cannot_manage_channel_settings(): void
    {
        $owner = User::factory()->create([
            'username' => 'owner_member_test',
            'email' => 'owner-member-test@example.test',
        ]);

        $member = User::factory()->create([
            'username' => 'plain_member',
            'email' => 'plain-member@example.test',
        ]);

        $channel = Channel::query()->create([
            'name' => 'Signal Desk',
            'slug' => 'signal-desk',
        ]);

        $channel->members()->attach($owner->id, [
            'id' => (string) Str::uuid7(),
            'role' => 'owner',
            'created_at' => now(),
        ]);

        $channel->members()->attach($member->id, [
            'id' => (string) Str::uuid7(),
            'role' => 'member',
            'created_at' => now(),
        ]);

        $this->actingAs($member)
            ->get(route('channel.edit', $channel))
            ->assertForbidden();
    }

    public function test_channel_owner_can_add_update_and_remove_members(): void
    {
        $owner = User::factory()->create([
            'username' => 'member_manager',
            'email' => 'member-manager@example.test',
        ]);

        $member = User::factory()->create([
            'username' => 'future_member',
            'email' => 'future-member@example.test',
        ]);

        $channel = Channel::query()->create([
            'name' => 'Member Desk',
            'slug' => 'member-desk',
        ]);

        $this->attachChannelMember($channel, $owner, 'owner');

        $this->actingAs($owner)
            ->post(route('channel.members.store', $channel), [
                'email' => $member->email,
                'role' => 'member',
            ])
            ->assertRedirect(route('channel.edit', $channel));

        $this->assertDatabaseHas('channel_user', [
            'channel_id' => $channel->id,
            'user_id' => $member->id,
            'role' => 'member',
        ]);

        $this->actingAs($owner)
            ->put(route('channel.members.update', [$channel, $member]), [
                'role' => 'owner',
            ])
            ->assertRedirect(route('channel.edit', $channel));

        $this->assertDatabaseHas('channel_user', [
            'channel_id' => $channel->id,
            'user_id' => $member->id,
            'role' => 'owner',
        ]);

        $this->actingAs($owner)
            ->delete(route('channel.members.destroy', [$channel, $member]))
            ->assertRedirect(route('channel.edit', $channel));

        $this->assertDatabaseMissing('channel_user', [
            'channel_id' => $channel->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_channel_must_keep_at_least_one_owner(): void
    {
        $owner = User::factory()->create([
            'username' => 'sole_owner',
            'email' => 'sole-owner@example.test',
        ]);

        $channel = Channel::query()->create([
            'name' => 'Owner Lock',
            'slug' => 'owner-lock',
        ]);

        $this->attachChannelMember($channel, $owner, 'owner');

        $this->actingAs($owner)
            ->from(route('channel.edit', $channel))
            ->put(route('channel.members.update', [$channel, $owner]), [
                'role' => 'member',
            ])
            ->assertRedirect(route('channel.edit', $channel))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('channel_user', [
            'channel_id' => $channel->id,
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);

        $this->actingAs($owner)
            ->from(route('channel.edit', $channel))
            ->delete(route('channel.members.destroy', [$channel, $owner]))
            ->assertRedirect(route('channel.edit', $channel))
            ->assertSessionHasErrors('member');

        $this->assertDatabaseHas('channel_user', [
            'channel_id' => $channel->id,
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
    }

    public function test_channel_member_cannot_manage_members(): void
    {
        $owner = User::factory()->create([
            'username' => 'member_guard_owner',
            'email' => 'member-guard-owner@example.test',
        ]);

        $member = User::factory()->create([
            'username' => 'member_guard_member',
            'email' => 'member-guard-member@example.test',
        ]);

        $target = User::factory()->create([
            'username' => 'member_guard_target',
            'email' => 'member-guard-target@example.test',
        ]);

        $channel = Channel::query()->create([
            'name' => 'Member Guard',
            'slug' => 'member-guard',
        ]);

        $this->attachChannelMember($channel, $owner, 'owner');
        $this->attachChannelMember($channel, $member, 'member');

        $this->actingAs($member)
            ->post(route('channel.members.store', $channel), [
                'email' => $target->email,
                'role' => 'member',
            ])
            ->assertForbidden();

        $this->actingAs($member)
            ->put(route('channel.members.update', [$channel, $owner]), [
                'role' => 'member',
            ])
            ->assertForbidden();

        $this->actingAs($member)
            ->delete(route('channel.members.destroy', [$channel, $owner]))
            ->assertForbidden();
    }

    private function attachChannelMember(Channel $channel, User $user, string $role): void
    {
        $channel->members()->attach($user->id, [
            'id' => (string) Str::uuid7(),
            'role' => $role,
            'created_at' => now(),
        ]);
    }
}
