<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.submit'), [
                'login' => 'tidakada',
                'password' => 'salah',
            ])->assertRedirect();
        }

        $this->post(route('login.submit'), [
            'login' => 'tidakada',
            'password' => 'salah',
        ])->assertStatus(429);
    }
}
