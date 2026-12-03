@extends('layouts.app')

@section('title', 'Uitvoering — Buitendienst')
@section('header', 'Uitvoering (Buitendienst)')

@section('content')
<div class="max-w-lg mx-auto space-y-5">
    <div class="flex items-center gap-2">
        <form method="GET" action="{{ route('execution.index') }}" data-sync class="flex-1">
            <select name="project_id" onchange="this.form.requestSubmit()" class="w-full px-4 py-2.5 text-sm font-medium !rounded-xl">
                @foreach($allActiveProjects as $p)
                    <option value="{{ $p->id }}" @selected($activeProject?->id === $p->id)>{{ $p->customer->name }} · {{ $p->site_city }} ({{ $p->calculation_number }})</option>
                @endforeach
            </select>
        </form>
        @if($activeProject)
            <a href="{{ route('projects.show', ['project' => $activeProject, 'tab' => 'uitvoering']) }}" class="fi-btn-secondary text-xs shrink-0">
                Dossier →
            </a>
        @endif
    </div>

    @if($activeProject)
        @php
            $loggedHours = (float) $activeProject->executionLogs->sum('hours');
            $budgetHours = (float) ($activeProject->versions->firstWhere('is_approved', true)?->total_hours ?? $activeProject->versions->first()?->total_hours ?? 0);
        @endphp

        {{-- Mobiel Werkpakket Kaart --}}
        <div class="fi-section p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-medium text-gcn-muted">{{ $activeProject->calculation_number }}</span>
                        <span class="fi-badge {{ $activeProject->status === 'gereed' ? 'fi-badge-success' : 'fi-badge-info' }}">
                            {{ $activeProject->statusMeta()['label'] }}
                        </span>
                    </div>
                    <h2 class="font-display text-lg font-bold text-gcn-ink mt-1">{{ $activeProject->customer->name }}</h2>
                    <p class="text-sm text-gcn-muted">{{ $activeProject->site_address }}, {{ $activeProject->site_city }}</p>
                </div>
                <div class="text-right shrink-0">
                    <span class="fi-badge fi-badge-info">{{ $activeProject->elements->sum('quantity') }} ruiten</span>
                    <div class="text-[11px] text-gcn-muted mt-1 tabular-nums">
                        {{ number_format($loggedHours, 1, ',', '.') }}{{ $budgetHours > 0 ? ' / '.number_format($budgetHours, 1, ',', '.') : '' }} u
                    </div>
                </div>
            </div>

            @if($activeProject->accessibility_notes)
                <p class="text-xs text-gcn-slate-light bg-[#f6f7f9] px-3.5 py-2 rounded-xl border border-[#e3e6ea]">
                    <strong class="text-gcn-ink">Locatie-instructie:</strong> {{ $activeProject->accessibility_notes }}
                </p>
            @endif

            <div class="pt-2 overflow-x-auto">
                <table class="fi-ta-table border border-[#eef0f3] rounded-xl overflow-hidden">
                    <thead class="fi-ta-thead">
                        <tr>
                            <th class="fi-ta-th">Code</th>
                            <th class="fi-ta-th">Positie &amp; Glas</th>
                            <th class="fi-ta-th text-right">Maat (mm)</th>
                        </tr>
                    </thead>
                    <tbody class="fi-ta-tbody text-xs">
                        @foreach($activeProject->elements as $el)
                            <tr class="fi-ta-tr">
                                <td class="fi-ta-td whitespace-nowrap"><span class="fi-ta-code">{{ $el->element_code }}</span></td>
                                <td class="fi-ta-td">
                                    <div class="font-medium text-gcn-ink">{{ $el->quantity }}× {{ $el->facade_location }} ({{ $el->floor_level }})</div>
                                    <div class="text-[11px] text-gcn-muted">{{ \App\Services\CalculationRuleEngine::GLASS_TYPES[$el->glass_type]['label'] ?? $el->glass_type }}</div>
                                </td>
                                <td class="fi-ta-td text-right font-display font-semibold tabular-nums whitespace-nowrap">
                                    {{ $el->effectiveWidthMm() }} × {{ $el->effectiveHeightMm() }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Actietegels voor Telefoon (synchroon met Nacalculatie & Robaws) --}}
        <div class="fi-section p-5" x-data="{ logType: 'uren' }">
            <form action="{{ route('execution.log.store', $activeProject) }}" method="POST" data-sync enctype="multipart/form-data" class="space-y-4 text-sm">
                @csrf
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach(\App\Models\ExecutionLog::TYPES as $typeKey => $typeLabel)
                        <button type="button" @click="logType = '{{ $typeKey }}'"
                                :class="logType === '{{ $typeKey }}' ? 'bg-[#373a41] text-white' : 'bg-[#f6f7f9] text-gcn-slate hover:bg-[#eef0f3]'"
                                class="min-h-[52px] px-3 py-2 rounded-xl font-display text-xs font-semibold flex items-center justify-center text-center transition cursor-pointer">
                            {{ $typeLabel }}
                        </button>
                    @endforeach
                </div>

                <input type="hidden" name="log_type" x-model="logType">
                <input type="hidden" name="work_date" value="{{ now()->toDateString() }}">

                <div x-show="['uren', 'meerwerk', 'gereedmelding'].includes(logType)">
                    <label class="block text-xs font-medium text-gcn-muted mb-1">Gewerkte uren</label>
                    <input type="number" step="0.25" name="hours" placeholder="Bijv. 3.5" class="w-full px-3.5 py-2 font-display font-semibold">
                </div>
                <div x-show="logType === 'materiaal'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gcn-muted mb-1">Kosten (€)</label>
                        <input type="number" step="0.01" name="material_cost" placeholder="45.00" class="w-full px-3.5 py-2 font-display font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gcn-muted mb-1">Materiaal</label>
                        <input type="text" name="material_description" placeholder="Kit, glasband..." class="w-full px-3.5 py-2">
                    </div>
                </div>
                <div x-show="logType === 'meerwerk'">
                    <label class="block text-xs font-medium text-gcn-muted mb-1">Meerwerk excl. BTW (€)</label>
                    <input type="number" step="0.01" name="extra_work_amount" placeholder="165.00" class="w-full px-3.5 py-2 font-display font-semibold">
                </div>
                <div x-show="logType === 'gereedmelding'">
                    <label class="block text-xs font-medium text-gcn-muted mb-1">Naam voor akkoord oplevering</label>
                    <input type="text" name="customer_signature_name" value="{{ $activeProject->customer->name }}" class="w-full px-3.5 py-2">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gcn-muted mb-1">Toelichting</label>
                    <textarea name="description" rows="2" required placeholder="Korte notitie..." class="w-full px-3.5 py-2"></textarea>
                </div>

                <input type="file" name="photo" accept="image/*" class="w-full text-xs text-gcn-muted">

                <button type="submit" class="fi-btn-primary w-full !min-h-[52px] text-sm">
                    Registratie opslaan (sync nacalculatie &amp; Robaws)
                </button>
            </form>
        </div>

        @if($activeProject->executionLogs->isNotEmpty())
            <div class="fi-ta">
                <div class="fi-ta-header">
                    <h3 class="font-display font-semibold text-sm text-gcn-ink">Geregistreerde regels</h3>
                    <span class="fi-badge fi-badge-gray tabular-nums">{{ $activeProject->executionLogs->count() }}</span>
                </div>
                <table class="fi-ta-table">
                    <thead class="fi-ta-thead">
                        <tr>
                            <th class="fi-ta-th">Datum</th>
                            <th class="fi-ta-th">Soort</th>
                            <th class="fi-ta-th">Toelichting</th>
                        </tr>
                    </thead>
                    <tbody class="fi-ta-tbody text-xs">
                        @foreach($activeProject->executionLogs as $log)
                            <tr class="fi-ta-tr">
                                <td class="fi-ta-td tabular-nums whitespace-nowrap">{{ $log->work_date->format('d-m') }}</td>
                                <td class="fi-ta-td whitespace-nowrap font-medium text-gcn-ink">
                                    {{ \App\Models\ExecutionLog::TYPES[$log->log_type] ?? $log->log_type }}
                                    @if($log->hours) · {{ number_format((float) $log->hours, 1, ',', '.') }} u @endif
                                </td>
                                <td class="fi-ta-td text-gcn-muted">{{ $log->description }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
</div>
@endsection
