@extends('layouts.app')

@section('title', $project->customer->name)
@section('header', $project->customer->name)

@section('content')
@php
    $confirmedCount = $project->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
    $totalElementsCount = $project->elements->count();
    $tabs = [
        'calculatie' => 'Calculatie',
        'werkvoorbereiding' => 'Maten',
        'bestellingen' => 'Bestellingen',
        'uitvoering' => 'Uitvoering',
        'robaws' => 'Robaws',
    ];
@endphp

<div class="space-y-6" x-data="{ activeTab: '{{ $activeTab }}', switchTab(t) { this.activeTab = t; try { const u = new URL(window.location); u.searchParams.set('tab', t); window.history.replaceState({}, '', u); } catch (e) {} } }">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h2 class="text-xl font-bold">{{ $project->title }}</h2>
                <span class="fi-badge {{ in_array($project->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'fi-badge-success' : 'fi-badge-gray' }}">{{ $project->statusMeta()['label'] }}</span>
            </div>
            <p class="text-sm text-zinc-400 mt-1">{{ $project->calculation_number }} · {{ $project->site_address }}, {{ $project->site_city }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('projects.print-offer', $project) }}" target="_blank" class="fi-btn-secondary px-3.5 py-2 text-sm">Offerte PDF</a>
            @if(! $project->work_package_generated_at)
                <form action="{{ route('projects.work-package.generate', $project) }}" method="POST">
                    @csrf
                    <button type="submit" class="fi-btn-primary px-4 py-2 text-sm">Werkpakket maken</button>
                </form>
            @endif
        </div>
    </div>

    <div class="border-b border-zinc-200 flex gap-6 overflow-x-auto">
        @foreach($tabs as $tKey => $tLabel)
            <a href="{{ route('projects.show', ['project' => $project, 'tab' => $tKey]) }}" @click.prevent="switchTab('{{ $tKey }}')"
               :class="activeTab === '{{ $tKey }}' ? 'border-gcn-green-dark text-zinc-900 font-semibold' : 'border-transparent text-zinc-400 hover:text-zinc-700'"
               class="pb-3 border-b-2 text-sm whitespace-nowrap transition cursor-pointer">{{ $tLabel }}</a>
        @endforeach
    </div>

    @if($postOrderImpact && $postOrderImpact['has_changes'])
        <div class="fi-section border-l-4 border-l-amber-500 px-5 py-3.5 text-sm text-amber-900">
            Gewijzigd na opdracht: {{ $postOrderImpact['cost_delta'] >= 0 ? '+' : '' }}€ {{ number_format($postOrderImpact['cost_delta'], 0, ',', '.') }} excl. BTW.
        </div>
    @endif

    {{-- CALCULATIE --}}
    <div x-show="activeTab === 'calculatie'" class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-data="{ showAdd: {{ $project->elements->isEmpty() ? 'true' : 'false' }} }">
        <div class="lg:col-span-2 fi-section overflow-hidden">
            <div class="px-6 py-4 flex items-center justify-between">
                <h3 class="font-semibold">Elementen</h3>
                <button @click="showAdd = !showAdd" class="fi-btn-secondary px-3 py-1.5 text-xs" x-text="showAdd ? 'Sluiten' : 'Toevoegen'"></button>
            </div>

            <div x-show="showAdd" x-cloak x-transition class="px-6 py-5 bg-zinc-50 border-y border-zinc-100"
                 x-data="elementRuleForm(@js($clientRules), {{ (float) $project->priceList->min_billing_area_m2 }}, '{{ $project->wind_zone }}', {{ (float) $project->building_height_m }})">
                <form action="{{ route('projects.elements.store', $project) }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                    @csrf
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <select name="facade_location" class="px-2.5 py-2"><option>Voorgevel</option><option>Achtergevel</option><option>Zijgevel links</option><option>Zijgevel rechts</option><option>Dak</option></select>
                        <select name="floor_level" x-model="floorLevel" class="px-2.5 py-2"><option>Begane grond</option><option>1e verdieping</option><option>2e verdieping</option><option>3e verdieping+</option></select>
                        <select name="element_type" x-model="elementType" @change="onPrimaryChange()" class="px-2.5 py-2">
                            @foreach(\App\Services\CalculationRuleEngine::ELEMENT_TYPES as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                        </select>
                        <select name="existing_situation" x-model="existingSituation" @change="onExistingChange()" class="px-2.5 py-2">
                            @foreach(\App\Services\CalculationRuleEngine::EXISTING_SITUATIONS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <select name="removal_action" x-model="removalAction" @change="onPrimaryChange()" class="px-2.5 py-2">
                            @foreach(\App\Services\CalculationRuleEngine::REMOVAL_ACTIONS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                        </select>
                        <select name="new_solution" x-model="newSolution" @change="applySolutionDefaults()" class="px-2.5 py-2 font-semibold">
                            <template x-for="solKey in allowedSolutions" :key="solKey"><option :value="solKey" x-text="rules.new_solutions[solKey]"></option></template>
                        </select>
                        <select name="glass_type" x-model="glassType" class="px-2.5 py-2">
                            <template x-for="[gKey, gObj] in filteredGlassTypes" :key="gKey"><option :value="gKey" x-text="gObj.label"></option></template>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <select name="glazing_bead" x-model="glazingBead" class="px-2.5 py-2">@foreach(\App\Services\CalculationRuleEngine::GLAZING_BEADS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select>
                        <select name="bottom_bead" x-model="bottomBead" class="px-2.5 py-2">@foreach(\App\Services\CalculationRuleEngine::BOTTOM_BEADS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select>
                        <select name="cover_strip" x-model="coverStrip" class="px-2.5 py-2">@foreach(\App\Services\CalculationRuleEngine::COVER_STRIPS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select>
                        <select name="ventilation_grille" x-model="ventilationGrille" class="px-2.5 py-2">@foreach(\App\Services\CalculationRuleEngine::VENTILATION_GRILLES as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <input type="number" name="quantity" x-model.number="quantity" min="1" required placeholder="Aantal" class="px-2.5 py-2">
                        <input type="number" name="width_mm" x-model.number="widthMm" min="150" required placeholder="Breedte mm" class="px-2.5 py-2">
                        <input type="number" name="height_mm" x-model.number="heightMm" min="150" required placeholder="Hoogte mm" class="px-2.5 py-2">
                    </div>
                    <input type="hidden" name="measurement_status" value="calculatiemaat">
                    <p x-show="allowedSolutions.length === 0" class="text-red-600">Combinatie niet toegestaan.</p>
                    <p x-show="safetyWarning" x-text="safetyWarning" class="text-red-600"></p>
                    <div class="flex items-center justify-between pt-1">
                        <span class="text-zinc-500 tabular-nums">Factuur: <strong x-text="billingArea.toFixed(2) + ' m²'"></strong></span>
                        <button type="submit" :disabled="allowedSolutions.length === 0" class="fi-btn-primary px-4 py-2 disabled:opacity-40">Opslaan</button>
                    </div>
                </form>
            </div>

            <div class="divide-y divide-zinc-100">
                @forelse($project->elements as $el)
                    <div class="px-6 py-3.5" x-data="{ editing: false }">
                        <div class="flex items-center justify-between gap-4 text-sm">
                            <div class="min-w-0">
                                <span class="font-semibold">{{ $el->element_code }}</span>
                                <span class="text-zinc-600">· {{ $el->quantity }}× {{ \App\Services\CalculationRuleEngine::ELEMENT_TYPES[$el->element_type] ?? $el->element_type }}, {{ $el->width_mm }} × {{ $el->height_mm }} mm</span>
                                <div class="text-xs text-zinc-400 truncate">{{ $el->facade_location }} · {{ \App\Services\CalculationRuleEngine::GLASS_TYPES[$el->glass_type]['label'] ?? $el->glass_type }}</div>
                            </div>
                            <div class="flex items-center gap-4 shrink-0">
                                <span class="tabular-nums text-zinc-700">€ {{ number_format((float) $el->line_total_excl_vat, 0, ',', '.') }}</span>
                                <button @click="editing = !editing" class="text-xs text-gcn-green-darker hover:underline cursor-pointer">Wijzig</button>
                                <form action="{{ route('projects.elements.destroy', [$project, $el]) }}" method="POST" onsubmit="return confirm('Verwijderen?')">@csrf @method('DELETE')<button class="text-xs text-zinc-400 hover:text-red-600 cursor-pointer">Verwijder</button></form>
                            </div>
                        </div>
                        @if($el->requires_reconfirmation)
                            <form action="{{ route('projects.elements.reconfirm', [$project, $el]) }}" method="POST" class="mt-2 flex items-center justify-between text-xs bg-red-50 text-red-800 px-3 py-2 rounded-lg">
                                @csrf <span>Opnieuw bevestigen: {{ $el->reconfirmation_reason }}</span><button class="font-semibold underline cursor-pointer">Bevestig</button>
                            </form>
                        @endif
                        <form x-show="editing" x-cloak action="{{ route('projects.elements.update', [$project, $el]) }}" method="POST" class="mt-3 p-4 rounded-lg bg-zinc-50 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            @csrf @method('PUT')
                            <select name="facade_location" class="px-2 py-1.5">@foreach(['Voorgevel', 'Achtergevel', 'Zijgevel links', 'Zijgevel rechts', 'Dak'] as $loc)<option @selected($el->facade_location === $loc)>{{ $loc }}</option>@endforeach</select>
                            <select name="floor_level" class="px-2 py-1.5">@foreach(['Begane grond', '1e verdieping', '2e verdieping', '3e verdieping+'] as $fl)<option @selected($el->floor_level === $fl)>{{ $fl }}</option>@endforeach</select>
                            <select name="element_type" class="px-2 py-1.5">@foreach(\App\Services\CalculationRuleEngine::ELEMENT_TYPES as $k => $lbl)<option value="{{ $k }}" @selected($el->element_type === $k)>{{ $lbl }}</option>@endforeach</select>
                            <select name="existing_situation" class="px-2 py-1.5">@foreach(\App\Services\CalculationRuleEngine::EXISTING_SITUATIONS as $k => $lbl)<option value="{{ $k }}" @selected($el->existing_situation === $k)>{{ $lbl }}</option>@endforeach</select>
                            <select name="removal_action" class="px-2 py-1.5">@foreach(\App\Services\CalculationRuleEngine::REMOVAL_ACTIONS as $k => $lbl)<option value="{{ $k }}" @selected($el->removal_action === $k)>{{ $lbl }}</option>@endforeach</select>
                            <select name="new_solution" class="px-2 py-1.5">@foreach(\App\Services\CalculationRuleEngine::NEW_SOLUTIONS as $k => $lbl)<option value="{{ $k }}" @selected($el->new_solution === $k)>{{ $lbl }}</option>@endforeach</select>
                            <select name="glass_type" class="px-2 py-1.5 sm:col-span-2">@foreach(\App\Services\CalculationRuleEngine::GLASS_TYPES as $k => $g)<option value="{{ $k }}" @selected($el->glass_type === $k)>{{ $g['label'] }}</option>@endforeach</select>
                            <select name="glazing_bead" class="px-2 py-1.5">@foreach(\App\Services\CalculationRuleEngine::GLAZING_BEADS as $k => $lbl)<option value="{{ $k }}" @selected($el->glazing_bead === $k)>{{ $lbl }}</option>@endforeach</select>
                            <select name="bottom_bead" class="px-2 py-1.5">@foreach(\App\Services\CalculationRuleEngine::BOTTOM_BEADS as $k => $lbl)<option value="{{ $k }}" @selected($el->bottom_bead === $k)>{{ $lbl }}</option>@endforeach</select>
                            <select name="cover_strip" class="px-2 py-1.5">@foreach(\App\Services\CalculationRuleEngine::COVER_STRIPS as $k => $lbl)<option value="{{ $k }}" @selected($el->cover_strip === $k)>{{ $lbl }}</option>@endforeach</select>
                            <select name="ventilation_grille" class="px-2 py-1.5">@foreach(\App\Services\CalculationRuleEngine::VENTILATION_GRILLES as $k => $lbl)<option value="{{ $k }}" @selected($el->ventilation_grille === $k)>{{ $lbl }}</option>@endforeach</select>
                            <input type="number" name="quantity" value="{{ $el->quantity }}" min="1" class="px-2 py-1.5">
                            <input type="number" name="width_mm" value="{{ $el->width_mm }}" min="150" class="px-2 py-1.5">
                            <input type="number" name="height_mm" value="{{ $el->height_mm }}" min="150" class="px-2 py-1.5">
                            <button type="submit" class="fi-btn-primary py-1.5">Opslaan</button>
                        </form>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-zinc-400">Nog geen elementen.</div>
                @endforelse
            </div>
        </div>

        <div class="space-y-6">
            <div class="fi-section p-6">
                <h3 class="font-semibold mb-3">Begroting</h3>
                <dl class="space-y-1.5 text-sm tabular-nums">
                    <div class="flex justify-between text-zinc-500"><dt>Materiaal</dt><dd>€ {{ number_format($totals['subtotal_material'], 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between text-zinc-500"><dt>Arbeid</dt><dd>€ {{ number_format($totals['subtotal_labor'], 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between text-zinc-500"><dt>Reis &amp; materieel</dt><dd>€ {{ number_format($totals['travel_cost'] + $totals['equipment_cost'], 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between text-zinc-500"><dt>Marge</dt><dd>€ {{ number_format($totals['margin_amount'], 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between text-zinc-500"><dt>BTW</dt><dd>€ {{ number_format($totals['vat_9_amount'] + $totals['vat_21_amount'], 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between pt-3 mt-2 border-t border-zinc-100 text-base font-bold"><dt>Totaal</dt><dd>€ {{ number_format($totals['total_incl_vat'], 0, ',', '.') }}</dd></div>
                </dl>
            </div>

            <div class="fi-section p-6 space-y-3">
                <h3 class="font-semibold">Versies</h3>
                @foreach($project->versions as $ver)
                    <div class="flex justify-between text-sm">
                        <span>v{{ $ver->version_number }} @if($ver->is_approved)<span class="fi-badge fi-badge-success ml-1">Akkoord</span>@endif</span>
                        <a href="{{ route('projects.print-offer', [$project, $ver]) }}" target="_blank" class="text-gcn-green-darker hover:underline">PDF</a>
                    </div>
                @endforeach
                <form action="{{ route('projects.versions.store', $project) }}" method="POST" class="pt-3 border-t border-zinc-100 space-y-2 text-xs">
                    @csrf
                    <input type="text" name="label" required placeholder="Nieuwe versie" class="w-full px-3 py-2">
                    <label class="flex items-center gap-2 text-zinc-500"><input type="checkbox" name="approve" value="1"> Goedkeuren</label>
                    <button type="submit" class="fi-btn-dark w-full py-2">Vastleggen</button>
                </form>
            </div>
        </div>
    </div>

    {{-- MATEN --}}
    <div x-show="activeTab === 'werkvoorbereiding'" x-cloak class="fi-section overflow-hidden">
        <div class="px-6 py-4 flex items-center justify-between">
            <h3 class="font-semibold">Bestelmaten <span class="text-zinc-400 font-normal text-sm">{{ $confirmedCount }}/{{ $totalElementsCount }}</span></h3>
            <form action="{{ route('orders.generate', $project) }}" method="POST" class="flex items-center gap-2">
                @csrf
                <input type="hidden" name="requested_delivery_date" value="{{ now()->addDays(7)->format('Y-m-d') }}">
                <button type="submit" class="fi-btn-primary px-3.5 py-1.5 text-xs">Bestelvoorstel</button>
            </form>
        </div>
        <div class="divide-y divide-zinc-100 border-t border-zinc-100">
            @foreach($project->elements as $el)
                <div class="px-6 py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm">
                    <div>
                        <span class="font-semibold">{{ $el->element_code }}</span>
                        <span class="text-zinc-500">· {{ $el->quantity }}× {{ $el->width_mm }} × {{ $el->height_mm }} mm</span>
                        <span class="fi-badge ml-2 {{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'fi-badge-success' : ($el->measurement_status === 'indicatief_foto' ? 'fi-badge-warning' : 'fi-badge-gray') }}">{{ $el->measurementStatusMeta()['label'] }}</span>
                    </div>
                    <form action="{{ route('projects.elements.confirm-measurement', [$project, $el]) }}" method="POST" class="flex items-center gap-2 text-xs">
                        @csrf
                        <input type="number" name="order_width_mm" value="{{ $el->order_width_mm ?? max(150, $el->width_mm - 6) }}" class="w-20 px-2 py-1.5" required>
                        <span class="text-zinc-300">×</span>
                        <input type="number" name="order_height_mm" value="{{ $el->order_height_mm ?? max(150, $el->height_mm - 6) }}" class="w-20 px-2 py-1.5" required>
                        <button type="submit" class="fi-btn-dark px-3 py-1.5">{{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'Opnieuw' : 'Bevestig' }}</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    {{-- BESTELLINGEN --}}
    <div x-show="activeTab === 'bestellingen'" x-cloak class="space-y-4">
        @forelse($project->supplierOrders as $order)
            @include('orders.partials.order-card', ['order' => $order])
        @empty
            <div class="fi-section p-10 text-center text-sm text-zinc-400">Nog geen bestellingen.</div>
        @endforelse
    </div>

    {{-- UITVOERING --}}
    <div x-show="activeTab === 'uitvoering'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="fi-section p-6">
            <h3 class="font-semibold mb-3">Nacalculatie</h3>
            <dl class="space-y-1.5 text-sm tabular-nums text-zinc-500">
                <div class="flex justify-between"><dt>Uren</dt><dd>{{ number_format($nacalculatie['actual_hours'], 1, ',', '.') }} / {{ number_format($nacalculatie['budget_hours'], 1, ',', '.') }}</dd></div>
                <div class="flex justify-between"><dt>Meerwerk</dt><dd>€ {{ number_format($nacalculatie['extra_work_revenue'], 0, ',', '.') }}</dd></div>
                <div class="flex justify-between pt-3 mt-2 border-t border-zinc-100 text-base font-bold text-zinc-900"><dt>Marge</dt><dd>{{ $nacalculatie['actual_margin_pct'] }}%</dd></div>
            </dl>
        </div>
        <div class="fi-section p-6">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-semibold">Registraties</h3>
                <a href="{{ route('execution.index', ['project_id' => $project->id]) }}" class="text-sm text-gcn-green-darker hover:underline">Openen</a>
            </div>
            <div class="space-y-2 text-sm">
                @forelse($project->executionLogs as $log)
                    <div class="flex justify-between"><span class="text-zinc-600">{{ \App\Models\ExecutionLog::TYPES[$log->log_type] ?? $log->log_type }} · {{ $log->user?->name }}</span><span class="text-zinc-400">{{ $log->work_date->format('d-m') }}</span></div>
                @empty
                    <p class="text-zinc-400">Nog niets geregistreerd.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ROBAWS --}}
    <div x-show="activeTab === 'robaws'" x-cloak class="fi-section p-6 space-y-4">
        <div class="flex flex-wrap gap-2">
            @foreach(['offerte' => 'Offerte', 'project' => 'Project', 'inkoop' => 'Inkoop', 'uren' => 'Uren'] as $eType => $eLbl)
                <form action="{{ route('robaws.sync') }}" method="POST">@csrf
                    <input type="hidden" name="project_id" value="{{ $project->id }}"><input type="hidden" name="entity_type" value="{{ $eType }}">
                    <button type="submit" class="fi-btn-secondary px-3 py-1.5 text-xs">Sync {{ $eLbl }}</button>
                </form>
            @endforeach
        </div>
        <div class="space-y-2 text-sm">
            @forelse($project->robawsSyncLogs as $sLog)
                <div class="flex items-center justify-between">
                    <span class="text-zinc-600">{{ ucfirst($sLog->entity_type) }} <span class="text-zinc-400">{{ $sLog->robaws_reference }}</span></span>
                    @if($sLog->status === 'fout')
                        <form action="{{ route('robaws.retry', $sLog) }}" method="POST">@csrf<button class="fi-badge fi-badge-danger cursor-pointer">Opnieuw proberen</button></form>
                    @else
                        <span class="fi-badge fi-badge-success">Gesynchroniseerd</span>
                    @endif
                </div>
            @empty
                <p class="text-zinc-400">Nog niet gesynchroniseerd.</p>
            @endforelse
        </div>
    </div>
</div>

<script>
function elementRuleForm(rules, minBillingM2, windZone, buildingHeightM) {
    return {
        rules, minBillingM2, windZone, buildingHeightM,
        elementType: 'kozijn', existingSituation: 'enkel_glas', removalAction: 'geen', newSolution: 'voorzetraam',
        glassType: 'voorzet_enkel_4', glazingBead: 'alu_kliklijst', bottomBead: 'geen',
        coverStrip: 'geen', ventilationGrille: 'geen', floorLevel: 'Begane grond',
        quantity: 1, widthMm: 620, heightMm: 780,
        get allowedSolutions() { return (this.rules.allowed_matrix[this.elementType] || {})[this.removalAction] || []; },
        get filteredGlassTypes() {
            const entries = Object.entries(this.rules.glass_types);
            return this.newSolution === 'voorzetraam' ? entries.filter(([k]) => k.startsWith('voorzet_')) : entries.filter(([k]) => !k.startsWith('voorzet_'));
        },
        get paneArea() { return (Number(this.widthMm || 0) / 1000) * (Number(this.heightMm || 0) / 1000); },
        get minPerPane() { const g = this.rules.glass_types[this.glassType]; return (g && g.is_insulating) ? this.minBillingM2 : 0.50; },
        get billingArea() { return Math.max(this.paneArea, this.minPerPane) * Math.max(1, Number(this.quantity || 1)); },
        get safetyWarning() {
            const g = this.rules.glass_types[this.glassType];
            if (!g) return '';
            const needsSafety = this.elementType === 'deur' || this.elementType === 'schuifpui'
                || (this.floorLevel !== 'Begane grond' && (this.heightMm >= 1600 || this.paneArea >= 2.2))
                || (this.windZone === 'I' && (this.buildingHeightM >= 10 || this.paneArea >= 2.0));
            return (needsSafety && !g.is_safety) ? 'Veiligheidsglas vereist.' : '';
        },
        onExistingChange() {
            if (this.existingSituation === 'geen_glas') this.removalAction = 'geen';
            else if (this.existingSituation === 'enkel_glas') this.removalAction = 'enkel_verwijderen';
            else this.removalAction = 'isolatie_verwijderen';
            this.onPrimaryChange();
        },
        onPrimaryChange() {
            const allowed = this.allowedSolutions;
            if (allowed.length > 0 && !allowed.includes(this.newSolution)) this.newSolution = allowed[0];
            this.applySolutionDefaults();
        },
        applySolutionDefaults() {
            if (this.newSolution === 'voorzetraam') {
                this.glassType = this.elementType === 'deur' ? 'voorzet_gelaagd_331' : 'voorzet_enkel_4';
                this.glazingBead = 'alu_kliklijst'; this.bottomBead = 'geen'; this.coverStrip = 'geen'; this.ventilationGrille = 'geen';
            } else if (this.newSolution === 'nieuw_uitzetraam') {
                this.glassType = 'hrpp_std'; this.glazingBead = 'hardhout_afgelakt'; this.bottomBead = 'neuslat_alu'; this.coverStrip = 'geen'; this.ventilationGrille = 'ducotop_60';
            } else {
                this.glassType = (this.elementType === 'deur' || this.elementType === 'schuifpui') ? 'hrpp_331_331' : 'hrpp_std';
                this.glazingBead = 'meranti_gegrond'; this.bottomBead = 'neuslat_alu';
                this.coverStrip = this.removalAction === 'stopverf_uitkappen' ? 'opdeklat_22x45' : 'geen';
            }
        }
    };
}
</script>
@endsection
