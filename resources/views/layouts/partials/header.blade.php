@php
    $pickerAnnee = (int) ($annee ?? \App\Support\Periode::current()[0]);
    $pickerMois = (int) ($mois ?? \App\Support\Periode::current()[1]);
    if ($pickerMois < 1 || $pickerMois > 12) {
        $pickerMois = (int) now()->month;
    }
    $pickerLabel = $moisLabel ?? \Carbon\Carbon::create($pickerAnnee, $pickerMois, 1)->locale('fr')->isoFormat('MMMM YYYY');
    $moisNoms = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
        5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
        9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
    ];
@endphp

<header class="sticky top-0 z-30 bg-slate-100/80 backdrop-blur-sm border-b border-slate-200">
    <div class="flex items-center justify-between px-4 sm:px-6 lg:px-8 py-4">
        <div class="flex items-center gap-4">
            <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-200">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">{{ $title ?? 'Dashboard' }}</h1>
                @isset($subtitle)
                    <p class="text-sm text-slate-500 mt-0.5">{{ $subtitle }}</p>
                @endisset
            </div>
        </div>

        <div class="flex items-center gap-3 sm:gap-5">
            @if(auth()->user()->isSuperAdmin() && ($departementsListe ?? collect())->isNotEmpty())
                @php
                    $vueCle = \App\Support\VueCompte::cle();
                    $vueSelection = $vueCle ?: ('departement:'.(int) optional($departementActif)->id);
                    $enseignantsVue = \App\Models\EcoleEnseignant::withoutGlobalScope('departement')->orderBy('nom')->orderBy('prenom')->get();
                    $etudiantsVue = \App\Models\EcoleEtudiant::withoutGlobalScopes(['departement', 'annee'])
                        ->whereHas('groupe', function ($query) {
                            $query->withoutGlobalScope('departement')
                                ->where('annee_universitaire', \App\Support\AnneeUniversitaire::selected());
                        })
                        ->orderBy('nom')
                        ->orderBy('prenom')
                        ->get();
                    $parentsVue = \App\Models\User::query()->where('role', 'parent')->orderBy('name')->get();
                @endphp
                <form method="POST" action="{{ route('departement.switch') }}">
                    @csrf
                    <label class="sr-only" for="departement-actif">Département ou compte affiché</label>
                    <select
                        id="departement-actif"
                        name="vue"
                        onchange="this.form.submit()"
                        class="bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-700 shadow-sm focus:border-escm-primary focus:ring-escm-primary max-w-[14rem]"
                        title="Département ou compte dont le tableau de bord est affiché"
                    >
                        <optgroup label="Départements">
                            @foreach($departementsListe as $departement)
                                <option value="departement:{{ $departement->id }}" @selected($vueSelection === 'departement:'.$departement->id)>{{ $departement->nom }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Enseignants">
                            @forelse($enseignantsVue as $enseignant)
                                <option value="enseignant:{{ $enseignant->id }}" @selected($vueSelection === 'enseignant:'.$enseignant->id)>{{ $enseignant->nom_complet }}</option>
                            @empty
                                <option value="" disabled>Aucun enseignant</option>
                            @endforelse
                        </optgroup>
                        <optgroup label="Étudiants">
                            @forelse($etudiantsVue as $etudiant)
                                <option value="etudiant:{{ $etudiant->id }}" @selected($vueSelection === 'etudiant:'.$etudiant->id)>{{ $etudiant->nom_complet }}</option>
                            @empty
                                <option value="" disabled>Aucun étudiant</option>
                            @endforelse
                        </optgroup>
                        <optgroup label="Parents">
                            @forelse($parentsVue as $parent)
                                <option value="parent:{{ $parent->id }}" @selected($vueSelection === 'parent:'.$parent->id)>{{ $parent->name }}</option>
                            @empty
                                <option value="" disabled>Aucun parent</option>
                            @endforelse
                        </optgroup>
                    </select>
                </form>
            @elseif(auth()->user()->estDepartementDirection() && ($departementsListe ?? collect())->isNotEmpty())
                <form method="POST" action="{{ route('departement.switch') }}">
                    @csrf
                    <label class="sr-only" for="departement-actif">Département affiché</label>
                    <select
                        id="departement-actif"
                        name="departement_id"
                        onchange="this.form.submit()"
                        class="bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-700 shadow-sm focus:border-escm-primary focus:ring-escm-primary max-w-[14rem]"
                        title="Département dont les données sont affichées"
                    >
                        @foreach($departementsListe as $departement)
                            <option value="{{ $departement->id }}" @selected((int) optional($departementActif)->id === (int) $departement->id)>{{ $departement->nom }}</option>
                        @endforeach
                    </select>
                </form>
            @elseif($departementActif)
                <span class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm font-medium text-slate-700 shadow-sm">
                    {{ $departementActif->nom }}
                </span>
            @endif

            {{-- Sélecteur mois / année --}}
            <div
                class="relative"
                x-data="{
                    open: false,
                    annee: {{ $pickerAnnee }},
                    go(m) {
                        const url = new URL(window.location.href);
                        url.searchParams.set('annee', this.annee);
                        url.searchParams.set('mois', m);
                        url.hash = '';
                        window.location.href = url.toString();
                    }
                }"
                @keydown.escape.window="open = false"
            >
                <button
                    type="button"
                    @click="open = !open"
                    class="flex items-center gap-2 bg-white border border-slate-200 rounded-lg px-2.5 sm:px-3 py-2 text-sm text-slate-700 shadow-sm hover:border-slate-300 hover:bg-slate-50 transition-colors"
                >
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span class="font-medium capitalize max-w-[7.5rem] sm:max-w-none truncate">{{ $pickerLabel }}</span>
                    <svg class="w-4 h-4 text-slate-400 transition-transform shrink-0" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <div
                    x-show="open"
                    x-cloak
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-75"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    @click.outside="open = false"
                    class="absolute right-0 mt-2 w-72 bg-white rounded-xl border border-slate-200 shadow-lg p-3 z-50 origin-top-right"
                >
                    <div class="flex items-center justify-between mb-3 px-1">
                        <button type="button" @click="annee--" class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100" title="Année précédente">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <span class="text-sm font-semibold text-slate-900" x-text="annee"></span>
                        <button type="button" @click="annee++" class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100" title="Année suivante">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5">
                        @foreach($moisNoms as $num => $nom)
                            <button
                                type="button"
                                @click="go({{ $num }})"
                                class="px-2 py-2 rounded-lg text-xs font-medium transition-colors"
                                :class="annee === {{ $pickerAnnee }} && {{ $num }} === {{ $pickerMois }}
                                    ? 'bg-escm-primary text-white'
                                    : 'text-slate-700 hover:bg-slate-100'"
                            >{{ $nom }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            @unless(auth()->user()->isCompteEcole())
            {{-- Notifications --}}
            <a
                href="{{ route('dashboard', ['annee' => $pickerAnnee, 'mois' => $pickerMois]) }}#alertes"
                id="notif-bell"
                class="relative p-2 rounded-lg text-slate-500 hover:bg-white hover:text-slate-700 transition-colors"
                title="Alertes"
                data-poll-url="{{ route('notifications.poll') }}"
                data-mark-read-url="{{ route('notifications.mark-read') }}"
                data-csrf="{{ csrf_token() }}"
                data-initial-unread="{{ (int) ($nbUnreadNotifications ?? 0) }}"
                data-initial-latest="{{ (int) ($latestNotificationId ?? 0) }}"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                <span
                    id="notif-badge"
                    class="absolute top-1 right-1 hidden h-4 min-w-[1rem] px-0.5 items-center justify-center rounded-full bg-red-500 text-[10px] font-bold text-white"
                ></span>
            </a>

            {{-- Pense-bête --}}
            @include('layouts.partials.sticky-note')
            @endunless

            {{-- User profile --}}
            @include('layouts.partials.header-user')
        </div>
    </div>
</header>
