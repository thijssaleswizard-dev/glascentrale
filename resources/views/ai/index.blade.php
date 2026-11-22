@extends('layouts.app')

@section('title', 'AI met Controle door Medewerkers')
@section('header', 'AI met Controle door Medewerkers')

@section('content')
<div class="space-y-8" x-data="{ tool: 'aanvraag' }">
    {{-- Uitgangspunten §6 & §9 --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-gcn-muted max-w-3xl">
            AI leest aanvragen, e-mails, leveranciersoffertes en tekeningen uit, vergelijkt bestelbevestigingen met bestellingen en schat indicatieve fotomaten. Prijsberekeningen, oppervlaktes en keuzeregels draaien altijd via vaste programmaregels en menselijke vrijgave.
        </p>
        <span class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1 rounded-full bg-white border border-gcn-border text-gcn-slate">
            <span class="w-1.5 h-1.5 rounded-full bg-gcn-green"></span>
            Bedrijfs- & klantdata niet gebruikt voor modeltraining (§9)
        </span>
    </div>

    {{-- 3 Toepassingen uit §6 --}}
    <div class="bg-white rounded-xl border border-gcn-border overflow-hidden">
        <div class="px-6 pt-4 border-b border-gcn-border flex flex-wrap gap-6 text-sm">
            <button type="button" @click="tool = 'aanvraag'" :class="tool === 'aanvraag' ? 'border-gcn-green text-gcn-slate font-semibold' : 'border-transparent text-gcn-muted hover:text-gcn-slate'" class="pb-3 border-b-2 transition cursor-pointer">
                1. Aanvragen, e-mails, offertes & tekeningen uitlezen
            </button>
            <button type="button" @click="tool = 'bevestiging'" :class="tool === 'bevestiging' ? 'border-gcn-green text-gcn-slate font-semibold' : 'border-transparent text-gcn-muted hover:text-gcn-slate'" class="pb-3 border-b-2 transition cursor-pointer">
                2. Bestelbevestiging vergelijken met bestelling
            </button>
            <button type="button" @click="tool = 'foto'" :class="tool === 'foto' ? 'border-gcn-green text-gcn-slate font-semibold' : 'border-transparent text-gcn-muted hover:text-gcn-slate'" class="pb-3 border-b-2 transition cursor-pointer">
                3. Indicatieve fotomaten (met referentie)
            </button>
        </div>

        {{-- Tab 1: Aanvragen / E-mails / Offertes / Tekeningen uitlezen --}}
        <div x-show="tool === 'aanvraag'" class="p-6 space-y-4" x-data="{
            loadEmailSample() {
                this.$refs.label.value = 'E-mail aanvraag Fam. de Groot (Haren)';
                this.$refs.text.value = `Van: Familie de Groot\nAdres: Rijksstraatweg 118, 9752 BL Haren\n\nGoedendag Glas Centrale Noord,\n\nWij willen in onze bestaande woning uit 1968 graag het glas laten verduurzamen:\n- Voorgevel begane grond: 2 stuks kozijn 900x550 mm glas-in-lood laten zitten (voorzetraam)\n- Voorgevel 1e verdieping: 3 stuks raam 1150x1320 mm enkel glas vervangen door HR++ met ventilatierooster\n- Achtergevel begane grond: 1 balkondeur 820x2010 mm oud dubbel glas vervangen (veiligheidsglas)\n\nMet vriendelijke groet,\nK. de Groot`;
            },
            loadDrawingSample() {
                this.$refs.label.value = 'Kozijnstaat tekening / Leveranciersofferte Utiliteit Assen';
                this.$refs.text.value = `Bedrijf: Bedrijvenpark Messchenveld B.V.\nAdres: Industrieweg 45, 9402 NP Assen\nObject: Kantoorpand 11.5 meter hoog\n\nKozijnstaat / Tekening uittreksel:\n- Voorgevel 1e verdieping: 4 stuks kozijn 1380x1650 mm dubbel glas vervangen door zonwerend HR++\n- Zijgevel begane grond: 2 stuks deur 920x2120 mm dubbel glas vervangen door gelaagd veiligheidsglas`;
            }
        }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs text-gcn-muted">Plak een e-mail, aanvraag, leveranciersofferte of kozijnstaat uit een tekening. De app toont de bron per veld en signaleert ontbrekende gegevens.</p>
                <div class="flex gap-3 text-xs">
                    <button type="button" @click="loadEmailSample()" class="font-medium text-gcn-green-darker hover:underline cursor-pointer">Voorbeeld klant-e-mail</button>
                    <button type="button" @click="loadDrawingSample()" class="font-medium text-gcn-green-darker hover:underline cursor-pointer">Voorbeeld tekening / kozijnstaat</button>
                </div>
            </div>
            <form action="{{ route('ai.parse-inquiry') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <input type="text" name="source_label" x-ref="label" required placeholder="Bron (bijv. E-mail aanvraag, Offerte leverancier of Tekening K-04)" class="w-full rounded-lg border border-gcn-border px-3 py-2 text-xs">
                <textarea name="raw_input" x-ref="text" rows="5" required placeholder="Plak hier de tekst uit de aanvraag, e-mail, offerte of tekening..." class="w-full rounded-lg border border-gcn-border px-3 py-2 text-xs font-mono"></textarea>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2 rounded-lg bg-gcn-green-dark text-white text-xs font-semibold hover:bg-gcn-green-darker cursor-pointer">Uitlezen & voorstellen genereren</button>
                </div>
            </form>
        </div>

        {{-- Tab 2: Bestelbevestiging vergelijken --}}
        <div x-show="tool === 'bevestiging'" x-cloak class="p-6 space-y-4" x-data="{
            loadMismatchSample() {
                this.$refs.clabel.value = 'Orderbevestiging SG-889012 (afwijking op maat & glassoort)';
                this.$refs.ctext.value = 'Orderbevestiging Leverancier\nBevestigde leverdatum: {{ now()->addDays(6)->format('Y-m-d') }}\nE-01: 6 stuks 1184x1472 mm HR++ 33.1-15-4 + DucoTop 60\nE-02: 4 stuks 854x2010 mm HR++ 4-15-4 Standaard';
            }
        }">
            <div class="flex items-center justify-between">
                <p class="text-xs text-gcn-muted">Vergelijkt een leveranciersbevestiging regel voor regel met de vrijgegeven bestelling op bestelmaten, aantallen, veiligheidsglas en leverdatum.</p>
                <button type="button" @click="loadMismatchSample()" class="text-xs font-medium text-gcn-green-darker hover:underline cursor-pointer">Voorbeeld met afwijking</button>
            </div>
            <form action="{{ route('ai.compare-confirmation') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <select name="supplier_order_id" required class="rounded-lg border border-gcn-border px-3 py-2">
                        @foreach($orders as $ord)<option value="{{ $ord->id }}">{{ $ord->order_number }} — {{ $ord->supplier_name }} ({{ $ord->project->calculation_number }})</option>@endforeach
                    </select>
                    <input type="text" name="source_label" x-ref="clabel" required placeholder="Referentie bevestigingsdocument" class="rounded-lg border border-gcn-border px-3 py-2">
                </div>
                <textarea name="raw_input" x-ref="ctext" rows="4" required placeholder="Plak tekst uit de leveranciersbevestiging..." class="w-full rounded-lg border border-gcn-border px-3 py-2 font-mono"></textarea>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2 rounded-lg bg-gcn-slate text-white font-semibold hover:bg-gcn-slate-dark cursor-pointer">Vergelijk bevestiging met bestelling</button>
                </div>
            </form>
        </div>

        {{-- Tab 3: Indicatieve fotomaat --}}
        <div x-show="tool === 'foto'" x-cloak class="p-6 space-y-4">
            <p class="text-xs text-gcn-muted">
                Foto’s met een betrouwbare referentie leveren indicatieve maten op voor calculatie. De schatting wordt zichtbaar gemarkeerd als <strong>Indicatieve fotomaat</strong> en wordt nooit automatisch een definitieve bestelmaat (§6).
            </p>
            <form action="{{ route('ai.estimate-photo') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div><label class="text-gcn-muted block mb-1">Project</label><select name="project_id" class="w-full rounded-lg border border-gcn-border px-2.5 py-2">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->calculation_number }} — {{ $p->site_city }}</option>@endforeach</select></div>
                    <div><label class="text-gcn-muted block mb-1">Betrouwbare referentie op foto</label><input type="text" name="reference_object" value="Referentielat 1000 mm" required class="w-full rounded-lg border border-gcn-border px-2.5 py-2"></div>
                    <div><label class="text-gcn-muted block mb-1">Werkelijke maat referentie (mm)</label><input type="number" name="reference_real_mm" value="1000" required class="w-full rounded-lg border border-gcn-border px-2.5 py-2"></div>
                    <div><label class="text-gcn-muted block mb-1">Referentiebreedte op foto (px)</label><input type="number" name="reference_pixels" value="420" required class="w-full rounded-lg border border-gcn-border px-2.5 py-2"></div>
                    <div><label class="text-gcn-muted block mb-1">Ruit breedte op foto (px)</label><input type="number" name="pane_width_pixels" value="395" required class="w-full rounded-lg border border-gcn-border px-2.5 py-2"></div>
                    <div><label class="text-gcn-muted block mb-1">Ruit hoogte op foto (px)</label><input type="number" name="pane_height_pixels" value="580" required class="w-full rounded-lg border border-gcn-border px-2.5 py-2"></div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2 rounded-lg bg-gcn-slate text-white font-semibold hover:bg-gcn-slate-dark cursor-pointer">Bereken indicatieve fotomaat</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Beoordelingswachtrij met bronverwijzing & correctielog (§6) --}}
    <div class="space-y-4">
        <h2 class="font-semibold text-gcn-slate text-sm">Voorgestelde gegevens, bronverwijzing & geregistreerde correcties (§6)</h2>

        @foreach($extractions as $ex)
            <div class="bg-white rounded-xl border border-gcn-border p-6 space-y-4 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gcn-border">
                    <div>
                        <span class="font-semibold text-gcn-slate text-sm">{{ $ex->source_label }}</span>
                        <span class="text-gcn-muted ml-2">({{ str_replace('_', ' ', $ex->type) }})</span>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($ex->reviewer)
                            <span class="text-gcn-muted">Beoordeeld door {{ $ex->reviewer->name }}</span>
                        @endif
                        <span class="px-2.5 py-0.5 rounded-full bg-gcn-canvas border border-gcn-border font-medium {{ $ex->status === 'te_beoordelen' ? 'text-amber-700' : 'text-gcn-green-darker' }}">
                            {{ ucfirst(str_replace('_', ' ', $ex->status)) }}
                        </span>
                    </div>
                </div>

                @if($ex->type === 'aanvraag_uitlezen')
                    @php $data = $ex->extracted_json; @endphp
                    @if(! empty($ex->missing_fields_json))
                        <div class="p-3 rounded-lg bg-amber-50/70 border border-amber-200 text-amber-900 space-y-1">
                            <div class="font-semibold">Gesignaleerde ontbrekende informatie:</div>
                            @foreach($ex->missing_fields_json as $m)<div>• <strong>{{ $m['field'] }}:</strong> {{ $m['message'] }}</div>@endforeach
                        </div>
                    @endif

                    @if($ex->status === 'te_beoordelen')
                        <form action="{{ route('ai.confirm-inquiry', $ex) }}" method="POST" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="text-gcn-muted block mb-1">Klant • <span class="text-[11px]">Bron: {{ $data['customer_name']['source'] ?? '-' }}</span></label>
                                    <input type="text" name="customer_name" value="{{ $data['customer_name']['value'] ?? '' }}" required class="w-full rounded-lg border border-gcn-border px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="text-gcn-muted block mb-1">Adres • <span class="text-[11px]">Bron: {{ $data['site_address']['source'] ?? '-' }}</span></label>
                                    <input type="text" name="site_address" value="{{ $data['site_address']['value'] ?? '' }}" required class="w-full rounded-lg border border-gcn-border px-2.5 py-1.5">
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div><label class="text-gcn-muted block mb-1">Postcode</label><input type="text" name="site_postal_code" value="{{ $data['site_postal_code']['value'] ?? '' }}" required class="w-full rounded-lg border border-gcn-border px-2 py-1.5"></div>
                                    <div><label class="text-gcn-muted block mb-1">Plaats</label><input type="text" name="site_city" value="{{ $data['site_city']['value'] ?? '' }}" required class="w-full rounded-lg border border-gcn-border px-2 py-1.5"></div>
                                </div>
                                <div>
                                    <label class="text-gcn-muted block mb-1">Objecttype • <span class="text-[11px]">{{ $data['object_type']['source'] ?? '' }}</span></label>
                                    <select name="object_type" class="w-full rounded-lg border border-gcn-border px-2.5 py-1.5">@foreach(\App\Models\Project::OBJECT_TYPES as $ok => $ol)<option value="{{ $ok }}" @selected(($data['object_type']['value'] ?? 'woning_oud') === $ok)>{{ $ol }}</option>@endforeach</select>
                                </div>
                                <div><label class="text-gcn-muted block mb-1">Windlastgebied</label><select name="wind_zone" class="w-full rounded-lg border border-gcn-border px-2.5 py-1.5"><option value="I">Gebied I</option><option value="II" selected>Gebied II</option><option value="III">Gebied III</option></select></div>
                                <div><label class="text-gcn-muted block mb-1">Gebouwhoogte (m) — bevestigen</label><input type="number" step="0.1" name="building_height_m" value="{{ $data['building_height_m']['value'] ?? 6.5 }}" required class="w-full rounded-lg border border-amber-300 px-2.5 py-1.5"></div>
                            </div>

                            @if(! empty($data['elements']))
                                <div class="rounded-lg border border-gcn-border overflow-hidden">
                                    <div class="bg-gcn-canvas px-4 py-2 font-medium text-gcn-slate">Voorgestelde elementen & broncitaten uit tekst:</div>
                                    <div class="divide-y divide-gcn-border">
                                        @foreach($data['elements'] as $el)
                                            <div class="px-4 py-2.5 flex flex-wrap justify-between gap-2">
                                                <div>
                                                    <strong>{{ $el['element_code'] }}</strong>: {{ $el['quantity'] }}× {{ $el['width_mm'] }} × {{ $el['height_mm'] }} mm ({{ $el['element_type'] }} → {{ $el['new_solution'] }})
                                                    <div class="text-gcn-muted mt-0.5">Bron: "{{ $el['source_excerpt'] }}"</div>
                                                </div>
                                                <span class="text-gcn-slate-light">{{ $el['facade_location'] }} • {{ $el['floor_level'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 rounded-lg bg-gcn-green-dark text-white font-semibold hover:bg-gcn-green-darker cursor-pointer">
                                    Medewerker bevestigt AI-invoer & maakt calculatie
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="space-y-2 text-gcn-muted">
                            <div>Bevestigd en omgezet naar calculatie <a href="{{ route('projects.show', $ex->project_id) }}" class="font-semibold text-gcn-green-darker hover:underline">{{ $ex->project?->calculation_number }}</a>.</div>
                            @if(! empty($ex->corrections_json))
                                <div class="p-3 rounded-lg bg-gcn-canvas border border-gcn-border text-gcn-slate">
                                    <div class="font-semibold mb-1">Geregistreerde correcties door medewerker (§6):</div>
                                    @foreach($ex->corrections_json as $field => $diff)
                                        <div>• <strong>{{ $field }}</strong>: AI-voorstel "{{ $diff['ai_voorstel'] }}" gecorrigeerd naar "<strong>{{ $diff['medewerker_correctie'] }}</strong>"</div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                @elseif($ex->type === 'bevestiging_vergelijken')
                    @foreach(($ex->discrepancies_json ?? []) as $disc)
                        <div class="p-3 rounded-lg {{ $disc['severity'] === 'kritiek' ? 'bg-red-50/80 border border-red-200 text-red-900' : 'bg-amber-50/70 border border-amber-200 text-amber-900' }}">
                            <div class="font-semibold">{{ $disc['scope'] }} — {{ $disc['message'] }}</div>
                            <div class="mt-1 text-gcn-slate-light">Besteld: <strong>{{ $disc['ordered'] }}</strong> • Bevestigd door leverancier: <strong>{{ $disc['confirmed'] }}</strong></div>
                        </div>
                    @endforeach
                    @if($ex->status === 'te_beoordelen')
                        <form action="{{ route('ai.decide-confirmation', $ex) }}" method="POST" class="flex flex-wrap items-center gap-2 pt-1">
                            @csrf
                            <input type="text" name="note" placeholder="Toelichting..." class="flex-1 rounded-lg border border-gcn-border px-3 py-1.5">
                            <button type="submit" name="decision" value="afwijking" class="px-3.5 py-1.5 rounded-lg bg-red-600 text-white font-semibold cursor-pointer">Markeer afwijking bij project</button>
                            <button type="submit" name="decision" value="akkoord" class="px-3.5 py-1.5 rounded-lg bg-gcn-green-dark text-white font-semibold cursor-pointer">Bevestig levering</button>
                        </form>
                    @endif

                @elseif($ex->type === 'fotomaat_schatting')
                    @php $fd = $ex->extracted_json; @endphp
                    <div class="p-3 rounded-lg bg-amber-50/70 border border-amber-200 text-amber-950">
                        <strong>Indicatieve fotomaat: {{ $fd['estimated_width_mm'] }} × {{ $fd['estimated_height_mm'] }} mm (±{{ $fd['uncertainty_mm'] }} mm)</strong> — {{ $fd['rule_notice'] }}
                    </div>
                    @if($ex->status === 'te_beoordelen')
                        <form action="{{ route('ai.attach-photo', $ex) }}" method="POST" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <select name="project_id" required class="rounded-lg border border-gcn-border px-2.5 py-1.5">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->calculation_number }}</option>@endforeach</select>
                            <select name="facade_location" class="rounded-lg border border-gcn-border px-2.5 py-1.5"><option>Voorgevel</option><option>Achtergevel</option></select>
                            <select name="floor_level" class="rounded-lg border border-gcn-border px-2.5 py-1.5"><option>Begane grond</option><option>1e verdieping</option></select>
                            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-gcn-green-dark text-white font-semibold cursor-pointer">Voeg toe als indicatieve calculatiemaat</button>
                        </form>
                    @endif
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
