@extends('layouts.app')

@section('title', $project->customer->name.' — '.$project->calculation_number)
@section('header', $project->customer->name)

@section('content')
@php
    $confirmedCount = $project->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
    $totalElementsCount = $project->elements->count();
    $photoMeasureCount = $project->elements->where('measurement_status', 'indicatief_foto')->count();
    $calcMeasureCount = $project->elements->where('measurement_status', 'calculatiemaat')->where('requires_reconfirmation', false)->count();
    $allMatenConfirmed = $project->allOrderMeasurementsConfirmed();
    $materialSummary = $project->materialStatusSummary();
    $hasProposals = $project->supplierOrders->where('status', 'voorstel')->isNotEmpty();
    $hasAnyOrders = $project->supplierOrders->isNotEmpty();
    $hasDefinitiveSchedule = $project->schedules->whereIn('status', ['definitief', 'in_uitvoering', 'afgerond'])->isNotEmpty();
    $hasProvisionalSchedule = $project->schedules->where('status', 'voorlopig')->isNotEmpty();
    $failedRobawsLogs = $project->robawsSyncLogs->where('status', 'fout');
    $pendingInquiry = $project->aiExtractions->where('type', 'aanvraag_uitlezen')->firstWhere('status', 'te_beoordelen');
    $confirmedInquiry = $project->aiExtractions->where('type', 'aanvraag_uitlezen')->firstWhere('status', 'bevestigd');
    $pendingPhotos = $project->aiExtractions->where('type', 'fotomaat_schatting')->where('status', 'te_beoordelen');

    $steps = [
        [
            'key' => 'calculatie',
            'num' => '1',
            'label' => 'Calculatie & Offerte',
            'sub' => $project->elements->sum('quantity').' ruiten · € '.number_format($totals['total_incl_vat'], 0, ',', '.'),
            'done' => $project->isPostOrder() || (bool) $project->work_package_generated_at,
        ],
        [
            'key' => 'werkvoorbereiding',
            'num' => '2',
            'label' => 'Werkpakket & Maten',
            'sub' => $confirmedCount.'/'.$totalElementsCount.' bevestigd',
            'done' => $allMatenConfirmed,
        ],
        [
            'key' => 'bestellingen',
            'num' => '3',
            'label' => 'Bestellingen',
            'sub' => $materialSummary['ready'] ? 'Compleet' : ($hasAnyOrders ? $project->supplierOrders->count().' order(s)' : 'Nog geen'),
            'done' => $materialSummary['ready'],
        ],
        [
            'key' => 'planning',
            'num' => '4',
            'label' => 'Planning',
            'sub' => $project->schedules->first() ? $project->schedules->first()->planned_date->format('d-m') : 'Inplannen',
            'done' => $hasDefinitiveSchedule,
        ],
        [
            'key' => 'uitvoering',
            'num' => '5',
            'label' => 'Uitvoering & Nacalc.',
            'sub' => number_format($nacalculatie['actual_hours'], 1, ',', '.').' u · '.$nacalculatie['actual_margin_pct'].'% marge',
            'done' => $project->status === 'gereed',
        ],
    ];
@endphp

