<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExpiredTokenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::create([
            'name' => 'T', 'email' => 't@example.com', 'password' => 'x', 'pin' => Hash::make('123456'),
        ]));

        // Laravel melewati pengecekan CSRF di env "testing"
        $this->app->detectEnvironment(fn () => 'production');
    }

    public function test_logout_and_lock_work_with_a_stale_token(): void
    {
        $this->post('/lock', ['_token' => 'basi'])->assertRedirect('/locked');
        $this->assertAuthenticated();

        $this->post('/logout', ['_token' => 'basi'])->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_stale_form_returns_to_its_page_without_running(): void
    {
        $this->from('/locked')->post('/locked', ['_token' => 'basi', 'pin' => '123456'])
            ->assertRedirect('/locked')->assertSessionHasErrors('pin')->assertSessionMissing('pin_verified');

        $this->get('/locked')->assertSee('Halaman sudah kedaluwarsa');
    }

    public function test_ajax_still_receives_419(): void
    {
        $this->post('/keep-alive', [], ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(419);
    }
}
