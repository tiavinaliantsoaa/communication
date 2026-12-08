<?php

namespace Tests\Feature;

use App\Models\BudgetAnnuel;
use App\Models\Departement;
use App\Models\Permission;
use App\Models\ProjetCarte;
use App\Models\ProjetListe;
use App\Models\User;
use App\Support\ExerciceBudget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DirectionDepartementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        config(['app.url' => 'http://localhost']);
    }

    public function test_direction_can_switch_department_and_sees_that_data_on_every_page(): void
    {
        $communication = Departement::query()->where('slug', 'communication')->firstOrFail();
        $pedagogique = Departement::query()->where('slug', 'pedagogique')->firstOrFail();
        $direction = Departement::query()->create([
            'nom' => 'Direction',
            'slug' => 'direction',
            'is_system' => false,
        ]);
        $compte = User::factory()->create([
            'role' => 'direction',
            'departement_id' => $direction->id,
            'password' => 'password',
        ]);
        $compte->permissions()->sync(
            Permission::query()->whereIn('key', ['dashboard.view', 'budget_annuel.view', 'gestion_projet.view'])->pluck('id')
        );

        $exercice = ExerciceBudget::courant();
        $communicationBudget = new BudgetAnnuel(['annee' => $exercice, 'montant' => 120000]);
        $communicationBudget->departement_id = $communication->id;
        $communicationBudget->save();
        $pedagogiqueBudget = new BudgetAnnuel(['annee' => $exercice, 'montant' => 56000]);
        $pedagogiqueBudget->departement_id = $pedagogique->id;
        $pedagogiqueBudget->save();

        $this->actingAs($compte)
            ->get(route('budget-annuels.index'))
            ->assertOk()
            ->assertSee('Communication')
            ->assertSee('Pédagogique')
            ->assertSee('Commercial');

        $this->post(route('departement.switch'), ['departement_id' => $communication->id])
            ->assertRedirect();

        $this->get(route('budget-annuels.index'))
            ->assertOk()
            ->assertSee('120 000 Ar')
            ->assertDontSee('56 000 Ar');

        $this->post(route('departement.switch'), ['departement_id' => $pedagogique->id])
            ->assertRedirect();

        $this->get(route('budget-annuels.index'))
            ->assertOk()
            ->assertSee('56 000 Ar')
            ->assertDontSee('120 000 Ar');

        $this->post(route('departement.switch'), ['vue' => 'enseignant:1'])
            ->assertForbidden();
    }

    public function test_editing_a_project_adds_the_department_user_and_direction_sees_it(): void
    {
        $communication = Departement::query()->where('slug', 'communication')->firstOrFail();
        $pedagogique = Departement::query()->where('slug', 'pedagogique')->firstOrFail();
        $directionDept = Departement::query()->create([
            'nom' => 'Direction',
            'slug' => 'direction',
            'is_system' => false,
        ]);
        $editeur = User::factory()->create([
            'name' => 'Nina Communication',
            'role' => 'responsable_communication',
            'departement_id' => $communication->id,
            'password' => 'password',
        ]);
        $direction = User::factory()->create([
            'role' => 'direction',
            'departement_id' => $directionDept->id,
            'password' => 'password',
        ]);
        $ids = Permission::query()->whereIn('key', [
            'gestion_projet.view',
            'gestion_projet.create',
            'gestion_projet.update',
        ])->pluck('id');
        $editeur->permissions()->sync($ids);
        $direction->permissions()->sync(
            Permission::query()->where('key', 'gestion_projet.view')->pluck('id')
        );

        $this->actingAs($editeur);
        $this->post(route('gestion-projet.listes.store'), ['nom' => 'À faire'])->assertRedirect();
        $liste = ProjetListe::query()->where('nom', 'À faire')->firstOrFail();
        $this->post(route('gestion-projet.cartes.store'), [
            'titre' => 'Salon partagé',
            'projet_liste_id' => $liste->id,
        ])->assertRedirect();
        $carte = ProjetCarte::query()->where('titre', 'Salon partagé')->firstOrFail();

        $this->patchJson(route('gestion-projet.cartes.update', $carte), [
            'description' => 'Stand commun',
        ])->assertOk();
        $this->assertTrue($carte->membres()->whereKey($editeur->id)->exists());

        $this->actingAs($direction)
            ->withSession(['departement_actif_id' => $pedagogique->id])
            ->get(route('gestion-projet.index'))
            ->assertOk()
            ->assertDontSee('Salon partagé');

        $this->withSession(['departement_actif_id' => $communication->id])
            ->get(route('gestion-projet.index'))
            ->assertOk()
            ->assertSee('Salon partagé');
    }
}
