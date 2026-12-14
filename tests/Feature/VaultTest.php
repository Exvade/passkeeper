<?php

namespace Tests\Feature;

use App\Models\Password;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\PinLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VaultTest extends TestCase
{
    use RefreshDatabase;

    private const XHR = ['X-Requested-With' => 'XMLHttpRequest'];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->makeUser('a');
        $this->actingAs($this->user);
        $this->post('/locked', ['pin' => '123456'])->assertRedirect('/dashboard');
    }

    private function makeUser(string $id): User
    {
        $user = User::create([
            'name' => 'Tester', 'email' => $id.'@example.com', 'password' => 'x', 'pin' => Hash::make('123456'),
        ]);
        SocialAccount::create(['user_id' => $user->id, 'provider_id' => $id, 'email' => $id.'@example.com']);

        return $user;
    }

    private function addPassword(User $user, array $data = []): Password
    {
        return Password::create($data + [
            'user_id' => $user->id, 'site_name' => 'Situs', 'username' => 'budi', 'category' => 'Lainnya',
            'encrypted_password' => Crypt::encryptString('rahasia'),
        ]);
    }

    public function test_store_and_update_validate_input(): void
    {
        $valid = ['site_name' => 'Netflix', 'username' => 'u', 'category' => 'Hiburan', 'password' => ' p4ss '];

        $this->post('/passwords', $valid + ['site_url' => 'https://netflix.com'])->assertSessionHas('success');
        $password = Password::sole();
        $this->assertSame(' p4ss ', Crypt::decryptString($password->encrypted_password));

        $this->post('/passwords', $valid + ['site_url' => 'javascript:alert(1)'])->assertSessionHasErrors('site_url');
        $this->put("/passwords/{$password->id}", ['username' => 'x'])->assertSessionHasErrors(['site_name', 'category']);

        // Password kosong berarti tidak berubah
        $this->put("/passwords/{$password->id}", ['password' => '', 'site_name' => 'Baru'] + $valid)->assertSessionHas('success');
        $password->refresh();
        $this->assertSame('Baru', $password->site_name);
        $this->assertSame(' p4ss ', Crypt::decryptString($password->encrypted_password));
    }

    public function test_dashboard_does_not_leak_or_execute_stored_values(): void
    {
        $evil = "x');alert(1);('";
        $this->addPassword($this->user, ['username' => $evil, 'site_url' => 'javascript:alert(1)']);

        $html = $this->get('/dashboard')->assertOk()->getContent();

        $this->assertStringNotContainsString('encrypted_password', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
        // Tidak ada script atau handler di dalam HTML, sesuai CSP
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)|\son[a-z]+=/i', $html);
        $this->assertStringNotContainsString('<select', $html);
    }

    public function test_favicon_request_only_contains_the_domain(): void
    {
        $this->addPassword($this->user, ['site_url' => 'https://contoh.com/reset?token=abc']);

        $this->get('/dashboard')->assertSee('favicons?domain=contoh.com&sz=64', false);
    }

    public function test_special_characters_are_searchable_and_initial_filter_comes_from_url(): void
    {
        $this->addPassword($this->user, ['site_name' => 'H&M', 'category' => 'Hiburan']);
        $this->addPassword($this->user, ['site_name' => 'Lain']);

        $html = $this->get('/dashboard?category=Hiburan')->assertOk()->getContent();
        $this->assertStringContainsString('data-search="h&amp;m budi ', $html);
        $this->assertSame(['H&M'], $this->visibleRows($html));
        $this->assertSame(['H&M', 'Lain'], $this->visibleRows($this->get('/dashboard?category=ngawur')->getContent()));
    }

    public function test_dashboard_query_count_does_not_grow_with_data(): void
    {
        foreach (range(1, 30) as $i) {
            $person = $this->user->people()->create(['name' => "Orang $i"]);
            $this->addPassword($this->user, ['person_id' => $person->id]);
        }

        \Illuminate\Support\Facades\DB::enableQueryLog();
        $this->get('/dashboard')->assertOk();
        $this->assertLessThanOrEqual(5, count(\Illuminate\Support\Facades\DB::getQueryLog()));
    }

    public function test_ajax_forms_receive_json(): void
    {
        $this->post('/passwords', [], self::XHR + ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors(['site_name', 'password']);

        $this->post('/passwords', [
            'site_name' => 'Baru', 'username' => 'u', 'category' => 'Lainnya', 'password' => 'x',
        ], self::XHR + ['Accept' => 'application/json'])
            ->assertOk()->assertJson(['redirect' => route('dashboard', ['person' => 'me'])]);

        // Pesan flash masih ada untuk halaman berikutnya
        $this->get('/dashboard')->assertSee('Data tersimpan!');
    }

    public function test_export_requires_pin_and_contains_only_own_data(): void
    {
        $this->addPassword($this->user, [
            'site_url' => 'https://contoh.com', 'encrypted_password' => Crypt::encryptString('a\\"b;c'),
        ]);
        $this->addPassword($this->makeUser('b'), ['site_name' => 'MilikOrang']);

        $this->get('/export')->assertStatus(405);
        $this->post('/export')->assertSessionHasErrors('pin');
        $this->post('/export', ['pin' => '000000'])->assertSessionHasErrors('pin');

        $response = $this->post('/export', ['pin' => '123456'])->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $csv = $response->streamedContent();
        $this->assertStringNotContainsString('MilikOrang', $csv);

        $rows = array_map(fn ($line) => str_getcsv($line, ';', '"', ''), explode("\n", trim($csv)));
        $this->assertSame(['Lainnya', 'Situs', 'budi', 'a\\"b;c', 'https://contoh.com', 'Saya'], $rows[1]);
    }

    public function test_vault_locks_itself_when_idle_but_not_while_active(): void
    {
        $this->travel(PinLock::IDLE_SECONDS - 60)->seconds();
        $this->post('/keep-alive')->assertNoContent();

        $this->travel(PinLock::IDLE_SECONDS - 60)->seconds();
        $this->get('/dashboard')->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        $password = $this->addPassword($this->user);
        $this->travel(PinLock::IDLE_SECONDS)->seconds();
        $this->get("/passwords/{$password->id}/decrypt", self::XHR)->assertStatus(423);
        $this->get('/dashboard')->assertRedirect('/locked');
    }

    public function test_lock_now(): void
    {
        $this->post('/lock')->assertRedirect('/locked');
        $this->get('/dashboard')->assertRedirect('/locked');
        $this->assertAuthenticated();
    }

    public function test_delete_account_requires_confirmation_and_pin(): void
    {
        $this->addPassword($this->user);
        $other = $this->makeUser('b');
        $this->addPassword($other);

        $this->get('/delete-account')->assertOk();
        $this->delete('/delete-account', ['pin' => '123456'])->assertSessionHasErrors('confirmation');
        $this->delete('/delete-account', ['pin' => '000000', 'confirmation' => 'HAPUS'])->assertSessionHasErrors('pin');
        $this->assertModelExists($this->user);

        $this->delete('/delete-account', ['pin' => '123456', 'confirmation' => 'HAPUS'])->assertRedirect('/');
        $this->assertGuest();
        $this->assertModelMissing($this->user);
        $this->assertSame([$other->id], Password::pluck('user_id')->all());
        $this->assertSame([$other->id], SocialAccount::pluck('user_id')->all());
    }

    public function test_privacy_page_and_security_headers(): void
    {
        $this->post('/logout');
        config(['app.privacy_contact' => 'kontak@example.com']);

        $response = $this->get('/privacy')->assertOk()->assertSee('kontak@example.com');
        $response->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
    }
}
