<?php

namespace App\Http\Controllers;

use App\Models\Departement;
use App\Models\ProjetActivite;
use App\Models\ProjetCarte;
use App\Models\ProjetChecklist;
use App\Models\ProjetChecklistItem;
use App\Models\ProjetCommentaire;
use App\Models\ProjetCommentaireImage;
use App\Models\ProjetEtiquette;
use App\Models\ProjetListe;
use App\Models\ProjetPieceJointe;
use App\Models\ProjetTableau;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ProjetNotificationService;
use App\Support\PrivateFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjetController extends Controller
{
    public function __construct(
        private ProjetNotificationService $notifications,
        private ActivityLogger $activityLogger
    ) {}

    public function index()
    {
        ProjetEtiquette::ensureDefaults();

        $tableau = ProjetTableau::current();
        $tableau->load(['listes.cartes' => function ($q) {
            $q->with([
                'etiquettes',
                'membres',
                'checklists.items',
                'commentaires',
                'piecesJointes',
            ])->orderBy('position');
        }]);

        $listes = $tableau->listes;
        $departementId = auth()->user()?->currentDepartementId();
        if ($departementId) {
            ProjetCarte::mergeShared($listes, $departementId);
        }
        $etiquettes = ProjetEtiquette::orderBy('nom')->get();
        $users = User::query()->staff()->inCurrentDepartement()->orderBy('name')->get(['id', 'name', 'email', 'avatar_path']);
        $externalUsers = User::query()
            ->staff()
            ->whereNotNull('departement_id')
            ->when($departementId, fn ($query) => $query->where('departement_id', '!=', $departementId))
            ->with('departement:id,nom')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'avatar_path', 'departement_id']);
        $mentionUsers = $users->map->toMentionArray()->values();
        $cartes = $listes->flatMap(function (ProjetListe $liste) {
            return $liste->cartes->each(function (ProjetCarte $carte) use ($liste) {
                if (empty($carte->externe)) {
                    $carte->setRelation('liste', $liste);
                }
            });
        });
        $assignees = $users->map(function (User $user) use ($cartes) {
            $taches = $cartes
                ->filter(fn (ProjetCarte $carte) => $carte->membres->contains('id', $user->id) && ! $carte->isDone())
                ->map(fn (ProjetCarte $carte) => [
                    'id' => $carte->id,
                    'titre' => $carte->titre,
                ])
                ->values();

            return [
                'id' => $user->id,
                'name' => $user->name,
                'initials' => $user->initials(),
                'avatar_url' => $user->avatar_url,
                'taches' => $taches,
            ];
        })->sortByDesc(fn (array $person) => count($person['taches']))->values();

        return view('projets.index', [
            'title' => 'Gestion de projet',
            'subtitle' => 'Tableau Kanban — '.$tableau->nom,
            'tableau' => $tableau,
            'listes' => $listes,
            'etiquettes' => $etiquettes,
            'users' => $users,
            'externalUsers' => $externalUsers,
            'mentionUsers' => $mentionUsers,
            'assignees' => $assignees,
        ]);
    }

    public function storeListe(Request $request)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
        ]);

        $tableau = ProjetTableau::current();
        $liste = $tableau->listes()->create([
            'nom' => $data['nom'],
            'slug' => ProjetListe::makeSlug($data['nom']),
            'position' => (int) $tableau->listes()->max('position') + 1,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'id' => $liste->id, 'nom' => $liste->nom]);
        }

        return back()->with('success', 'Liste ajoutée.');
    }

    public function reorderListes(Request $request)
    {
        $data = $request->validate([
            'ordered_ids' => ['required', 'array'],
            'ordered_ids.*' => ['integer'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['ordered_ids'])));
        abort_unless(ProjetListe::query()->whereIn('id', $ids)->count() === count($ids), 404);

        foreach ($data['ordered_ids'] as $index => $id) {
            ProjetListe::query()->whereKey($id)->update(['position' => $index]);
        }

        return response()->json(['ok' => true]);
    }

    public function updateListe(Request $request, ProjetListe $liste)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
        ]);

        $liste->update(['nom' => $data['nom']]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Liste renommée.');
    }

    public function destroyListe(Request $request, ProjetListe $liste)
    {
        if ($liste->isTermine()) {
            $message = 'La liste Terminé ne peut pas être supprimée.';
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        if ($liste->cartes()->exists()) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => 'Déplacez ou supprimez les cartes avant de supprimer la liste.'], 422);
            }

            return back()->with('error', 'Déplacez ou supprimez les cartes avant de supprimer la liste.');
        }

        $liste->delete();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Liste supprimée.');
    }

    public function updateBackground(Request $request)
    {
        $data = $request->validate([
            'background' => ['nullable', 'image', 'max:5120'],
            'remove' => ['nullable', 'boolean'],
        ]);

        $tableau = ProjetTableau::current();

        if ($request->boolean('remove')) {
            if ($tableau->background_path) {
                Storage::disk('public')->delete($tableau->background_path);
            }
            $tableau->update(['background_path' => null]);

            return back()->with('success', 'Fond retiré.');
        }

        if (! $request->hasFile('background')) {
            return back()->with('error', 'Choisissez une image.');
        }

        if ($tableau->background_path) {
            Storage::disk('public')->delete($tableau->background_path);
        }

        $path = $request->file('background')->store('projets/backgrounds', 'public');
        $tableau->update(['background_path' => $path]);

        return back()->with('success', 'Fond d’écran mis à jour.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'titre' => ['required', 'string', 'max:255'],
            'projet_liste_id' => ['required', 'integer'],
        ]);

        $liste = ProjetListe::query()->findOrFail($data['projet_liste_id']);
        $position = (int) ProjetCarte::where('projet_liste_id', $liste->id)->max('position') + 1;

        $carte = ProjetCarte::create([
            'titre' => $data['titre'],
            'projet_liste_id' => $liste->id,
            'position' => $position,
            'created_by' => $request->user()->id,
        ]);

        $this->notifications->log(
            $carte,
            $request->user(),
            $request->user()->name.' a ajouté cette carte à '.$liste->nom,
            'Nouvelle carte'
        );

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'id' => $carte->id]);
        }

        return back()->with('success', 'Carte créée.');
    }

    public function show(ProjetCarte $projet)
    {
        $projet->load([
            'liste' => fn ($query) => $query->withoutGlobalScope('departement'),
            'etiquettes' => fn ($query) => $query->withoutGlobalScope('departement'),
            'membres',
            'checklists.items',
            'commentaires.user',
            'commentaires.images',
            'commentaires.reactions',
            'piecesJointes',
            'activites.user',
            'createur',
        ]);

        $listes = ProjetListe::withoutGlobalScope('departement')
            ->where('projet_tableau_id', $projet->liste?->projet_tableau_id)
            ->orderBy('position')
            ->get(['id', 'nom']);
        $departementId = auth()->user()?->currentDepartementId();

        return response()->json([
            'id' => $projet->id,
            'titre' => $projet->titre,
            'description' => $projet->description,
            'projet_liste_id' => $projet->projet_liste_id,
            'statut_label' => $projet->statut_label,
            'date_debut' => optional($projet->date_debut)->format('Y-m-d'),
            'date_fin' => optional($projet->date_fin)->format('Y-m-d\TH:i'),
            'date_badge' => $projet->dateBadgeLabel(),
            'is_overdue' => $projet->isOverdue(),
            'is_done' => $projet->isDone(),
            'externe' => $departementId && (int) $projet->departement_id !== (int) $departementId,
            'departement_source' => Departement::query()->whereKey($projet->departement_id)->value('nom'),
            'listes' => $listes,
            'etiquettes' => $projet->etiquettes->map(fn ($e) => [
                'id' => $e->id,
                'nom' => $e->nom,
                'couleur' => $e->couleur,
                'classes' => $e->classes,
            ]),
            'membres' => $projet->membres->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'initials' => $u->initials(),
                'avatar_url' => $u->avatar_url,
            ]),
            'checklists' => $projet->checklists->map(fn ($c) => [
                'id' => $c->id,
                'titre' => $c->titre,
                'items' => $c->items->map(fn ($i) => [
                    'id' => $i->id,
                    'titre' => $i->titre,
                    'fait' => $i->fait,
                ]),
            ]),
            'commentaires' => $projet->commentaires->map(fn ($c) => $this->serializeCommentaire($c)),
            'pieces_jointes' => $projet->piecesJointes->map->toBoardArray()->values(),
            'activites' => $projet->activites->map(fn ($a) => [
                'id' => $a->id,
                'message' => $a->message,
                'date' => $a->created_at->locale('fr')->isoFormat('D MMM YYYY'),
            ]),
            'checklist_progress' => $projet->checklistProgress(),
        ]);
    }

    public function update(Request $request, ProjetCarte $projet)
    {
        $data = $request->validate([
            'titre' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'projet_liste_id' => ['sometimes', 'integer'],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date'],
        ]);

        if (isset($data['projet_liste_id'])) {
            $liste = ProjetListe::withoutGlobalScope('departement')->findOrFail($data['projet_liste_id']);
            $origine = ProjetListe::withoutGlobalScope('departement')->find($projet->projet_liste_id);
            abort_unless($origine && (int) $liste->projet_tableau_id === (int) $origine->projet_tableau_id, 404);
        }

        $oldListeId = $projet->projet_liste_id;
        $projet->update($data);
        $projet->accueillir($request->user());

        if (isset($data['projet_liste_id']) && (int) $data['projet_liste_id'] !== (int) $oldListeId) {
            $projet->load('liste');
            $this->notifications->log(
                $projet,
                $request->user(),
                $request->user()->name.' a déplacé « '.$projet->titre.' » vers '.$projet->liste->nom,
                'Carte déplacée'
            );
        } elseif (! empty(array_diff_key($data, array_flip(['projet_liste_id'])))) {
            $this->notifications->log(
                $projet,
                $request->user(),
                $request->user()->name.' a mis à jour « '.$projet->titre.' »',
                'Carte mise à jour'
            );
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Carte mise à jour.');
    }

    public function destroy(Request $request, ProjetCarte $projet)
    {
        $projet->load('membres');
        $this->notifications->notifyMembres(
            $projet,
            $request->user()->id,
            'Carte supprimée',
            $request->user()->name.' a supprimé « '.$projet->titre.' »',
            'warning'
        );

        $projet->delete();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Carte supprimée.');
    }

    public function move(Request $request)
    {
        $data = $request->validate([
            'carte_id' => ['required', 'integer'],
            'projet_liste_id' => ['required', 'integer'],
            'ordered_ids' => ['required', 'array'],
            'ordered_ids.*' => ['integer'],
        ]);

        $carte = ProjetCarte::query()->findOrFail($data['carte_id']);
        $carte->accueillir($request->user());
        $oldListeId = $carte->projet_liste_id;
        $liste = ProjetListe::query()->findOrFail($data['projet_liste_id']);
        if ((int) $carte->departement_id !== (int) $liste->departement_id) {
            return response()->json(['message' => 'Ce projet appartient à un autre département.'], 422);
        }
        $ids = array_values(array_unique(array_map('intval', $data['ordered_ids'])));
        abort_unless(ProjetCarte::query()->whereIn('id', $ids)->count() === count($ids), 404);

        foreach ($data['ordered_ids'] as $index => $id) {
            $row = ProjetCarte::query()->find($id);
            if (! $row || (int) $row->departement_id !== (int) $liste->departement_id) {
                continue;
            }
            $row->update([
                'projet_liste_id' => $liste->id,
                'position' => $index,
            ]);
        }

        if ((int) $oldListeId !== (int) $liste->id) {
            $this->notifications->log(
                $carte,
                $request->user(),
                $request->user()->name.' a déplacé « '.$carte->titre.' » vers '.$liste->nom,
                'Carte déplacée'
            );
        }

        return response()->json(['ok' => true]);
    }

    public function syncMembres(Request $request, ProjetCarte $projet)
    {
        $data = $request->validate([
            'user_ids' => ['array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $before = $projet->membres()->allRelatedIds()->map(fn ($id) => (int) $id);
        $after = collect($data['user_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        $staffIds = User::query()->staff()->whereIn('id', $after)->pluck('id')->map(fn ($id) => (int) $id);
        $blocked = $after->diff($staffIds->merge($before)->unique());
        if ($blocked->isNotEmpty()) {
            throw ValidationException::withMessages([
                'user_ids' => 'Seuls les comptes staff peuvent être assignés à une tâche.',
            ]);
        }

        $projet->membres()->sync($after->all());
        $projet->load('membres');

        $added = $after->diff($before)->values();
        $removed = $before->diff($after)->values();
        $actor = $request->user();

        if ($added->isNotEmpty()) {
            $this->notifications->notifyUsers(
                $added,
                $actor->id,
                $projet->id,
                'Assigné à une carte',
                $actor->name.' vous a ajouté sur « '.$projet->titre.' ».',
                'info'
            );
            $this->notifications->notifyMembres(
                $projet,
                $actor->id,
                'Membres mis à jour',
                $actor->name.' a ajouté des membres sur « '.$projet->titre.' ».',
                'info',
                $after->diff($added)->all()
            );
        }

        if ($removed->isNotEmpty()) {
            $this->notifications->notifyUsers(
                $removed,
                $actor->id,
                $projet->id,
                'Retiré d\'une carte',
                $actor->name.' vous a retiré de « '.$projet->titre.' ».',
                'warning'
            );
        }

        return response()->json(['ok' => true]);
    }

    public function syncEtiquettes(Request $request, ProjetCarte $projet)
    {
        $data = $request->validate([
            'etiquette_ids' => ['array'],
            'etiquette_ids.*' => ['integer', 'exists:projet_etiquettes,id'],
        ]);

        $projet->etiquettes()->sync($data['etiquette_ids'] ?? []);

        $this->notifications->log(
            $projet,
            $request->user(),
            $request->user()->name.' a modifié les étiquettes de « '.$projet->titre.' »',
            'Étiquettes mises à jour'
        );

        return response()->json(['ok' => true]);
    }

    public function storeEtiquette(Request $request)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100'],
            'couleur' => ['required', 'string', Rule::in(array_keys(ProjetEtiquette::COULEURS))],
        ]);

        $etiquette = ProjetEtiquette::create($data);

        return response()->json([
            'ok' => true,
            'etiquette' => $etiquette->toBoardArray(),
        ], 201);
    }

    public function storeChecklist(Request $request, ProjetCarte $projet)
    {
        $data = $request->validate([
            'titre' => ['nullable', 'string', 'max:255'],
        ]);

        $checklist = $projet->checklists()->create([
            'titre' => $data['titre'] ?? 'Checklist',
            'position' => (int) $projet->checklists()->max('position') + 1,
        ]);

        $this->notifications->log(
            $projet,
            $request->user(),
            $request->user()->name.' a ajouté une checklist sur « '.$projet->titre.' »',
            'Checklist ajoutée'
        );

        return response()->json(['ok' => true, 'id' => $checklist->id, 'titre' => $checklist->titre]);
    }

    public function destroyChecklist(Request $request, ProjetChecklist $checklist)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $carte = $checklist->carte;
        $titre = $checklist->titre;
        $checklist->delete();

        if ($carte) {
            $this->notifications->log(
                $carte,
                $request->user(),
                $request->user()->name.' a supprimé la checklist « '.$titre.' » de « '.$carte->titre.' »',
                'Checklist supprimée'
            );
            $carte->load('checklists.items');
        }

        return response()->json([
            'ok' => true,
            'checklist_progress' => $carte?->checklistProgress() ?? ['done' => 0, 'total' => 0, 'percent' => 0],
        ]);
    }

    public function storeChecklistItem(Request $request, ProjetChecklist $checklist)
    {
        $data = $request->validate([
            'titre' => ['required', 'string', 'max:255'],
        ]);

        $item = $checklist->items()->create([
            'titre' => $data['titre'],
            'position' => (int) $checklist->items()->max('position') + 1,
        ]);
        $checklist->carte?->accueillir($request->user());

        return response()->json(['ok' => true, 'id' => $item->id]);
    }

    public function toggleChecklistItem(Request $request, ProjetChecklistItem $item)
    {
        $item->update(['fait' => ! $item->fait]);

        $item->load('checklist.carte.liste');
        $carte = $item->checklist?->carte;
        $moved = false;
        $progress = ['done' => 0, 'total' => 0, 'percent' => 0];

        if ($carte) {
            $carte->accueillir($request->user());
            $moved = $carte->moveToTermineIfComplete();
            $carte->load('checklists.items');
            $progress = $carte->checklistProgress();

            if ($moved) {
                $this->notifications->log(
                    $carte,
                    $request->user(),
                    $request->user()->name.' a terminé toutes les tâches de « '.$carte->titre.' » — déplacé vers Terminé',
                    'Carte terminée'
                );
            }
        }

        return response()->json([
            'ok' => true,
            'fait' => $item->fait,
            'checklist_progress' => $progress,
            'moved_to_termine' => $moved,
            'projet_liste_id' => $carte?->projet_liste_id,
            'liste_nom' => $carte?->liste?->nom,
        ]);
    }

    public function destroyChecklistItem(ProjetChecklistItem $item)
    {
        $item->load('checklist.carte');
        $carte = $item->checklist?->carte;
        $item->delete();

        $moved = false;
        $progress = ['done' => 0, 'total' => 0, 'percent' => 0];

        if ($carte) {
            $moved = $carte->moveToTermineIfComplete();
            $carte->load('checklists.items');
            $progress = $carte->checklistProgress();
        }

        return response()->json([
            'ok' => true,
            'checklist_progress' => $progress,
            'moved_to_termine' => $moved,
        ]);
    }

    public function storeCommentaire(Request $request, ProjetCarte $projet)
    {
        $data = $request->validate([
            'contenu' => ['nullable', 'string'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $contenu = trim((string) ($data['contenu'] ?? ''));
        $files = $request->file('images', []);
        if (! is_array($files)) {
            $files = array_filter([$files]);
        }

        if ($contenu === '' && count($files) === 0) {
            return response()->json(['ok' => false, 'message' => 'Ajoutez un texte ou une image.'], 422);
        }

        $actor = $request->user();
        $projet->accueillir($actor);

        $commentaire = $projet->commentaires()->create([
            'user_id' => $actor->id,
            'contenu' => $contenu,
        ]);

        foreach (array_values($files) as $index => $file) {
            if (! $file) {
                continue;
            }
            $path = $file->store('projets/'.$projet->id.'/commentaires', 'public');
            $commentaire->images()->create([
                'path' => $path,
                'nom' => $file->getClientOriginalName(),
                'ordre' => $index,
            ]);
        }

        $commentaire->load(['user', 'images', 'reactions']);

        $extrait = $contenu !== ''
            ? (mb_strlen($contenu) > 80 ? mb_substr($contenu, 0, 80).'…' : $contenu)
            : 'image(s)';

        $message = $actor->name.' a commenté sur « '.$projet->titre.' » : '.$extrait;

        ProjetActivite::create([
            'projet_carte_id' => $projet->id,
            'user_id' => $actor->id,
            'message' => $message,
        ]);

        $this->activityLogger->log(
            'projet',
            $message,
            $actor,
            'comment',
            'Gestion de projet',
            route('gestion-projet.index'),
            $projet
        );

        preg_match_all('/@([a-zA-Z0-9._-]+)/u', $contenu, $matches);
        $mentioned = User::findByMentionHandles($matches[1] ?? []);
        $mentionedIds = $mentioned->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($mentionedIds) {
            $this->notifications->notifyUsers(
                $mentionedIds,
                $actor->id,
                $projet->id,
                'Vous avez été mentionné',
                $actor->name.' vous a mentionné sur « '.$projet->titre.' » : '.$extrait,
                'info'
            );
        }

        $projet->loadMissing('membres');
        $otherMemberIds = $projet->membres
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => $id === (int) $actor->id || in_array($id, $mentionedIds, true))
            ->values()
            ->all();

        if ($otherMemberIds) {
            $this->notifications->notifyUsers(
                $otherMemberIds,
                $actor->id,
                $projet->id,
                'Nouveau commentaire',
                $message,
                'info'
            );
        }

        return response()->json([
            'ok' => true,
            'commentaire' => $this->serializeCommentaire($commentaire),
        ]);
    }

    public function updateCommentaire(Request $request, ProjetCommentaire $commentaire)
    {
        if ((int) $commentaire->user_id !== (int) $request->user()->id) {
            return response()->json(['ok' => false, 'message' => 'Vous ne pouvez modifier que vos propres commentaires.'], 403);
        }

        $data = $request->validate([
            'contenu' => ['nullable', 'string'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
        ]);

        $contenu = trim((string) ($data['contenu'] ?? ''));
        $removeIds = array_values(array_unique(array_map('intval', $data['remove_image_ids'] ?? [])));
        $files = $request->file('images', []);
        if (! is_array($files)) {
            $files = $files ? [$files] : [];
        }
        $files = array_values(array_filter($files));

        $commentaire->loadMissing('images');

        $keptCount = $commentaire->images->whereNotIn('id', $removeIds)->count();
        if ($keptCount + count($files) > 5) {
            return response()->json(['ok' => false, 'message' => 'Maximum 5 images par commentaire.'], 422);
        }

        if ($contenu === '' && $keptCount + count($files) === 0) {
            return response()->json(['ok' => false, 'message' => 'Le commentaire ne peut pas être vide.'], 422);
        }

        if ($removeIds) {
            $commentaire->images()
                ->whereIn('id', $removeIds)
                ->get()
                ->each(function (ProjetCommentaireImage $image) {
                    if ($image->path) {
                        Storage::disk('public')->delete($image->path);
                    }
                    $image->delete();
                });
        }

        $commentaire->update([
            'contenu' => $contenu,
        ]);

        $ordre = (int) $commentaire->images()->max('ordre');
        $carteId = $commentaire->projet_carte_id;
        foreach ($files as $file) {
            $ordre++;
            $commentaire->images()->create([
                'path' => $file->store('projets/'.$carteId.'/commentaires', 'public'),
                'nom' => $file->getClientOriginalName(),
                'ordre' => $ordre,
            ]);
        }

        $commentaire->load(['user', 'images', 'reactions']);

        return response()->json([
            'ok' => true,
            'commentaire' => $this->serializeCommentaire($commentaire),
        ]);
    }

    public function toggleCommentaireReaction(Request $request, ProjetCommentaire $commentaire)
    {
        $data = $request->validate([
            'emoji' => ['required', 'string', Rule::in(\App\Models\ProjetCommentaireReaction::EMOJIS)],
        ]);

        $existing = $commentaire->reactions()
            ->where('user_id', $request->user()->id)
            ->where('emoji', $data['emoji'])
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            $commentaire->reactions()->create([
                'user_id' => $request->user()->id,
                'emoji' => $data['emoji'],
            ]);
        }

        $commentaire->load(['user', 'images', 'reactions']);

        return response()->json([
            'ok' => true,
            'commentaire' => $this->serializeCommentaire($commentaire),
        ]);
    }

    public function destroyCommentaireImage(Request $request, ProjetCommentaireImage $image)
    {
        $commentaire = $image->commentaire;
        if (! $commentaire || (int) $commentaire->user_id !== (int) $request->user()->id) {
            return response()->json(['ok' => false, 'message' => 'Action non autorisée.'], 403);
        }

        Storage::disk('public')->delete($image->path);
        $image->delete();

        $commentaire->load(['user', 'images', 'reactions']);

        return response()->json([
            'ok' => true,
            'commentaire' => $this->serializeCommentaire($commentaire),
        ]);
    }

    private function serializeCommentaire(ProjetCommentaire $commentaire): array
    {
        $commentaire->loadMissing(['user', 'images', 'reactions']);
        $authId = (int) auth()->id();

        $reactions = $commentaire->reactions
            ->groupBy('emoji')
            ->map(function ($group, $emoji) use ($authId) {
                return [
                    'emoji' => $emoji,
                    'count' => $group->count(),
                    'reacted' => $group->contains(fn ($r) => (int) $r->user_id === $authId),
                ];
            })
            ->values()
            ->all();

        return [
            'id' => $commentaire->id,
            'contenu' => $commentaire->contenu,
            'user_id' => $commentaire->user_id,
            'user' => $commentaire->user?->name,
            'initials' => $commentaire->user?->initials(),
            'avatar_url' => $commentaire->user?->avatar_url,
            'date' => $commentaire->created_at?->locale('fr')->isoFormat('D MMM YYYY, HH:mm'),
            'can_edit' => (int) $commentaire->user_id === $authId,
            'images' => $commentaire->images->map->toArrayPayload()->values()->all(),
            'reactions' => $reactions,
        ];
    }

    public function storePieceJointe(Request $request, ProjetCarte $projet)
    {
        $data = $request->validate([
            'fichier' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp,gif,doc,docx,xls,xlsx,ppt,pptx,txt,csv'],
            'url' => ['nullable', 'url', 'max:500'],
            'nom' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $request->hasFile('fichier') && empty($data['url'])) {
            return response()->json(['ok' => false, 'message' => 'Fichier ou URL requis.'], 422);
        }

        $path = null;
        $nom = $data['nom'] ?? null;

        if ($request->hasFile('fichier')) {
            $file = $request->file('fichier');
            $path = $file->store('projets/'.$projet->id, 'local');
            $nom = $nom ?: $file->getClientOriginalName();
        }

        if (! $nom && ! empty($data['url'])) {
            $nom = parse_url($data['url'], PHP_URL_HOST) ?: 'Lien';
        }

        $piece = $projet->piecesJointes()->create([
            'nom' => $nom,
            'path' => $path,
            'url' => $data['url'] ?? null,
            'uploaded_by' => $request->user()->id,
        ]);

        $this->notifications->log(
            $projet,
            $request->user(),
            $request->user()->name.' a ajouté une pièce jointe sur « '.$projet->titre.' »',
            'Pièce jointe ajoutée'
        );

        return response()->json([
            'ok' => true,
            'piece' => $piece->toBoardArray(),
        ]);
    }

    public function previewPieceJointe(ProjetPieceJointe $piece)
    {
        abort_unless(filled($piece->path), 404);

        return PrivateFile::inline($piece->path, $piece->nom ?: 'piece-jointe');
    }

    public function downloadPieceJointe(ProjetPieceJointe $piece)
    {
        abort_unless(filled($piece->path), 404);

        return PrivateFile::download($piece->path, $piece->nom ?: 'piece-jointe');
    }

    public function destroyPieceJointe(ProjetPieceJointe $piece)
    {
        PrivateFile::delete($piece->path);
        $piece->delete();

        return response()->json(['ok' => true]);
    }
}
