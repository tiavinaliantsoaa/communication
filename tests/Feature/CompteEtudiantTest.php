<?php

namespace Tests\Feature;

use App\Models\CrmCandidate;
use App\Models\Departement;
use App\Models\EcoleAssiduite;
use App\Models\EcoleEtudiant;
use App\Models\EcoleGroupe;
use App\Models\EcoleSeance;
use App\Models\User;
use App\Support\EcoleTimetable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CompteEtudiantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        config(['app.url' => 'http://localhost']);
    }

    public function test_student_form_asks_for_login_credentials(): void
    {
        $this->actingAs($this->equipe());
        $this->post(route('ecole.groupes.store'), ['nom' => 'B1'])->assertRedirect();

        $this->get(route('ecole.etudiants.index'))
            ->assertOk()
            ->assertSee('id="etudiant-email"', false)
            ->assertSee('id="etudiant-password"', false)
            ->assertSee('Identifiant de connexion de l’étudiant sur la plateforme.')
            ->assertSee('Générer un mot de passe');
    }

    public function test_creating_a_student_opens_a_login_limited_to_that_student(): void
    {
        $this->actingAs($this->equipe());
        $this->post(route('ecole.groupes.store'), ['nom' => 'B1'])->assertRedirect();
        $this->post(route('ecole.groupes.store'), ['nom' => 'B2'])->assertRedirect();
        $b1 = EcoleGroupe::query()->where('nom', 'B1')->firstOrFail();
        $b2 = EcoleGroupe::query()->where('nom', 'B2')->firstOrFail();

        CrmCandidate::create([
            'prenom' => 'Claire',
            'nom' => 'Andiva',
            'email' => 'claire.crm@example.test',
            'statut' => 'inscrit',
            'abandon' => false,
        ]);
        $this->getJson(route('ecole.etudiants.crm', ['q' => 'Claire']))
            ->assertOk()
            ->assertJsonFragment(['email' => 'claire.crm@example.test']);

        $this->post(route('ecole.etudiants.store'), [
            'prenom' => 'Claire',
            'nom' => 'Andiva',
            'email' => 'claire@example.test',
            'password' => 'Secret12345',
            'ecole_groupe_id' => $b1->id,
        ])->assertRedirect(route('ecole.etudiants.index'))
            ->assertSessionHas('success', 'Étudiant ajouté. Compte étudiant créé.');

        $this->post(route('ecole.etudiants.store'), [
            'prenom' => 'Mialy',
            'nom' => 'Rasoanaivo',
            'email' => 'mialy@example.test',
            'password' => 'Secret12345',
            'ecole_groupe_id' => $b2->id,
        ])->assertRedirect();

        $claire = EcoleEtudiant::query()->where('prenom', 'Claire')->firstOrFail();
        $mialy = EcoleEtudiant::query()->where('prenom', 'Mialy')->firstOrFail();
        $compte = User::query()->where('email', 'claire@example.test')->firstOrFail();

        $this->assertTrue($compte->isEtudiant());
        $this->assertTrue(Hash::check('Secret12345', $compte->password));
        $this->assertTrue($compte->canAccess('ecole.view'));
        $this->assertFalse($compte->canAccess('ecole.update'));
        $this->assertSame($compte->id, $claire->user_id);
        $this->assertSame('claire@example.test', $claire->email);

        $jeudi = EcoleTimetable::monday()->addDays(3);
        EcoleSeance::create([
            'ecole_groupe_id' => $b1->id,
            'date' => $jeudi->toDateString(),
            'jour' => 4,
            'heure_debut' => '08:00',
            'heure_fin' => '09:00',
            'matiere' => 'COM & PLAN',
            'professeur' => 'Hery',
        ]);
        EcoleSeance::create([
            'ecole_groupe_id' => $b2->id,
            'date' => $jeudi->toDateString(),
            'jour' => 4,
            'heure_debut' => '10:00',
            'heure_fin' => '11:00',
            'matiere' => 'COURS AUTRE',
            'professeur' => 'Autre',
        ]);
        EcoleAssiduite::create([
            'ecole_etudiant_id' => $claire->id,
            'date' => now()->toDateString(),
            'statut' => 'absent',
        ]);
        EcoleAssiduite::create([
            'ecole_etudiant_id' => $mialy->id,
            'date' => now()->toDateString(),
            'statut' => 'retard',
        ]);

        auth()->logout();
        $this->post('/login', [
            'email' => 'claire@example.test',
            'password' => 'Secret12345',
        ])->assertRedirect(route('password.premiere'));
        $this->choisirMotDePasse('Secret12345');

        $this->get(route('ecole.dashboard'))
            ->assertOk()
            ->assertSee('Ma fiche')
            ->assertSee('COM & PLAN')
            ->assertSee('B1')
            ->assertSee('Total heure de cours')
            ->assertSee('Voir l’emploi du temps de B1')
            ->assertDontSee('COURS AUTRE')
            ->assertDontSee('B2')
            ->assertDontSee('Nombre étudiant')
            ->assertDontSee('Gérer l’emploi du temps')
            ->assertDontSee('Gestion Etudiants')
            ->assertDontSee('Discussion');

        $this->get(route('ecole.etudiants.show', $claire))
            ->assertOk()
            ->assertSee('Claire Andiva')
            ->assertSee('claire@example.test')
            ->assertSee('Retour au dashboard')
            ->assertDontSee('Modifier');
        $this->get(route('ecole.etudiants.show', $mialy))->assertNotFound();

        $this->get(route('ecole.absences.index'))
            ->assertOk()
            ->assertSee('Claire Andiva')
            ->assertSee('Absent')
            ->assertDontSee('Mialy Rasoanaivo')
            ->assertDontSee('Nouveau pointage')
            ->assertDontSee('Supprimer');

        $this->get(route('ecole.emplois.index'))
            ->assertOk()
            ->assertSee('COM & PLAN')
            ->assertDontSee('Ajouter un créneau')
            ->assertDontSee('COURS AUTRE');

        $this->get(route('ecole.etudiants.index'))->assertForbidden();
        $this->get(route('ecole.matieres.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_student_email_already_used_this_year_is_rejected(): void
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

        $this->post(route('ecole.etudiants.store'), [
            'prenom' => 'Lova',
            'nom' => 'Rabe',
            'email' => 'claire@example.test',
            'password' => 'Secret12345',
            'ecole_groupe_id' => $groupe->id,
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, EcoleEtudiant::query()->count());
        $this->assertSame(1, User::query()->where('role', 'etudiant')->count());
    }

    public function test_student_password_must_be_at_least_eight_characters(): void
    {
        $this->actingAs($this->equipe());
        $this->post(route('ecole.groupes.store'), ['nom' => 'B1'])->assertRedirect();
        $groupe = EcoleGroupe::query()->where('nom', 'B1')->firstOrFail();

        $this->post(route('ecole.etudiants.store'), [
            'prenom' => 'Claire',
            'nom' => 'Andiva',
            'email' => 'claire@example.test',
            'password' => 'court',
            'ecole_groupe_id' => $groupe->id,
        ])->assertSessionHasErrors('password');

        $this->assertSame(0, EcoleEtudiant::query()->count());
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
