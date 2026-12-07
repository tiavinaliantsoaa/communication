<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\BudgetAnnuel;
use App\Models\Departement;
use App\Models\Depense;
use App\Models\DepenseCategorie;
use App\Services\ActivityLogger;
use App\Support\ExerciceBudget;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BudgetAnnuelController extends Controller
{
    public function index()
    {
        $budgets = BudgetAnnuel::orderByDesc('annee')->paginate(12);

        $budgets->getCollection()->transform(function (BudgetAnnuel $budget) {
            $budget->alloue = $budget->montantAlloue();
            $budget->restant = $budget->montantRestant();
            $budget->pct = $budget->pourcentageAlloue();

            return $budget;
        });

        return view('budget-annuels.index', compact('budgets'));
    }

    public function show(BudgetAnnuel $budgetAnnuel)
    {
        $budgetsMensuels = $budgetAnnuel->mensuels()
            ->with(['lignes.categorie'])
            ->get()
            ->sortBy(fn (Budget $budget) => ExerciceBudget::ordre((int) $budget->annee, (int) $budget->mois))
            ->values();

        $categories = DepenseCategorie::query()
            ->orderBy('position')
            ->orderBy('nom')
            ->get();

        return view('budget-annuels.show', [
            'budgetAnnuel' => $budgetAnnuel,
            'budgetsMensuels' => $budgetsMensuels,
            'categories' => $categories,
            'alloue' => $budgetAnnuel->montantAlloue(),
            'restant' => $budgetAnnuel->montantRestant(),
            'pct' => $budgetAnnuel->pourcentageAlloue(),
        ]);
    }

    public function create()
    {
        return view('budget-annuels.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'montant' => ['required', 'numeric', 'min:0'],
            'annee' => ['required', 'integer', 'min:2020', 'max:2100', Departement::uniqueRule('budget_annuels', 'annee')],
        ], [
            'annee.unique' => 'Un budget annuel existe déjà pour cet exercice.',
        ]);

        $alloue = (float) (new BudgetAnnuel(['annee' => $validated['annee']]))->montantAlloue();
        if ($alloue > (float) $validated['montant']) {
            throw ValidationException::withMessages([
                'montant' => 'Le budget annuel ('.format_ar($validated['montant']).') est inférieur aux budgets mensuels déjà alloués ('.format_ar($alloue).').',
            ]);
        }

        $budget = BudgetAnnuel::create($validated);

        app(ActivityLogger::class)->log(
            'budget_annuel',
            auth()->user()->name.' a créé le budget annuel '.$budget->libelle().' ('.format_ar($budget->montant).')',
            auth()->user(),
            'create',
            'Budget annuel',
            route('budget-annuels.index'),
            $budget
        );

        return redirect()->route('budget-annuels.show', $budget)
            ->with('success', 'Budget annuel créé. Vous pouvez maintenant gérer les catégories.');
    }

    public function edit(BudgetAnnuel $budgetAnnuel)
    {
        return view('budget-annuels.edit', compact('budgetAnnuel'));
    }

    public function update(Request $request, BudgetAnnuel $budgetAnnuel)
    {
        $validated = $request->validate([
            'montant' => ['required', 'numeric', 'min:0'],
            'annee' => ['required', 'integer', 'min:2020', 'max:2100', Departement::uniqueRule('budget_annuels', 'annee', $budgetAnnuel->id)],
        ], [
            'annee.unique' => 'Un budget annuel existe déjà pour cet exercice.',
        ]);

        $alloue = (float) (new BudgetAnnuel(['annee' => $validated['annee']]))->montantAlloue();
        if ($alloue > (float) $validated['montant']) {
            throw ValidationException::withMessages([
                'montant' => 'Impossible : '.format_ar($alloue).' déjà alloués en budgets mensuels. Le budget annuel doit être au moins égal à ce montant.',
            ]);
        }

        $budgetAnnuel->update($validated);

        app(ActivityLogger::class)->log(
            'budget_annuel',
            auth()->user()->name.' a modifié le budget annuel '.$budgetAnnuel->libelle().' ('.format_ar($budgetAnnuel->montant).')',
            auth()->user(),
            'update',
            'Budget annuel',
            route('budget-annuels.index'),
            $budgetAnnuel
        );

        return redirect()->route('budget-annuels.show', $budgetAnnuel)->with('success', 'Budget annuel mis à jour avec succès.');
    }

    public function destroy(BudgetAnnuel $budgetAnnuel)
    {
        $annee = $budgetAnnuel->annee;
        $montant = $budgetAnnuel->montant;
        $budgetAnnuel->delete();

        app(ActivityLogger::class)->log(
            'budget_annuel',
            auth()->user()->name.' a supprimé le budget annuel '.ExerciceBudget::libelle((int) $annee).' ('.format_ar($montant).')',
            auth()->user(),
            'delete',
            'Budget annuel',
            route('budget-annuels.index')
        );

        return redirect()->route('budget-annuels.index')->with('success', 'Budget annuel supprimé avec succès.');
    }

    public function storeCategorie(Request $request)
    {
        $data = $request->validate([
            'categorie_nom' => ['required', 'string', 'max:100'],
            'budget_annuel_id' => ['nullable', 'integer', 'exists:budget_annuels,id'],
        ], [
            'categorie_nom.required' => 'Le nom de la catégorie est obligatoire.',
        ]);

        $nom = trim($data['categorie_nom']);
        if (DepenseCategorie::query()->whereRaw('LOWER(nom) = ?', [mb_strtolower($nom)])->exists()) {
            return back()->withErrors(['categorie_nom' => 'Cette catégorie existe déjà pour ce département.'])->withInput();
        }

        $categorie = DepenseCategorie::create([
            'nom' => $nom,
            'slug' => DepenseCategorie::makeSlug($nom),
            'position' => (int) DepenseCategorie::query()->max('position') + 1,
        ]);

        return back()
            ->with('success', 'Catégorie « '.$categorie->nom.' » créée.')
            ->with('categorie_creee', $categorie->slug);
    }

    public function destroyCategorie(DepenseCategorie $categorie)
    {
        $usedInDepenses = Depense::query()->where('categorie', $categorie->slug)->exists();
        $usedInBudgets = $categorie->budgetLignes()->exists();

        if ($usedInDepenses || $usedInBudgets) {
            return back()->with('error', 'Impossible de supprimer « '.$categorie->nom.' » : elle est utilisée dans des dépenses ou des budgets.');
        }

        $nom = $categorie->nom;
        $categorie->delete();

        return back()->with('success', 'Catégorie « '.$nom.' » supprimée.');
    }
}
