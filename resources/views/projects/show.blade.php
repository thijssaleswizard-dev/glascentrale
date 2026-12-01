@extends('layouts.app')

@section('title', $project->customer->name.' — '.$project->calculation_number)
@section('header', $project->customer->name)

@section('content')
@php
    $confirmedCount = $project->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
    $totalElementsCount = $project->elements->count();
    $tabs = [
        'calculatie' => ['Calculatie', $project->elements->sum('quantity').' ruiten'],
        'werkvoorbereiding' => ['Bestelmaten', $confirmedCount.'/'.$totalElementsCount],
        'bestellingen' => ['Bestellingen', (string) $project->supplierOrders->count()],
        'uitvoering' => ['Uitvoering', (string) $project->executionLogs->count()],
    ];
@endphp

<div class="space-y-6" x-data="{ activeTab: '{{ $activeTab }}', switchTab(t) { this.activeTab = t; try { const u = new URL(window.location); u.searchParams.set('tab', t); window.history.replaceState({}, '', u); } catch (e) {} } }">
    {{-- Rustige, lichte Projectkop --}}
    <div class="fi-section p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-display text-xs font-semibold text-gcn-muted">{{ $project->calculation_number }}</span>
                    <span class="fi-badge {{ in_array($project->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'fi-badge-success' : 'fi-badge-info' }}">{{ $project->statusMeta()['label'] }}</span>
                    <span class="text-xs text-gcn-muted">v{{ $project->active_version_number }} · {{ $project->priceList->code }}</span>
                </div>
                <h2 class="font-display text-xl font-bold text-gcn-ink">{{ $project->title }}</h2>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gcn-muted">
                    <span>{{ $project->site_address }}, {{ $project->site_city }} ({{ $project->distance_km }} km)</span>
                    <span>·</span>
                    <span>Windgebied {{ $project->wind_zone }} · {{ $project->building_height_m }} m</span>
                    <span>·</span>
                    <span>{{ explode(' — ', \App\Models\Project::OBJECT_TYPES[$project->object_type] ?? $project->object_type)[0] }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('projects.print-offer', $project) }}" target="_blank" class="fi-btn-secondary text-xs">
                    Offerte PDF
                </a>
                @if(! $project->work_package_generated_at)
                    <form action="{{ route('projects.work-package.generate', $project) }}" method="POST">
                        @csrf
                        <button type="submit" class="fi-btn-primary text-xs">Opdracht &amp; Werkpakket →</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Segmented 4-Tab Bar --}}
        <div class="mt-5 pt-4 border-t border-[#eef0f3] flex flex-wrap items-center justify-between gap-3">
            <div class="fi-tabs">
                @foreach($tabs as $tKey => [$tLabel, $tCount])
                    <a href="{{ route('projects.show', ['project' => $project, 'tab' => $tKey]) }}" @click.prevent="switchTab('{{ $tKey }}')"
                       :class="activeTab === '{{ $tKey }}' ? 'fi-tabs-item-active' : ''"
                       class="fi-tabs-item">
                        <span>{{ $tLabel }}</span>
                        <span class="text-[11px] text-gcn-muted tabular-nums">{{ $tCount }}</span>
                    </a>
                @endforeach
            </div>

            @if($project->robaws_project_id || $project->robaws_offer_id)
                <button type="button" @click="switchTab('robaws')" class="text-[11px] text-gcn-muted hover:text-gcn-ink flex items-center gap-1.5 cursor-pointer">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#2b9610]"></span>
                    <span class="font-mono">{{ $project->robaws_project_id ?: $project->robaws_offer_id }}</span>
                </button>
            @endif
        </div>
    </div>

    @if($postOrderImpact && $postOrderImpact['has_changes'])
        <div class="fi-section px-5 py-3.5 bg-[#fcf4e3] border-amber-200 text-sm text-[#85520a] flex items-center justify-between">
            <span>Wijziging na opdracht: {{ $postOrderImpact['cost_delta'] >= 0 ? '+' : '' }}€ {{ number_format($postOrderImpact['cost_delta'], 0, ',', '.') }} excl. BTW ({{ $postOrderImpact['hours_delta'] >= 0 ? '+' : '' }}{{ $postOrderImpact['hours_delta'] }} u).</span>
        </div>
    @endif

    {{-- ==================== TAB 1: CALCULATIE & CAD VISUALIZER ==================== --}}
    <div x-show="activeTab === 'calculatie'" class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-data="{ showAdd: {{ $project->elements->isEmpty() ? 'true' : 'false' }} }">
        <div class="lg:col-span-2 space-y-4">
            <div class="fi-section overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e3e6ea] flex items-center justify-between">
                    <div>
                        <h3 class="font-display font-semibold text-base text-gcn-ink">Elementen</h3>
                        <p class="text-xs text-gcn-muted tabular-nums">{{ number_format($totals['total_actual_m2'], 2, ',', '.') }} m² werkelijk · {{ number_format($totals['total_billing_m2'], 2, ',', '.') }} m² factuur</p>
                    </div>
                    <button @click="showAdd = !showAdd" class="fi-btn-secondary text-xs !min-h-[36px]" x-text="showAdd ? 'Sluiten' : '+ Element toevoegen'"></button>
                </div>

                {{-- Live CAD Ruit-Configurator --}}
                <div x-show="showAdd" x-cloak x-transition class="p-6 bg-[#fafbfc] border-b border-[#e3e6ea]"
                     x-data="elementRuleForm(@js($clientRules), {{ (float) $project->priceList->min_billing_area_m2 }}, '{{ $project->wind_zone }}', {{ (float) $project->building_height_m }})">
                    <form action="{{ route('projects.elements.store', $project) }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                        @csrf
                        <div class="md:col-span-8 space-y-3 text-xs">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Gevel</label>
                                    <select name="facade_location" class="w-full px-2.5 py-1.5"><option>Voorgevel</option><option>Achtergevel</option><option>Zijgevel links</option><option>Zijgevel rechts</option><option>Dak</option></select>
                                </div>
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Verdieping</label>
                                    <select name="floor_level" x-model="floorLevel" class="w-full px-2.5 py-1.5"><option>Begane grond</option><option>1e verdieping</option><option>2e verdieping</option><option>3e verdieping+</option></select>
                                </div>
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Type</label>
                                    <select name="element_type" x-model="elementType" @change="onPrimaryChange()" class="w-full px-2.5 py-1.5 font-medium">
                                        @foreach(\App\Services\CalculationRuleEngine::ELEMENT_TYPES as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Bestaand</label>
                                    <select name="existing_situation" x-model="existingSituation" @change="onExistingChange()" class="w-full px-2.5 py-1.5">
                                        @foreach(\App\Services\CalculationRuleEngine::EXISTING_SITUATIONS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Verwijderen</label>
                                    <select name="removal_action" x-model="removalAction" @change="onPrimaryChange()" class="w-full px-2.5 py-1.5">
                                        @foreach(\App\Services\CalculationRuleEngine::REMOVAL_ACTIONS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Oplossing</label>
                                    <select name="new_solution" x-model="newSolution" @change="applySolutionDefaults()" class="w-full px-2.5 py-1.5 font-semibold !bg-[#f1f8ef] !border-[#c5e2c0]">
                                        <template x-for="solKey in allowedSolutions" :key="solKey"><option :value="solKey" x-text="rules.new_solutions[solKey]"></option></template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Glassoort</label>
                                    <select name="glass_type" x-model="glassType" class="w-full px-2.5 py-1.5">
                                        <template x-for="[gKey, gObj] in filteredGlassTypes" :key="gKey"><option :value="gKey" x-text="gObj.label"></option></template>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Glaslatten</label>
                                    <select name="glazing_bead" x-model="glazingBead" class="w-full px-2.5 py-1.5">@foreach(\App\Services\CalculationRuleEngine::GLAZING_BEADS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select>
                                </div>
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Onderlat</label>
                                    <select name="bottom_bead" x-model="bottomBead" class="w-full px-2.5 py-1.5">@foreach(\App\Services\CalculationRuleEngine::BOTTOM_BEADS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select>
                                </div>
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Opdeklat</label>
                                    <select name="cover_strip" x-model="coverStrip" class="w-full px-2.5 py-1.5">@foreach(\App\Services\CalculationRuleEngine::COVER_STRIPS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select>
                                </div>
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Rooster</label>
                                    <select name="ventilation_grille" x-model="ventilationGrille" class="w-full px-2.5 py-1.5">@foreach(\App\Services\CalculationRuleEngine::VENTILATION_GRILLES as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Aantal</label>
                                    <input type="number" name="quantity" x-model.number="quantity" min="1" required class="w-full px-2.5 py-1.5 font-display font-semibold">
                                </div>
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Breedte (mm)</label>
                                    <input type="number" name="width_mm" x-model.number="widthMm" min="150" required class="w-full px-2.5 py-1.5 font-display font-semibold">
                                </div>
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Hoogte (mm)</label>
                                    <input type="number" name="height_mm" x-model.number="heightMm" min="150" required class="w-full px-2.5 py-1.5 font-display font-semibold">
                                </div>
                            </div>
                            <input type="hidden" name="measurement_status" value="calculatiemaat">

                            <p x-show="allowedSolutions.length === 0" class="text-[#b8322f] font-medium">Ongeldige combinatie — kies eerst glas verwijderen.</p>
                            <p x-show="safetyWarning" x-text="safetyWarning" class="text-[#b8322f] font-medium"></p>

                            <div class="pt-1 flex justify-end">
                                <button type="submit" :disabled="allowedSolutions.length === 0" class="fi-btn-primary text-xs disabled:opacity-40">Opslaan</button>
                            </div>
                        </div>

                        {{-- Subtiele Live Ruit-tekening --}}
                        <div class="md:col-span-4 blueprint-grid rounded-xl border border-[#e3e6ea] p-4 flex flex-col items-center justify-between min-h-[220px]">
                            <div class="w-full flex items-center justify-between text-[11px] text-gcn-muted">
                                <span x-text="quantity + '× ' + elementType"></span>
                                <span class="font-display font-semibold text-gcn-ink" x-text="(widthMm || 0) + ' × ' + (heightMm || 0) + ' mm'"></span>
                            </div>

                            <div class="my-3 flex items-center justify-center h-28 w-full">
                                <div class="relative rounded-[3px] border-[3px] border-[#484b50] bg-gradient-to-br from-[#e3eef4] via-white to-[#d5e5ee]/70 flex flex-col justify-between overflow-hidden transition-all duration-150"
                                     :style="`width: ${Math.min(112, Math.max(40, Math.round((widthMm / Math.max(widthMm, heightMm, 1)) * 112)))}px; height: ${Math.min(112, Math.max(40, Math.round((heightMm / Math.max(widthMm, heightMm, 1)) * 112)))}px;`">
                                    <div x-show="ventilationGrille !== 'geen'" class="h-2.5 w-full bg-[#484b50] text-[6.5px] font-semibold text-white flex items-center justify-center tracking-wider">ROOSTER</div>
                                    <div class="flex-1"></div>
                                    <div x-show="bottomBead !== 'geen'" class="h-1 w-full bg-[#89a8ba]"></div>
                                </div>
                            </div>

                            <div class="w-full pt-2 border-t border-[#e3e6ea] flex items-center justify-between text-xs tabular-nums">
                                <span class="text-gcn-muted">Factuur m²</span>
                                <strong class="font-display text-sm text-gcn-ink" x-text="billingArea.toFixed(2) + ' m²'"></strong>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Element Cards met rustige ruit-thumbnail --}}
                <div class="divide-y divide-[#eef0f3]">
                    @forelse($project->elements as $el)
                        @php
                            $maxDim = max($el->width_mm, $el->height_mm, 1);
                            $thumbW = max(24, (int) round(($el->width_mm / $maxDim) * 46));
                            $thumbH = max(24, (int) round(($el->height_mm / $maxDim) * 46));
                            $glassLabel = \App\Services\CalculationRuleEngine::GLASS_TYPES[$el->glass_type]['label'] ?? $el->glass_type;
                        @endphp
                        <div class="px-6 py-4 hover:bg-[#fafbfc] transition" x-data="{ editing: false }">
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex items-center gap-4 min-w-0">
                                    <div class="w-14 h-14 rounded-xl bg-[#f6f7f9] border border-[#e3e6ea] flex items-center justify-center shrink-0">
                                        <div class="rounded-[2px] border-2 border-[#52565e] bg-[#e9f1f6] flex flex-col justify-between overflow-hidden"
                                             style="width: {{ $thumbW }}px; height: {{ $thumbH }}px;">
                                            @if($el->ventilation_grille !== 'geen')
                                                <div class="h-1 w-full bg-[#52565e]"></div>
                                            @else
                                                <div></div>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-display font-semibold text-sm text-gcn-ink">{{ $el->element_code }}</span>
                                            <span class="font-medium text-sm text-gcn-ink">{{ $el->quantity }}× {{ \App\Services\CalculationRuleEngine::ELEMENT_TYPES[$el->element_type] ?? $el->element_type }}</span>
                                            <span class="text-xs text-gcn-muted tabular-nums">{{ $el->width_mm }} × {{ $el->height_mm }} mm</span>
                                            @if($el->measurement_status === 'indicatief_foto')
                                                <span class="fi-badge fi-badge-warning">Fotomaat</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-gcn-muted mt-0.5 truncate">
                                            {{ $el->facade_location }} · {{ $glassLabel }}
                                        </div>
                                    </div>
                                </div>

                                <div class="text-right shrink-0">
                                    <div class="font-display font-semibold text-sm text-gcn-ink tabular-nums">€ {{ number_format((float) $el->line_total_excl_vat, 0, ',', '.') }}</div>
                                    <div class="flex items-center justify-end gap-3 mt-1 text-xs">
                                        <button @click="editing = !editing" class="text-gcn-muted hover:text-gcn-ink cursor-pointer">Wijzig</button>
                                        <form action="{{ route('projects.elements.destroy', [$project, $el]) }}" method="POST" onsubmit="return confirm('Element verwijderen?')">
                                            @csrf @method('DELETE')
                                            <button class="text-gcn-muted hover:text-[#b8322f] cursor-pointer">×</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            @if($el->requires_reconfirmation)
                                <form action="{{ route('projects.elements.reconfirm', [$project, $el]) }}" method="POST" class="mt-3 flex items-center justify-between text-xs bg-[#fbecec] text-[#b8322f] px-3.5 py-2 rounded-xl">
                                    @csrf <span>Herbevestigen: {{ $el->reconfirmation_reason }}</span>
                                    <button class="font-semibold underline cursor-pointer">Bevestig</button>
                                </form>
                            @endif

                            <form x-show="editing" x-cloak action="{{ route('projects.elements.update', [$project, $el]) }}" method="POST" class="mt-3 p-4 rounded-xl bg-[#f6f7f9] border border-[#e3e6ea] grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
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
                                <button type="submit" class="fi-btn-primary text-xs">Opslaan</button>
                            </form>
                        </div>
                    @empty
                        <div class="p-10 text-center text-sm text-gcn-muted">Nog geen ruiten opgenomen.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Rechterkolom: Rustige lichte Begroting + Versies --}}
        <div class="space-y-5">
            @php
                $baseExcl = max(1, (float) $totals['total_excl_vat']);
                $pMat = round(($totals['subtotal_material'] / $baseExcl) * 100);
                $pLab = round(($totals['subtotal_labor'] / $baseExcl) * 100);
                $pRest = max(5, 100 - $pMat - $pLab);
            @endphp
            <div class="fi-section p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-semibold text-base text-gcn-ink">Begroting</h3>
                    <span class="text-xs text-gcn-muted tabular-nums">{{ number_format($totals['total_hours'], 1, ',', '.') }} uur</span>
                </div>

                <div class="h-1.5 w-full rounded-full bg-[#eef0f3] overflow-hidden flex gap-0.5">
                    <div class="h-full bg-[#373a41]" style="width: {{ $pMat }}%"></div>
                    <div class="h-full bg-[#89a8ba]" style="width: {{ $pLab }}%"></div>
                    <div class="h-full bg-[#c9d4dc]" style="width: {{ $pRest }}%"></div>
                </div>

                <dl class="space-y-2 text-sm tabular-nums">
                    <div class="flex justify-between text-gcn-slate-light"><dt class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-[#373a41]"></span>Materiaal</dt><dd>€ {{ number_format($totals['subtotal_material'], 2, ',', '.') }}</dd></div>
                    <div class="flex justify-between text-gcn-slate-light"><dt class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-[#89a8ba]"></span>Arbeid</dt><dd>€ {{ number_format($totals['subtotal_labor'], 2, ',', '.') }}</dd></div>
                    <div class="flex justify-between text-gcn-slate-light"><dt class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-[#c9d4dc]"></span>Reis, materieel &amp; marge</dt><dd>€ {{ number_format($totals['travel_cost'] + $totals['equipment_cost'] + $totals['margin_amount'], 2, ',', '.') }}</dd></div>
                    <div class="flex justify-between pt-2.5 border-t border-[#eef0f3] text-gcn-ink font-medium"><dt>Subtotaal excl. BTW</dt><dd>€ {{ number_format($totals['total_excl_vat'], 2, ',', '.') }}</dd></div>
                    @if($totals['vat_9_amount'] > 0)
                        <div class="flex justify-between text-xs text-gcn-muted"><dt>BTW 9% (arbeid)</dt><dd>€ {{ number_format($totals['vat_9_amount'], 2, ',', '.') }}</dd></div>
                    @endif
                    <div class="flex justify-between text-xs text-gcn-muted"><dt>BTW 21%</dt><dd>€ {{ number_format($totals['vat_21_amount'], 2, ',', '.') }}</dd></div>
                    <div class="flex justify-between items-baseline pt-3 border-t border-[#e3e6ea]">
                        <dt class="text-sm font-semibold text-gcn-ink">Totaal incl. BTW</dt>
                        <dd class="font-display text-2xl font-bold text-gcn-ink">€ {{ number_format($totals['total_incl_vat'], 2, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="fi-section p-5 space-y-3">
                <h3 class="font-display font-semibold text-sm text-gcn-ink">Versies</h3>
                <div class="space-y-2">
                    @foreach($project->versions as $ver)
                        <div class="px-3.5 py-2.5 rounded-xl bg-[#f6f7f9] border border-[#e3e6ea] flex items-center justify-between text-xs">
                            <div>
                                <span class="font-display font-semibold text-gcn-ink">v{{ $ver->version_number }}</span>
                                <span class="text-gcn-muted ml-1">· € {{ number_format((float) $ver->total_incl_vat, 0, ',', '.') }}</span>
                                @if($ver->is_approved)<span class="fi-badge fi-badge-success ml-1.5">Opdracht</span>@endif
                            </div>
                            <a href="{{ route('projects.print-offer', [$project, $ver]) }}" target="_blank" class="font-medium text-gcn-ink hover:underline">PDF</a>
                        </div>
                    @endforeach
                </div>
                <form action="{{ route('projects.versions.store', $project) }}" method="POST" class="pt-2 border-t border-[#eef0f3] space-y-2.5 text-xs">
                    @csrf
                    <input type="text" name="label" required placeholder="Naam nieuwe versie..." class="w-full px-3 py-2">
                    <label class="flex items-center gap-2 text-gcn-muted cursor-pointer"><input type="checkbox" name="approve" value="1"> Goedkeuren als opdracht</label>
                    <button type="submit" class="fi-btn-secondary w-full text-xs">Snapshot vastleggen</button>
                </form>
            </div>
        </div>
    </div>

    {{-- ==================== TAB 2: BESTELMATEN ==================== --}}
    <div x-show="activeTab === 'werkvoorbereiding'" x-cloak class="fi-section overflow-hidden">
        <div class="px-6 py-4 border-b border-[#e3e6ea] flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-display font-semibold text-base text-gcn-ink">Bestelmaten</h3>
                <p class="text-xs text-gcn-muted">{{ $confirmedCount }} van {{ $totalElementsCount }} gecontroleerd</p>
            </div>
            <form action="{{ route('orders.generate', $project) }}" method="POST">
                @csrf
                <input type="hidden" name="requested_delivery_date" value="{{ now()->addDays(7)->format('Y-m-d') }}">
                <button type="submit" class="fi-btn-primary text-xs">Bestelvoorstel maken</button>
            </form>
        </div>
        <div class="divide-y divide-[#eef0f3]">
            @foreach($project->elements as $el)
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 text-sm">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-2.5">
                            <span class="font-display font-semibold text-gcn-ink">{{ $el->element_code }}</span>
                            <span class="text-gcn-muted">{{ $el->quantity }}× {{ $el->width_mm }} × {{ $el->height_mm }} mm</span>
                            <span class="fi-badge {{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'fi-badge-success' : ($el->measurement_status === 'indicatief_foto' ? 'fi-badge-warning' : 'fi-badge-gray') }}">
                                {{ $el->measurementStatusMeta()['label'] }}
                            </span>
                        </div>
                        <div class="text-xs text-gcn-muted">{{ \App\Services\CalculationRuleEngine::GLASS_TYPES[$el->glass_type]['label'] ?? $el->glass_type }}</div>
                    </div>
                    <form action="{{ route('projects.elements.confirm-measurement', [$project, $el]) }}" method="POST" class="flex items-center gap-2 text-xs">
                        @csrf
                        <input type="number" name="order_width_mm" value="{{ $el->order_width_mm ?? max(150, $el->width_mm - 6) }}" class="w-22 px-2.5 py-1.5 font-display font-semibold" required>
                        <span class="text-gcn-muted">×</span>
                        <input type="number" name="order_height_mm" value="{{ $el->order_height_mm ?? max(150, $el->height_mm - 6) }}" class="w-22 px-2.5 py-1.5 font-display font-semibold" required>
                        <button type="submit" class="{{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'fi-btn-secondary' : 'fi-btn-dark' }} text-xs !min-h-[36px]">
                            {{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'Wijzig' : 'Bevestig' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    {{-- ==================== TAB 3: BESTELLINGEN ==================== --}}
    <div x-show="activeTab === 'bestellingen'" x-cloak class="space-y-4">
        @forelse($project->supplierOrders as $order)
            @include('orders.partials.order-card', ['order' => $order])
        @empty
            <div class="fi-section p-12 text-center text-sm text-gcn-muted">Nog geen bestellingen voor dit dossier.</div>
        @endforelse
    </div>

    {{-- ==================== TAB 4: UITVOERING & NACALCULATIE ==================== --}}
    <div x-show="activeTab === 'uitvoering'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="fi-section p-6 space-y-4">
            <h3 class="font-display font-semibold text-base text-gcn-ink">Nacalculatie</h3>
            <dl class="space-y-2.5 text-sm tabular-nums">
                <div class="flex justify-between text-gcn-slate-light"><dt>Gewerkte uren vs. begroot</dt><dd class="font-display font-semibold text-gcn-ink">{{ number_format($nacalculatie['actual_hours'], 1, ',', '.') }} / {{ number_format($nacalculatie['budget_hours'], 1, ',', '.') }} u</dd></div>
                <div class="flex justify-between text-gcn-slate-light"><dt>Inkoop &amp; extra materiaal</dt><dd>€ {{ number_format(($nacalculatie['ordered_material'] ?: $nacalculatie['budget_material']) + $nacalculatie['extra_material'], 0, ',', '.') }}</dd></div>
                <div class="flex justify-between text-gcn-slate-light"><dt>Meerwerk</dt><dd>+ € {{ number_format($nacalculatie['extra_work_revenue'], 0, ',', '.') }}</dd></div>
                <div class="flex justify-between items-baseline pt-3 border-t border-[#e3e6ea]">
                    <dt class="font-semibold text-gcn-ink">Marge</dt>
                    <dd class="font-display text-xl font-bold text-[#236e0f]">€ {{ number_format($nacalculatie['actual_margin_euro'], 0, ',', '.') }} ({{ $nacalculatie['actual_margin_pct'] }}%)</dd>
                </div>
            </dl>
        </div>

        <div class="fi-section p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-semibold text-base text-gcn-ink">Registraties</h3>
                <a href="{{ route('execution.index', ['project_id' => $project->id]) }}" class="text-xs font-medium text-gcn-muted hover:text-gcn-ink">Buitendienst →</a>
            </div>
            <div class="divide-y divide-[#eef0f3] text-sm">
                @forelse($project->executionLogs as $log)
                    <div class="py-2.5 flex items-start justify-between gap-3">
                        <div>
                            <span class="font-medium text-gcn-ink">{{ \App\Models\ExecutionLog::TYPES[$log->log_type] ?? $log->log_type }}</span>
                            <span class="text-xs text-gcn-muted">· {{ $log->user?->name }}</span>
                            <p class="text-xs text-gcn-muted mt-0.5">{{ $log->description }}</p>
                        </div>
                        <span class="text-xs text-gcn-muted tabular-nums shrink-0">{{ $log->work_date->format('d-m') }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gcn-muted py-4">Nog geen registraties.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Hidden/Background Robaws Sync Panel --}}
    <div x-show="activeTab === 'robaws'" x-cloak class="fi-section p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-semibold text-base text-gcn-ink">Robaws synchronisatie</h3>
            <div class="flex flex-wrap gap-2">
                @foreach(['offerte' => 'Offerte', 'project' => 'Project', 'inkoop' => 'Inkoop', 'uren' => 'Uren'] as $eType => $eLbl)
                    <form action="{{ route('robaws.sync') }}" method="POST">@csrf
                        <input type="hidden" name="project_id" value="{{ $project->id }}"><input type="hidden" name="entity_type" value="{{ $eType }}">
                        <button type="submit" class="fi-btn-secondary text-xs !min-h-[34px] !py-1 !px-3">Sync {{ $eLbl }}</button>
                    </form>
                @endforeach
            </div>
        </div>
        <div class="divide-y divide-[#eef0f3] text-sm">
            @forelse($project->robawsSyncLogs as $sLog)
                <div class="py-2.5 flex items-center justify-between">
                    <span><strong class="font-medium">{{ ucfirst($sLog->entity_type) }}</strong> <span class="text-xs font-mono text-gcn-muted ml-1">{{ $sLog->robaws_reference }}</span></span>
                    @if($sLog->status === 'fout')
                        <form action="{{ route('robaws.retry', $sLog) }}" method="POST">@csrf<button class="fi-badge fi-badge-danger cursor-pointer">Herverwerken</button></form>
                    @else
                        <span class="fi-badge fi-badge-success">Synchroon</span>
                    @endif
                </div>
            @empty
                <p class="text-xs text-gcn-muted">Geen sync-events.</p>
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
            return (needsSafety && !g.is_safety) ? 'Let op: veiligheidsglas (33.1 / 44.2) vereist voor deze positie.' : '';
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
