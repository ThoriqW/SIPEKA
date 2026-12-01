<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'nip' => '123456789012345678',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'username' => '123456789012345678',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'nip' => '123456789012345678',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'username' => '123456789012345678',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors([
            'username' => 'NIP/username atau password salah.',
        ]);
    }

    public function test_login_is_rate_limited_with_indonesian_message(): void
    {
        User::factory()->create([
            'nip' => '123456789012345678',
            'is_active' => true,
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'username' => '123456789012345678',
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post('/login', [
            'username' => '123456789012345678',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('username');

        $this->assertStringStartsWith(
            'Terlalu banyak percobaan login.',
            $response->getSession()->get('errors')->first('username')
        );
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
