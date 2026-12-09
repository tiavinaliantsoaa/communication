<?php

namespace Tests\Feature;

use App\Models\CrmCandidate;
use App\Models\Departement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CrmConversionAnneeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        config(['app.url' => 'http://localhost']);
    }

    public function test_conversion_rate_uses_only_the_current_academic_year(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-09'));

        $pedagogique = Departement::query()->where('slug', 'pedagogique')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'departement_id' => $pedagogique->id,
            'password' => 'password',
        ]);

        $this->candidat('Inscrit actuel', 'inscrit', '2026-2027');
        $this->candidat('Prospect actuel', 'prospect', 'Fall 2026');
        $this->candidat('Printemps', 'prospect', 'Spring 2027');
        $this->candidat('Abandon actuel', 'prospect', '2026-2027', true);
        $this->candidat('Ancien inscrit', 'inscrit', '2025-2026');
        $this->candidat('Suivant', 'inscrit', '2027-2028');

        $this->actingAs($admin)
            ->get(route('crm.dashboard'))
            ->assertOk()
            ->assertSee('name="conversion_annee"', false)
            ->assertSee('2026-2027')
            ->assertSee('33.3 %');

        $this->actingAs($admin)
            ->get(route('crm.dashboard', ['conversion_annee' => '2025-2026']))
            ->assertOk()
            ->assertSee('100 %')
            ->assertDontSee('33.3 %');

        Carbon::setTestNow();
    }

    private function candidat(string $prenom, string $statut, string $annee, bool $abandon = false): void
    {
        CrmCandidate::create([
            'prenom' => $prenom,
            'nom' => 'Test',
            'statut' => $statut,
            'annee_academique' => $annee,
            'abandon' => $abandon,
        ]);
    }
}
