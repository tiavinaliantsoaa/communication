<?php

namespace App\Http\Controllers;

use App\Models\Departement;
use App\Support\VueCompte;
use App\Services\ActivityLogger;
use App\Support\NavbarMenu;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartementController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100', 'unique:departements,nom'],
        ], [
            'nom.required' => 'Le nom du département est obligatoire.',
            'nom.unique' => 'Ce département existe déjà.',
        ]);

        $nom = trim($data['nom']);
        $departement = Departement::create([
            'nom' => $nom,
            'slug' => Departement::makeSlug($nom),
            'is_system' => false,
        ]);
        NavbarMenu::enableAll($departement);

        app(ActivityLogger::class)->log(
            'user',
            $request->user()->name.' a créé le département « '.$departement->nom.' »',
            $request->user(),
            'create',
            'Départements',
            route('users.index'),
            $departement
        );

        return redirect()->route('users.index')->with('success', 'Département créé.');
    }

    public function update(Request $request, Departement $departement)
    {
        $this->assertOwnDepartement($request, $departement);
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100', Rule::unique('departements', 'nom')->ignore($departement->id)],
        ], [
            'nom.required' => 'Le nom du département est obligatoire.',
            'nom.unique' => 'Ce département existe déjà.',
        ]);

        $departement->update(['nom' => trim($data['nom'])]);

        app(ActivityLogger::class)->log(
            'user',
            $request->user()->name.' a renommé un département en « '.$departement->nom.' »',
            $request->user(),
            'update',
            'Départements',
            route('users.index'),
            $departement
        );

        return redirect()->route('users.index')->with('success', 'Département mis à jour.');
    }

    public function destroy(Request $request, Departement $departement)
    {
        $this->assertOwnDepartement($request, $departement);
        if ($departement->is_system) {
            return back()->with('error', 'Les départements Communication, Commercial et Pédagogique ne peuvent pas être supprimés.');
        }

        if ($departement->isInUse()) {
            return back()->with('error', 'Ce département contient encore des utilisateurs ou des données.');
        }

        $nom = $departement->nom;
        $departement->delete();

        app(ActivityLogger::class)->log(
            'user',
            $request->user()->name.' a supprimé le département « '.$nom.' »',
            $request->user(),
            'delete',
            'Départements',
            route('users.index')
        );

        return redirect()->route('users.index')->with('success', 'Département supprimé.');
    }

    public function switch(Request $request)
    {
        $user = $request->user();
        abort_unless($user?->peutChoisirDepartement(), 403);

        if ($request->filled('vue')) {
            abort_unless($user->isSuperAdmin() || str_starts_with((string) $request->input('vue'), 'departement:'), 403);

            $data = $request->validate([
                'vue' => ['required', 'string', 'regex:/^(departement|enseignant|etudiant|parent):\d+$/'],
            ]);
            [$type, $id] = explode(':', $data['vue'], 2);
            if ($type === 'departement') {
                VueCompte::oublier();
                session(['departement_actif_id' => (int) $id]);

                return back();
            }

            VueCompte::definir($type, (int) $id);

            return redirect()->route('ecole.dashboard');
        }

        $data = $request->validate([
            'departement_id' => ['required', 'exists:departements,id'],
        ]);

        VueCompte::oublier();
        session(['departement_actif_id' => (int) $data['departement_id']]);

        return back();
    }

    private function assertOwnDepartement(Request $request, Departement $departement): void
    {
        $user = $request->user();
        if (! $user || $user->isSuperAdmin()) {
            return;
        }

        abort_unless((int) $departement->id === (int) $user->currentDepartementId(), 403);
    }
}
