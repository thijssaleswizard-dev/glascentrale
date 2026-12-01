@extends('layouts.app')

@section('title', 'Uitvoering — Buitendienst')
@section('header', 'Uitvoering')

@section('content')
<div class="max-w-lg mx-auto space-y-5">
    <form method="GET" action="{{ route('execution.index') }}">
        <select name="project_id" onchange="this.form.submit()" class="w-full px-4 py-2.5 text-sm font-medium !rounded-xl">
            @foreach($allActiveProjects as $p)
                <option value="{{ $p->id }}" @selected($activeProject?->id === $p->id)>{{ $p->customer->name }} · {{ $p->site_city }} ({{ $p->calculation_number }})</option>
            @endforeach
        </select>
    </form>

    @if($activeProject)
        {{-- Rustige Werkpakket Kaart --}}
        <div class="fi-section p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-medium text-gcn-muted">{{ $activeProject->calculation_number }}</span>
                    <h2 class="font-display text-lg font-bold text-gcn-ink mt-0.5">{{ $activeProject->customer->name }}</h2>
                    <p class="text-sm text-gcn-muted">{{ $activeProject->site_address }}, {{ $activeProject->site_city }}</p>
                </div>
                <span class="fi-badge fi-badge-info shrink-0">
                    {{ $activeProject->elements->sum('quantity') }} ruiten
                </span>
            </div>

            <div class="pt-3 border-t border-[#eef0f3] space-y-2">
                @foreach($activeProject->elements as $el)
                    <div class="px-3.5 py-2.5 rounded-xl bg-[#f6f7f9] border border-[#e3e6ea] flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-gcn-ink">{{ $el->element_code }} · {{ $el->quantity }}× {{ $el->facade_location }}</div>
                            <div class="text-[11px] text-gcn-muted truncate">{{ \App\Services\CalculationRuleEngine::GLASS_TYPES[$el->glass_type]['label'] ?? $el->glass_type }}</div>
                        </div>
                        <span class="font-display text-sm font-semibold text-gcn-ink tabular-nums shrink-0">
                            {{ $el->effectiveWidthMm() }} × {{ $el->effectiveHeightMm() }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Actietegels voor Telefoon --}}
        <div class="fi-section p-5" x-data="{ logType: 'uren' }">
            <form action="{{ route('execution.log.store', $activeProject) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-sm">
                @csrf
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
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

                <div x-show="['uren', 'meerwerk'].includes(logType)">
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
                    <input type="text" name="customer_signature_name" placeholder="Naam opdrachtgever" class="w-full px-3.5 py-2">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gcn-muted mb-1">Toelichting</label>
                    <textarea name="description" rows="2" required placeholder="Korte notitie..." class="w-full px-3.5 py-2"></textarea>
                </div>

                <input type="file" name="photo" accept="image/*" class="w-full text-xs text-gcn-muted">

                <button type="submit" class="fi-btn-primary w-full !min-h-[48px] text-sm">
                    Registratie opslaan
                </button>
            </form>
        </div>

        @if($activeProject->executionLogs->isNotEmpty())
            <div class="fi-section p-5 divide-y divide-[#eef0f3] text-sm">
                @foreach($activeProject->executionLogs as $log)
                    <div class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                        <div>
                            <span class="font-medium text-gcn-ink">{{ \App\Models\ExecutionLog::TYPES[$log->log_type] ?? $log->log_type }}</span>
                            <span class="text-xs text-gcn-muted">· {{ $log->user?->name }}</span>
                            <div class="text-xs text-gcn-muted">{{ $log->description }}</div>
                        </div>
                        <span class="font-display text-xs text-gcn-muted tabular-nums shrink-0">{{ $log->work_date->format('d-m') }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
@endsection
