@extends('layouts.app')

@section('title', $project->calculation_number.' — '.$project->title)
@section('header', $project->calculation_number.' (v'.$project->active_version_number.')')

@section('content')
@php
    $mat = $project->materialStatusSummary();
    $confirmedCount = $project->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
    $totalElementsCount = $project->elements->count();
    $allMeasurementsConfirmed = $totalElementsCount > 0 && $confirmedCount === $totalElementsCount;
@endphp

<div class="space-y-6"
     x-data="{
         activeTab: '{{ $activeTab }}',
         switchTab(t) {
             this.activeTab = t;
             try {
                 const url = new URL(window.location);
                 url.searchParams.set('tab', t);
                 window.history.replaceState({}, '', url);
             } catch (e) {}
         }
     }">
    {{-- Projectkop met alle 9 verplichte projectvelden uit §3 + Directe Proces-Stepper --}}
    <div class="apple-card p-6 space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="px-2.5 py-0.5 rounded-lg bg-gcn-canvas text-xs font-bold text-gcn-slate tabular-nums">
                        {{ $project->calculation_number }}
                    </span>
                    <h2 class="text-xl font-bold text-gcn-slate">{{ $project->title }}</h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-gcn-surface border border-gcn-border text-gcn-slate">
                        <span class="w-1.5 h-1.5 rounded-full {{ in_array($project->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'bg-gcn-green' : 'bg-gcn-ice' }}"></span>
                        {{ $project->statusMeta()['label'] }}
                    </span>
                </div>
                <p class="text-xs text-gcn-muted mt-1.5">
                    Prijslijst: <strong class="text-gcn-slate">{{ $project->priceList->code }}</strong> (ingangsdatum {{ $project->priceList->effective_from->format('d-m-Y') }})
                    @if($project->robaws_project_id) • Robaws Project: <strong class="text-gcn-slate font-mono">{{ $project->robaws_project_id }}</strong> @endif
                    @if($project->robaws_offer_id) • Robaws Offerte: <strong class="text-gcn-slate font-mono">{{ $project->robaws_offer_id }}</strong> @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('projects.print-offer', $project) }}" target="_blank"
                   class="btn-apple-secondary px-3.5 py-2 text-xs">
                    Offerte PDF
                </a>
                @if(! $project->work_package_generated_at)
                    <form action="{{ route('projects.work-package.generate', $project) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-apple-primary px-4 py-2 text-xs">
                            Opdracht & Werkpakket aanmaken →
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- De 9 projectgegevens uit §3 overzichtelijk op één rustige rij --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 p-3.5 rounded-xl bg-gcn-surface border border-gcn-border/75 text-xs">
            <div>
                <span class="text-gcn-muted block text-[11px]">Klant</span>
                <strong class="text-gcn-slate font-semibold">{{ $project->customer->name }}</strong>
            </div>
            <div>
                <span class="text-gcn-muted block text-[11px]">Adres & Afstand</span>
                <strong class="text-gcn-slate font-semibold">{{ $project->site_address }}, {{ $project->site_city }} ({{ $project->distance_km }} km)</strong>
            </div>
            <div>
                <span class="text-gcn-muted block text-[11px]">Datum & Calculatienr.</span>
                <strong class="text-gcn-slate font-semibold tabular-nums">{{ $project->calculation_date->format('d-m-Y') }} • {{ $project->calculation_number }}</strong>
            </div>
            <div>
                <span class="text-gcn-muted block text-[11px]">Actieve versie</span>
                <strong class="text-gcn-slate font-semibold">v{{ $project->active_version_number }} ({{ $project->versions->count() }} versies)</strong>
            </div>
            <div>
                <span class="text-gcn-muted block text-[11px]">Objecttype (BTW)</span>
                <strong class="text-gcn-slate font-semibold">{{ explode(' — ', \App\Models\Project::OBJECT_TYPES[$project->object_type] ?? $project->object_type)[0] }}</strong>
            </div>
            <div>
                <span class="text-gcn-muted block text-[11px]">Windlast & Hoogte</span>
                <strong class="text-gcn-slate font-semibold">Gebied {{ $project->wind_zone }} • {{ $project->building_height_m }} m</strong>
            </div>
        </div>

        {{-- Soepele 5-staps Proces-Tabs (schakelt direct zonder pagina-herlaad!) --}}
        @php
            $tabs = [
                'calculatie' => [
                    'step' => '1',
                    'title' => 'Calculatie & Opname',
                    'badge' => $project->elements->sum('quantity').' ruiten',
                    'done' => $totalElementsCount > 0,
                ],
                'werkvoorbereiding' => [
                    'step' => '2',
                    'title' => 'Werkvoorbereiding & Maten',
                    'badge' => $confirmedCount.'/'.$totalElementsCount.' gecontroleerd',
                    'done' => $allMeasurementsConfirmed,
                ],
                'bestellingen' => [
                    'step' => '3',
                    'title' => 'Bestellingen',
                    'badge' => $project->supplierOrders->count().' orders',
                    'done' => $project->supplierOrders->isNotEmpty(),
                ],
                'uitvoering' => [
                    'step' => '4',
                    'title' => 'Uitvoering & Nacalculatie',
                    'badge' => $project->executionLogs->count().' logs',
                    'done' => $project->status === 'gereed',
                ],
                'robaws' => [
                    'step' => '5',
                    'title' => 'Robaws & Historie',
                    'badge' => $project->robaws_project_id ?: 'Sync',
                    'done' => (bool) $project->robaws_project_id,
                ],
            ];
        @endphp
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 pt-1">
            @foreach($tabs as $tKey => $tMeta)
                <a href="{{ route('projects.show', ['project' => $project, 'tab' => $tKey]) }}"
                   @click.prevent="switchTab('{{ $tKey }}')"
                   :class="activeTab === '{{ $tKey }}'
                       ? 'bg-white border-gcn-green-border shadow-[0_2px_10px_rgba(28,25,23,0.06)] text-gcn-slate'
                       : 'bg-gcn-canvas/65 border-gcn-border/70 text-gcn-slate-light hover:bg-white/80 hover:text-gcn-slate'"
                   class="group flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl border text-xs transition cursor-pointer">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span :class="activeTab === '{{ $tKey }}' ? 'bg-gcn-green-dark text-white' : '{{ $tMeta['done'] ? 'bg-gcn-green-soft text-gcn-green-darker' : 'bg-white text-gcn-muted' }}'"
                              class="w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0 transition">
                            {{ $tMeta['done'] ? '✓' : $tMeta['step'] }}
                        </span>
                        <div class="min-w-0">
                            <div class="font-semibold truncate">{{ $tMeta['title'] }}</div>
                            <div class="text-[10.5px] text-gcn-muted truncate">{{ $tMeta['badge'] }}</div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Impactmelding bij wijzigingen na opdracht (§4: gevolgen voor kosten, bestelling en planning) --}}
    @if($postOrderImpact && $postOrderImpact['has_changes'])
        <div class="rounded-2xl bg-amber-50/90 border border-amber-200 p-5 text-xs text-amber-950 space-y-2.5 shadow-xs">
            <div class="font-semibold flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center text-[11px]">!</span>
                <span>Wijziging na opdracht gedetecteerd (t.o.v. goedgekeurde offerteversie v{{ $postOrderImpact['approved_version_number'] }})</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="p-3 rounded-xl bg-white border border-amber-200/80">
                    <span class="text-gcn-muted block">1. Gevolgen voor kosten</span>
                    <strong class="tabular-nums text-sm mt-0.5 block">{{ $postOrderImpact['cost_delta'] >= 0 ? '+' : '' }}€ {{ number_format($postOrderImpact['cost_delta'], 2, ',', '.') }} excl. BTW ({{ $postOrderImpact['m2_delta'] >= 0 ? '+' : '' }}{{ $postOrderImpact['m2_delta'] }} m²)</strong>
                </div>
                <div class="p-3 rounded-xl bg-white border border-amber-200/80">
                    <span class="text-gcn-muted block">2. Gevolgen voor bestelling</span>
                    <strong class="mt-0.5 block">{{ $postOrderImpact['order_impact'] }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-white border border-amber-200/80">
                    <span class="text-gcn-muted block">3. Gevolgen voor planning ({{ $postOrderImpact['hours_delta'] >= 0 ? '+' : '' }}{{ $postOrderImpact['hours_delta'] }} uur)</span>
                    <strong class="mt-0.5 block">{{ $postOrderImpact['planning_impact'] }}</strong>
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== TAB 1: CALCULATIE & OPNAME ==================== --}}
    <div x-show="activeTab === 'calculatie'" x-transition.opacity.duration.150ms class="space-y-6">
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6" x-data="{ showAddElement: {{ $project->elements->isEmpty() ? 'true' : 'false' }}, showSettings: false }">
            <div class="xl:col-span-2 space-y-5">
                <div class="apple-card overflow-hidden">
                    <div class="px-6 py-4 border-b border-gcn-border/80 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-gcn-slate text-sm">Opgenomen elementen ({{ $project->elements->sum('quantity') }} ruiten)</h3>
                            <p class="text-xs text-gcn-muted tabular-nums mt-0.5">
                                Werkelijke oppervlakte: <strong>{{ number_format($totals['total_actual_m2'], 3, ',', '.') }} m²</strong> •
                                Factuuroppervlakte: <strong class="text-gcn-green-darker">{{ number_format($totals['total_billing_m2'], 3, ',', '.') }} m²</strong>
                                (min. {{ number_format((float) $project->priceList->min_billing_area_m2, 2, ',', '.') }} m² per isolatieruit)
                            </p>
                        </div>
                        <button @click="showAddElement = !showAddElement" class="btn-apple-primary px-3.5 py-2 text-xs">
                            <span x-text="showAddElement ? 'Sluiten ✕' : '+ Element / ruit opnemen'"></span>
                        </button>
                    </div>

                    {{-- Uitklapbaar Element Opname Formulier met LIVE Visuele Ruit-Preview --}}
                    <div x-show="showAddElement" x-cloak x-transition class="p-6 bg-gcn-surface border-b border-gcn-border"
                         x-data="elementRuleForm(@js($clientRules), {{ (float) $project->priceList->min_billing_area_m2 }}, '{{ $project->wind_zone }}', {{ (float) $project->building_height_m }})">
                        <form action="{{ route('projects.elements.store', $project) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                <div>
                                    <label class="block text-gcn-muted mb-1">Ligging / Gevel</label>
                                    <select name="facade_location" class="w-full border border-gcn-border bg-white px-2.5 py-2">
                                        <option>Voorgevel</option><option>Achtergevel</option><option>Zijgevel links</option><option>Zijgevel rechts</option><option>Dak</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-gcn-muted mb-1">Verdieping</label>
                                    <select name="floor_level" x-model="floorLevel" class="w-full border border-gcn-border bg-white px-2.5 py-2">
                                        <option>Begane grond</option><option>1e verdieping</option><option>2e verdieping</option><option>3e verdieping+</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-gcn-muted mb-1">Kozijn / Raam / Deur</label>
                                    <select name="element_type" x-model="elementType" @change="onPrimaryChange()" class="w-full border border-gcn-border bg-white px-2.5 py-2 font-medium">
                                        @foreach(\App\Services\CalculationRuleEngine::ELEMENT_TYPES as $k => $lbl)
                                            <option value="{{ $k }}">{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-gcn-muted mb-1">Bestaande situatie</label>
                                    <select name="existing_situation" x-model="existingSituation" @change="onExistingChange()" class="w-full border border-gcn-border bg-white px-2.5 py-2">
                                        @foreach(\App\Services\CalculationRuleEngine::EXISTING_SITUATIONS as $k => $lbl)
                                            <option value="{{ $k }}">{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                <div>
                                    <label class="block text-gcn-muted mb-1">Verwijderen</label>
                                    <select name="removal_action" x-model="removalAction" @change="onPrimaryChange()" class="w-full border border-gcn-border bg-white px-2.5 py-2 font-medium">
                                        @foreach(\App\Services\CalculationRuleEngine::REMOVAL_ACTIONS as $k => $lbl)
                                            <option value="{{ $k }}">{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-gcn-muted mb-1">Nieuwe situatie (afhankelijke keuzelijst)</label>
                                    <select name="new_solution" x-model="newSolution" @change="applySolutionDefaults()" class="w-full border border-gcn-green-border bg-gcn-green-soft px-2.5 py-2 font-semibold text-gcn-slate">
                                        <template x-for="solKey in allowedSolutions" :key="solKey">
                                            <option :value="solKey" x-text="rules.new_solutions[solKey]"></option>
                                        </template>
                                    </select>
                                    <p x-show="ruleHint" x-text="ruleHint" class="mt-1 text-[11px] text-gcn-green-darker"></p>
                                    <p x-show="allowedSolutions.length === 0" class="mt-1 text-[11px] text-red-600 font-medium">Ongeldige combinatie geblokkeerd — kies eerst glas verwijderen.</p>
                                </div>
                                <div>
                                    <label class="block text-gcn-muted mb-1">Glaskeuze (windlast & veiligheid)</label>
                                    <select name="glass_type" x-model="glassType" class="w-full border border-gcn-border bg-white px-2.5 py-2">
                                        <template x-for="[gKey, gObj] in filteredGlassTypes" :key="gKey">
                                            <option :value="gKey" x-text="gObj.label"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                <div>
                                    <label class="block text-gcn-muted mb-1">Glaslatten</label>
                                    <select name="glazing_bead" x-model="glazingBead" class="w-full border border-gcn-border bg-white px-2.5 py-2">
                                        @foreach(\App\Services\CalculationRuleEngine::GLAZING_BEADS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-gcn-muted mb-1">Onderlatten</label>
                                    <select name="bottom_bead" x-model="bottomBead" class="w-full border border-gcn-border bg-white px-2.5 py-2">
                                        @foreach(\App\Services\CalculationRuleEngine::BOTTOM_BEADS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-gcn-muted mb-1">Opdeklatten</label>
                                    <select name="cover_strip" x-model="coverStrip" class="w-full border border-gcn-border bg-white px-2.5 py-2">
                                        @foreach(\App\Services\CalculationRuleEngine::COVER_STRIPS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-gcn-muted mb-1">Ventilatieroosters</label>
                                    <select name="ventilation_grille" x-model="ventilationGrille" class="w-full border border-gcn-border bg-white px-2.5 py-2">
                                        @foreach(\App\Services\CalculationRuleEngine::VENTILATION_GRILLES as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Maten + Live Visuele Ruit-Tekening --}}
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center p-4 rounded-xl bg-white border border-gcn-border">
                                <div class="md:col-span-2 space-y-3">
                                    <div class="grid grid-cols-3 gap-3 text-xs">
                                        <div>
                                            <label class="block text-gcn-muted mb-1">Aantal</label>
                                            <input type="number" name="quantity" x-model.number="quantity" min="1" required class="w-full border border-gcn-border bg-white px-2.5 py-2 tabular-nums font-semibold">
                                        </div>
                                        <div>
                                            <label class="block text-gcn-muted mb-1">Breedte (mm)</label>
                                            <input type="number" name="width_mm" x-model.number="widthMm" min="150" required class="w-full border border-gcn-border bg-white px-2.5 py-2 tabular-nums font-semibold">
                                        </div>
                                        <div>
                                            <label class="block text-gcn-muted mb-1">Hoogte (mm)</label>
                                            <input type="number" name="height_mm" x-model.number="heightMm" min="150" required class="w-full border border-gcn-border bg-white px-2.5 py-2 tabular-nums font-semibold">
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                        <div>
                                            <label class="block text-gcn-muted mb-1">Maatstatus</label>
                                            <select name="measurement_status" class="w-full border border-gcn-border bg-white px-2.5 py-2">
                                                <option value="calculatiemaat">Calculatiemaat (opgenomen)</option>
                                                <option value="indicatief_foto">Indicatieve fotomaat (nooit automatisch bestelmaat)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-gcn-muted mb-1">Opnamenotitie / Fotoreferentie</label>
                                            <input type="text" name="photo_reference_note" placeholder="Bijv. Bovenlicht glas-in-lood" class="w-full border border-gcn-border bg-white px-2.5 py-2">
                                        </div>
                                    </div>
                                    <div class="text-xs">
                                        <label class="block text-gcn-muted mb-1">Relevante foto bij element (optioneel)</label>
                                        <input type="file" name="photo" accept="image/*" class="w-full text-xs text-gcn-muted">
                                    </div>
                                </div>

                                {{-- Live Ruit- & Kozijn-Visualizer --}}
                                <div class="flex flex-col items-center justify-center p-3 rounded-xl bg-gcn-canvas/70 border border-gcn-border/80 text-center">
                                    <div class="text-[10.5px] font-semibold text-gcn-muted mb-2" x-text="quantity + '× ' + (widthMm || 0) + ' × ' + (heightMm || 0) + ' mm'"></div>
                                    <div class="relative flex items-center justify-center w-28 h-28">
                                        <div class="relative rounded-md border-4 border-gcn-slate bg-gradient-to-br from-sky-100/80 via-white to-sky-50/90 shadow-inner flex flex-col justify-between overflow-hidden transition-all duration-150"
                                             :style="`width: ${Math.min(100, Math.max(38, Math.round((widthMm / Math.max(widthMm, heightMm, 1)) * 100)))}px; height: ${Math.min(100, Math.max(38, Math.round((heightMm / Math.max(widthMm, heightMm, 1)) * 100)))}px;`">
                                            <div x-show="ventilationGrille !== 'geen'" class="h-2.5 w-full bg-gcn-slate/80 border-b border-white/50 flex items-center justify-center text-[7px] text-white font-bold tracking-wider">ROOSTER</div>
                                            <div class="flex-1 flex items-center justify-center text-[9px] font-semibold text-gcn-slate-light tabular-nums px-1" x-text="paneArea.toFixed(2) + ' m²'"></div>
                                            <div x-show="bottomBead !== 'geen'" class="h-1.5 w-full bg-gcn-green-dark/80"></div>
                                        </div>
                                    </div>
                                    <div class="mt-2 text-[11px] tabular-nums">
                                        <span class="text-gcn-muted">Factuur:</span>
                                        <strong class="text-gcn-green-darker" x-text="billingArea.toFixed(3) + ' m²'"></strong>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-gcn-border text-xs">
                                <div class="text-gcn-slate-light tabular-nums">
                                    Werkelijke opp.: <strong x-text="actualArea.toFixed(3) + ' m²'"></strong> →
                                    Factuuroppervlakte: <strong class="text-gcn-green-darker" x-text="billingArea.toFixed(3) + ' m²'"></strong>
                                    <span x-show="minApplied" class="text-amber-700 ml-1 font-medium">(min. {{ number_format((float) $project->priceList->min_billing_area_m2, 2, ',', '.') }} m²/ruit toegepast)</span>
                                    <span x-show="safetyWarning" class="block text-red-600 font-medium mt-0.5" x-text="safetyWarning"></span>
                                </div>
                                <button type="submit" :disabled="allowedSolutions.length === 0"
                                        class="btn-apple-primary px-4 py-2 disabled:opacity-40">
                                    Element opslaan
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Elementen rijen --}}
                    <div class="divide-y divide-gcn-border/70">
                        @forelse($project->elements as $el)
                            @php
                                $glassSpec = \App\Services\CalculationRuleEngine::GLASS_TYPES[$el->glass_type] ?? ['label' => $el->glass_type];
                                $minApplied = $el->billing_area_m2 > ($el->actual_area_m2 + 0.001);
                            @endphp
                            <div class="px-6 py-4 space-y-2 hover:bg-gcn-surface/60 transition" x-data="{ editing: false }">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2 text-sm">
                                            <span class="px-2 py-0.5 rounded-md bg-gcn-canvas font-bold text-gcn-slate text-xs">{{ $el->element_code }}</span>
                                            <span class="font-semibold text-gcn-slate">
                                                {{ $el->quantity }}× {{ \App\Services\CalculationRuleEngine::ELEMENT_TYPES[$el->element_type] ?? $el->element_type }}
                                                ({{ \App\Services\CalculationRuleEngine::EXISTING_SITUATIONS[$el->existing_situation] ?? $el->existing_situation }} → {{ \App\Services\CalculationRuleEngine::NEW_SOLUTIONS[$el->new_solution] ?? $el->new_solution }})
                                            </span>
                                            <span class="text-xs px-2.5 py-0.5 rounded-full border {{ $el->measurement_status === 'indicatief_foto' ? 'text-amber-800 border-amber-300 bg-amber-50' : ($el->measurement_status === 'bestelmaat_gecontroleerd' ? 'text-gcn-green-darker border-gcn-green-border bg-gcn-green-soft' : 'bg-gcn-canvas border-gcn-border text-gcn-slate-light') }}">
                                                {{ $el->measurementStatusMeta()['label'] }}
                                            </span>
                                        </div>
                                        <div class="text-xs text-gcn-muted">
                                            {{ $el->facade_location }}, {{ $el->floor_level }} •
                                            Verwijderen: {{ \App\Services\CalculationRuleEngine::REMOVAL_ACTIONS[$el->removal_action] ?? $el->removal_action }} •
                                            <strong class="text-gcn-slate">{{ $glassSpec['label'] }}</strong>
                                        </div>
                                        <div class="text-xs text-gcn-muted">
                                            Glaslatten: {{ \App\Services\CalculationRuleEngine::GLAZING_BEADS[$el->glazing_bead] ?? $el->glazing_bead }} •
                                            Onderlat: {{ \App\Services\CalculationRuleEngine::BOTTOM_BEADS[$el->bottom_bead] ?? $el->bottom_bead }}
                                            @if($el->cover_strip !== 'geen') • Opdeklat: {{ \App\Services\CalculationRuleEngine::COVER_STRIPS[$el->cover_strip] }} @endif
                                            @if($el->ventilation_grille !== 'geen') • <strong class="text-gcn-green-darker">Rooster: {{ \App\Services\CalculationRuleEngine::VENTILATION_GRILLES[$el->ventilation_grille] }}</strong> @endif
                                        </div>
                                        @if($el->safety_reason)
                                            <div class="text-[11px] text-gcn-slate-light">Normering: {{ $el->safety_reason }}</div>
                                        @endif
                                        @if($el->photo_reference_note || $el->photo_path)
                                            <div class="text-xs text-amber-800 flex items-center gap-2">
                                                @if($el->photo_path)
                                                    <a href="{{ asset('storage/'.$el->photo_path) }}" target="_blank" class="underline font-medium">Bekijk opnamefoto</a>
                                                @endif
                                                @if($el->photo_reference_note)
                                                    <span>{{ $el->photo_reference_note }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <div class="text-right text-xs tabular-nums shrink-0 space-y-0.5">
                                        <div class="font-bold text-gcn-slate text-sm">€ {{ number_format((float) $el->line_total_excl_vat, 2, ',', '.') }}</div>
                                        <div class="text-gcn-muted">
                                            {{ $el->width_mm }} × {{ $el->height_mm }} mm •
                                            Werkelijk {{ number_format((float) $el->actual_area_m2, 3, ',', '.') }} m² •
                                            <strong class="{{ $minApplied ? 'text-amber-700' : 'text-gcn-slate' }}">Factuur {{ number_format((float) $el->billing_area_m2, 3, ',', '.') }} m²</strong>
                                        </div>
                                        <div class="pt-1 flex justify-end gap-3">
                                            <button @click="editing = !editing" class="text-gcn-green-darker hover:underline font-medium cursor-pointer" x-text="editing ? 'Sluiten' : 'Wijzigen'"></button>
                                            <form action="{{ route('projects.elements.destroy', [$project, $el]) }}" method="POST" onsubmit="return confirm('Element verwijderen?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-gcn-muted hover:text-red-600 cursor-pointer">Verwijderen</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                @if($el->requires_reconfirmation)
                                    <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-800">
                                        <span><strong>Herbevestiging vereist (§3):</strong> {{ $el->reconfirmation_reason }}</span>
                                        <form action="{{ route('projects.elements.reconfirm', [$project, $el]) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-3 py-1 rounded-lg bg-red-700 text-white font-semibold cursor-pointer">Afhankelijke keuzes bevestigen</button>
                                        </form>
                                    </div>
                                @endif

                                {{-- Inline bewerken met duidelijke veldlabels --}}
                                <form x-show="editing" x-cloak x-transition action="{{ route('projects.elements.update', [$project, $el]) }}" method="POST"
                                      class="mt-2 p-4 rounded-xl bg-gcn-canvas border border-gcn-border grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                    @csrf @method('PUT')
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Ligging</label>
                                        <select name="facade_location" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                            @foreach(['Voorgevel', 'Achtergevel', 'Zijgevel links', 'Zijgevel rechts', 'Dak'] as $loc)<option @selected($el->facade_location === $loc)>{{ $loc }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Verdieping</label>
                                        <select name="floor_level" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                            @foreach(['Begane grond', '1e verdieping', '2e verdieping', '3e verdieping+'] as $fl)<option @selected($el->floor_level === $fl)>{{ $fl }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Kozijn/Raam/Deur</label>
                                        <select name="element_type" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                            @foreach(\App\Services\CalculationRuleEngine::ELEMENT_TYPES as $k => $lbl)<option value="{{ $k }}" @selected($el->element_type === $k)>{{ $lbl }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Bestaande situatie</label>
                                        <select name="existing_situation" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                            @foreach(\App\Services\CalculationRuleEngine::EXISTING_SITUATIONS as $k => $lbl)<option value="{{ $k }}" @selected($el->existing_situation === $k)>{{ $lbl }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Verwijderen</label>
                                        <select name="removal_action" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                            @foreach(\App\Services\CalculationRuleEngine::REMOVAL_ACTIONS as $k => $lbl)<option value="{{ $k }}" @selected($el->removal_action === $k)>{{ $lbl }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Nieuwe situatie</label>
                                        <select name="new_solution" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                            @foreach(\App\Services\CalculationRuleEngine::NEW_SOLUTIONS as $k => $lbl)<option value="{{ $k }}" @selected($el->new_solution === $k)>{{ $lbl }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="text-gcn-muted block mb-0.5">Glaskeuze</label>
                                        <select name="glass_type" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                            @foreach(\App\Services\CalculationRuleEngine::GLASS_TYPES as $k => $gObj)<option value="{{ $k }}" @selected($el->glass_type === $k)>{{ $gObj['label'] }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Glaslatten</label>
                                        <select name="glazing_bead" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                            @foreach(\App\Services\CalculationRuleEngine::GLAZING_BEADS as $k => $lbl)<option value="{{ $k }}" @selected($el->glazing_bead === $k)>{{ $lbl }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Onderlat</label>
                                        <select name="bottom_bead" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                            @foreach(\App\Services\CalculationRuleEngine::BOTTOM_BEADS as $k => $lbl)<option value="{{ $k }}" @selected($el->bottom_bead === $k)>{{ $lbl }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Opdeklat</label>
                                        <select name="cover_strip" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                            @foreach(\App\Services\CalculationRuleEngine::COVER_STRIPS as $k => $lbl)<option value="{{ $k }}" @selected($el->cover_strip === $k)>{{ $lbl }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Ventilatierooster</label>
                                        <select name="ventilation_grille" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                            @foreach(\App\Services\CalculationRuleEngine::VENTILATION_GRILLES as $k => $lbl)<option value="{{ $k }}" @selected($el->ventilation_grille === $k)>{{ $lbl }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Aantal</label>
                                        <input type="number" name="quantity" value="{{ $el->quantity }}" min="1" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Breedte (mm)</label>
                                        <input type="number" name="width_mm" value="{{ $el->width_mm }}" min="150" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                    </div>
                                    <div>
                                        <label class="text-gcn-muted block mb-0.5">Hoogte (mm)</label>
                                        <input type="number" name="height_mm" value="{{ $el->height_mm }}" min="150" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                                    </div>
                                    <div class="flex items-end">
                                        <button type="submit" class="btn-apple-primary w-full py-1.5">Wijziging opslaan</button>
                                    </div>
                                </form>
                            </div>
                        @empty
                            <div class="p-8 text-center text-sm text-gcn-muted">Nog geen elementen opgenomen.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Rechterkolom: Begroting met Visuele Kostenverdeling, Offerteversies & Projectgegevens --}}
            <div class="space-y-5">
                <div class="apple-card p-6 space-y-4">
                    <h3 class="font-semibold text-gcn-slate text-sm">Begroting & BTW-splitsing</h3>

                    {{-- Visuele kostenverdelingsbalk --}}
                    @php
                        $baseTotal = max(1, (float) $totals['total_excl_vat']);
                        $pctMat = round(($totals['subtotal_material'] / $baseTotal) * 100);
                        $pctLab = round(($totals['subtotal_labor'] / $baseTotal) * 100);
                        $pctMrg = max(5, 100 - $pctMat - $pctLab);
                    @endphp
                    <div class="space-y-1.5">
                        <div class="h-2 w-full rounded-full bg-gcn-canvas overflow-hidden flex gap-0.5">
                            <div class="h-full bg-gcn-green-dark" style="width: {{ $pctMat }}%" title="Materiaal"></div>
                            <div class="h-full bg-gcn-ice" style="width: {{ $pctLab }}%" title="Arbeid"></div>
                            <div class="h-full bg-gcn-slate/40" style="width: {{ $pctMrg }}%" title="Reis, materieel & marge"></div>
                        </div>
                        <div class="flex justify-between text-[10.5px] text-gcn-muted">
                            <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-gcn-green-dark"></span>Materiaal ({{ $pctMat }}%)</span>
                            <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-gcn-ice"></span>Arbeid ({{ $pctLab }}%)</span>
                            <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-gcn-slate/40"></span>Overig & Marge</span>
                        </div>
                    </div>

                    <dl class="space-y-2 text-xs tabular-nums pt-1">
                        <div class="flex justify-between text-gcn-slate-light"><dt>Materiaal ({{ number_format($totals['total_billing_m2'], 2, ',', '.') }} m² factuur)</dt><dd>€ {{ number_format($totals['subtotal_material'], 2, ',', '.') }}</dd></div>
                        <div class="flex justify-between text-gcn-slate-light"><dt>Arbeid ({{ number_format($totals['total_hours'], 1, ',', '.') }} uur)</dt><dd>€ {{ number_format($totals['subtotal_labor'], 2, ',', '.') }}</dd></div>
                        <div class="flex justify-between text-gcn-slate-light"><dt>Reiskosten ({{ $project->distance_km }} km × 2 + voorrijden)</dt><dd>€ {{ number_format($totals['travel_cost'], 2, ',', '.') }}</dd></div>
                        <div class="flex justify-between text-gcn-slate-light"><dt>Materieelkosten</dt><dd>€ {{ number_format($totals['equipment_cost'], 2, ',', '.') }}</dd></div>
                        <div class="flex justify-between text-gcn-slate-light"><dt>Marge ({{ number_format($totals['margin_pct'], 1, ',', '.') }}%)</dt><dd>€ {{ number_format($totals['margin_amount'], 2, ',', '.') }}</dd></div>
                        <div class="flex justify-between pt-2.5 border-t border-gcn-border font-semibold text-gcn-slate"><dt>Totaal excl. BTW</dt><dd>€ {{ number_format($totals['total_excl_vat'], 2, ',', '.') }}</dd></div>
                        @if($totals['vat_9_amount'] > 0)
                            <div class="flex justify-between text-gcn-green-darker font-medium"><dt>BTW 9% (arbeid woning &gt; 2jr / monument)</dt><dd>€ {{ number_format($totals['vat_9_amount'], 2, ',', '.') }}</dd></div>
                        @endif
                        <div class="flex justify-between text-gcn-muted"><dt>BTW 21% ({{ $totals['vat_rules']['labor'] == 9 ? 'materiaal & materieel' : 'arbeid & materiaal' }})</dt><dd>€ {{ number_format($totals['vat_21_amount'], 2, ',', '.') }}</dd></div>
                        <div class="flex justify-between pt-3 border-t border-gcn-border text-base font-bold text-gcn-slate">
                            <dt>Totaal incl. BTW</dt>
                            <dd class="text-gcn-green-darker">€ {{ number_format($totals['total_incl_vat'], 2, ',', '.') }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="apple-card p-6 space-y-3.5">
                    <div>
                        <h3 class="font-semibold text-gcn-slate text-sm">Offerteversies (prijsbehoud §3)</h3>
                        <p class="text-[11px] text-gcn-muted mt-0.5">Bestaande offertes behouden hun gebruikte prijslijst en versie bij latere prijswijzigingen.</p>
                    </div>
                    <div class="space-y-2 text-xs">
                        @foreach($project->versions as $ver)
                            <div class="p-3 rounded-xl {{ $ver->is_approved ? 'bg-gcn-green-soft border border-gcn-green-border' : 'bg-gcn-surface border border-gcn-border' }}">
                                <div class="flex justify-between font-semibold">
                                    <span>v{{ $ver->version_number }} • {{ $ver->price_list_code }}</span>
                                    <span class="tabular-nums">€ {{ number_format((float) $ver->total_incl_vat, 2, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between items-center mt-1 text-gcn-muted">
                                    <span class="truncate pr-2">{{ $ver->is_approved ? '✓ Goedgekeurde opdracht' : $ver->label }}</span>
                                    <a href="{{ route('projects.print-offer', [$project, $ver]) }}" target="_blank" class="text-gcn-green-darker font-semibold hover:underline shrink-0">PDF</a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <form action="{{ route('projects.versions.store', $project) }}" method="POST" class="pt-3 border-t border-gcn-border space-y-2.5 text-xs">
                        @csrf
                        <input type="text" name="label" required placeholder="Omschrijving nieuwe versie (bijv. v{{ $project->versions->count() + 1 }})" class="w-full border border-gcn-border px-3 py-2">
                        <label class="flex items-center gap-2 text-gcn-slate-light cursor-pointer">
                            <input type="checkbox" name="approve" value="1" class="rounded text-gcn-green-dark">
                            Goedkeuren als opdracht & werkpakket maken
                        </label>
                        <button type="submit" class="btn-apple-dark w-full py-2">
                            Offerteversie vastleggen
                        </button>
                    </form>
                </div>

                {{-- Projectgegevens bewerken --}}
                <div class="apple-card overflow-hidden">
                    <button @click="showSettings = !showSettings" type="button" class="w-full px-6 py-4 flex items-center justify-between text-xs font-semibold text-gcn-slate hover:bg-gcn-surface cursor-pointer">
                        <span>Projectgegevens & materieel wijzigen</span>
                        <span x-text="showSettings ? '−' : '+'"></span>
                    </button>
                    <form x-show="showSettings" x-cloak action="{{ route('projects.update', $project) }}" method="POST" class="px-6 pb-5 pt-3 border-t border-gcn-border space-y-3 text-xs">
                        @csrf @method('PUT')
                        <div>
                            <label class="text-gcn-muted block mb-1">Omschrijving</label>
                            <input type="text" name="title" value="{{ $project->title }}" required class="w-full border border-gcn-border px-2.5 py-1.5">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-gcn-muted block mb-1">Adres</label>
                                <input type="text" name="site_address" value="{{ $project->site_address }}" class="w-full border border-gcn-border px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="text-gcn-muted block mb-1">Plaats</label>
                                <input type="text" name="site_city" value="{{ $project->site_city }}" class="w-full border border-gcn-border px-2.5 py-1.5">
                            </div>
                        </div>
                        <div>
                            <label class="text-gcn-muted block mb-1">Objecttype (BTW)</label>
                            <select name="object_type" class="w-full border border-gcn-border px-2.5 py-1.5">
                                @foreach(\App\Models\Project::OBJECT_TYPES as $k => $lbl)<option value="{{ $k }}" @selected($project->object_type === $k)>{{ $lbl }}</option>@endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-gcn-muted block mb-1">Windlastgebied</label>
                                <select name="wind_zone" class="w-full border border-gcn-border px-2.5 py-1.5">
                                    @foreach(['I', 'II', 'III'] as $wz)<option value="{{ $wz }}" @selected($project->wind_zone === $wz)>Gebied {{ $wz }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="text-gcn-muted block mb-1">Gebouwhoogte (m)</label>
                                <input type="number" step="0.1" name="building_height_m" value="{{ $project->building_height_m }}" class="w-full border border-gcn-border px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="text-gcn-muted block mb-1">Afstand (km)</label>
                                <input type="number" name="distance_km" value="{{ $project->distance_km }}" class="w-full border border-gcn-border px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="text-gcn-muted block mb-1">Marge (%)</label>
                                <input type="number" step="0.5" name="margin_pct" value="{{ $project->margin_pct }}" class="w-full border border-gcn-border px-2.5 py-1.5">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-gcn-muted block mb-1">Calculatiedatum</label>
                                <input type="date" name="calculation_date" value="{{ $project->calculation_date->format('Y-m-d') }}" class="w-full border border-gcn-border px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="text-gcn-muted block mb-1">Uitvoeringsdatum</label>
                                <input type="date" name="agreed_execution_date" value="{{ $project->agreed_execution_date?->format('Y-m-d') }}" class="w-full border border-gcn-border px-2.5 py-1.5">
                            </div>
                        </div>
                        <div>
                            <label class="text-gcn-muted block mb-1">Bereikbaarheid</label>
                            <input type="text" name="accessibility_notes" value="{{ $project->accessibility_notes }}" class="w-full border border-gcn-border px-2.5 py-1.5">
                        </div>
                        <div>
                            <label class="text-gcn-muted block mb-1">Benodigd materieel</label>
                            <div class="grid grid-cols-2 gap-1.5">
                                @foreach(\App\Services\CalculationRuleEngine::EQUIPMENT_OPTIONS as $eqK => $eqLbl)
                                    <label class="inline-flex items-center gap-1.5">
                                        <input type="checkbox" name="required_equipment[]" value="{{ $eqK }}" @checked(in_array($eqK, $project->required_equipment ?? [], true))>
                                        <span>{{ $eqLbl }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="text-gcn-muted block mb-1">Status</label>
                            <select name="status" class="w-full border border-gcn-border px-2.5 py-1.5">
                                @foreach(\App\Models\Project::STATUSES as $k => $meta)<option value="{{ $k }}" @selected($project->status === $k)>{{ $meta['label'] }}</option>@endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn-apple-dark w-full py-2">Opslaan & herberekenen</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Soepele Proces-Vervolgbalk onderaan Stap 1 --}}
        <div class="apple-card px-6 py-4 flex flex-wrap items-center justify-between gap-4 bg-gcn-surface">
            <div class="text-xs text-gcn-muted">
                <strong class="text-gcn-slate">Volgende stap in het bedrijfsproces:</strong> Controleer de definitieve bestelmaten in het werkpakket vóór bestelling.
            </div>
            <button type="button" @click="switchTab('werkvoorbereiding')" class="btn-apple-primary px-4 py-2 text-xs">
                Naar Stap 2: Werkvoorbereiding & Bestelmaten →
            </button>
        </div>
    </div>

    {{-- ==================== TAB 2: WERKVOORBEREIDING & WERKPAKKET (§4) ==================== --}}
    <div x-show="activeTab === 'werkvoorbereiding'" x-cloak x-transition.opacity.duration.150ms class="space-y-5">
        {{-- Samenvatting Werkpakket conform alle eisen uit §4 --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div class="apple-card p-4">
                <span class="text-gcn-muted block">Gekozen offerteversie</span>
                <strong class="text-sm text-gcn-slate mt-1 block">
                    {{ $approvedVersion ? 'v'.$approvedVersion->version_number.' ('.$approvedVersion->price_list_code.')' : 'v'.$project->active_version_number.' (nog niet vergrendeld)' }}
                </strong>
            </div>
            <div class="apple-card p-4">
                <span class="text-gcn-muted block">Geraamde uren & Aantallen</span>
                <strong class="text-sm text-gcn-slate mt-1 block tabular-nums">{{ number_format($totals['total_hours'], 2, ',', '.') }} uur • {{ $project->elements->sum('quantity') }} ruiten</strong>
            </div>
            <div class="apple-card p-4">
                <span class="text-gcn-muted block">Benodigd materieel</span>
                <strong class="text-sm text-gcn-slate mt-1 block">
                    {{ implode(', ', array_map(fn($k) => \App\Services\CalculationRuleEngine::EQUIPMENT_OPTIONS[$k] ?? $k, $project->required_equipment ?? [])) ?: 'Standaard uitrusting' }}
                </strong>
            </div>
            <div class="apple-card p-4">
                <span class="text-gcn-muted block">Bereikbaarheid</span>
                <strong class="text-xs text-gcn-slate mt-1 block">{{ $project->accessibility_notes ?: 'Standaard bereikbaar' }}</strong>
            </div>
        </div>

        <div class="apple-card overflow-hidden">
            <div class="px-6 py-4 border-b border-gcn-border/80 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h3 class="font-semibold text-gcn-slate text-sm">Werkpakket: Calculatiematen vs. Gecontroleerde Bestelmaten (§4)</h3>
                    <p class="text-xs text-gcn-muted mt-0.5">Indicatieve fotomaten worden nooit automatisch definitieve bestelmaten. Bevestig per element de gecontroleerde bestelmaat vóór bestelling.</p>
                </div>
                <form action="{{ route('orders.generate', $project) }}" method="POST" class="flex items-center gap-2">
                    @csrf
                    <input type="date" name="requested_delivery_date" value="{{ now()->addDays(7)->format('Y-m-d') }}" class="border border-gcn-border px-2.5 py-1.5 text-xs">
                    <button type="submit" class="btn-apple-primary px-4 py-2 text-xs">
                        Bestelvoorstellen per leverancier genereren
                    </button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gcn-surface text-gcn-muted border-b border-gcn-border/80">
                        <tr>
                            <th class="px-6 py-3 font-medium">Element, Glassamenstelling & Montagewijze</th>
                            <th class="px-4 py-3 font-medium">Materialen (latten/rooster)</th>
                            <th class="px-4 py-3 font-medium">Calculatiemaat</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium">Gecontroleerde bestelmaat (mm)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gcn-border/70">
                        @foreach($project->elements as $el)
                            <tr class="hover:bg-gcn-surface/60 transition">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gcn-slate">{{ $el->element_code }} ({{ $el->quantity }}×) — {{ $el->facade_location }}, {{ $el->floor_level }}</div>
                                    <div class="text-gcn-slate-light mt-0.5">{{ \App\Services\CalculationRuleEngine::GLASS_TYPES[$el->glass_type]['label'] ?? $el->glass_type }}</div>
                                    <div class="text-gcn-muted mt-0.5">{{ $el->mounting_method }} • Leverancier: {{ $el->supplier_name }}</div>
                                </td>
                                <td class="px-4 py-4 text-gcn-muted">
                                    <div>{{ \App\Services\CalculationRuleEngine::GLAZING_BEADS[$el->glazing_bead] ?? $el->glazing_bead }}</div>
                                    <div>{{ \App\Services\CalculationRuleEngine::BOTTOM_BEADS[$el->bottom_bead] ?? $el->bottom_bead }}</div>
                                    @if($el->ventilation_grille !== 'geen')
                                        <div class="text-gcn-green-darker font-medium">{{ \App\Services\CalculationRuleEngine::VENTILATION_GRILLES[$el->ventilation_grille] }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4 tabular-nums text-gcn-slate-light">{{ $el->width_mm }} × {{ $el->height_mm }} mm</td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center gap-1.5 font-medium {{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'text-gcn-green-darker' : ($el->measurement_status === 'indicatief_foto' ? 'text-amber-700' : 'text-gcn-slate-light') }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'bg-gcn-green' : ($el->measurement_status === 'indicatief_foto' ? 'bg-amber-500' : 'bg-gcn-ice') }}"></span>
                                        {{ $el->measurementStatusMeta()['label'] }}
                                    </span>
                                    @if($el->measurement_confirmed_by)
                                        <div class="text-[11px] text-gcn-muted mt-0.5">Bevestigd door {{ $el->measurement_confirmed_by }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <form action="{{ route('projects.elements.confirm-measurement', [$project, $el]) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        <input type="number" name="order_width_mm" value="{{ $el->order_width_mm ?? max(150, $el->width_mm - 6) }}" class="w-20 border border-gcn-border px-2 py-1.5 tabular-nums" required>
                                        <span class="text-gcn-muted">×</span>
                                        <input type="number" name="order_height_mm" value="{{ $el->order_height_mm ?? max(150, $el->height_mm - 6) }}" class="w-20 border border-gcn-border px-2 py-1.5 tabular-nums" required>
                                        <button type="submit" class="{{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'btn-apple-secondary' : 'btn-apple-dark' }} px-3 py-1.5 text-xs">
                                            {{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'Herbevestig' : 'Bevestig' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="apple-card px-6 py-4 flex flex-wrap items-center justify-between gap-4 bg-gcn-surface">
            <button type="button" @click="switchTab('calculatie')" class="btn-apple-secondary px-3.5 py-2 text-xs">
                ← Terug naar Calculatie & Opname
            </button>
            <button type="button" @click="switchTab('bestellingen')" class="btn-apple-primary px-4 py-2 text-xs">
                Naar Stap 3: Bestellingen ({{ $project->supplierOrders->count() }}) →
            </button>
        </div>
    </div>

    {{-- ==================== TAB 3: BESTELLINGEN ==================== --}}
    <div x-show="activeTab === 'bestellingen'" x-cloak x-transition.opacity.duration.150ms class="space-y-5">
        <div class="apple-card p-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gcn-muted">Materiaalstatus: <strong class="text-gcn-slate">{{ $mat['label'] }}</strong> (herhaalde verwerking maakt geen dubbele bestelling aan)</p>
            <form action="{{ route('orders.generate', $project) }}" method="POST" class="flex items-center gap-2">
                @csrf
                <input type="date" name="requested_delivery_date" value="{{ now()->addDays(7)->format('Y-m-d') }}" class="border border-gcn-border bg-white px-2.5 py-1.5 text-xs">
                <button type="submit" class="btn-apple-primary px-3.5 py-2 text-xs">
                    + Genereer bestelvoorstel
                </button>
            </form>
        </div>
        @forelse($project->supplierOrders as $order)
            @include('orders.partials.order-card', ['order' => $order])
        @empty
            <div class="apple-card p-10 text-center text-sm text-gcn-muted">
                Nog geen bestellingen. Controleer eerst de bestelmaten onder <strong>Werkvoorbereiding & Maten</strong>.
            </div>
        @endforelse

        <div class="apple-card px-6 py-4 flex flex-wrap items-center justify-between gap-4 bg-gcn-surface">
            <button type="button" @click="switchTab('werkvoorbereiding')" class="btn-apple-secondary px-3.5 py-2 text-xs">
                ← Terug naar Werkvoorbereiding
            </button>
            <button type="button" @click="switchTab('uitvoering')" class="btn-apple-primary px-4 py-2 text-xs">
                Naar Stap 4: Uitvoering & Nacalculatie →
            </button>
        </div>
    </div>

    {{-- ==================== TAB 4: UITVOERING & NACALCULATIE ==================== --}}
    <div x-show="activeTab === 'uitvoering'" x-cloak x-transition.opacity.duration.150ms class="space-y-5">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="apple-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gcn-slate text-sm">Nacalculatie: Begroting vs. Werkelijke kosten (§2 & §5)</h3>
                    <a href="{{ route('execution.index', ['project_id' => $project->id]) }}" class="text-xs font-semibold text-gcn-green-darker hover:underline">Open Uitvoering (Werkpakket) →</a>
                </div>
                <table class="w-full text-xs tabular-nums">
                    <thead class="text-gcn-muted border-b border-gcn-border">
                        <tr><th class="py-2 text-left font-medium">Post</th><th class="py-2 text-right font-medium">Begroting (Offerte)</th><th class="py-2 text-right font-medium">Werkelijk (Uitvoering)</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gcn-border/70">
                        <tr><td class="py-2.5">Uren uitvoering</td><td class="py-2.5 text-right">{{ number_format($nacalculatie['budget_hours'], 2, ',', '.') }} uur</td><td class="py-2.5 text-right font-semibold">{{ number_format($nacalculatie['actual_hours'], 2, ',', '.') }} uur</td></tr>
                        <tr><td class="py-2.5">Materiaal & inkoop</td><td class="py-2.5 text-right">€ {{ number_format($nacalculatie['budget_material'], 2, ',', '.') }}</td><td class="py-2.5 text-right">€ {{ number_format(($nacalculatie['ordered_material'] ?: $nacalculatie['budget_material']) + $nacalculatie['extra_material'], 2, ',', '.') }}</td></tr>
                        <tr><td class="py-2.5">Meerwerk</td><td class="py-2.5 text-right">€ 0,00</td><td class="py-2.5 text-right text-gcn-green-darker font-semibold">+ € {{ number_format($nacalculatie['extra_work_revenue'], 2, ',', '.') }}</td></tr>
                        <tr class="font-semibold text-gcn-slate"><td class="py-3">Gerealiseerde brutomarge</td><td colspan="2" class="py-3 text-right text-gcn-green-darker">€ {{ number_format($nacalculatie['actual_margin_euro'], 2, ',', '.') }} ({{ $nacalculatie['actual_margin_pct'] }}%)</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="apple-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gcn-slate text-sm">Planning & Registraties door medewerkers</h3>
                    <a href="{{ route('planning.index') }}" class="text-xs font-semibold text-gcn-green-darker hover:underline">Personeelsplanning →</a>
                </div>
                @forelse($project->executionLogs as $log)
                    <div class="text-xs pb-3 border-b border-gcn-border/70 last:border-0">
                        <div class="flex justify-between font-medium text-gcn-slate">
                            <span>{{ \App\Models\ExecutionLog::TYPES[$log->log_type] ?? $log->log_type }} • {{ $log->user?->name }}</span>
                            <span class="text-gcn-muted">{{ $log->work_date->format('d-m-Y') }}</span>
                        </div>
                        <p class="text-gcn-muted mt-0.5">{{ $log->description }}</p>
                    </div>
                @empty
                    <p class="text-xs text-gcn-muted">Nog geen uitvoering geregistreerd.</p>
                @endforelse
            </div>
        </div>

        <div class="apple-card px-6 py-4 flex flex-wrap items-center justify-between gap-4 bg-gcn-surface">
            <button type="button" @click="switchTab('bestellingen')" class="btn-apple-secondary px-3.5 py-2 text-xs">
                ← Terug naar Bestellingen
            </button>
            <button type="button" @click="switchTab('robaws')" class="btn-apple-primary px-4 py-2 text-xs">
                Naar Stap 5: Robaws & Historie →
            </button>
        </div>
    </div>

    {{-- ==================== TAB 5: ROBAWS & HISTORIE ==================== --}}
    <div x-show="activeTab === 'robaws'" x-cloak x-transition.opacity.duration.150ms class="space-y-5">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="apple-card p-6 space-y-4">
                <h3 class="font-semibold text-gcn-slate text-sm">Robaws synchronisatie (§7)</h3>
                <p class="text-xs text-gcn-muted">Project-, offerte- en elementnummers ({{ $project->elements->pluck('element_code')->implode(', ') ?: 'nog geen' }}) blijven 1-op-1 bij elkaar.</p>
                <div class="flex flex-wrap gap-2">
                    @foreach(['offerte' => 'Sync Offerte', 'project' => 'Sync Project', 'inkoop' => 'Sync Inkoop', 'uren' => 'Sync Uren'] as $eType => $eLbl)
                        <form action="{{ route('robaws.sync') }}" method="POST">
                            @csrf
                            <input type="hidden" name="project_id" value="{{ $project->id }}">
                            <input type="hidden" name="entity_type" value="{{ $eType }}">
                            <button type="submit" class="btn-apple-primary px-3 py-1.5 text-xs">{{ $eLbl }}</button>
                        </form>
                    @endforeach
                    <form action="{{ route('robaws.sync') }}" method="POST">
                        @csrf
                        <input type="hidden" name="project_id" value="{{ $project->id }}">
                        <input type="hidden" name="entity_type" value="offerte">
                        <input type="hidden" name="simulate_failure" value="1">
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-white border border-red-200 text-red-700 text-xs font-medium hover:bg-red-50 cursor-pointer">Simuleer storing</button>
                    </form>
                </div>
                <div class="space-y-2 pt-2 text-xs">
                    @forelse($project->robawsSyncLogs as $sLog)
                        <div class="p-3 rounded-xl bg-gcn-surface border border-gcn-border flex items-center justify-between gap-3">
                            <div>
                                <div class="font-semibold text-gcn-slate">{{ strtoupper($sLog->entity_type) }} {{ $sLog->robaws_reference ? '• '.$sLog->robaws_reference : '' }}</div>
                                <div class="text-gcn-muted mt-0.5">{{ $sLog->status === 'fout' ? $sLog->error_message : 'Gesynchroniseerd zonder dubbele records (poging #'.$sLog->attempts.')' }}</div>
                            </div>
                            @if($sLog->status === 'fout')
                                <form action="{{ route('robaws.retry', $sLog) }}" method="POST">@csrf<button type="submit" class="px-2.5 py-1 rounded-lg bg-red-600 text-white font-semibold cursor-pointer">Herverwerken</button></form>
                            @endif
                        </div>
                    @empty
                        <p class="text-gcn-muted">Nog niet gesynchroniseerd.</p>
                    @endforelse
                </div>
            </div>

            <div class="apple-card p-6 space-y-3">
                <h3 class="font-semibold text-gcn-slate text-sm">Wijzigingshistorie (§9)</h3>
                <div class="space-y-2.5 text-xs">
                    @forelse($project->auditLogs as $audit)
                        <div class="pb-2.5 border-b border-gcn-border/70 last:border-0">
                            <div class="flex justify-between text-gcn-muted">
                                <strong class="text-gcn-slate font-medium">{{ $audit->user_name }} ({{ $audit->user_role }})</strong>
                                <span>{{ $audit->created_at->format('d-m-Y H:i') }}</span>
                            </div>
                            <p class="text-gcn-slate-light mt-0.5">{{ $audit->summary }}</p>
                        </div>
                    @empty
                        <p class="text-gcn-muted">Geen wijzigingen geregistreerd.</p>
                    @endforelse
                </div>
            </div>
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
        get ruleHint() {
            if (this.elementType === 'kozijn' && this.removalAction === 'geen') return 'Keuzeregel (§3): bij Kozijn en Geen glas verwijderen is alleen Voorzetraam beschikbaar.';
            if (this.elementType === 'raam' && this.removalAction === 'geen') return 'Keuzeregel (§3): bij Raam en Geen glas verwijderen zijn Voorzetraam en Nieuw uitzetraam beschikbaar.';
            return '';
        },
        get paneArea() { return (Number(this.widthMm || 0) / 1000) * (Number(this.heightMm || 0) / 1000); },
        get actualArea() { return this.paneArea * Math.max(1, Number(this.quantity || 1)); },
        get minPerPane() { const g = this.rules.glass_types[this.glassType]; return (g && g.is_insulating) ? this.minBillingM2 : 0.50; },
        get billingArea() { return Math.max(this.paneArea, this.minPerPane) * Math.max(1, Number(this.quantity || 1)); },
        get minApplied() { return this.paneArea > 0 && this.paneArea < this.minPerPane; },
        get safetyWarning() {
            const g = this.rules.glass_types[this.glassType];
            if (!g) return '';
            const needsSafety = this.elementType === 'deur' || this.elementType === 'schuifpui'
                || (this.floorLevel !== 'Begane grond' && (this.heightMm >= 1600 || this.paneArea >= 2.2))
                || (this.windZone === 'I' && (this.buildingHeightM >= 10 || this.paneArea >= 2.0));
            return (needsSafety && !g.is_safety) ? 'Let op: volgens tabel windlast/hoogte/veiligheid is gelaagd veiligheidsglas (33.1 of 44.2) vereist.' : '';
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
