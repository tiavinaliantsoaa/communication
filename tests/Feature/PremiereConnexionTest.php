<?php

namespace Tests\Feature;

use App\Models\Departement;
use App\Models\EcoleGroupe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PremiereConnexionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        config(['app.url' => 'http://localhost']);
    }

    public function test_a_student_must_replace_the_given_password_before_continuing(): void
    {
        $this->actingAs($this->equipe());
        $this->post(route('ecole.groupes.store'), ['nom' => 'B1'])->assertRedirect();
        $groupe = EcoleGroupe::query()->where('nom', 'B1')->firstOrFail();
        $this->post(route('ecole.etudiants.store'), [
            'prenom' => 'Claire',
            'nom' => 'Andiva',
            'email' => 'claire@example.test',
            'password' => 'Secret12345',
            'ecole_groupe_id' => $groupe->id,
        ])->assertRedirect();
        $this->post(route('ecole.enseignants.store'), [
            'prenom' => 'Hery',
            'nom' => 'Rakoto',
            'creer_compte_enseignant' => '1',
            'enseignant_email' => 'hery@example.test',
            'enseignant_password' => 'Secret12345',
        ])->assertRedirect();
        $this->post(route('ecole.etudiants.store'), [
            'prenom' => 'Lova',
            'nom' => 'Rabe',
            'email' => 'lova@example.test',
            'password' => 'Secret12345',
            'ecole_groupe_id' => $groupe->id,
            'creer_compte_parent' => '1',
            'parent_nom' => 'Marie Rabe',
            'parent_email' => 'parent@example.test',
            'parent_password' => 'Secret12345',
        ])->assertRedirect();

        foreach (['claire@example.test', 'hery@example.test', 'parent@example.test'] as $email) {
            $this->assertTrue(User::query()->where('email', $email)->firstOrFail()->must_change_password);
        }

        auth()->logout();
        $this->post('/login', [
            'email' => 'claire@example.test',
            'password' => 'Secret12345',
        ])->assertRedirect(route('password.premiere'));

        $this->get(route('password.premiere'))
            ->assertOk()
            ->assertSee('Vous devez mettre à jour le mot de passe qui vous a été remis avant de pouvoir continuer.');
        $this->get(route('ecole.dashboard'))->assertRedirect(route('password.premiere'));

        $this->put(route('password.premiere.update'), [
            'current_password' => 'Secret12345',
            'password' => 'Secret12345',
            'password_confirmation' => 'Secret12345',
        ])->assertSessionHasErrors('password');

        $this->put(route('password.premiere.update'), [
            'current_password' => 'Secret12345',
            'password' => 'Perso12345',
            'password_confirmation' => 'Perso12345',
        ])->assertRedirect(route('ecole.dashboard'));

        $claire = User::query()->where('email', 'claire@example.test')->firstOrFail();
        $this->assertFalse($claire->must_change_password);
        $this->assertTrue(Hash::check('Perso12345', $claire->password));
        $this->get(route('ecole.dashboard'))->assertOk();

        auth()->logout();
        $this->post('/login', [
            'email' => 'claire@example.test',
            'password' => 'Perso12345',
        ])->assertRedirect(route('ecole.dashboard'));
    }

    public function test_an_admin_password_reset_does_not_ask_again_after_the_first_login(): void
    {
        $admin = $this->equipe();
        $this->actingAs($admin);
        $this->post(route('ecole.groupes.store'), ['nom' => 'B1'])->assertRedirect();
        $groupe = EcoleGroupe::query()->where('nom', 'B1')->firstOrFail();
        $this->post(route('ecole.etudiants.store'), [
            'prenom' => 'Claire',
            'nom' => 'Andiva',
            'email' => 'claire@example.test',
            'password' => 'Secret12345',
            'ecole_groupe_id' => $groupe->id,
            'creer_compte_parent' => '1',
            'parent_nom' => 'Marie Andiva',
            'parent_email' => 'parent@example.test',
            'parent_password' => 'Secret12345',
        ])->assertRedirect();

        auth()->logout();
        $this->post('/login', [
            'email' => 'parent@example.test',
            'password' => 'Secret12345',
        ])->assertRedirect(route('password.premiere'));
        $this->choisirMotDePasse('Secret12345', 'Perso12345');
        auth()->logout();

        $this->actingAs($admin);
        $parent = User::query()->where('email', 'parent@example.test')->firstOrFail();
        $this->put(route('ecole.compte-parents.update', $parent), [
            'name' => 'Marie Andiva',
            'email' => 'parent@example.test',
            'password' => 'Remis98765',
        ])->assertRedirect();
        $this->assertFalse($parent->fresh()->must_change_password);

        auth()->logout();
        $this->post('/login', [
            'email' => 'parent@example.test',
            'password' => 'Remis98765',
        ])->assertRedirect(route('ecole.dashboard'));
    }

    public function test_a_staff_account_is_not_sent_to_the_password_page(): void
    {
        $admin = $this->equipe();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
    }

    private function equipe(): User
    {
        $pedagogique = Departement::query()->where('slug', 'pedagogique')->firstOrFail();

        return User::factory()->create([
            'role' => 'super_admin',
            'departement_id' => $pedagogique->id,
            'password' => 'password',
        ]);
    }
}
