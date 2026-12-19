<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class CampusAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_starts_a_session_and_logout_ends_it(): void
    {
        $this->withoutVite();
        $this->get('/register')->assertOk()->assertInertia(fn (Page $page) => $page
            ->component('account', false)
            ->where('register', true));
        $this->post('/register', [
            'name' => 'Sam', 'email' => 'sam@example.org',
            'password' => 'campus-rain', 'password_confirmation' => 'campus-rain',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs(User::sole());
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_registration_rejects_duplicate_email_and_unconfirmed_password(): void
    {
        $user = User::factory()->create();
        $this->post('/register', ['name' => 'Sam', 'email' => $user->email, 'password' => 'campus-rain'])
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_returns_the_student_to_the_selected_forecast_hour(): void
    {
        $this->withoutVite();
        $dashboard = route('dashboard', [
            'time' => '2026-12-20T06:00',
            'version' => str_repeat('a', 64),
        ]);

        $this->get($dashboard)->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertInertia(fn (Page $page) => $page
            ->component('account', false)
            ->where('register', false));
        $this->get('/register')->assertOk();
        $this->post('/register', [
            'name' => 'Sam',
            'email' => 'sam@example.org',
            'password' => 'campus-rain',
            'password_confirmation' => 'campus-rain',
        ])->assertRedirect($dashboard);
    }

    public function test_login_requires_correct_credentials(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }
}
