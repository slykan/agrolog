<?php

namespace Tests\Feature\Auth;

use App\Mail\DobrodoslicaMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Mail::fake();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);   // Turnstile

        $response = $this->post('/register', [
            'naziv_gospodarstva' => 'OPG Test',
            'cf-turnstile-response' => 'test',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(auth()->user()->pocetnaStranica());
        Mail::assertSent(DobrodoslicaMail::class);
    }

    public function test_bez_captche_nema_registracije(): void
    {
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);

        $this->post('/register', ['naziv_gospodarstva' => 'OPG Test', 'name' => 'Bot', 'email' => 'bot@example.com', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();
    }
}
