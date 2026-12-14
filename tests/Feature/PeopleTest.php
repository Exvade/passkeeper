<?php

namespace Tests\Feature;

use App\Models\Password;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeopleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->makeUser('a');
        $this->actingAs($this->user);
        $this->post('/locked', ['pin' => '123456']);
    }

    private function makeUser(string $id): User
    {
        return User::create([
            'name' => 'T', 'email' => $id.'@example.com', 'password' => 'x', 'pin' => Hash::make('123456'),
        ]);
    }

    private function addPassword(User $user, string $site, ?Person $person = null): Password
    {
        return $user->passwords()->create([
            'site_name' => $site, 'username' => 'u', 'category' => 'Lainnya', 'person_id' => $person?->id,
            'encrypted_password' => Crypt::encryptString('rahasia-'.$site),
        ]);
    }

    public function test_dashboard_works_without_people(): void
    {
        $this->addPassword($this->user, 'PunyaSaya');

        $html = $this->get('/dashboard')->assertOk()->assertDontSee('id="pickToggle"', false)->getContent();
        $this->assertSame(['PunyaSaya'], $this->visibleRows($html));
    }

    public function test_add_person_then_move_existing_passwords(): void
    {
        $bank = $this->addPassword($this->user, 'BankIbu');
        $mine = $this->addPassword($this->user, 'PunyaSaya');

        $this->post('/people', ['name' => 'Ibu']);
        $mom = Person::sole();
        $this->assertSame([], $this->visibleRows($this->get("/dashboard?person={$mom->id}")->assertSee('Ibu')->getContent()));

        $this->patch('/passwords/move', ['ids' => [$bank->id], 'person_id' => $mom->id])
            ->assertRedirect("/dashboard?person={$mom->id}")->assertSessionHas('success', '1 password dipindahkan ke Ibu.');

        $this->assertSame(['BankIbu'], $this->visibleRows($this->get("/dashboard?person={$mom->id}")->getContent()));
        $this->assertSame(['PunyaSaya'], $this->visibleRows($this->get('/dashboard')->getContent()));
        $this->assertSame(['BankIbu', 'PunyaSaya'], $this->visibleRows($this->get('/dashboard?person=all')->getContent()));
        $this->get("/passwords/{$bank->id}/decrypt")->assertJson(['raw_password' => 'rahasia-BankIbu']);

        // Kembali ke Saya
        $this->patch('/passwords/move', ['ids' => [$bank->id, $mine->id], 'person_id' => ''])->assertRedirect('/dashboard?person=me');
        $this->assertNull($bank->fresh()->person_id);
    }

    public function test_store_and_edit_with_owner(): void
    {
        $mom = $this->user->people()->create(['name' => 'Ibu']);
        $data = ['site_name' => 'BPJS', 'username' => 'u', 'category' => 'Lainnya', 'password' => 'x'];

        $this->post('/passwords', $data + ['person_id' => $mom->id])->assertRedirect("/dashboard?person={$mom->id}");
        $password = Password::sole();
        $this->assertSame($mom->id, $password->person_id);

        // Form tanpa kolom pemilik tidak mengubah pemiliknya
        $this->put("/passwords/{$password->id}", $data);
        $this->assertSame($mom->id, $password->fresh()->person_id);

        $this->put("/passwords/{$password->id}", $data + ['person_id' => '']);
        $this->assertNull($password->fresh()->person_id);
    }

    public function test_deleting_person_keeps_passwords(): void
    {
        $mom = $this->user->people()->create(['name' => 'Ibu']);
        $password = $this->addPassword($this->user, 'BankIbu', $mom);

        $this->delete("/people/{$mom->id}")->assertRedirect('/dashboard');
        $this->assertModelMissing($mom);
        $this->assertNull($password->fresh()->person_id);
    }

    public function test_person_names_are_validated_and_renamed(): void
    {
        $this->post('/people', ['name' => 'Ibu']);
        $this->post('/people', ['name' => 'Ibu'])->assertSessionHasErrors('name');
        $this->post('/people', ['name' => ''])->assertSessionHasErrors('name');
        $this->post('/people', ['name' => 'Semua'])->assertSessionHasErrors('name');

        $mom = Person::sole();
        $this->put("/people/{$mom->id}", ['name' => 'Ibu'])->assertSessionHasNoErrors();
        $this->put("/people/{$mom->id}", ['name' => 'Mama'])->assertSessionHasNoErrors();
        $this->assertSame('Mama', $mom->fresh()->name);
    }

    public function test_other_users_people_and_passwords_are_off_limits(): void
    {
        $other = $this->makeUser('b');
        $theirPerson = $other->people()->create(['name' => 'Ayah']);
        $theirs = $this->addPassword($other, 'PunyaOrang', $theirPerson);
        $mine = $this->addPassword($this->user, 'PunyaSaya');

        $this->put("/people/{$theirPerson->id}", ['name' => 'X'])->assertNotFound();
        $this->delete("/people/{$theirPerson->id}")->assertNotFound();
        $this->get("/dashboard?person={$theirPerson->id}")->assertOk()->assertDontSee('PunyaOrang')->assertDontSee('Ayah');
        $this->get('/dashboard?person=all')->assertDontSee('PunyaOrang');

        $this->patch('/passwords/move', ['ids' => [$mine->id], 'person_id' => $theirPerson->id])->assertSessionHasErrors('person_id');
        $this->patch('/passwords/move', ['ids' => [$theirs->id], 'person_id' => '']);
        $this->assertSame($theirPerson->id, $theirs->fresh()->person_id);
        $this->assertNull($mine->fresh()->person_id);
    }

    public function test_export_includes_owner(): void
    {
        $this->addPassword($this->user, 'BankIbu', $this->user->people()->create(['name' => 'Ibu']));
        $this->addPassword($this->user, 'PunyaSaya');

        $csv = $this->post('/export', ['pin' => '123456'])->streamedContent();
        $this->assertStringContainsString('BankIbu;u;rahasia-BankIbu;;Ibu', $csv);
        $this->assertStringContainsString('PunyaSaya;u;rahasia-PunyaSaya;;Saya', $csv);
    }
}
