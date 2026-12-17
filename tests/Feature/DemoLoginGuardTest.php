<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_login_is_disabled_when_config_is_off(): void
    {
        config(['app.demo_login' => false]);

        User::factory()->create([
            'email' => 'petugas@lokapantau.id',
            'role' => 'petugas',
        ]);

        $this->post(route('demo-login', 'petugas'))->assertNotFound();
        $this->assertGuest();
    }

    public function test_demo_login_buttons_are_hidden_when_disabled(): void
    {
        config(['app.demo_login' => false]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Login Instan 3 Peran Tata Kelola');
    }

    public function test_demo_login_buttons_are_visible_when_enabled(): void
    {
        config(['app.demo_login' => true]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login Instan 3 Peran Tata Kelola');
    }
}
