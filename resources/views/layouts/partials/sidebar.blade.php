<aside
    class="fixed inset-y-0 left-0 z-50 w-64 bg-escm-sidebar flex flex-col transform transition-transform duration-200 lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
>
    {{-- Logo --}}
    <div class="flex items-center gap-3 px-5 py-5 border-b border-white/15">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white p-1.5">
            <img src="{{ asset('images/escm-logo.png') }}" alt="" class="h-full w-full object-contain">
        </div>
        <div class="text-white font-bold text-lg leading-tight tracking-wide">ESCM plateforme</div>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
        @php
            $isActive = fn($patterns) => collect((array)$patterns)->contains(fn($p) => request()->routeIs($p));
            $can = fn(string $perm) => auth()->user()?->canAccess($perm);
            $show = fn(string $key) => \App\Support\NavbarMenu::visible($key);
        @endphp

        @unless(auth()->user()?->isCompteEcole())
        <div class="space-y-0.5">
            @if($show('dashboard'))
            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ $isActive('dashboard') ? 'bg-white text-[#bf282b]' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                Dashboard
            </a>
            @endif
            @if($show('discussions'))
            <a href="{{ route('discussions.index') }}"
               id="discussion-nav"
               data-poll-url="{{ route('discussions.poll') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ $isActive('discussions.*') ? 'bg-white text-[#bf282b]' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                Discussion
                <span id="discussion-unread" class="ml-auto inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-emerald-500 px-1 text-[10px] font-bold text-white" @if(($discussionUnread ?? 0) < 1) hidden @endif>{{ ($discussionUnread ?? 0) > 9 ? '9+' : ($discussionUnread ?? 0) }}</span>
            </a>
            <style>#discussion-unread[hidden]{display:none !important}</style>
            @endif
            @if($show('activite'))
            <a href="{{ route('activite.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ $isActive('activite.*') ? 'bg-white text-[#bf282b]' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Activité
            </a>
            @endif
        </div>
        @endunless

        @php
            $budgetItems = array_filter([
                $show('budget_annuel') ? ['route' => 'budget-annuels.index', 'label' => 'Budget annuel', 'icon' => 'M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z'] : null,
                $show('budget_mensuel') ? ['route' => 'budgets.index', 'label' => 'Budget mensuel', 'icon' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'] : null,
                $show('depenses') ? ['route' => 'depenses.index', 'label' => 'Dépenses', 'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'] : null,
                $show('fournisseurs') ? ['route' => 'fournisseurs.index', 'label' => 'Fournisseurs', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'] : null,
            ]);
            $campagneItems = array_filter([
                $show('gestion_projet') ? ['route' => 'gestion-projet.index', 'label' => 'Gestion de projet', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'active' => 'gestion-projet.*'] : null,
                $show('campagnes') ? ['route' => 'campagnes.index', 'label' => 'Campagnes (Boost FB)', 'icon' => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z'] : null,
                $show('calendrier_editorial') ? ['route' => ['calendrier-editorial', 'calendrier-editorial.*'], 'href' => 'calendrier-editorial', 'label' => 'Calendrier ESCM', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'] : null,
                $show('calendrier_saan') ? ['route' => ['calendrier-saan', 'calendrier-saan.*'], 'href' => 'calendrier-saan', 'label' => 'Calendrier SAAN', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'] : null,
                $show('calendrier_krismasy') ? ['route' => ['calendrier-krismasy', 'calendrier-krismasy.*'], 'href' => 'calendrier-krismasy', 'label' => 'Calendrier Krismasy', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'] : null,
                $show('evenements') ? ['route' => 'evenements.index', 'label' => 'Événements', 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'] : null,
            ]);
            $suiviItems = array_filter([
                $show('suivi_liens') ? ['route' => 'suivi-liens.index', 'label' => 'Suivi de lien', 'icon' => 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1', 'active' => 'suivi-liens.*'] : null,
            ]);
            $onAbandonedCandidate = isset($candidate) && $candidate instanceof \App\Models\CrmCandidate && $candidate->abandon;
            $crmItems = array_filter([
                $show('crm') ? ['route' => 'crm.dashboard', 'label' => 'Tableau de bord', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'active' => 'crm.dashboard'] : null,
                $show('crm') ? ['route' => 'crm.candidats.index', 'label' => 'Candidats', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z', 'is_active' => ! $onAbandonedCandidate && $isActive('crm.candidats.*')] : null,
                $show('crm') ? ['route' => 'crm.abandons', 'label' => 'Abandon', 'icon' => 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636', 'is_active' => $onAbandonedCandidate || $isActive('crm.abandons')] : null,
                $show('crm') ? ['route' => 'crm.pipeline', 'label' => 'Pipeline', 'icon' => 'M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2', 'active' => 'crm.pipeline'] : null,
                $show('crm') ? ['route' => 'crm.export', 'label' => 'Export', 'icon' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4', 'active' => ['crm.export', 'crm.export.download']] : null,
            ]);
            $testItems = array_filter([
                $show('online_tests') ? ['route' => 'crm.online-tests.links.index', 'label' => 'Liens candidats', 'icon' => 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1', 'active' => ['crm.online-tests.links.*']] : null,
                $show('online_tests') ? ['route' => 'crm.online-tests.results.index', 'label' => 'Résultats', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'active' => ['crm.online-tests.results.*']] : null,
                $show('online_tests') ? ['route' => 'crm.online-tests.index', 'label' => 'Création des tests', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'active' => ['crm.online-tests.index', 'crm.online-tests.create', 'crm.online-tests.store', 'crm.online-tests.show', 'crm.online-tests.edit', 'crm.online-tests.update', 'crm.online-tests.questions.*']] : null,
            ]);
            $stockItems = array_filter([
                $show('stocks') ? ['route' => 'stocks.index', 'label' => 'Stocks', 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'active' => ['stocks.index', 'stocks.create', 'stocks.store', 'stocks.show', 'stocks.edit', 'stocks.update', 'stocks.destroy']] : null,
                $show('stocks_mouvements') ? ['route' => 'stocks.mouvements.index', 'label' => 'Entrées / Sorties', 'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4', 'active' => 'stocks.mouvements.*'] : null,
            ]);
            $itItems = array_filter([
                $show('it_ticketing') ? ['route' => 'it-tickets.index', 'label' => 'IT Ticketing', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'active' => 'it-tickets.*'] : null,
            ]);
            $enseignantItems = array_filter([
                $show('enseignants') ? ['route' => 'enseignants.index', 'label' => 'Enseignants', 'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z', 'active' => 'enseignants.*'] : null,
            ]);
            $ecoleItems = array_filter([
                $show('ecole_dashboard') ? ['route' => 'ecole.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'active' => 'ecole.dashboard'] : null,
                $show('ecole_etudiants') ? ['route' => 'ecole.etudiants.index', 'label' => 'Gestion Etudiants', 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', 'active' => 'ecole.etudiants.*'] : null,
                $show('ecole_classes') ? ['route' => 'ecole.classes.index', 'label' => 'Gestion Classe', 'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z', 'active' => 'ecole.classes.*'] : null,
                $show('ecole_groupes') ? ['route' => 'ecole.groupes.index', 'label' => 'Gestion Groupe', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z', 'active' => 'ecole.groupes.*'] : null,
                $show('ecole_matieres') ? ['route' => 'ecole.matieres.index', 'label' => 'Matière', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', 'active' => 'ecole.matieres.*'] : null,
                $show('ecole_enseignants') ? ['route' => 'ecole.enseignants.index', 'label' => 'Enseignant', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'active' => 'ecole.enseignants.*'] : null,
                $show('ecole_compte_enseignant') ? ['route' => 'ecole.compte-enseignant', 'label' => 'Compte enseignant', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'active' => 'ecole.compte-enseignant'] : null,
                $show('ecole_compte_parents') ? ['route' => 'ecole.compte-parents', 'label' => 'Compte parents', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z', 'active' => 'ecole.compte-parents*'] : null,
                $show('ecole_emplois') ? ['route' => 'ecole.emplois.index', 'label' => 'Emplois du temps', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'active' => 'ecole.emplois.*'] : null,
                $show('ecole_absences') ? ['route' => 'ecole.absences.index', 'label' => 'Retard et Absence', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'active' => 'ecole.absences.*'] : null,
                $show('ecole_bulletins') ? ['route' => 'ecole.bulletins.index', 'label' => 'Bulletin de note', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'active' => 'ecole.bulletins.*'] : null,
                $show('ecole_parametres') ? ['route' => 'ecole.parametres.index', 'label' => 'Paramètre école', 'icon' => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4', 'active' => ['ecole.parametres.*', 'ecole.annee']] : null,
            ]);
            $vueCompte = \App\Support\VueCompte::current();
            if ($vueCompte && $vueCompte['type'] === 'enseignant') {
                $ecoleItems = [
                    ['route' => 'ecole.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'active' => 'ecole.dashboard'],
                    ['route' => 'ecole.emplois.index', 'label' => 'Emplois du temps', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'active' => 'ecole.emplois.*'],
                    ['route' => 'ecole.presence.index', 'label' => 'Présence', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'active' => 'ecole.presence.*'],
                ];
            } elseif ($vueCompte && $vueCompte['type'] === 'etudiant') {
                $ecoleItems = [
                    ['route' => 'ecole.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'active' => 'ecole.dashboard'],
                    ['route' => 'ecole.emplois.index', 'label' => 'Emplois du temps', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'active' => 'ecole.emplois.*'],
                    ['route' => 'ecole.absences.index', 'label' => 'Retard et Absence', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'active' => 'ecole.absences.*'],
                ];
            } elseif ($vueCompte && $vueCompte['type'] === 'parent') {
                $enfants = \App\Support\VueCompte::etudiants();
                $iconeEnfant = 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z';
                $parentItems = [[
                    'route' => 'ecole.dashboard',
                    'label' => 'Dashboard',
                    'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                    'active' => 'ecole.dashboard',
                ]];
                foreach ($enfants as $enfant) {
                    $parentItems[] = [
                        'route' => 'ecole.etudiants.show',
                        'params' => $enfant,
                        'label' => $enfants->count() === 1 ? 'Mon enfant' : $enfant->nom_complet,
                        'icon' => $iconeEnfant,
                        'is_active' => request()->routeIs('ecole.etudiants.show') && (int) optional(request()->route('etudiant'))->id === (int) $enfant->id,
                    ];
                }
                $parentItems[] = ['route' => 'ecole.emplois.index', 'label' => 'Emplois du temps', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'active' => 'ecole.emplois.*'];
                $parentItems[] = ['route' => 'ecole.absences.index', 'label' => 'Retard et Absence', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'active' => 'ecole.absences.*'];
                $ecoleItems = $parentItems;
            } elseif (auth()->user()?->isEnseignant()) {
                $ecoleItems = [
                    ['route' => 'ecole.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'active' => 'ecole.dashboard'],
                    ['route' => 'ecole.emplois.index', 'label' => 'Emplois du temps', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'active' => 'ecole.emplois.*'],
                    ['route' => 'ecole.presence.index', 'label' => 'Présence', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'active' => 'ecole.presence.*'],
                ];
            } elseif (auth()->user()?->isEtudiant()) {
                $ficheEtudiant = auth()->user()->ficheEtudiant;
                $ecoleItems = [
                    ['route' => 'ecole.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'active' => 'ecole.dashboard'],
                ];
                if ($ficheEtudiant) {
                    $ecoleItems[] = [
                        'route' => 'ecole.etudiants.show',
                        'params' => $ficheEtudiant,
                        'label' => 'Ma fiche',
                        'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                        'is_active' => request()->routeIs('ecole.etudiants.show'),
                    ];
                }
                $ecoleItems[] = ['route' => 'ecole.emplois.index', 'label' => 'Emplois du temps', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'active' => 'ecole.emplois.*'];
                $ecoleItems[] = ['route' => 'ecole.absences.index', 'label' => 'Retard et Absence', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'active' => 'ecole.absences.*'];
            } elseif (auth()->user()?->isParent()) {
                $enfants = auth()->user()->enfants()->with('groupe')->orderBy('nom')->orderBy('prenom')->get();
                $iconeEnfant = 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z';
                $parentItems = [[
                    'route' => 'ecole.dashboard',
                    'label' => 'Dashboard',
                    'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                    'active' => 'ecole.dashboard',
                ]];
                foreach ($enfants as $enfant) {
                    $parentItems[] = [
                        'route' => 'ecole.etudiants.show',
                        'params' => $enfant,
                        'label' => $enfants->count() === 1 ? 'Mon enfant' : $enfant->nom_complet,
                        'icon' => $iconeEnfant,
                        'is_active' => request()->routeIs('ecole.etudiants.show') && (int) optional(request()->route('etudiant'))->id === (int) $enfant->id,
                    ];
                }
                $parentItems[] = [
                    'route' => 'ecole.emplois.index',
                    'label' => 'Emplois du temps',
                    'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                    'active' => 'ecole.emplois.*',
                ];
                $parentItems[] = [
                    'route' => 'ecole.absences.index',
                    'label' => 'Retard et Absence',
                    'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                    'active' => 'ecole.absences.*',
                ];
                $ecoleItems = $parentItems;
            }
            $anneeChoisie = count($ecoleItems) ? \App\Support\AnneeUniversitaire::selected() : null;
            $anneeActuelle = count($ecoleItems) ? \App\Support\AnneeUniversitaire::current() : null;
            $navSections = auth()->user()?->isCompteEcole()
                ? [['title' => 'Gestion École', 'items' => $ecoleItems]]
                : [
                    ['title' => 'Gestion École', 'items' => $ecoleItems],
                    ['title' => 'Budget & Dépenses', 'items' => $budgetItems],
                    ['title' => 'Campagnes', 'items' => $campagneItems],
                    ['title' => 'Suivi de lien', 'items' => $suiviItems],
                    ['title' => 'CRM', 'items' => $crmItems],
                    ['title' => 'Test en ligne', 'items' => $testItems],
                    ['title' => 'Stock Marketing', 'items' => $stockItems],
                    ['title' => 'IT Ticketing', 'items' => $itItems],
                    ['title' => 'CV enseignant', 'items' => $enseignantItems],
                ];
        @endphp

        @foreach($navSections as $section)
            @if(count($section['items']))
                @php
                    $sectionOpen = collect($section['items'])->contains(function ($item) use ($isActive) {
                        return (bool) ($item['is_active'] ?? $isActive($item['active'] ?? $item['route']));
                    });
                @endphp
                <div x-data="{ open: {{ $sectionOpen ? 'true' : 'false' }} }">
                    <button type="button" @click="open = !open" :aria-expanded="open ? 'true' : 'false'" class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-1.5 text-left text-[10px] font-semibold uppercase tracking-wider text-white/70 transition-colors hover:bg-white/10 hover:text-white">
                        <span>{{ $section['title'] }}</span>
                        <svg class="h-3.5 w-3.5 shrink-0 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="open" x-cloak class="mt-1 space-y-0.5">
                        @if($section['title'] === 'Gestion École')
                            <div class="px-3 pb-2">
                                <p class="py-1.5 text-[10px] font-semibold uppercase tracking-wider text-white/70">Année Universitaire</p>
                                <div class="flex items-center justify-between gap-2 rounded-lg bg-white/20 px-3 py-2 text-sm font-medium text-white">
                                    <span>{{ $anneeChoisie }}</span>
                                    @if($anneeChoisie === $anneeActuelle)
                                        <span class="text-[10px] uppercase tracking-wide">Actuelle</span>
                                    @endif
                                </div>
                            </div>
                        @endif
                        @foreach($section['items'] as $item)
                            @php
                                $itemActive = $item['is_active'] ?? $isActive($item['active'] ?? $item['route']);
                            @endphp
                            <a href="{{ route($item['href'] ?? $item['route'], $item['params'] ?? []) }}"
                               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ $itemActive ? 'bg-white text-[#bf282b]' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $item['icon'] }}"/></svg>
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    {{-- Paramètres footer --}}
    <div class="border-t border-white/15 px-3 py-3" x-data="{ settingsOpen: false }">
        <button @click="settingsOpen = !settingsOpen" class="flex w-full items-center justify-between px-3 py-2 rounded-lg text-sm text-white/90 hover:bg-white/15 hover:text-white transition-colors">
            <span class="flex items-center gap-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Paramètres
            </span>
            <svg class="w-4 h-4 transition-transform" :class="settingsOpen && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="settingsOpen" class="mt-1 space-y-0.5 pl-2">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-3 py-1.5 rounded text-xs text-white/80 hover:text-white hover:bg-white/15">Gestion du profil</a>
            @unless(auth()->user()?->isCompteEcole())
            @if($can('users.view'))
            <a href="{{ route('users.index') }}" class="flex items-center gap-2 px-3 py-1.5 rounded text-xs text-white/80 hover:text-white hover:bg-white/15">Gestion des utilisateurs</a>
            @endif
            @if(auth()->user()?->isSuperAdmin())
            <a href="{{ route('acces.index') }}" class="flex items-center gap-2 px-3 py-1.5 rounded text-xs text-white/80 hover:text-white hover:bg-white/15">Gestion d’accès</a>
            <a href="{{ route('navbar.index') }}" class="flex items-center gap-2 px-3 py-1.5 rounded text-xs text-white/80 hover:text-white hover:bg-white/15">Gestion liste navbar</a>
            @endif
            @if($can('parametres.systeme'))
            <a href="{{ route('parametres.systeme') }}" class="flex items-center gap-2 px-3 py-1.5 rounded text-xs text-white/80 hover:text-white hover:bg-white/15">Configuration système</a>
            @endif
            @endunless
        </div>
    </div>
</aside>
