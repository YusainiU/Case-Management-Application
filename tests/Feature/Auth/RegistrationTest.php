<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_screen_is_disabled(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->get('/register')->assertNotFound();
    }

    public function test_public_registration_submission_is_disabled(): void
    {
        $this->assertFalse(Route::has('register.store'));
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'registration@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'registration@example.com']);
        $this->assertGuest();
    }
}