<div class="space-y-6"
     x-data="{
         activeTab: '{{ $activeTab }}',
         switchTab(t) {
             this.activeTab = t;
             try {
                 const u = new URL(window.location);
                 u.searchParams.set('tab', t);
                 window.history.replaceState({}, '', u);
             } catch (e) {}
         }
     }">

    {{-- Rustige Dossierkop + 5-Staps Procesketen --}}
    <div class="fi-section overflow-hidden">
        <div class="p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="fi-ta-code">{{ $project->calculation_number }}</span>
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

                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button" @click="switchTab('robaws')"
                            class="px-3 py-1.5 rounded-lg border text-xs flex items-center gap-2 transition cursor-pointer {{ $failedRobawsLogs->isNotEmpty() ? 'bg-[#fbecec] border-red-200 text-[#b8322f]' : 'bg-[#f6f7f9] border-[#e3e6ea] text-gcn-muted hover:text-gcn-ink' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $failedRobawsLogs->isNotEmpty() ? 'bg-[#b8322f]' : 'bg-[#2b9610]' }}"></span>
                        <span class="font-mono text-[11px]">
                            @if($failedRobawsLogs->isNotEmpty())
                                Robaws: {{ $failedRobawsLogs->count() }} fout
                            @elseif($project->robaws_project_id || $project->robaws_offer_id)
                                {{ $project->robaws_project_id ?: $project->robaws_offer_id }}
                            @else
                                Robaws koppeling
                            @endif
                        </span>
                    </button>

                    <a href="{{ route('projects.print-offer', $project) }}" target="_blank" class="fi-btn-secondary text-xs !min-h-[38px]">
                        Offerte PDF
                    </a>
                </div>
            </div>

            {{-- Doorlopende 5-Staps Keten --}}
            <div class="mt-5 pt-5 border-t border-[#eef0f3] grid grid-cols-2 lg:grid-cols-5 gap-2">
                @foreach($steps as $st)
                    <a href="{{ route('projects.show', ['project' => $project, 'tab' => $st['key']]) }}"
                       @click.prevent="switchTab('{{ $st['key'] }}')"
                       :class="activeTab === '{{ $st['key'] }}'
                           ? 'bg-white border-[#89a8ba] shadow-xs ring-1 ring-[#89a8ba]/25'
                           : 'bg-[#f6f7f9] border-transparent hover:bg-[#f1f5f8]'"
                       class="px-3.5 py-2.5 rounded-xl border transition flex items-center gap-2.5 min-w-0">
                        <span class="w-6 h-6 rounded-full text-[11px] font-display font-semibold flex items-center justify-center shrink-0 {{ $st['done'] ? 'bg-[#e9f5e6] text-[#236e0f]' : 'bg-white border border-[#dadee1] text-gcn-slate' }}">
                            {{ $st['done'] ? '✓' : $st['num'] }}
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-gcn-ink truncate">{{ $st['label'] }}</div>
                            <div class="text-[11px] text-gcn-muted truncate tabular-nums">{{ $st['sub'] }}</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Synchrone Volgende-Stap Balk --}}
        <div class="px-6 py-3 bg-[#f8fafb] border-t border-[#eef0f3] flex flex-wrap items-center justify-between gap-3 text-xs">
            @if($pendingInquiry)
                <span class="text-gcn-slate-light">
                    <strong class="text-gcn-ink">AI-aanvraagvoorstel gekoppeld:</strong> Controleer de herkende klantgegevens, broncitaten en ruitposities hieronder om de calculatie te vullen.
                </span>
                <button type="button" x-show="activeTab !== 'calculatie'" @click="switchTab('calculatie')" class="fi-btn-primary text-xs !min-h-[36px]">
                    Voorstel controleren →
                </button>
            @elseif(! $project->isPostOrder() && ! $project->work_package_generated_at)
                <span class="text-gcn-slate-light">
                    <strong class="text-gcn-ink">Volgende stap:</strong> Keur de calculatie goed om het werkpakket te genereren en synchroon door te zetten naar Robaws.
                </span>
                <form action="{{ route('projects.work-package.generate', $project) }}" method="POST" data-sync>
                    @csrf
                    <button type="submit" class="fi-btn-primary text-xs !min-h-[36px]" @disabled($project->elements->isEmpty())>
                        Opdracht &amp; Werkpakket starten →
                    </button>
                </form>
            @elseif(! $allMatenConfirmed)
                <span class="text-gcn-slate-light">
                    <strong class="text-gcn-ink">Volgende stap:</strong> Controleer en bevestig de definitieve bestelmaten ({{ $confirmedCount }}/{{ $totalElementsCount }} gereed{{ $photoMeasureCount > 0 ? ', waarvan '.$photoMeasureCount.' fotomaat' : '' }}).
                </span>
                <button type="button" x-show="activeTab !== 'werkvoorbereiding'" @click="switchTab('werkvoorbereiding')" class="fi-btn-primary text-xs !min-h-[36px]">
                    Naar bestelmaten →
                </button>
            @elseif(! $hasAnyOrders)
                <span class="text-gcn-slate-light">
                    <strong class="text-gcn-ink">Alle bestelmaten zijn gecontroleerd.</strong> Genereer nu de bestelvoorstellen per glasleverancier.
                </span>
                <form action="{{ route('orders.generate', $project) }}" method="POST" data-sync>
                    @csrf
                    <input type="hidden" name="requested_delivery_date" value="{{ now()->addDays(7)->format('Y-m-d') }}">
                    <button type="submit" class="fi-btn-primary text-xs !min-h-[36px]">Bestelvoorstellen genereren →</button>
                </form>
            @elseif($hasProposals)
                <span class="text-gcn-slate-light">
                    <strong class="text-gcn-ink">Volgende stap:</strong> Controleer en geef het concept-bestelvoorstel vrij voor verzending (PDF/CSV).
                </span>
                <button type="button" x-show="activeTab !== 'bestellingen'" @click="switchTab('bestellingen')" class="fi-btn-primary text-xs !min-h-[36px]">
                    Bestelling vrijgeven →
                </button>
            @elseif(! $materialSummary['ready'])
                <span class="text-gcn-slate-light">
                    <strong class="text-gcn-ink">Materiaalstatus: {{ $materialSummary['label'] }}.</strong> U kunt de leverbevestiging controleren of alvast voorlopig inplannen.
                </span>
                <div class="flex items-center gap-2">
                    <button type="button" x-show="activeTab !== 'bestellingen'" @click="switchTab('bestellingen')" class="fi-btn-secondary text-xs !min-h-[34px]">Leverstatus</button>
                    <button type="button" x-show="activeTab !== 'planning'" @click="switchTab('planning')" class="fi-btn-dark text-xs !min-h-[34px]">Voorlopig inplannen →</button>
                </div>
            @elseif(! $hasDefinitiveSchedule)
                <span class="text-[#236e0f]">
                    <strong>Materiaal compleet geleverd.</strong> Dit dossier kan nu definitief op het planbord worden ingedeeld.
                </span>
                @if($hasProvisionalSchedule)
                    <form action="{{ route('planning.promote', $project->schedules->firstWhere('status', 'voorlopig')) }}" method="POST" data-sync>
                        @csrf
                        <button type="submit" class="fi-btn-primary text-xs !min-h-[36px]">Voorlopige planning nu definitief maken →</button>
                    </form>
                @else
                    <button type="button" x-show="activeTab !== 'planning'" @click="switchTab('planning')" class="fi-btn-primary text-xs !min-h-[36px]">
                        Definitief inplannen →
                    </button>
                @endif
            @elseif($project->status !== 'gereed')
                <span class="text-gcn-slate-light">
                    <strong class="text-gcn-ink">Ingepland voor uitvoering.</strong> Registreer gewerkte uren, meerwerk of gereedmelding voor live nacalculatie.
                </span>
                <div class="flex items-center gap-2">
                    <a href="{{ route('execution.index', ['project_id' => $project->id]) }}" class="fi-btn-secondary text-xs !min-h-[34px]">Mobiel werkpakket</a>
                    <button type="button" x-show="activeTab !== 'uitvoering'" @click="switchTab('uitvoering')" class="fi-btn-primary text-xs !min-h-[34px]">Uren &amp; Oplevering →</button>
                </div>
            @else
                <span class="text-[#236e0f] font-medium">
                    ✓ Volledige keten afgerond — Project gereedgemeld, nacalculatie berekend en synchroon verwerkt in Robaws.
                </span>
                <button type="button" x-show="activeTab !== 'uitvoering'" @click="switchTab('uitvoering')" class="fi-btn-secondary text-xs !min-h-[34px]">Bekijk nacalculatie</button>
            @endif
        </div>
    </div>

    @if($postOrderImpact && $postOrderImpact['has_changes'])
        <div class="fi-section px-5 py-3.5 bg-[#fcf4e3] border-amber-200 text-sm text-[#85520a] flex flex-wrap items-center justify-between gap-3">
            <span>Impactanalyse na opdracht: {{ $postOrderImpact['cost_delta'] >= 0 ? '+' : '' }}€ {{ number_format($postOrderImpact['cost_delta'], 2, ',', '.') }} excl. BTW ({{ $postOrderImpact['hours_delta'] >= 0 ? '+' : '' }}{{ $postOrderImpact['hours_delta'] }} uur t.o.v. vergrendelde opdrachtversie).</span>
        </div>
    @endif

    {{-- ==================== STAP 1: CALCULATIE & OFFERTE ==================== --}}
    <div x-show="activeTab === 'calculatie'" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start" x-data="{ showAdd: {{ ($project->elements->isEmpty() && ! $pendingInquiry) ? 'true' : 'false' }}, editElId: null, showAiSource: false }">
        <div class="lg:col-span-2 space-y-4">
            {{-- Gekoppeld AI-Aanvraagvoorstel binnen dít projectdossier --}}
            @if($pendingInquiry)
                @php $ext = $pendingInquiry->extracted_json; @endphp
                <div class="fi-ta border-[#cbd9e3]">
                    <div class="fi-ta-header bg-[#f8fafc]">
                        <div class="flex items-center gap-2.5">
                            <span class="fi-badge fi-badge-info">AI Aanvraagvoorstel</span>
                            <h3 class="font-display font-semibold text-sm text-gcn-ink">{{ $pendingInquiry->source_label }}</h3>
                        </div>
                        <span class="text-xs text-gcn-muted">Bevestig om ruiten over te nemen</span>
                    </div>

                    @if(! empty($pendingInquiry->missing_fields_json))
                        <div class="px-5 py-2.5 bg-[#fcf4e3] border-b border-amber-200 text-[#7c4d12] text-xs space-y-0.5">
                            @foreach($pendingInquiry->missing_fields_json as $mf)
                                <div><strong>Aanvullen ({{ $mf['field'] }}):</strong> {{ $mf['message'] }}</div>
                            @endforeach
                        </div>
                    @endif

                    @if(! empty($ext['elements']))
                        <div class="overflow-x-auto">
                            <table class="fi-ta-table">
                                <thead class="fi-ta-thead">
                                    <tr>
                                        <th class="fi-ta-th">Code</th>
                                        <th class="fi-ta-th">Positie</th>
                                        <th class="fi-ta-th">Voorstel</th>
                                        <th class="fi-ta-th">Maat (mm)</th>
                                        <th class="fi-ta-th">Broncitaat uit aanvraag</th>
                                    </tr>
                                </thead>
                                <tbody class="fi-ta-tbody text-xs">
                                    @foreach($ext['elements'] as $elRow)
                                        <tr class="fi-ta-tr">
                                            <td class="fi-ta-td"><span class="fi-ta-code">{{ $elRow['element_code'] }}</span></td>
                                            <td class="fi-ta-td whitespace-nowrap">{{ $elRow['facade_location'] }} · {{ $elRow['floor_level'] }}</td>
                                            <td class="fi-ta-td whitespace-nowrap font-medium text-gcn-ink">{{ $elRow['quantity'] }}× {{ $elRow['element_type'] }} ({{ $elRow['new_solution'] }})</td>
                                            <td class="fi-ta-td font-display font-semibold tabular-nums whitespace-nowrap">{{ $elRow['width_mm'] }} × {{ $elRow['height_mm'] }}</td>
                                            <td class="fi-ta-td text-gcn-muted italic">"{{ $elRow['source_excerpt'] }}"</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <form action="{{ route('ai.confirm-inquiry', $pendingInquiry) }}" method="POST" data-sync class="p-5 bg-[#fafbfc] border-t border-[#e3e6ea] grid grid-cols-1 sm:grid-cols-6 gap-3 text-xs items-end">
                        @csrf
                        <div class="sm:col-span-2">
                            <label class="block font-medium text-gcn-muted mb-1">Klant ({{ $ext['customer_name']['source'] ?? 'bron' }})</label>
                            <input type="text" name="customer_name" value="{{ $ext['customer_name']['value'] ?? $project->customer->name }}" required class="w-full px-2.5 py-1.5 !min-h-[36px]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-medium text-gcn-muted mb-1">Adres</label>
                            <input type="text" name="site_address" value="{{ $ext['site_address']['value'] ?? $project->site_address }}" required class="w-full px-2.5 py-1.5 !min-h-[36px]">
                        </div>
                        <div>
                            <label class="block font-medium text-gcn-muted mb-1">Postcode</label>
                            <input type="text" name="site_postal_code" value="{{ $ext['site_postal_code']['value'] ?? $project->site_postal_code }}" required class="w-full px-2.5 py-1.5 !min-h-[36px]">
                        </div>
                        <div>
                            <label class="block font-medium text-gcn-muted mb-1">Plaats</label>
                            <input type="text" name="site_city" value="{{ $ext['site_city']['value'] ?? $project->site_city }}" required class="w-full px-2.5 py-1.5 !min-h-[36px]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-medium text-gcn-muted mb-1">Objecttype (BTW)</label>
                            <select name="object_type" class="w-full px-2.5 py-1.5 !min-h-[36px]">
                                @foreach(\App\Models\Project::OBJECT_TYPES as $k => $lbl)
                                    <option value="{{ $k }}" @selected(($ext['object_type']['value'] ?? $project->object_type) === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-gcn-muted mb-1">Windgebied</label>
                            <select name="wind_zone" class="w-full px-2.5 py-1.5 !min-h-[36px]">
                                @foreach(['I', 'II', 'III'] as $wz)
                                    <option value="{{ $wz }}" @selected(($ext['wind_zone']['value'] ?? $project->wind_zone) === $wz)>Gebied {{ $wz }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-gcn-muted mb-1">Hoogte (m)</label>
                            <input type="number" step="0.1" name="building_height_m" value="{{ $ext['building_height_m']['value'] ?? $project->building_height_m }}" required class="w-full px-2.5 py-1.5 !min-h-[36px]">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="fi-btn-primary w-full text-xs !min-h-[36px]">
                                Voorstel bevestigen &amp; doorrekenen →
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Filament RelationManager Table: Elementen --}}
            <div class="fi-ta">
                <div class="fi-ta-header">
                    <div class="flex items-center gap-2.5">
                        <h3 class="font-display font-semibold text-base text-gcn-ink">Elementen</h3>
                        <span class="fi-badge fi-badge-gray tabular-nums">{{ $project->elements->count() }}</span>
                    </div>
                    <button type="button" @click="showAdd = !showAdd" class="fi-btn-primary text-xs !min-h-[36px]" x-text="showAdd ? 'Sluiten' : '+ Nieuw element'"></button>
                </div>

                {{-- Gekoppelde AI-fotomaatschatting voor dít project --}}
                @foreach($pendingPhotos as $pPhoto)
                    @php $ph = $pPhoto->extracted_json; @endphp
                    <div class="px-5 py-3 bg-[#f8fafc] border-b border-[#e3e6ea] flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div>
                            <span class="fi-badge fi-badge-warning mr-1.5">AI Fotomaat klaar</span>
                            <strong class="text-gcn-ink">{{ $ph['estimated_width_mm'] }} × {{ $ph['estimated_height_mm'] }} mm (±{{ $ph['uncertainty_mm'] }} mm)</strong>
                            <span class="text-gcn-muted">· {{ $pPhoto->source_label }}</span>
                        </div>
                        <form action="{{ route('ai.attach-photo', $pPhoto) }}" method="POST" data-sync class="flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="project_id" value="{{ $project->id }}">
                            <select name="facade_location" class="px-2 py-1 !min-h-[30px] text-xs">
                                <option>Zijgevel links</option><option>Voorgevel</option><option>Achtergevel</option>
                            </select>
                            <input type="hidden" name="floor_level" value="Begane grond">
                            <button type="submit" class="fi-ta-action">Toevoegen als Fotomaat →</button>
                        </form>
                    </div>
                @endforeach

                {{-- Live Ruit-Configurator --}}
                <div x-show="showAdd" x-cloak x-transition class="p-6 bg-[#fafbfc] border-b border-[#e3e6ea]"
                     x-data="elementRuleForm(
                         @js($clientRules),
                         {{ (float) $project->priceList->min_billing_area_m2 }},
                         '{{ $project->wind_zone }}',
                         {{ (float) $project->building_height_m }},
                         @js($project->priceList->rates_json ?? []),
                         {{ (float) $project->priceList->labor_hourly_rate }},
                         {{ (float) $project->margin_pct }},
                         '{{ route('ai.estimate-photo') }}',
                         {{ $project->id }}
                     )">
                    <form action="{{ route('projects.elements.store', $project) }}" method="POST" data-sync enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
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
                                    <label class="block font-medium text-gcn-muted mb-1">Toegestane oplossing</label>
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

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 items-end">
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
                                <div>
                                    <label class="block font-medium text-gcn-muted mb-1">Maatsoort</label>
                                    <select name="measurement_status" x-model="measurementStatus" class="w-full px-2.5 py-1.5">
                                        <option value="calculatiemaat">Calculatiemaat</option>
                                        <option value="indicatief_foto">Fotomaat (indicatief)</option>
                                    </select>
                                </div>
                            </div>

                            <input type="hidden" name="photo_reference_note" :value="photoReferenceNote">

                            <div class="pt-1">
                                <button type="button" @click="showPhotoAssist = !showPhotoAssist" class="text-[11px] font-medium text-gcn-muted hover:text-gcn-ink underline cursor-pointer">
                                    <span x-text="showPhotoAssist ? 'Sluit fotomaat-assistent' : 'Geen fysieke maat? Schat indicatief via foto-referentie (AI)'"></span>
                                </button>

                                <div x-show="showPhotoAssist" x-cloak x-transition class="mt-2 p-3.5 rounded-xl bg-white border border-[#dce4ea] space-y-2.5">
                                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                                        <div class="col-span-2">
                                            <label class="block text-[11px] text-gcn-muted mb-0.5">Referentie in beeld</label>
                                            <input type="text" x-model="photoRefObject" class="w-full px-2 py-1 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] text-gcn-muted mb-0.5">Echte maat (mm)</label>
                                            <input type="number" x-model.number="photoRefRealMm" class="w-full px-2 py-1 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] text-gcn-muted mb-0.5">Ruit B (px)</label>
                                            <input type="number" x-model.number="photoPaneWPx" class="w-full px-2 py-1 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] text-gcn-muted mb-0.5">Ruit H (px)</label>
                                            <input type="number" x-model.number="photoPaneHPx" class="w-full px-2 py-1 text-xs">
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] text-gcn-muted">Wordt gemarkeerd als <strong>Fotomaat</strong> (blokkeert bestelling tot nameting).</span>
                                        <button type="button" @click="runPhotoEstimate()" :disabled="photoBusy" class="fi-btn-secondary !min-h-[32px] text-xs">
                                            <span x-text="photoBusy ? 'Berekenen...' : 'Neem schatting over'"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <p x-show="photoReferenceNote" x-text="photoReferenceNote" class="text-[#7c4d12] bg-[#fcf4e3] px-3 py-1.5 rounded-lg"></p>
                            <p x-show="allowedSolutions.length === 0" class="text-[#b8322f] font-medium">Ongeldige combinatie — kies eerst glas verwijderen.</p>
                            <p x-show="safetyWarning" x-text="safetyWarning" class="text-[#b8322f] font-medium"></p>

                            <div class="pt-1 flex justify-end">
                                <button type="submit" :disabled="allowedSolutions.length === 0" class="fi-btn-primary text-xs disabled:opacity-40">Element opslaan &amp; doorrekenen</button>
                            </div>
                        </div>

                        <div class="md:col-span-4 blueprint-grid rounded-xl border border-[#e3e6ea] p-4 flex flex-col items-center justify-between min-h-[248px]">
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

                            <div class="w-full pt-2.5 border-t border-[#e3e6ea] space-y-1 text-xs tabular-nums">
                                <div class="flex items-center justify-between">
                                    <span class="text-gcn-muted">Factuur m²</span>
                                    <span class="font-medium text-gcn-ink" x-text="billingArea.toFixed(2) + ' m²'"></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gcn-muted">Arbeidsnorm</span>
                                    <span class="font-medium text-gcn-ink" x-text="estimatedHours.toFixed(1) + ' uur'"></span>
                                </div>
                                <div class="flex items-center justify-between pt-1 border-t border-[#eef0f3]">
                                    <span class="font-medium text-gcn-ink">Richtprijs excl.</span>
                                    <strong class="font-display text-sm text-gcn-ink" x-text="'€ ' + estimatedLineExcl.toLocaleString('nl-NL')"></strong>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                @if($project->elements->isEmpty())
                    <div class="p-10 text-center text-sm text-gcn-muted">Nog geen elementrecords opgenomen.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="fi-ta-table">
                            <thead class="fi-ta-thead">
                                <tr>
                                    <th class="fi-ta-th">Code</th>
                                    <th class="fi-ta-th">Positie</th>
                                    <th class="fi-ta-th">Uitvoering &amp; Glas</th>
                                    <th class="fi-ta-th">Aantal</th>
                                    <th class="fi-ta-th">Maat (mm)</th>
                                    <th class="fi-ta-th">Factuur m²</th>
                                    <th class="fi-ta-th">Status</th>
                                    <th class="fi-ta-th text-right">Bedrag excl.</th>
                                    <th class="fi-ta-th text-right">Acties</th>
                                </tr>
                            </thead>
                            <tbody class="fi-ta-tbody">
                                @foreach($project->elements as $el)
                                    @php
                                        $glassLabel = \App\Services\CalculationRuleEngine::GLASS_TYPES[$el->glass_type]['label'] ?? $el->glass_type;
                                    @endphp
                                    <tr class="fi-ta-tr">
                                        <td class="fi-ta-td">
                                            <span class="fi-ta-code">{{ $el->element_code }}</span>
                                        </td>
                                        <td class="fi-ta-td">
                                            <div class="font-medium text-gcn-ink text-xs whitespace-nowrap">{{ $el->facade_location }}</div>
                                            <div class="text-[11px] text-gcn-muted whitespace-nowrap">{{ $el->floor_level }}</div>
                                        </td>
                                        <td class="fi-ta-td">
                                            <div class="font-medium text-gcn-ink text-xs">{{ \App\Services\CalculationRuleEngine::ELEMENT_TYPES[$el->element_type] ?? $el->element_type }} · {{ \App\Services\CalculationRuleEngine::NEW_SOLUTIONS[$el->new_solution] ?? $el->new_solution }}</div>
                                            <div class="text-[11px] text-gcn-muted truncate max-w-[200px]">{{ $glassLabel }}</div>
                                        </td>
                                        <td class="fi-ta-td text-xs font-semibold tabular-nums whitespace-nowrap">
                                            {{ $el->quantity }}×
                                        </td>
                                        <td class="fi-ta-td text-xs font-display font-semibold tabular-nums whitespace-nowrap">
                                            {{ $el->width_mm }} × {{ $el->height_mm }}
                                        </td>
                                        <td class="fi-ta-td text-xs tabular-nums whitespace-nowrap">
                                            {{ number_format((float) $el->billing_area_m2, 2, ',', '.') }} m²
                                        </td>
                                        <td class="fi-ta-td whitespace-nowrap">
                                            @if($el->measurement_status === 'indicatief_foto')
                                                <span class="fi-badge fi-badge-warning">Fotomaat</span>
                                            @elseif($el->measurement_status === 'bestelmaat_gecontroleerd')
                                                <span class="fi-badge fi-badge-success">Bestelmaat ✓</span>
                                            @else
                                                <span class="fi-badge fi-badge-gray">Calculatiemaat</span>
                                            @endif
                                        </td>
                                        <td class="fi-ta-td text-right font-display font-semibold text-gcn-ink tabular-nums whitespace-nowrap">
                                            € {{ number_format((float) $el->line_total_excl_vat, 2, ',', '.') }}
                                        </td>
                                        <td class="fi-ta-td text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-3">
                                                <button type="button" @click="editElId = (editElId === {{ $el->id }} ? null : {{ $el->id }})" class="fi-ta-action-muted">
                                                    <span x-text="editElId === {{ $el->id }} ? 'Sluit' : 'Bewerken'"></span>
                                                </button>
                                                <form action="{{ route('projects.elements.destroy', [$project, $el]) }}" method="POST" data-sync onsubmit="return confirm('Element verwijderen?')" class="inline">
                                                    @csrf @method('DELETE')
                                                    <button class="text-xs text-[#b8322f] hover:underline cursor-pointer">Verwijder</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>

                                    @if($el->requires_reconfirmation)
                                        <tr class="bg-[#fbecec]/60">
                                            <td colspan="9" class="px-5 py-2.5">
                                                <form action="{{ route('projects.elements.reconfirm', [$project, $el]) }}" method="POST" data-sync class="flex items-center justify-between text-xs text-[#b8322f]">
                                                    @csrf
                                                    <span><strong>{{ $el->element_code }} herbevestigen verplicht:</strong> {{ $el->reconfirmation_reason }}</span>
                                                    <button class="font-semibold underline cursor-pointer shrink-0 ml-3">Bevestig keuzes</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endif

                                    <tr x-show="editElId === {{ $el->id }}" x-cloak class="bg-[#fafbfc]">
                                        <td colspan="9" class="px-5 py-4">
                                            <form action="{{ route('projects.elements.update', [$project, $el]) }}" method="POST" data-sync class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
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
                                                <button type="submit" class="fi-btn-primary text-xs">Wijziging opslaan</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="fi-ta-tfoot">
                                <tr>
                                    <td colspan="3" class="fi-ta-td text-gcn-ink">Som elementregels (werkelijk {{ number_format($totals['total_actual_m2'], 2, ',', '.') }} m²)</td>
                                    <td class="fi-ta-td tabular-nums">{{ $project->elements->sum('quantity') }}×</td>
                                    <td class="fi-ta-td"></td>
                                    <td class="fi-ta-td tabular-nums">{{ number_format($totals['total_billing_m2'], 2, ',', '.') }} m²</td>
                                    <td class="fi-ta-td"></td>
                                    <td class="fi-ta-td text-right font-display tabular-nums">€ {{ number_format((float) $project->elements->sum('line_total_excl_vat'), 2, ',', '.') }}</td>
                                    <td class="fi-ta-td"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif

                @if($confirmedInquiry)
                    <div class="fi-ta-footer">
                        <span>AI-herkomst: <strong class="text-gcn-ink">{{ $confirmedInquiry->source_label }}</strong> (gecontroleerd &amp; bevestigd)</span>
                        @if(! empty($confirmedInquiry->corrections_json))
                            <span>{{ count($confirmedInquiry->corrections_json) }} handmatige correctie(s) gelogd</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Rechterkolom: Begroting + Offerteversies Tabel --}}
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
                    <div class="flex justify-between text-gcn-slate-light"><dt class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-[#c9d4dc]"></span>Reis, materieel &amp; opslag</dt><dd>€ {{ number_format($totals['travel_cost'] + $totals['equipment_cost'] + $totals['margin_amount'], 2, ',', '.') }}</dd></div>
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

                @if(! $project->work_package_generated_at)
                    <form action="{{ route('projects.work-package.generate', $project) }}" method="POST" data-sync class="pt-1">
                        @csrf
                        <button type="submit" class="fi-btn-primary w-full text-xs" @disabled($project->elements->isEmpty())>
                            Offerte goedkeuren &amp; Werkpakket →
                        </button>
                    </form>
                @endif
            </div>

            {{-- Filament Tabel: Offerteversies --}}
            <div class="fi-ta">
                <div class="fi-ta-header">
                    <h3 class="font-display font-semibold text-sm text-gcn-ink">Offerteversies</h3>
                    <span class="text-[11px] text-gcn-muted">Snapshots</span>
                </div>
                <table class="fi-ta-table">
                    <thead class="fi-ta-thead">
                        <tr>
                            <th class="fi-ta-th">Versie</th>
                            <th class="fi-ta-th text-right">Incl. BTW</th>
                            <th class="fi-ta-th text-right">PDF</th>
                        </tr>
                    </thead>
                    <tbody class="fi-ta-tbody">
                        @foreach($project->versions as $ver)
                            <tr class="fi-ta-tr">
                                <td class="fi-ta-td text-xs">
                                    <span class="fi-ta-code">v{{ $ver->version_number }}</span>
                                    @if($ver->is_approved)<span class="fi-badge fi-badge-success ml-1">Opdracht</span>@endif
                                </td>
                                <td class="fi-ta-td text-right font-display font-semibold text-xs tabular-nums">
                                    € {{ number_format((float) $ver->total_incl_vat, 0, ',', '.') }}
                                </td>
                                <td class="fi-ta-td text-right">
                                    <a href="{{ route('projects.print-offer', [$project, $ver]) }}" target="_blank" class="fi-ta-action-muted">PDF</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <form action="{{ route('projects.versions.store', $project) }}" method="POST" data-sync class="p-4 bg-[#fafbfc] border-t border-[#e3e6ea] space-y-2.5 text-xs">
                    @csrf
                    <input type="text" name="label" required placeholder="Omschrijving nieuwe versie..." class="w-full px-3 py-1.5 !min-h-[36px]">
                    <label class="flex items-center gap-2 text-gcn-muted cursor-pointer"><input type="checkbox" name="approve" value="1" class="fi-checkbox"> Direct goedkeuren als opdracht</label>
                    <button type="submit" class="fi-btn-secondary w-full text-xs !min-h-[36px]">Snapshot vastleggen</button>
                </form>
            </div>
        </div>
    </div>

    {{-- ==================== STAP 2: WERKPAKKET & BESTELMATEN (FILAMENT TABEL) ==================== --}}
    <div x-show="activeTab === 'werkvoorbereiding'" x-cloak>
        <div class="fi-ta">
            <div class="fi-ta-header">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h3 class="font-display font-semibold text-base text-gcn-ink">Bestelmaten controle</h3>
                        <span class="fi-badge {{ $allMatenConfirmed ? 'fi-badge-success' : 'fi-badge-warning' }} tabular-nums">{{ $confirmedCount }} / {{ $totalElementsCount }}</span>
                    </div>
                    @if($photoMeasureCount > 0)
                        <p class="text-xs text-[#7c4d12] mt-0.5">{{ $photoMeasureCount }} positie(s) met indicatieve fotomaat — fysieke nameting verplicht.</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if($calcMeasureCount > 0)
                        <form action="{{ route('projects.elements.confirm-all-measurements', $project) }}" method="POST" data-sync>
                            @csrf
                            <button type="submit" class="fi-btn-secondary text-xs !min-h-[36px]">
                                Bevestig {{ $calcMeasureCount }} calculatiema{{ $calcMeasureCount === 1 ? 'at' : 'ten' }} (-6 mm)
                            </button>
                        </form>
                    @endif

                    <form action="{{ route('orders.generate', $project) }}" method="POST" data-sync>
                        @csrf
                        <input type="hidden" name="requested_delivery_date" value="{{ now()->addDays(7)->format('Y-m-d') }}">
                        <button type="submit" class="fi-btn-primary text-xs !min-h-[36px]">
                            Bestelvoorstellen genereren →
                        </button>
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="fi-ta-table">
                    <thead class="fi-ta-thead">
                        <tr>
                            <th class="fi-ta-th">Code</th>
                            <th class="fi-ta-th">Gevel &amp; Laag</th>
                            <th class="fi-ta-th">Glassoort</th>
                            <th class="fi-ta-th">Leverancier</th>
                            <th class="fi-ta-th">Opnamemaat</th>
                            <th class="fi-ta-th">Maatstatus</th>
                            <th class="fi-ta-th text-right">Definitieve bestelmaat (B × H mm)</th>
                        </tr>
                    </thead>
                    <tbody class="fi-ta-tbody">
                        @foreach($project->elements as $el)
                            <tr class="fi-ta-tr">
                                <td class="fi-ta-td"><span class="fi-ta-code">{{ $el->element_code }}</span></td>
                                <td class="fi-ta-td text-xs">
                                    <div class="font-medium text-gcn-ink">{{ $el->facade_location }}</div>
                                    <div class="text-gcn-muted">{{ $el->floor_level }}</div>
                                </td>
                                <td class="fi-ta-td text-xs">{{ \App\Services\CalculationRuleEngine::GLASS_TYPES[$el->glass_type]['label'] ?? $el->glass_type }}</td>
                                <td class="fi-ta-td text-xs font-medium text-gcn-ink">{{ $el->supplier_name }}</td>
                                <td class="fi-ta-td text-xs tabular-nums whitespace-nowrap">{{ $el->quantity }}× {{ $el->width_mm }} × {{ $el->height_mm }} mm</td>
                                <td class="fi-ta-td whitespace-nowrap">
                                    <span class="fi-badge {{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'fi-badge-success' : ($el->measurement_status === 'indicatief_foto' ? 'fi-badge-warning' : 'fi-badge-gray') }}">
                                        {{ $el->measurementStatusMeta()['label'] }}
                                    </span>
                                </td>
                                <td class="fi-ta-td text-right whitespace-nowrap">
                                    <form action="{{ route('projects.elements.confirm-measurement', [$project, $el]) }}" method="POST" data-sync class="inline-flex items-center justify-end gap-2 text-xs">
                                        @csrf
                                        <input type="number" name="order_width_mm" value="{{ $el->order_width_mm ?? max(150, $el->width_mm - 6) }}" class="w-20 px-2 py-1 !min-h-[34px] font-display font-semibold" required aria-label="Bestelbreedte">
                                        <span class="text-gcn-muted">×</span>
                                        <input type="number" name="order_height_mm" value="{{ $el->order_height_mm ?? max(150, $el->height_mm - 6) }}" class="w-20 px-2 py-1 !min-h-[34px] font-display font-semibold" required aria-label="Bestelhoogte">
                                        <button type="submit" class="{{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'fi-btn-secondary' : 'fi-btn-dark' }} text-xs !min-h-[34px] !py-1 !px-3">
                                            {{ $el->measurement_status === 'bestelmaat_gecontroleerd' ? 'Wijzig' : 'Bevestig' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="fi-ta-footer">
                <span>Indicatieve fotomaten worden nooit automatisch omgezet naar bestelmaten</span>
                <span>{{ $confirmedCount }} van {{ $totalElementsCount }} gecontroleerd</span>
            </div>
        </div>
    </div>

    {{-- ==================== STAP 3: BESTELLINGEN (FILAMENT TABEL) ==================== --}}
    <div x-show="activeTab === 'bestellingen'" x-cloak class="space-y-4">
        @if($project->supplierOrders->isNotEmpty())
            <div class="fi-section px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-2 h-2 rounded-full {{ $materialSummary['ready'] ? 'bg-[#2b9610]' : 'bg-[#89a8ba]' }}"></span>
                    <span class="font-medium text-gcn-ink">Gecombineerde materiaalstatus: {{ $materialSummary['label'] }}</span>
                </div>
                <button type="button" @click="switchTab('planning')" class="{{ $materialSummary['ready'] ? 'fi-btn-primary' : 'fi-btn-secondary' }} text-xs !min-h-[34px]">
                    {{ $materialSummary['ready'] ? 'Door naar definitieve planning →' : 'Alvast voorlopig inplannen →' }}
                </button>
            </div>

            @include('orders.partials.orders-table', ['orders' => $project->supplierOrders, 'compact' => true])
        @else
            <div class="fi-ta p-10 text-center space-y-3">
                <p class="text-sm text-gcn-muted">Nog geen bestelrecords voor dit dossier.</p>
                @if($allMatenConfirmed)
                    <form action="{{ route('orders.generate', $project) }}" method="POST" data-sync class="inline-block">
                        @csrf
                        <input type="hidden" name="requested_delivery_date" value="{{ now()->addDays(7)->format('Y-m-d') }}">
                        <button type="submit" class="fi-btn-primary text-xs">Bestelvoorstellen nu genereren →</button>
                    </form>
                @else
                    <button type="button" @click="switchTab('werkvoorbereiding')" class="fi-btn-secondary text-xs">Bevestig eerst de bestelmaten →</button>
                @endif
            </div>
        @endif
    </div>

    {{-- ==================== STAP 4: PERSONEELSPLANNING (FILAMENT TABEL + FORMULIER) ==================== --}}
    <div x-show="activeTab === 'planning'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 space-y-4">
            <div class="fi-section p-5 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="space-y-1">
                    <div class="font-semibold text-gcn-ink">Materiaal-gate: {{ $materialSummary['label'] }}</div>
                    <div class="text-gcn-muted">
                        Vereiste vaardigheden:
                        @foreach($requiredSkills as $sk)
                            <span class="inline-block px-2 py-0.5 rounded bg-[#f1f5f8] text-gcn-ink font-medium mr-1">{{ $sk }}</span>
                        @endforeach
                    </div>
                </div>
                <a href="{{ route('planning.index', ['project_id' => $project->id]) }}" class="fi-btn-secondary text-xs !min-h-[34px]">Volledig weekplanbord →</a>
            </div>

            <div class="fi-ta">
                <div class="fi-ta-header">
                    <div class="flex items-center gap-2.5">
                        <h3 class="font-display font-semibold text-base text-gcn-ink">Ingeplande ritten</h3>
                        <span class="fi-badge fi-badge-gray tabular-nums">{{ $project->schedules->count() }}</span>
                    </div>
                </div>

                @if($project->schedules->isEmpty())
                    <div class="p-8 text-center text-sm text-gcn-muted">Nog geen planningsrecords voor dit dossier.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="fi-ta-table">
                            <thead class="fi-ta-thead">
                                <tr>
                                    <th class="fi-ta-th">Datum</th>
                                    <th class="fi-ta-th">Tijdvak</th>
                                    <th class="fi-ta-th">Monteurs</th>
                                    <th class="fi-ta-th">Materieel</th>
                                    <th class="fi-ta-th">Status</th>
                                    <th class="fi-ta-th text-right">Actie</th>
                                </tr>
                            </thead>
                            <tbody class="fi-ta-tbody">
                                @foreach($project->schedules as $sched)
                                    <tr class="fi-ta-tr">
                                        <td class="fi-ta-td font-display font-semibold text-xs whitespace-nowrap">
                                            {{ $sched->planned_date->format('d-m-Y') }}
                                        </td>
                                        <td class="fi-ta-td text-xs tabular-nums whitespace-nowrap">
                                            {{ $sched->start_time }}–{{ $sched->end_time }}
                                        </td>
                                        <td class="fi-ta-td text-xs">
                                            {{ collect($sched->crew_user_ids ?? [])->map(fn($id) => $usersMap[$id]->name ?? 'Monteur')->implode(', ') }}
                                        </td>
                                        <td class="fi-ta-td text-xs">
                                            @foreach(collect($sched->resource_ids ?? [])->map(fn($id) => $resourcesMap[$id]->code ?? '')->filter() as $rCode)
                                                <span class="fi-ta-code mr-1">{{ $rCode }}</span>
                                            @endforeach
                                        </td>
                                        <td class="fi-ta-td whitespace-nowrap">
                                            <span class="fi-badge {{ in_array($sched->status, ['definitief', 'in_uitvoering', 'afgerond']) ? 'fi-badge-success' : 'fi-badge-warning' }}">
                                                {{ $sched->statusMeta()['label'] }}
                                            </span>
                                        </td>
                                        <td class="fi-ta-td text-right whitespace-nowrap">
                                            @if($sched->status === 'voorlopig')
                                                <form action="{{ route('planning.promote', $sched) }}" method="POST" data-sync class="inline">
                                                    @csrf
                                                    <button type="submit" class="fi-ta-action">Definitief vrijgeven →</button>
                                                </form>
                                            @else
                                                <button type="button" @click="switchTab('uitvoering')" class="fi-ta-action">Naar uitvoering →</button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if($confirmedInquiry)
                    <div class="fi-ta-footer">
                        <span>AI-herkomst: <strong class="text-gcn-ink">{{ $confirmedInquiry->source_label }}</strong> (gecontroleerd &amp; bevestigd)</span>
                        @if(! empty($confirmedInquiry->corrections_json))
                            <span>{{ count($confirmedInquiry->corrections_json) }} handmatige correctie(s) gelogd</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <div class="fi-section p-6"
             x-data="plannerWidget(
                 '{{ route('planning.check') }}',
                 '{{ csrf_token() }}',
                 '{{ $project->id }}',
                 @js($monteurs->take(2)->pluck('id')->values()),
                 @js($resources->where('type', 'voertuig')->take(1)->pluck('id')->values()),
                 '{{ $materialSummary['ready'] ? 'definitief' : 'voorlopig' }}',
                 { '{{ $project->id }}': {{ max(1, round((float) $totals['total_hours'], 1)) }} }
             )">
            <h3 class="font-display font-semibold text-base text-gcn-ink mb-4">Ploeg &amp; bus toewijzen</h3>
            <form action="{{ route('planning.store') }}" method="POST" data-sync class="space-y-3.5 text-xs">
                @csrf
                <input type="hidden" name="return_to" value="project">
                <input type="hidden" name="project_id" value="{{ $project->id }}">
                <input type="hidden" name="start_time" value="07:30">
                <input type="hidden" name="end_time" value="16:00">

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Uitvoeringsdatum</label>
                        <input type="date" name="planned_date" x-model="plannedDate" @change="runCheck()" required class="w-full px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Status</label>
                        <select name="status" x-model="status" @change="runCheck()" class="w-full px-2.5 py-2">
                            <option value="definitief">Definitief</option>
                            <option value="voorlopig">Voorlopig</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-medium text-gcn-muted mb-1">Begrote uren uit calculatie</label>
                    <input type="number" step="0.5" name="estimated_hours" x-model="estimatedHours" required class="w-full px-2.5 py-1.5 font-display font-semibold">
                </div>

                <div>
                    <label class="block font-medium text-gcn-muted mb-1.5">Monteurs</label>
                    <div class="grid grid-cols-2 gap-1.5 p-2.5 rounded-xl bg-[#f6f7f9] border border-[#e3e6ea]">
                        @foreach($monteurs as $m)
                            <label class="flex items-center gap-2 cursor-pointer text-gcn-ink">
                                <input type="checkbox" name="crew_user_ids[]" value="{{ $m->id }}" x-model="crewIds" @change="runCheck()" class="fi-checkbox">
                                <span class="truncate">{{ explode(' ', $m->name)[0] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block font-medium text-gcn-muted mb-1.5">Servicebus &amp; materieel</label>
                    <div class="space-y-1 p-2.5 rounded-xl bg-[#f6f7f9] border border-[#e3e6ea] max-h-32 overflow-y-auto">
                        @foreach($resources as $res)
                            <label class="flex items-center gap-2 cursor-pointer text-gcn-muted">
                                <input type="checkbox" name="resource_ids[]" value="{{ $res->id }}" x-model="resourceIds" @change="runCheck()" class="fi-checkbox">
                                <span class="truncate"><strong class="font-medium text-gcn-ink">{{ $res->code }}</strong> · {{ $res->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div x-show="checkResult" x-cloak class="space-y-2">
                    <template x-if="checkResult && checkResult.conflicts.length > 0">
                        <div class="p-3 rounded-xl bg-[#fbecec] text-[#b8322f] space-y-1">
                            <template x-for="c in checkResult.conflicts" :key="c.message"><div x-text="c.message"></div></template>
                        </div>
                    </template>
                    <template x-if="checkResult && checkResult.warnings && checkResult.warnings.length > 0">
                        <div class="p-2.5 rounded-xl bg-[#fcf4e3] text-[#7c4d12] space-y-1">
                            <template x-for="w in checkResult.warnings" :key="w"><div x-text="w"></div></template>
                        </div>
                    </template>
                    <template x-if="checkResult && checkResult.alternatives.length > 0">
                        <div class="space-y-1">
                            <template x-for="alt in checkResult.alternatives" :key="alt.date">
                                <button type="button" @click="applyAlternative(alt)" class="w-full text-left px-3 py-2 rounded-xl bg-[#f1f5f8] text-gcn-ink font-medium hover:bg-[#e6eef4] cursor-pointer" x-text="'Alternatief: ' + alt.date_label + ' (' + alt.crew_names.join(' & ') + ')'"></button>
                            </template>
                        </div>
                    </template>
                    <template x-if="checkResult && checkResult.conflicts.length === 0">
                        <div class="px-3 py-2 rounded-xl bg-[#f1f8ef] text-[#236e0f] font-medium">Geen conflicten — direct inplanbaar.</div>
                    </template>
                </div>

                <button type="submit" class="fi-btn-primary w-full text-xs">Planning vastleggen</button>
            </form>
        </div>
    </div>

    {{-- ==================== STAP 5: UITVOERING & NACALCULATIE (FILAMENT TABELLEN) ==================== --}}
    <div x-show="activeTab === 'uitvoering'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 space-y-5">
            @php
                $hoursRatio = $nacalculatie['budget_hours'] > 0
                    ? min(100, round(($nacalculatie['actual_hours'] / $nacalculatie['budget_hours']) * 100))
                    : 0;
                $overHours = $nacalculatie['actual_hours'] > $nacalculatie['budget_hours'] && $nacalculatie['budget_hours'] > 0;
            @endphp

            <div class="fi-ta">
                <div class="fi-ta-header">
                    <h3 class="font-display font-semibold text-base text-gcn-ink">Real-time Nacalculatie</h3>
                    <span class="fi-badge {{ $project->status === 'gereed' ? 'fi-badge-success' : 'fi-badge-info' }}">
                        {{ $project->status === 'gereed' ? 'Opgeleverd' : 'Begroot vs. Werkelijk' }}
                    </span>
                </div>
                <table class="fi-ta-table">
                    <thead class="fi-ta-thead">
                        <tr>
                            <th class="fi-ta-th">Onderdeel</th>
                            <th class="fi-ta-th text-right">Begroot</th>
                            <th class="fi-ta-th text-right">Werkelijk</th>
                        </tr>
                    </thead>
                    <tbody class="fi-ta-tbody text-xs tabular-nums">
                        <tr class="fi-ta-tr">
                            <td class="fi-ta-td font-medium text-gcn-ink">Arbeidsuren</td>
                            <td class="fi-ta-td text-right">{{ number_format($nacalculatie['budget_hours'], 1, ',', '.') }} u</td>
                            <td class="fi-ta-td text-right font-semibold {{ $overHours ? 'text-[#b8322f]' : 'text-gcn-ink' }}">{{ number_format($nacalculatie['actual_hours'], 1, ',', '.') }} u</td>
                        </tr>
                        <tr class="fi-ta-tr">
                            <td class="fi-ta-td font-medium text-gcn-ink">Glas &amp; materiaal</td>
                            <td class="fi-ta-td text-right">€ {{ number_format($nacalculatie['budget_material'], 2, ',', '.') }}</td>
                            <td class="fi-ta-td text-right font-semibold">€ {{ number_format(($nacalculatie['ordered_material'] ?: $nacalculatie['budget_material']) + $nacalculatie['extra_material'], 2, ',', '.') }}</td>
                        </tr>
                        <tr class="fi-ta-tr">
                            <td class="fi-ta-td font-medium text-gcn-ink">Opbrengst incl. meerwerk (excl. BTW)</td>
                            <td class="fi-ta-td text-right">€ {{ number_format($nacalculatie['budget_revenue_excl_vat'] - $nacalculatie['extra_work_revenue'], 2, ',', '.') }}</td>
                            <td class="fi-ta-td text-right font-semibold">€ {{ number_format($nacalculatie['budget_revenue_excl_vat'], 2, ',', '.') }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="fi-ta-tfoot">
                        <tr>
                            <td class="fi-ta-td text-gcn-ink">Netto projectresultaat / marge</td>
                            <td class="fi-ta-td"></td>
                            <td class="fi-ta-td text-right font-display text-base font-bold {{ $nacalculatie['actual_margin_euro'] >= 0 ? 'text-[#236e0f]' : 'text-[#b8322f]' }}">
                                € {{ number_format($nacalculatie['actual_margin_euro'], 0, ',', '.') }} ({{ $nacalculatie['actual_margin_pct'] }}%)
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="fi-ta">
                <div class="fi-ta-header">
                    <div class="flex items-center gap-2.5">
                        <h3 class="font-display font-semibold text-base text-gcn-ink">Uitvoeringsregistraties</h3>
                        <span class="fi-badge fi-badge-gray tabular-nums">{{ $project->executionLogs->count() }}</span>
                    </div>
                    <a href="{{ route('execution.index', ['project_id' => $project->id]) }}" class="fi-ta-action">Telefoonweergave →</a>
                </div>
                @if($project->executionLogs->isEmpty())
                    <div class="p-8 text-center text-sm text-gcn-muted">Nog geen uitvoeringsrecords geregistreerd.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="fi-ta-table">
                            <thead class="fi-ta-thead">
                                <tr>
                                    <th class="fi-ta-th">Datum</th>
                                    <th class="fi-ta-th">Soort</th>
                                    <th class="fi-ta-th">Medewerker</th>
                                    <th class="fi-ta-th">Uren / Bedrag</th>
                                    <th class="fi-ta-th">Omschrijving</th>
                                </tr>
                            </thead>
                            <tbody class="fi-ta-tbody text-xs">
                                @foreach($project->executionLogs as $log)
                                    <tr class="fi-ta-tr">
                                        <td class="fi-ta-td tabular-nums whitespace-nowrap">{{ $log->work_date->format('d-m-Y') }}</td>
                                        <td class="fi-ta-td whitespace-nowrap">
                                            <span class="fi-badge {{ $log->log_type === 'gereedmelding' ? 'fi-badge-success' : 'fi-badge-info' }}">
                                                {{ \App\Models\ExecutionLog::TYPES[$log->log_type] ?? $log->log_type }}
                                            </span>
                                        </td>
                                        <td class="fi-ta-td font-medium text-gcn-ink whitespace-nowrap">{{ $log->user?->name ?? 'Monteur' }}</td>
                                        <td class="fi-ta-td tabular-nums whitespace-nowrap">
                                            @if($log->hours){{ number_format((float) $log->hours, 1, ',', '.') }} u @endif
                                            @if($log->extra_work_amount > 0)+€ {{ number_format((float) $log->extra_work_amount, 0, ',', '.') }}@endif
                                            @if($log->material_cost > 0)€ {{ number_format((float) $log->material_cost, 0, ',', '.') }}@endif
                                        </td>
                                        <td class="fi-ta-td text-gcn-muted">{{ $log->description }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if($confirmedInquiry)
                    <div class="fi-ta-footer">
                        <span>AI-herkomst: <strong class="text-gcn-ink">{{ $confirmedInquiry->source_label }}</strong> (gecontroleerd &amp; bevestigd)</span>
                        @if(! empty($confirmedInquiry->corrections_json))
                            <span>{{ count($confirmedInquiry->corrections_json) }} handmatige correctie(s) gelogd</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Directe Registratie / Gereedmelding --}}
        <div class="lg:col-span-5 fi-section p-6 space-y-4" x-data="{ logType: '{{ $project->status === 'gereed' ? 'uren' : ($project->executionLogs->isNotEmpty() ? 'gereedmelding' : 'uren') }}' }">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-semibold text-base text-gcn-ink">Registratie toevoegen</h3>
                <span class="text-xs text-gcn-muted">Sync naar Robaws</span>
            </div>

            <form action="{{ route('execution.log.store', $project) }}" method="POST" data-sync enctype="multipart/form-data" class="space-y-3.5 text-xs">
                @csrf
                <input type="hidden" name="return_to" value="project">
                <input type="hidden" name="log_type" x-model="logType">
                <input type="hidden" name="work_date" value="{{ now()->toDateString() }}">

                <div class="grid grid-cols-3 gap-1.5">
                    @foreach(\App\Models\ExecutionLog::TYPES as $typeKey => $typeLabel)
                        <button type="button" @click="logType = '{{ $typeKey }}'"
                                :class="logType === '{{ $typeKey }}' ? 'bg-[#373a41] text-white' : 'bg-[#f6f7f9] text-gcn-slate hover:bg-[#eef0f3]'"
                                class="min-h-[40px] px-2.5 py-1.5 rounded-xl font-display text-xs font-semibold transition cursor-pointer">
                            {{ $typeLabel }}
                        </button>
                    @endforeach
                </div>

                <div x-show="['uren', 'meerwerk', 'gereedmelding'].includes(logType)">
                    <label class="block font-medium text-gcn-muted mb-1">Gewerkte uren</label>
                    <input type="number" step="0.25" name="hours" placeholder="Bijv. 3.5" class="w-full px-3 py-2 font-display font-semibold">
                </div>

                <div x-show="logType === 'materiaal'" class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Extra kosten (€)</label>
                        <input type="number" step="0.01" name="material_cost" placeholder="35.00" class="w-full px-3 py-2 font-display font-semibold">
                    </div>
                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Omschrijving materiaal</label>
                        <input type="text" name="material_description" placeholder="Kit, glasband..." class="w-full px-3 py-2">
                    </div>
                </div>

                <div x-show="logType === 'meerwerk'">
                    <label class="block font-medium text-gcn-muted mb-1">Meerwerkbedrag excl. BTW (€)</label>
                    <input type="number" step="0.01" name="extra_work_amount" placeholder="145.00" class="w-full px-3 py-2 font-display font-semibold">
                </div>

                <div x-show="logType === 'gereedmelding'">
                    <label class="block font-medium text-gcn-muted mb-1">Naam opdrachtgever voor akkoord</label>
                    <input type="text" name="customer_signature_name" value="{{ $project->customer->name }}" class="w-full px-3 py-2">
                </div>

                <div>
                    <label class="block font-medium text-gcn-muted mb-1">Toelichting</label>
                    <textarea name="description" rows="2" required placeholder="Korte toelichting..." class="w-full px-3 py-2"></textarea>
                </div>

                <button type="submit" class="fi-btn-primary w-full text-xs">
                    Registratie opslaan &amp; nacalculatie bijwerken
                </button>
            </form>
        </div>
    </div>

    {{-- ==================== ROBAWS SYNC & WIJZIGINGSHISTORIE (FILAMENT TABELLEN) ==================== --}}
    <div x-show="activeTab === 'robaws'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <div class="fi-ta">
            <div class="fi-ta-header">
                <h3 class="font-display font-semibold text-base text-gcn-ink">Robaws synchronisatie</h3>
                <div class="flex flex-wrap gap-1.5">
                    @foreach(['offerte' => 'Offerte', 'project' => 'Project', 'inkoop' => 'Inkoop', 'uren' => 'Uren'] as $eType => $eLbl)
                        <form action="{{ route('robaws.sync') }}" method="POST" data-sync>
                            @csrf
                            <input type="hidden" name="project_id" value="{{ $project->id }}">
                            <input type="hidden" name="entity_type" value="{{ $eType }}">
                            <button type="submit" class="fi-btn-secondary text-xs !min-h-[30px] !py-1 !px-2.5">Sync {{ $eLbl }}</button>
                        </form>
                    @endforeach
                </div>
            </div>
            <table class="fi-ta-table">
                <thead class="fi-ta-thead">
                    <tr>
                        <th class="fi-ta-th">Entiteit</th>
                        <th class="fi-ta-th">Robaws ID</th>
                        <th class="fi-ta-th">Status</th>
                        <th class="fi-ta-th text-right">Actie</th>
                    </tr>
                </thead>
                <tbody class="fi-ta-tbody text-xs">
                    @forelse($project->robawsSyncLogs as $sLog)
                        <tr class="fi-ta-tr">
                            <td class="fi-ta-td font-medium text-gcn-ink">{{ ucfirst($sLog->entity_type) }}</td>
                            <td class="fi-ta-td"><span class="fi-ta-code">{{ $sLog->robaws_reference ?: 'Wachtrij' }}</span></td>
                            <td class="fi-ta-td">
                                <span class="fi-badge {{ $sLog->status === 'fout' ? 'fi-badge-danger' : 'fi-badge-success' }}">
                                    {{ $sLog->status === 'fout' ? 'Koppelfout' : 'Synchroon' }}
                                </span>
                            </td>
                            <td class="fi-ta-td text-right">
                                @if($sLog->status === 'fout')
                                    <form action="{{ route('robaws.retry', $sLog) }}" method="POST" data-sync class="inline">
                                        @csrf
                                        <button class="fi-ta-action">Herverwerken</button>
                                    </form>
                                @else
                                    <span class="text-gcn-muted">#{{ $sLog->attempts }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="fi-ta-td text-center text-gcn-muted py-6">Nog geen sync-records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="fi-ta">
            <div class="fi-ta-header">
                <h3 class="font-display font-semibold text-base text-gcn-ink">Wijzigingshistorie (Auditlog)</h3>
                <span class="fi-badge fi-badge-gray tabular-nums">{{ $project->auditLogs->count() }}</span>
            </div>
            <div class="max-h-88 overflow-y-auto">
                <table class="fi-ta-table">
                    <thead class="fi-ta-thead">
                        <tr>
                            <th class="fi-ta-th">Tijdstip</th>
                            <th class="fi-ta-th">Gebruiker</th>
                            <th class="fi-ta-th">Actie</th>
                        </tr>
                    </thead>
                    <tbody class="fi-ta-tbody text-xs">
                        @forelse($project->auditLogs as $aLog)
                            <tr class="fi-ta-tr">
                                <td class="fi-ta-td tabular-nums whitespace-nowrap text-gcn-muted">{{ $aLog->created_at->format('d-m H:i') }}</td>
                                <td class="fi-ta-td font-medium text-gcn-ink whitespace-nowrap">{{ $aLog->user_name }}</td>
                                <td class="fi-ta-td text-gcn-muted">{{ $aLog->summary }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="fi-ta-td text-center text-gcn-muted py-6">Geen auditrecords.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
