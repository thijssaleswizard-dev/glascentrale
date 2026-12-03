@php
    $inquiries = $pendingInquiries ?? collect();
    $demoEmail = "Van: Familie J. Dijkstra\nOnderwerp: Offerteaanvraag HR++ glas jaren 30 woning\n\nGoedendag,\nGraag ontvangen wij een prijsopgave voor onze bestaande jaren 30 woning aan de Verlengde Hereweg 88, 9722 AG Groningen.\nHet gaat om:\n- Voorgevel begane grond: 2 stuks raam 880 x 1420 mm enkel glas vervangen door HR++ met ventilatierooster\n- Achtergevel begane grond: 1x balkondeur 860 x 2080 mm dubbel glas lek vervangen door HR++ veiligheidsglas\n- Zijgevel 1e verdieping: 2x kozijn 620 x 740 mm glas laten zitten met voorzetraam\n\nMet vriendelijke groet,\nJ. Dijkstra";
@endphp

<div x-show="showAiScan" x-cloak x-transition class="fi-section p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="font-display text-base font-semibold text-gcn-ink">Aanvraag-scanner (AI-assistent met bronvermelding)</h2>
            <p class="text-xs text-gcn-muted">Leest klant, adres, ruitmaten en ontbrekende velden uit een e-mail; u controleert en bevestigt vóór aanmaak.</p>
        </div>
        <button type="button" @click="aiRaw = @js($demoEmail); aiSource = 'E-mail Familie J. Dijkstra'" class="text-xs font-medium text-[#236e0f] hover:underline cursor-pointer">
            Vul voorbeeld-e-mail
        </button>
    </div>

    <form action="{{ route('ai.parse-inquiry') }}" method="POST" data-sync class="space-y-3 text-xs">
        @csrf
        <input type="hidden" name="inline" value="1">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block font-medium text-gcn-muted mb-1">Bron / Onderwerp</label>
                <input type="text" name="source_label" x-model="aiSource" required class="w-full px-3 py-2">
            </div>
            <div class="sm:col-span-2 flex items-end justify-end gap-2">
                <button type="button" @click="showAiScan = false" class="fi-btn-secondary text-xs !min-h-[38px]">Sluiten</button>
                <button type="submit" class="fi-btn-dark text-xs !min-h-[38px]">Aanvraag uitlezen →</button>
            </div>
        </div>
        <textarea name="raw_input" x-model="aiRaw" rows="4" required placeholder="Plak hier de ontvangen klantaanvraag of e-mail..." class="w-full px-3.5 py-2.5 font-mono text-xs"></textarea>
    </form>
</div>

@if($inquiries->isNotEmpty())
    <div class="space-y-4">
        @foreach($inquiries->take(2) as $inq)
            @php
                $ext = $inq->extracted_json ?? [];
                $missing = $inq->missing_fields_json ?? [];
                $els = $ext['elements'] ?? [];
            @endphp
            <div class="fi-section p-6 space-y-4 border-[#c5d3dc]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="fi-badge fi-badge-info">AI Voorstel · Te bevestigen</span>
                        <span class="font-display font-semibold text-sm text-gcn-ink">{{ $inq->source_label }}</span>
                    </div>
                    <span class="text-xs text-gcn-muted">{{ count($els) }} ruitpositie(s) herkend</span>
                </div>

                @if(! empty($missing))
                    <div class="flex flex-wrap gap-2 text-xs">
                        @foreach($missing as $m)
                            <span class="px-2.5 py-1 rounded-lg bg-[#fdf3e1] text-[#7c4d12]">
                                <strong>{{ $m['field'] }}:</strong> {{ $m['message'] }}
                            </span>
                        @endforeach
                    </div>
                @endif

                @if(! empty($els))
                    <div class="rounded-xl bg-[#f6f7f9] border border-[#e3e6ea] px-4 py-2.5 divide-y divide-[#eef0f3] text-xs">
                        @foreach($els as $eItem)
                            <div class="py-1.5 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-gcn-ink">
                                    <strong>{{ $eItem['element_code'] }}</strong> · {{ $eItem['quantity'] }}× {{ $eItem['element_type'] }} {{ $eItem['width_mm'] }} × {{ $eItem['height_mm'] }} mm ({{ $eItem['facade_location'] }})
                                </span>
                                <span class="text-gcn-muted italic truncate max-w-md">Bron: "{{ $eItem['source_excerpt'] }}"</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('ai.confirm-inquiry', $inq) }}" method="POST" data-sync class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs pt-1">
                    @csrf
                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Klant ({{ $ext['customer_name']['source'] ?? 'bron' }})</label>
                        <input type="text" name="customer_name" value="{{ $ext['customer_name']['value'] ?? '' }}" required class="w-full px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Adres</label>
                        <input type="text" name="site_address" value="{{ $ext['site_address']['value'] ?? '' }}" required placeholder="Straat + nr" class="w-full px-2.5 py-1.5">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-medium text-gcn-muted mb-1">Postcode</label>
                            <input type="text" name="site_postal_code" value="{{ $ext['site_postal_code']['value'] ?? '9711 AB' }}" required class="w-full px-2.5 py-1.5">
                        </div>
                        <div>
                            <label class="block font-medium text-gcn-muted mb-1">Plaats</label>
                            <input type="text" name="site_city" value="{{ $ext['site_city']['value'] ?? 'Groningen' }}" required class="w-full px-2.5 py-1.5">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-medium text-gcn-muted mb-1">Objecttype</label>
                            <select name="object_type" class="w-full px-2 py-1.5">
                                @foreach(\App\Models\Project::OBJECT_TYPES as $oKey => $oLbl)
                                    <option value="{{ $oKey }}" @selected(($ext['object_type']['value'] ?? 'woning_oud') === $oKey)>{{ explode(' — ', $oLbl)[0] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-gcn-muted mb-1">Hoogte (m)</label>
                            <input type="number" step="0.1" name="building_height_m" value="{{ $ext['building_height_m']['value'] ?? 6.5 }}" required class="w-full px-2.5 py-1.5">
                        </div>
                    </div>
                    <input type="hidden" name="wind_zone" value="{{ $ext['wind_zone']['value'] ?? 'II' }}">
                    <div class="sm:col-span-4 flex justify-end">
                        <button type="submit" class="fi-btn-primary text-xs">Bevestigen &amp; Calculatie openen →</button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
@endif
