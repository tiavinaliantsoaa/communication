<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\BudgetAnnuel;
use App\Models\Departement;
use App\Models\User;
use App\Support\ExerciceBudget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ExerciceBudgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        config(['app.url' => 'http://localhost']);
    }

    public function test_annual_budget_runs_from_september_to_august_for_every_department(): void
    {
        $this->assertSame(2026, ExerciceBudget::debut(2026, 9));
        $this->assertSame(2026, ExerciceBudget::debut(2026, 12));
        $this->assertSame(2026, ExerciceBudget::debut(2027, 1));
        $this->assertSame(2026, ExerciceBudget::debut(2027, 8));
        $this->assertSame(2025, ExerciceBudget::debut(2026, 8));

        $communication = Departement::query()->where('slug', 'communication')->firstOrFail();
        $pedagogique = Departement::query()->where('slug', 'pedagogique')->firstOrFail();
        $user = User::factory()->create([
            'role' => 'super_admin',
            'departement_id' => $communication->id,
            'password' => 'password',
        ]);

        $communicationBudget = new BudgetAnnuel(['annee' => 2026, 'montant' => 1000]);
        $communicationBudget->departement_id = $communication->id;
        $communicationBudget->save();

        $pedagogiqueBudget = new BudgetAnnuel(['annee' => 2026, 'montant' => 800]);
        $pedagogiqueBudget->departement_id = $pedagogique->id;
        $pedagogiqueBudget->save();

        $this->mensuel($communication->id, 2026, 8, 500);
        $this->mensuel($communication->id, 2026, 9, 200);
        $this->mensuel($communication->id, 2027, 1, 300);
        $this->mensuel($pedagogique->id, 2026, 11, 150);

        $this->assertEquals(500.0, (float) ExerciceBudget::contraindre(
            Budget::withoutGlobalScope('departement')->where('departement_id', $communication->id),
            2026
        )->sum('montant'));
        $this->assertEquals(150.0, (float) ExerciceBudget::contraindre(
            Budget::withoutGlobalScope('departement')->where('departement_id', $pedagogique->id),
            2026
        )->sum('montant'));

        $this->actingAs($user)->withSession(['departement_actif_id' => $communication->id]);

        $this->get(route('budget-annuels.index'))
            ->assertOk()
            ->assertSee('2026-2027')
            ->assertSee('Septembre 2026 – août 2027');

        $this->from(route('budgets.create'))
            ->post(route('budgets.store'), [
                'montant' => 600,
                'annee' => 2027,
                'mois' => 2,
            ])
            ->assertSessionHasErrors('montant');

        $this->post(route('budgets.store'), [
            'montant' => 100,
            'annee' => 2026,
            'mois' => 7,
        ])->assertRedirect(route('budgets.index'));

        $this->assertNotNull(Budget::query()->where('annee', 2026)->where('mois', 7)->first());
    }

    private function mensuel(int $departementId, int $annee, int $mois, float $montant): void
    {
        $row = new Budget(['annee' => $annee, 'mois' => $mois, 'montant' => $montant]);
        $row->departement_id = $departementId;
        $row->save();
    }
}
