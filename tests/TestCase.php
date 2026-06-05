<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function markUserSetUp(User $user): User
    {
        $user->passkeys()->create([
            'name' => 'Test passkey',
            'credential_id' => (string) Str::uuid(),
            'credential' => [],
        ]);

        return $user->refresh();
    }
}
