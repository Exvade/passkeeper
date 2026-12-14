<?php

namespace Tests\Feature;

use App\Models\Password;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class PinSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(?string $pin = '123456', string $googleId = 'g-1'): User
    {
        $user = User::create([
            'name' => 'Tester',
            'email' => $googleId.'@example.com',
            'password' => 'x',
            'pin' => $pin ? Hash::make($pin) : null,
        ]);
        $this->link($user, $googleId);

        return $user;
    }

    private function link(User $user, string $googleId): SocialAccount
    {
        return SocialAccount::create([
            'user_id' => $user->id,
            'provider_id' => $googleId,
            'provider_name' => 'google',
            'email' => $googleId.'@example.com',
        ]);
    }

    private function unlock(string $pin = '123456'): void
    {
        $this->post('/locked', ['pin' => $pin])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
    }

    private function googleReturns(string $googleId): void
    {
        $google = (new GoogleUser)->map([
            'id' => $googleId, 'name' => 'Tester', 'email' => $googleId.'@example.com',
        ]);
        Socialite::shouldReceive('driver->user')->andReturn($google);
    }

    public function test_setup_cannot_replace_an_existing_pin(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->get('/setup-pin')->assertRedirect('/locked');
        $this->post('/setup-pin', ['pin' => '999999', 'pin_confirmation' => '999999'])->assertRedirect('/locked');

        $this->assertTrue(Hash::check('123456', $user->fresh()->pin));
        $this->get('/dashboard')->assertRedirect('/locked');
    }

    public function test_new_user_is_sent_to_setup_and_can_create_pin(): void
    {
        $this->actingAs($this->makeUser(null));

        $this->get('/dashboard')->assertRedirect('/setup-pin');
        $this->get('/locked')->assertRedirect('/setup-pin');
        $this->get('/setup-pin')->assertOk();
        $this->post('/setup-pin', ['pin' => '12345a', 'pin_confirmation' => '12345a'])->assertSessionHasErrors('pin');
        $this->post('/setup-pin', ['pin' => '012345', 'pin_confirmation' => '012345'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
    }

    public function test_pin_is_locked_after_five_failures_and_reopens_later(): void
    {
        $this->actingAs($this->makeUser());

        for ($i = 0; $i < 5; $i++) {
            $this->post('/locked', ['pin' => '000000'])->assertSessionHasErrors('pin');
        }

        $this->post('/locked', ['pin' => '123456'])->assertSessionHasErrors('pin');
        $this->get('/dashboard')->assertRedirect('/locked');

        $this->travel(16)->minutes();
        $this->unlock();
    }

    public function test_unlink_requires_correct_pin(): void
    {
        $user = $this->makeUser();
        $second = $this->link($user, 'g-2');
        $this->actingAs($user);
        $this->unlock();

        $this->delete("/social-accounts/{$second->id}", ['pin' => '000000'])->assertSessionHasErrors('pin');
        $this->delete("/social-accounts/{$second->id}")->assertSessionHasErrors('pin');
        $this->assertModelExists($second);

        $this->delete("/social-accounts/{$second->id}", ['pin' => '123456'])->assertSessionHas('success');
        $this->assertModelMissing($second);
    }

    public function test_cannot_unlink_last_account_or_someone_elses(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser('222222', 'g-9');
        $this->actingAs($user);
        $this->unlock();

        $this->delete('/social-accounts/'.$user->socialAccounts->first()->id, ['pin' => '123456'])->assertSessionHas('error');
        $this->delete('/social-accounts/'.$other->socialAccounts->first()->id, ['pin' => '123456'])->assertNotFound();
        $this->assertDatabaseCount('social_accounts', 2);
    }

    public function test_change_pin_requires_old_pin_and_locks_other_sessions(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);
        $this->get('/change-pin')->assertRedirect('/locked');
        $this->unlock();
        $oldSession = session('pin_verified');

        $new = ['pin' => '654321', 'pin_confirmation' => '654321'];
        $this->get('/change-pin')->assertOk();
        $this->put('/change-pin', ['current_pin' => '000000'] + $new)->assertSessionHasErrors('current_pin');
        $this->put('/change-pin', ['current_pin' => '123456'] + $new)->assertRedirect('/dashboard');
        $this->assertTrue(Hash::check('654321', $user->fresh()->pin));
        $this->get('/dashboard')->assertOk();

        $this->withSession(['pin_verified' => $oldSession])->get('/dashboard')->assertRedirect('/locked');
        $this->withSession(['pin_verified' => true])->get('/dashboard')->assertRedirect('/locked');
    }

    public function test_forgot_pin_resets_after_google_and_keeps_passwords(): void
    {
        $user = $this->makeUser();
        $password = Password::create([
            'user_id' => $user->id, 'site_name' => 'S', 'username' => 'u', 'category' => 'Lainnya',
            'encrypted_password' => Crypt::encryptString('rahasia'),
        ]);
        $this->actingAs($user);

        $this->get('/reset-pin')->assertRedirect('/locked');
        $this->post('/reset-pin', ['pin' => '777777', 'pin_confirmation' => '777777'])->assertRedirect('/locked');
        $this->assertTrue(Hash::check('123456', $user->fresh()->pin));

        $this->assertStringContainsString('accounts.google.com', $this->post('/forgot-pin')->headers->get('Location'));
        $this->googleReturns('g-1');
        $this->get('/auth/google/callback')->assertRedirect('/reset-pin');
        $this->get('/reset-pin')->assertOk();
        $this->post('/reset-pin', ['pin' => '777777', 'pin_confirmation' => '777777'])->assertRedirect('/dashboard');

        $this->assertTrue(Hash::check('777777', $user->fresh()->pin));
        $this->get("/passwords/{$password->id}/decrypt")->assertJson(['raw_password' => 'rahasia']);
        $this->get('/reset-pin')->assertRedirect('/locked');
    }

    public function test_forgot_pin_rejects_unlinked_google_account_and_expires(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->post('/forgot-pin');
        $this->googleReturns('g-asing');
        $this->get('/auth/google/callback')->assertRedirect('/locked');
        $this->get('/reset-pin')->assertRedirect('/locked');
        $this->assertDatabaseCount('social_accounts', 1);

        $this->withSession(['pin_reset_until' => now()->timestamp + 600]);
        $this->travel(11)->minutes();
        $this->get('/reset-pin')->assertRedirect('/locked');
    }

    public function test_google_account_cannot_be_linked_while_locked(): void
    {
        $this->actingAs($this->makeUser());
        $this->get('/auth/google/redirect')->assertRedirect('/locked');

        $this->googleReturns('g-penyusup');
        $this->get('/auth/google/callback');
        $this->withSession(['google_intent' => 'link'])->get('/auth/google/callback');
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_google_account_can_be_linked_when_unlocked(): void
    {
        $this->actingAs($this->makeUser());
        $this->unlock();
        $this->assertStringContainsString('accounts.google.com', $this->get('/auth/google/redirect')->headers->get('Location'));

        $this->googleReturns('g-baru');
        $this->get('/auth/google/callback')->assertSessionHas('success');
        $this->assertDatabaseHas('social_accounts', ['provider_id' => 'g-baru']);
    }

    public function test_google_login_still_works_for_new_and_existing_users(): void
    {
        $existing = $this->makeUser();
        $this->googleReturns('g-1');
        $this->get('/auth/google/callback')->assertRedirect('/locked');
        $this->assertAuthenticatedAs($existing);
    }

    public function test_google_registers_a_new_user(): void
    {
        $this->googleReturns('g-pertama');
        $this->get('/auth/google/callback')->assertRedirect('/setup-pin');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'g-pertama@example.com']);
    }
}
