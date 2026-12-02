<?php

namespace Tests\Feature;

use App\Models\Departement;
use App\Models\EcoleEtudiant;
use App\Models\EcoleGroupe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CompteParentGestionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        config(['app.url' => 'http://localhost']);
    }

    public function test_parent_accounts_menu_sits_under_teacher_accounts(): void
    {
        $this->actingAs($this->equipe());

        $page = $this->get(route('ecole.dashboard'))
            ->assertOk()
            ->assertSee('Compte enseignant')
            ->assertSee('Compte parents');

        $html = $page->getContent();
        $this->assertTrue(strpos($html, 'Compte enseignant') < strpos($html, 'Compte parents'));
    }

    public function test_a_parent_account_can_be_updated_and_deleted(): void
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

        $parent = User::query()->where('email', 'parent@example.test')->firstOrFail();
        $claire = EcoleEtudiant::query()->where('prenom', 'Claire')->firstOrFail();

        $this->get(route('ecole.compte-parents'))
            ->assertOk()
            ->assertSee('Marie Andiva')
            ->assertSee('parent@example.test')
            ->assertSee('Claire Andiva (B1)')
            ->assertSee('Supprimer')
            ->assertSee('Enregistrer');

        $this->put(route('ecole.compte-parents.update', $parent), [
            'name' => 'Marie Rabe',
            'email' => 'marie.rabe@example.test',
            'password' => 'Nouveau123',
        ])->assertRedirect(route('ecole.compte-parents'))
            ->assertSessionHas('success', 'Compte de Marie Rabe mis à jour.');

        $parent->refresh();
        $this->assertSame('Marie Rabe', $parent->name);
        $this->assertSame('marie.rabe@example.test', $parent->email);
        $this->assertTrue(Hash::check('Nouveau123', $parent->password));
        $this->assertSame($parent->id, $claire->fresh()->parent_user_id);

        auth()->logout();
        $this->post('/login', [
            'email' => 'marie.rabe@example.test',
            'password' => 'Nouveau123',
        ])->assertRedirect(route('password.premiere'));
        $this->choisirMotDePasse('Nouveau123');

        auth()->logout();
        $this->actingAs($admin);
        $this->put(route('ecole.compte-parents.update', $parent), [
            'name' => 'Marie Rabe',
            'email' => $admin->email,
        ])->assertSessionHasErrors('email');

        $this->delete(route('ecole.compte-parents.destroy', $parent))
            ->assertRedirect(route('ecole.compte-parents'))
            ->assertSessionHas('success', 'Compte de Marie Rabe supprimé.');

        $this->assertNull(User::query()->find($parent->id));
        $this->assertNull($claire->fresh()->parent_user_id);
        $this->assertNotNull(EcoleEtudiant::query()->find($claire->id));

        $this->get(route('ecole.compte-parents'))
            ->assertOk()
            ->assertSee('Aucun compte parent pour le moment.');
    }

    public function test_a_parent_cannot_open_the_parent_accounts_page(): void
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
        $this->choisirMotDePasse('Secret12345');

        $this->get(route('ecole.compte-parents'))->assertForbidden();
        $this->get(route('ecole.dashboard'))->assertDontSee('Compte parents');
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
