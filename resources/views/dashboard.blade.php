@extends('layouts.app')

@section('title', 'Overzicht — Glas Centrale Noord')
@section('header', 'Overzicht Bedrijfsproces')

@section('content')
<div class="space-y-8">
    {{-- Intro + acties --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-gcn-slate">Glas Centrale Noord — Projectoverzicht</h2>
            <p class="text-sm text-gcn-muted mt-0.5">Gegevens één keer vastleggen: van aanvraag en calculatie naar werkvoorbereiding, bestellingen, planning en nacalculatie.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('ai.index') }}" class="px-3.5 py-2 rounded-lg text-sm font-medium bg-white border border-gcn-border text-gcn-slate hover:bg-gcn-canvas transition">
                AI Aanvraag uitlezen
            </a>
            <a href="{{ route('projects.index') }}" class="px-4 py-2 rounded-lg text-sm font-semibold bg-gcn-green-dark text-white hover:bg-gcn-green-darker transition">
                + Nieuwe calculatie & opname
            </a>
        </div>
    </div>

    {{-- 4 Kern-indicatoren --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('orders.index') }}" class="bg-white rounded-xl border border-gcn-border p-5 hover:border-gcn-slate/30 transition">
            <div class="text-xs font-medium text-gcn-muted">Te bevestigen bestelmaten</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-gcn-slate tabular-nums">{{ $openMeasurementsCount }}</span>
                <span class="text-xs {{ $openMeasurementsCount > 0 ? 'text-amber-700 font-medium' : 'text-gcn-muted' }}">
                    {{ $openMeasurementsCount > 0 ? 'geblokkeerd voor bestelling' : 'gecontroleerd' }}
                </span>
            </div>
        </a>

        <a href="{{ route('ai.index') }}" class="bg-white rounded-xl border border-gcn-border p-5 hover:border-gcn-slate/30 transition">
            <div class="text-xs font-medium text-gcn-muted">AI-voorstellen ter controle</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-gcn-slate tabular-nums">{{ $pendingAiCount }}</span>
                <span class="text-xs text-gcn-muted">wacht op vrijgave</span>
            </div>
        </a>

        <a href="{{ route('robaws.index') }}" class="bg-white rounded-xl border border-gcn-border p-5 hover:border-gcn-slate/30 transition">
            <div class="text-xs font-medium text-gcn-muted">Robaws koppeling</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold {{ $failedSyncCount > 0 ? 'text-red-600' : 'text-gcn-slate' }} tabular-nums">{{ $failedSyncCount }}</span>
                <span class="text-xs text-gcn-muted">{{ $failedSyncCount > 0 ? 'storing te herverwerken' : 'synchroon' }}</span>
            </div>
        </a>

        <div class="bg-white rounded-xl border border-gcn-border p-5">
            <div class="text-xs font-medium text-gcn-muted">Nulmeting calculatietijd (§10)</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-gcn-slate tabular-nums">{{ $avgCalcMinutes }} min</span>
                <span class="text-xs font-semibold text-gcn-green-darker">-{{ $timeSavedPct }}% t.o.v. Excel ({{ $baselineMinutes }}m)</span>
            </div>
        </div>
    </div>

    {{-- Gewenst bedrijfsproces (§2) --}}
    <div class="bg-white rounded-xl border border-gcn-border p-2 grid grid-cols-2 sm:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x divide-gcn-border">
        @php
            $steps = [
                ['label' => 'Calculatie & Offerte', 'count' => $pipelineCounts['aanvraag_calculatie'], 'href' => route('projects.index', ['status' => 'calculatie'])],
                ['label' => 'Werkvoorbereiding', 'count' => $pipelineCounts['werkvoorbereiding'], 'href' => route('orders.index')],
                ['label' => 'Bestellingen', 'count' => $pipelineCounts['besteld'], 'href' => route('orders.index')],
                ['label' => 'Planning & Uitvoering', 'count' => $pipelineCounts['planning_uitvoering'], 'href' => route('planning.index')],
                ['label' => 'Nacalculatie & Gereed', 'count' => $pipelineCounts['gereed'], 'href' => route('projects.index', ['status' => 'gereed'])],
            ];
        @endphp
        @foreach($steps as $i => $s)
            <a href="{{ $s['href'] }}" class="px-4 py-3 flex items-center justify-between hover:bg-gcn-canvas/70 rounded-lg transition">
                <span class="text-xs font-medium text-gcn-slate-light">
                    <span class="text-gcn-muted mr-1">{{ $i + 1 }}.</span>{{ $s['label'] }}
                </span>
                <span class="text-sm font-bold text-gcn-slate tabular-nums">{{ $s['count'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Lopende Projecten --}}
    <div class="bg-white rounded-xl border border-gcn-border overflow-hidden">
        <div class="px-6 py-4 border-b border-gcn-border flex items-center justify-between">
            <h3 class="font-semibold text-gcn-slate text-sm">Projecten</h3>
            <a href="{{ route('projects.index') }}" class="text-xs font-medium text-gcn-green-darker hover:underline">Alle projecten →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-gcn-muted border-b border-gcn-border bg-gcn-canvas/50">
                    <tr>
                        <th class="px-6 py-3 font-medium">Calculatienr. & Klant</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Bestelmaten</th>
                        <th class="px-4 py-3 font-medium">Materiaalstatus</th>
                        <th class="px-6 py-3 font-medium text-right">Offerte incl. BTW</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gcn-border">
                    @foreach($projects as $project)
                        @php
                            $v = $project->versions->first();
                            $confirmedCount = $project->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
                            $totalEl = $project->elements->count();
                            $mat = $project->materialStatusSummary();
                        @endphp
                        <tr class="hover:bg-gcn-canvas/50 transition">
                            <td class="px-6 py-4">
                                <a href="{{ route('projects.show', $project) }}" class="font-semibold text-gcn-slate hover:text-gcn-green-darker">
                                    {{ $project->calculation_number }}
                                </a>
                                <span class="text-xs text-gcn-muted ml-1">(v{{ $project->active_version_number }})</span>
                                <span class="text-gcn-muted mx-1.5">·</span>
                                <span class="text-gcn-slate">{{ $project->customer->name }}</span>
                                <div class="text-xs text-gcn-muted mt-0.5 truncate max-w-md">{{ $project->title }}</div>
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-gcn-slate">
                                    <span class="w-2 h-2 rounded-full {{ in_array($project->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'bg-gcn-green' : 'bg-gcn-ice' }}"></span>
                                    {{ $project->statusMeta()['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-xs tabular-nums {{ $confirmedCount === $totalEl && $totalEl > 0 ? 'text-gcn-green-darker font-medium' : 'text-amber-700' }}">
                                {{ $confirmedCount }} / {{ $totalEl }} gecontroleerd
                            </td>
                            <td class="px-4 py-4 text-xs text-gcn-slate-light">
                                {{ $mat['label'] }}
                            </td>
                            <td class="px-6 py-4 text-right font-semibold tabular-nums text-gcn-slate">
                                {{ $v ? '€ '.number_format((float) $v->total_incl_vat, 2, ',', '.') : '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Onderste rij: Vandaag in uitvoering + Recente wijzigingshistorie --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-gcn-border p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-gcn-slate text-sm">Vandaag in uitvoering</h3>
                <a href="{{ route('execution.index') }}" class="text-xs font-medium text-gcn-green-darker hover:underline">Uitvoering & Werkpakket →</a>
            </div>
            @forelse($todaySchedules as $sched)
                <div class="flex items-start justify-between gap-4 pt-1">
                    <div>
                        <div class="text-sm font-semibold text-gcn-slate">{{ $sched->project->title }}</div>
                        <div class="text-xs text-gcn-muted mt-0.5">{{ $sched->project->site_address }}, {{ $sched->project->site_city }} • {{ $sched->start_time }} – {{ $sched->end_time }}</div>
                    </div>
                    <a href="{{ route('execution.index', ['project_id' => $sched->project_id]) }}" class="text-xs font-semibold text-gcn-green-darker hover:underline shrink-0">
                        Werkpakket →
                    </a>
                </div>
            @empty
                <p class="text-xs text-gcn-muted">Geen ploegen gepland voor vandaag.</p>
            @endforelse
        </div>

        <div class="bg-white rounded-xl border border-gcn-border p-6 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-gcn-slate text-sm">Wijzigingshistorie (§9)</h3>
                <a href="{{ route('settings.index') }}" class="text-xs font-medium text-gcn-muted hover:text-gcn-slate">Volledig log →</a>
            </div>
            <div class="space-y-2.5">
                @foreach($recentAudits->take(4) as $log)
                    <div class="text-xs flex items-start justify-between gap-4">
                        <p class="text-gcn-slate-light leading-relaxed"><strong class="text-gcn-slate font-semibold">{{ $log->user_name }}:</strong> {{ $log->summary }}</p>
                        <span class="text-[11px] text-gcn-muted shrink-0">{{ $log->created_at->diffForHumans(short: true) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
