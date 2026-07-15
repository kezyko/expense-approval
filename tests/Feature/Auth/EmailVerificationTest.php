<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_routes_are_disabled(): void
    {
        $this->seed();
        $user = User::where('email', 'staff@test.com')->first();

        $this->actingAs($user)->get('/verify-email')->assertNotFound();
    }
}
