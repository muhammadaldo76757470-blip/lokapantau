<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_errors_are_translated_to_indonesian(): void
    {
        $response = $this->from(route('login'))->post(route('login.submit'), []);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['login', 'password']);

        $loginError = session('errors')->first('login');

        $this->assertStringContainsString('wajib diisi', $loginError);
        $this->assertStringNotContainsString('validation.', $loginError);
    }

    public function test_auth_and_pagination_messages_are_translated(): void
    {
        $this->assertSame('Sebelumnya', __('pagination.previous'));
        $this->assertSame('Berikutnya', __('pagination.next'));
        $this->assertStringNotContainsString('auth.failed', __('auth.failed'));
        $this->assertStringNotContainsString('passwords.reset', __('passwords.reset'));
    }
}
