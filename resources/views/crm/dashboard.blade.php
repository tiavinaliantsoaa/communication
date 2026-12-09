@php
    $title = 'CRM — Tableau de bord';
    $subtitle = 'Suivi des candidats et conversion';
@endphp

@extends('layouts.app')

@section('content')
<div class="mb-6 flex justify-end">
    <a href="{{ route('crm.settings') }}"
       class="inline-flex items-center gap-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-medium px-4 py-2.5 rounded-lg shadow-sm">
        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        Paramètres
    </a>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 mb-6">
    <x-kpi-card label="Total candidats" :value="number_format($kpis['total'], 0, ',', ' ')" icon-color="blue">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </x-slot:icon>
    </x-kpi-card>
    <x-kpi-card label="Nouveaux ce mois" :value="number_format($kpis['nouveaux_mois'], 0, ',', ' ')" icon-color="orange">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4v16m8-8H4"/></svg>
        </x-slot:icon>
    </x-kpi-card>
    <x-kpi-card label="Inscrits" :value="number_format($kpis['inscrits'], 0, ',', ' ')" icon-color="green">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </x-slot:icon>
    </x-kpi-card>
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <div class="flex items-start justify-between mb-3">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Taux de conversion</p>
            <div class="p-2 rounded-lg bg-purple-50 text-purple-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
        </div>
        <div class="flex items-center justify-between gap-3">
            <p class="text-2xl font-bold text-slate-900">{{ $kpis['conversion'] }} %</p>
            <form method="GET" action="{{ route('crm.dashboard') }}">
                <label for="conversion-annee" class="sr-only">Année de conversion</label>
                <select id="conversion-annee" name="conversion_annee" onchange="this.form.submit()"
                        class="rounded-lg border-slate-300 text-sm text-slate-700 shadow-sm focus:border-escm-primary focus:ring-escm-primary">
                    @foreach($kpis['annees'] as $annee)
                        <option value="{{ $annee }}" @selected($kpis['annee'] === $annee)>{{ $annee }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>
    <x-kpi-card label="Prospects" :value="number_format($kpis['prospects'], 0, ',', ' ')" icon-color="orange">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        </x-slot:icon>
    </x-kpi-card>
    <x-kpi-card label="Abandons" :value="number_format($kpis['abandons'], 0, ',', ' ')" icon-color="red">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
        </x-slot:icon>
    </x-kpi-card>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
    <div class="xl:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-sm font-semibold text-slate-800 mb-4">Candidats créés par mois</h3>
        <div id="crm-chart-monthly" class="h-64"></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-sm font-semibold text-slate-800 mb-4">Répartition par statut</h3>
        <div id="crm-chart-status" class="h-64"></div>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-6">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h3 class="text-sm font-semibold text-slate-800">Prospect par source</h3>
        <select id="crm-source-month" class="w-full sm:w-48 rounded-lg border-slate-300 text-sm text-slate-700 focus:border-escm-primary focus:ring-escm-primary">
            <option value="all">Tous les mois</option>
            @foreach($sourceMonths as $month)
                <option value="{{ $month['key'] }}">{{ $month['label'] }}</option>
            @endforeach
        </select>
    </div>
    <div id="crm-chart-funnel" class="h-72"></div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-6">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h3 class="text-sm font-semibold text-slate-800">Inscrit par source</h3>
        <select id="crm-inscrit-source-month" class="w-full sm:w-48 rounded-lg border-slate-300 text-sm text-slate-700 focus:border-escm-primary focus:ring-escm-primary">
            <option value="all">Tous les mois</option>
            @foreach($inscritSourceMonths as $month)
                <option value="{{ $month['key'] }}">{{ $month['label'] }}</option>
            @endforeach
        </select>
    </div>
    <div id="crm-chart-inscrits-source" class="h-72"></div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-sm font-semibold text-slate-800 mb-4">Candidatures par conseiller</h3>
        @if(!empty($chartByAdvisor['series']))
            <div id="crm-chart-by-advisor"></div>
        @else
            <p class="h-72 flex items-center justify-center text-sm text-slate-400">Aucune donnée</p>
        @endif
    </div>
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-sm font-semibold text-slate-800 mb-4">Inscrits par conseiller</h3>
        @if(!empty($chartInscritsByAdvisor['series']))
            <div id="crm-chart-inscrits-advisor"></div>
        @else
            <p class="h-72 flex items-center justify-center text-sm text-slate-400">Aucune donnée</p>
        @endif
    </div>
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-sm font-semibold text-slate-800 mb-4">Candidatures par programme</h3>
        @if(!empty($chartByProgramme['series']))
            <div id="crm-chart-by-programme"></div>
        @else
            <p class="h-72 flex items-center justify-center text-sm text-slate-400">Aucune donnée</p>
        @endif
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <h3 class="text-sm font-semibold text-slate-800">Derniers candidats</h3>
        <a href="{{ route('crm.candidats.index') }}" class="text-xs font-medium text-escm-primary hover:underline">Voir tous</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-100 bg-slate-50/50">
                    <th class="px-5 py-3">Nom</th>
                    <th class="px-3 py-3">Téléphone</th>
                    <th class="px-3 py-3 hidden md:table-cell">Programme</th>
                    <th class="px-3 py-3">Statut</th>
                    <th class="px-5 py-3">Créé le</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($recent as $c)
                <tr class="hover:bg-slate-50/50 cursor-pointer" onclick="window.location='{{ route('crm.candidats.show', $c) }}'">
                    <td class="px-5 py-3 font-medium text-slate-900">{{ $c->full_name }}</td>
                    <td class="px-3 py-3 text-slate-600">{{ $c->telephone ?: '—' }}</td>
                    <td class="px-3 py-3 text-slate-600 hidden md:table-cell">{{ $c->programme ?: '—' }}</td>
                    <td class="px-3 py-3">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $c->statut_color }}">{{ $c->statut_label }}</span>
                    </td>
                    <td class="px-5 py-3 text-slate-600 whitespace-nowrap">{{ format_date($c->created_at) }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Aucun candidat pour le moment. <a href="{{ route('crm.candidats.create') }}" class="text-escm-primary hover:underline">Créer le premier</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof ApexCharts === 'undefined') return;

    new ApexCharts(document.querySelector('#crm-chart-monthly'), {
        chart: { type: 'area', height: 256, toolbar: { show: false }, fontFamily: 'inherit' },
        series: [{ name: 'Candidats', data: @json($chartMonthly['series']) }],
        xaxis: { categories: @json($chartMonthly['labels']), labels: { style: { fontSize: '11px' } } },
        yaxis: { min: 0, forceNiceScale: true, labels: { style: { fontSize: '11px' } } },
        stroke: { curve: 'smooth', width: 2 },
        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05 } },
        colors: ['#1e40af'],
        dataLabels: { enabled: false },
        grid: { borderColor: '#e2e8f0', strokeDashArray: 4 },
    }).render();

    new ApexCharts(document.querySelector('#crm-chart-status'), {
        chart: { type: 'donut', height: 256, fontFamily: 'inherit' },
        series: @json($chartStatus['series']),
        labels: @json($chartStatus['labels']),
        colors: ['#64748b','#2563eb','#8b5cf6','#15803d'],
        legend: { position: 'bottom', fontSize: '11px' },
        dataLabels: { enabled: false },
        plotOptions: { pie: { donut: { size: '65%' } } },
    }).render();

    const sourceChart = new ApexCharts(document.querySelector('#crm-chart-funnel'), {
        chart: { type: 'bar', height: 288, toolbar: { show: false }, fontFamily: 'inherit' },
        series: [{ name: 'Candidats', data: @json($chartFunnel['series']) }],
        plotOptions: { bar: { borderRadius: 6, columnWidth: '45%', distributed: true } },
        colors: ['#2563eb','#0891b2','#f97316','#15803d','#64748b','#8b5cf6'],
        xaxis: { categories: @json($chartFunnel['labels']), labels: { style: { fontSize: '11px' } } },
        yaxis: { min: 0, forceNiceScale: true, labels: { style: { fontSize: '11px' } } },
        legend: { show: false },
        dataLabels: { enabled: true },
        grid: { borderColor: '#e2e8f0', strokeDashArray: 4 },
    });
    sourceChart.render();

    const sourceSeriesByMonth = @json($sourceSeriesByMonth);
    document.getElementById('crm-source-month')?.addEventListener('change', (event) => {
        const data = sourceSeriesByMonth[event.target.value] || sourceSeriesByMonth.all;
        sourceChart.updateSeries([{ name: 'Candidats', data }]);
    });

    const inscritSourceChart = new ApexCharts(document.querySelector('#crm-chart-inscrits-source'), {
        chart: { type: 'bar', height: 288, toolbar: { show: false }, fontFamily: 'inherit' },
        series: [{ name: 'Inscrits', data: @json($chartInscritsSource['series']) }],
        plotOptions: { bar: { borderRadius: 6, columnWidth: '45%', distributed: true } },
        colors: ['#2563eb','#0891b2','#f97316','#15803d','#64748b','#8b5cf6'],
        xaxis: { categories: @json($chartInscritsSource['labels']), labels: { style: { fontSize: '11px' } } },
        yaxis: { min: 0, forceNiceScale: true, labels: { style: { fontSize: '11px' } } },
        legend: { show: false },
        dataLabels: { enabled: true },
        grid: { borderColor: '#e2e8f0', strokeDashArray: 4 },
    });
    inscritSourceChart.render();

    const inscritSeriesByMonth = @json($inscritSeriesByMonth);
    document.getElementById('crm-inscrit-source-month')?.addEventListener('change', (event) => {
        const data = inscritSeriesByMonth[event.target.value] || inscritSeriesByMonth.all;
        inscritSourceChart.updateSeries([{ name: 'Inscrits', data }]);
    });

    const horizontalBar = (el, labels, series, color) => {
        if (!el || !series.length) return;
        const height = Math.max(288, labels.length * 28 + 48);
        new ApexCharts(el, {
            chart: { type: 'bar', height, toolbar: { show: false }, fontFamily: 'inherit' },
            series: [{ name: 'Candidats', data: series }],
            plotOptions: { bar: { borderRadius: 6, barHeight: '55%', horizontal: true } },
            colors: [color],
            xaxis: { categories: labels, labels: { style: { fontSize: '11px' } }, min: 0, forceNiceScale: true },
            yaxis: { labels: { style: { fontSize: '11px' }, maxWidth: 160 } },
            dataLabels: { enabled: true },
            grid: { borderColor: '#e2e8f0', strokeDashArray: 4 },
            tooltip: { y: { formatter: (v) => v } },
        }).render();
    };

    horizontalBar(
        document.querySelector('#crm-chart-by-advisor'),
        @json($chartByAdvisor['labels']),
        @json($chartByAdvisor['series']),
        '#1e40af'
    );
    horizontalBar(
        document.querySelector('#crm-chart-inscrits-advisor'),
        @json($chartInscritsByAdvisor['labels']),
        @json($chartInscritsByAdvisor['series']),
        '#15803d'
    );
    horizontalBar(
        document.querySelector('#crm-chart-by-programme'),
        @json($chartByProgramme['labels']),
        @json($chartByProgramme['series']),
        '#7c3aed'
    );
});
</script>
@endpush
