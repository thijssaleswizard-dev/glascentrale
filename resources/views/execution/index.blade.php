@extends('layouts.app')

@section('title', 'Uitvoering & Werkpakket')
@section('header', 'Uitvoering & Werkpakket (Mobiel)')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <form method="GET" action="{{ route('execution.index') }}">
        <label class="block text-xs font-medium text-gcn-muted mb-1.5">Selecteer project / werkpakket (§5)</label>
        <select name="project_id" onchange="this.form.submit()" class="w-full rounded-xl border border-gcn-border bg-white px-4 py-2.5 text-sm font-medium text-gcn-slate">
            @foreach($allActiveProjects as $p)
                <option value="{{ $p->id }}" @selected($activeProject?->id === $p->id)>
                    {{ $p->calculation_number }} — {{ $p->site_address }}, {{ $p->site_city }} ({{ $p->statusMeta()['label'] }})
                </option>
            @endforeach
        </select>
    </form>

    @if($activeProject)
        {{-- Werkpakket op telefoon/tablet met alle onderdelen uit §4 & §5 --}}
        <div class="bg-white rounded-xl border border-gcn-border border-t-4 border-t-gcn-green p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-xs font-semibold text-gcn-green-darker">
                        Werkpakket {{ $activeProject->calculation_number }} (Offerteversie v{{ $activeProject->work_package_locked_version ?? $activeProject->active_version_number }})
                    </div>
                    <h2 class="text-lg font-bold text-gcn-slate mt-0.5">{{ $activeProject->title }}</h2>
                    <p class="text-sm text-gcn-slate-light mt-1">{{ $activeProject->site_address }}, {{ $activeProject->site_postal_code }} {{ $activeProject->site_city }}</p>
                    <p class="text-xs text-gcn-muted mt-0.5">Contact: {{ $activeProject->customer->contact_person ?: $activeProject->customer->name }} • {{ $activeProject->customer->phone ?: '0592-612830' }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-gcn-canvas border border-gcn-border text-xs font-medium text-gcn-slate shrink-0">
                    {{ $activeProject->statusMeta()['label'] }}
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t border-gcn-border text-xs">
                <div>
                    <span class="text-gcn-muted block">Geraamde uren</span>
                    <span class="text-gcn-slate font-semibold">{{ number_format((float) $activeProject->elements->sum('labor_hours'), 2, ',', '.') }} uur</span>
                </div>
                <div>
                    <span class="text-gcn-muted block">Bereikbaarheid</span>
                    <span class="text-gcn-slate">{{ $activeProject->accessibility_notes ?: 'Standaard' }}</span>
                </div>
                <div>
                    <span class="text-gcn-muted block">Benodigd materieel</span>
                    <span class="text-gcn-slate">{{ implode(', ', array_map(fn($k) => \App\Services\CalculationRuleEngine::EQUIPMENT_OPTIONS[$k] ?? $k, $activeProject->required_equipment ?? [])) ?: 'Standaard bus' }}</span>
                </div>
            </div>

            <div class="pt-3 border-t border-gcn-border space-y-2.5">
                <div class="text-xs font-medium text-gcn-muted">Elementen, definitieve maten, montagewijze & materialen ({{ $activeProject->elements->sum('quantity') }} ruiten)</div>
                @foreach($activeProject->elements as $el)
                    <div class="p-3 rounded-lg bg-gcn-canvas border border-gcn-border text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-gcn-slate">{{ $el->element_code }} • {{ $el->quantity }}× {{ $el->facade_location }} ({{ $el->floor_level }})</span>
                            <span class="font-semibold text-gcn-green-darker tabular-nums">{{ $el->effectiveWidthMm() }} × {{ $el->effectiveHeightMm() }} mm</span>
                        </div>
                        <div class="text-gcn-slate">{{ \App\Services\CalculationRuleEngine::GLASS_TYPES[$el->glass_type]['label'] ?? $el->glass_type }}</div>
                        <div class="text-gcn-muted">
                            Montage: {{ $el->mounting_method }} •
                            Latten: {{ \App\Services\CalculationRuleEngine::GLAZING_BEADS[$el->glazing_bead] ?? $el->glazing_bead }}
                            @if($el->ventilation_grille !== 'geen') • Rooster: {{ \App\Services\CalculationRuleEngine::VENTILATION_GRILLES[$el->ventilation_grille] }} @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Registratie door medewerkers: uren, gebruikt materiaal, foto's, meerwerk, afwijkingen & gereedmelding (§5) --}}
        <div class="bg-white rounded-xl border border-gcn-border p-6 space-y-4" x-data="{ logType: 'uren' }">
            <div>
                <h3 class="font-semibold text-gcn-slate text-sm">Uitvoering vastleggen bij project (§5)</h3>
                <p class="text-xs text-gcn-muted mt-0.5">Deze gegevens voeden direct de projectadministratie (Robaws) en de nacalculatie.</p>
            </div>

            <form action="{{ route('execution.log.store', $activeProject) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-sm">
                @csrf
                <div class="flex flex-wrap gap-1.5 text-xs">
                    @foreach(\App\Models\ExecutionLog::TYPES as $typeKey => $typeLabel)
                        <button type="button" @click="logType = '{{ $typeKey }}'"
                                :class="logType === '{{ $typeKey }}' ? 'bg-gcn-slate text-white border-gcn-slate' : 'bg-gcn-canvas text-gcn-slate-light border-gcn-border'"
                                class="px-3 py-1.5 rounded-lg border font-medium cursor-pointer transition">
                            {{ $typeLabel }}
                        </button>
                    @endforeach
                </div>
                <input type="hidden" name="log_type" x-model="logType">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="text-gcn-muted block mb-1">Datum uitvoering</label>
                        <input type="date" name="work_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-gcn-border px-3 py-2">
                    </div>
                    <div x-show="['uren', 'meerwerk'].includes(logType)">
                        <label class="text-gcn-muted block mb-1">Gewerkte uren</label>
                        <input type="number" step="0.25" name="hours" placeholder="3.5" class="w-full rounded-lg border border-gcn-border px-3 py-2">
                    </div>
                    <div x-show="logType === 'materiaal'">
                        <label class="text-gcn-muted block mb-1">Materiaalkosten (€)</label>
                        <input type="number" step="0.01" name="material_cost" placeholder="42.50" class="w-full rounded-lg border border-gcn-border px-3 py-2">
                    </div>
                    <div x-show="logType === 'meerwerk'">
                        <label class="text-gcn-muted block mb-1">Meerwerkbedrag excl. BTW (€)</label>
                        <input type="number" step="0.01" name="extra_work_amount" placeholder="165.00" class="w-full rounded-lg border border-gcn-border px-3 py-2">
                    </div>
                    <div x-show="logType === 'gereedmelding'">
                        <label class="text-gcn-muted block mb-1">Naam klant voor akkoord oplevering</label>
                        <input type="text" name="customer_signature_name" placeholder="Naam opdrachtgever" class="w-full rounded-lg border border-gcn-border px-3 py-2">
                    </div>
                </div>

                <div x-show="logType === 'materiaal'" class="text-xs">
                    <label class="text-gcn-muted block mb-1">Gebruikt materiaal</label>
                    <input type="text" name="material_description" placeholder="Bijv. 4x kitkoker + glasband + extra glaslatten" class="w-full rounded-lg border border-gcn-border px-3 py-2">
                </div>

                <div class="text-xs">
                    <label class="text-gcn-muted block mb-1">Toelichting uitvoering / afwijking</label>
                    <textarea name="description" rows="2" required placeholder="Omschrijf de uitgevoerde werkzaamheden, gebruikt materiaal of eventuele afwijkingen..." class="w-full rounded-lg border border-gcn-border px-3 py-2"></textarea>
                </div>

                <div class="text-xs">
                    <label class="text-gcn-muted block mb-1">Foto toevoegen (optioneel)</label>
                    <input type="file" name="photo" accept="image/*" class="w-full text-xs text-gcn-muted">
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-gcn-green-dark text-white font-semibold hover:bg-gcn-green-darker cursor-pointer">
                    Vastleggen bij project & nacalculatie bijwerken
                </button>
            </form>
        </div>

        {{-- Logboek --}}
        <div class="bg-white rounded-xl border border-gcn-border p-6 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-gcn-slate text-sm">Vastgelegde uitvoering bij dit project</h3>
                <a href="{{ route('projects.show', ['project' => $activeProject, 'tab' => 'uitvoering']) }}" class="text-xs font-medium text-gcn-green-darker hover:underline">Bekijk Nacalculatie →</a>
            </div>
            <div class="divide-y divide-gcn-border text-xs">
                @forelse($activeProject->executionLogs as $log)
                    <div class="py-3 space-y-1">
                        <div class="flex justify-between font-medium text-gcn-slate">
                            <span>{{ \App\Models\ExecutionLog::TYPES[$log->log_type] ?? $log->log_type }} • {{ $log->user?->name }}</span>
                            <span class="text-gcn-muted">{{ $log->work_date->format('d-m-Y') }}</span>
                        </div>
                        <p class="text-gcn-muted">{{ $log->description }}</p>
                        <div class="flex flex-wrap gap-3 text-[11px] text-gcn-green-darker font-medium">
                            @if($log->hours)<span>Uren: {{ $log->hours }} u</span>@endif
                            @if($log->material_cost > 0)<span>Materiaal: € {{ number_format((float) $log->material_cost, 2, ',', '.') }} ({{ $log->material_description }})</span>@endif
                            @if($log->extra_work_amount > 0)<span>Meerwerk: € {{ number_format((float) $log->extra_work_amount, 2, ',', '.') }}</span>@endif
                            @if($log->customer_signature_name)<span>Akkoord: {{ $log->customer_signature_name }}</span>@endif
                            @if($log->photo_path)<a href="{{ asset('storage/'.$log->photo_path) }}" target="_blank" class="underline">Bekijk foto</a>@endif
                        </div>
                    </div>
                @empty
                    <p class="text-gcn-muted py-2">Nog geen registraties.</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection
