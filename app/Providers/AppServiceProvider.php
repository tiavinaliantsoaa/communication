<?php

namespace App\Providers;

use App\Models\Departement;
use App\Models\DepartementScope;
use App\Models\EcoleAssiduite;
use App\Models\EcoleEtudiant;
use App\Models\EcoleGroupe;
use App\Models\EcolePresence;
use App\Models\EcoleSeance;
use App\Models\ParentScope;
use App\Models\UserNotification;
use App\Services\AlerteService;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('fr');
        setlocale(LC_TIME, 'fr_FR.UTF-8', 'fr_FR', 'French');

        if ($root = config('app.url')) {
            URL::forceRootUrl(rtrim($root, '/'));
        }

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        foreach ([EcoleEtudiant::class, EcoleGroupe::class, EcoleAssiduite::class, EcoleSeance::class, EcolePresence::class] as $model) {
            $model::addGlobalScope('parent', new ParentScope);
        }

        foreach (DepartementScope::models() as $model) {
            $model::addGlobalScope('departement', new DepartementScope);
            $model::creating(function ($record) {
                if ($record instanceof \App\Models\EditorialEventVisuel && ! $record->departement_id && $record->editorial_event_id) {
                    $record->departement_id = \App\Models\EditorialEvent::withoutGlobalScope('departement')
                        ->whereKey($record->editorial_event_id)
                        ->value('departement_id');
                }

                if ($record->departement_id) {
                    return;
                }

                $departementId = auth()->user()?->currentDepartementId();
                if ($record instanceof \App\Models\EditorialEvent && $departementId) {
                    $slug = Departement::query()->whereKey($departementId)->value('slug');
                    if ($slug === 'direction') {
                        $communicationId = Departement::query()->where('slug', 'communication')->value('id');
                        if ($communicationId) {
                            $record->departement_id = (int) $communicationId;

                            return;
                        }
                    }
                }

                if ($departementId) {
                    $record->departement_id = $departementId;
                }
            });
        }

        View::composer('layouts.app', function () {
            $actif = null;
            $liste = collect();

            if ($user = auth()->user()) {
                if ($user->peutChoisirDepartement()) {
                    $liste = Departement::query()->orderBy('nom')->get();
                    $selected = session('departement_actif_id');
                    if ($selected && ! $liste->contains(fn ($departement) => (int) $departement->id === (int) $selected)) {
                        session()->forget('departement_actif_id');
                    }
                }

                $actifId = $user->currentDepartementId();
                $actif = $liste->firstWhere('id', $actifId);
                if (! $actif && $actifId) {
                    $actif = Departement::query()->find($actifId);
                }
            }

            View::share('departementActif', $actif);
            View::share('departementsListe', $liste);
        });

        View::composer('layouts.partials.header', function ($view) {
            if (! auth()->check()) {
                $view->with([
                    'nbAlertes' => 0,
                    'nbUnreadNotifications' => 0,
                    'latestNotificationId' => 0,
                ]);

                return;
            }

            [$annee, $mois] = \App\Support\Periode::current();

            $userId = auth()->id();
            $nbUnread = UserNotification::where('user_id', $userId)->unread()->count();
            $latestId = (int) (UserNotification::where('user_id', $userId)->max('id') ?? 0);

            $view->with([
                'nbAlertes' => app(AlerteService::class)->count($annee, $mois),
                'nbUnreadNotifications' => $nbUnread,
                'latestNotificationId' => $latestId,
                'annee' => $annee,
                'mois' => $mois,
                'moisLabel' => Carbon::create($annee, $mois, 1)->locale('fr')->isoFormat('MMMM YYYY'),
            ]);
        });
        View::composer('layouts.partials.sidebar', function () {
            if (! auth()->check()) {
                return;
            }

            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('permissions')) {
                    $user = auth()->user();
                    if (! $user->relationLoaded('permissions')) {
                        if (! $user->permissions()->exists()) {
                            \App\Services\AccessService::bootstrap();
                        }
                        $user->load('permissions');
                    }
                }

                $unread = 0;
                if (
                    \Illuminate\Support\Facades\Schema::hasTable('discussion_groups')
                    && \App\Support\NavbarMenu::visible('discussions')
                ) {
                    $unread = app(\App\Services\DiscussionService::class)->unreadTotal($user);
                }
                View::share('discussionUnread', $unread);
            } catch (\Throwable $e) {
                // ignore during early migrate
            }
        });
    }
}
