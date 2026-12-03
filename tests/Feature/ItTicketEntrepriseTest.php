<?php

namespace Tests\Feature;

use App\Models\Departement;
use App\Models\ItTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ItTicketEntrepriseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        config(['app.url' => 'http://localhost']);
    }

    public function test_the_ticket_form_requires_a_company(): void
    {
        $pedagogique = Departement::query()->where('slug', 'pedagogique')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'departement_id' => $pedagogique->id,
            'password' => 'password',
        ]);
        $this->actingAs($admin);

        $this->get(route('it-tickets.create'))
            ->assertOk()
            ->assertSee('Entreprise')
            ->assertSee('ESCM Business School')
            ->assertSee('SAAN Education')
            ->assertSee('BSM Services')
            ->assertSee('Deploy IT');

        $this->post(route('it-tickets.store'), [
            'titre' => 'Écran noir',
            'description' => 'L’écran reste noir au démarrage.',
            'resultat_attendu' => 'L’ordinateur démarre normalement.',
            'impact' => 'haut',
        ])->assertSessionHasErrors('entreprise');

        $this->post(route('it-tickets.store'), [
            'titre' => 'Écran noir',
            'entreprise' => 'saan',
            'description' => 'L’écran reste noir au démarrage.',
            'resultat_attendu' => 'L’ordinateur démarre normalement.',
            'impact' => 'haut',
        ])->assertRedirect();

        $ticket = ItTicket::query()->firstOrFail();
        $this->assertSame('saan', $ticket->entreprise);

        $this->get(route('it-tickets.show', $ticket))
            ->assertOk()
            ->assertSee('SAAN Education');
    }
}
