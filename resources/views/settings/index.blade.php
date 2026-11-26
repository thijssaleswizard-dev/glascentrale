@extends('layouts.app')

@section('title', 'Beheer, Prijslijsten & Regelset')
@section('header', 'Beheer, Prijslijsten & Regelset')

@section('content')
<div class="space-y-6" x-data="{ showNewList: false }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs font-medium text-zinc-500">Koppeling &amp; Beheer › Configuratie</div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-950 mt-0.5">Beheer, Prijslijsten &amp; Regelset</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('settings.export-csv') }}" class="fi-btn-secondary px-3.5 py-2 text-xs">Exporteer gegevens (CSV)</a>
            <button @click="showNewList = !showNewList" class="fi-btn-primary px-4 py-2 text-xs">
                <span x-text="showNewList ? 'Sluiten' : '+ Nieuwe prijslijst met ingangsdatum'"></span>
            </button>
        </div>
    </div>
    {{-- Prijslijsten met ingangsdatum + beheer van materiaalprijzen, arbeidsnormen, reis/materieel, marge & BTW (§3) --}}
    <div class="apple-card overflow-hidden">
        <div class="px-6 py-4 border-b border-gcn-border/80 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-gcn-slate text-sm">Prijslijsten met ingangsdatum, arbeidsnormen & BTW-regels (§3)</h2>
                <p class="text-xs text-gcn-muted mt-0.5">
                    Beheer materiaalprijzen, arbeidsnormen, reis- en materieelkosten, toeslagen, marge en BTW-regels. Bestaande offertes behouden hun gebruikte prijzen en versie.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('settings.export-csv') }}" class="btn-apple-secondary px-3 py-1.5 text-xs">Exporteer gegevens (CSV)</a>
                <button @click="showNewList = !showNewList" class="btn-apple-primary px-3.5 py-1.5 text-xs">
                    <span x-text="showNewList ? 'Sluiten' : '+ Nieuwe prijslijst met ingangsdatum'"></span>
                </button>
            </div>
        </div>

        <form x-show="showNewList" x-cloak x-transition action="{{ route('settings.price-lists.store') }}" method="POST" class="p-6 bg-gcn-surface border-b border-gcn-border grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            @csrf
            <div><label class="text-gcn-muted block mb-1">Code</label><input type="text" name="code" value="PL-2027-Q1" required class="w-full border border-gcn-border bg-white px-2.5 py-2"></div>
            <div><label class="text-gcn-muted block mb-1">Ingangsdatum</label><input type="date" name="effective_from" value="2027-01-01" required class="w-full border border-gcn-border bg-white px-2.5 py-2"></div>
            <div><label class="text-gcn-muted block mb-1">Omschrijving</label><input type="text" name="name" value="Prijslijst 2027 Voorjaar (+6%)" required class="w-full border border-gcn-border bg-white px-2.5 py-2"></div>
            <div><label class="text-gcn-muted block mb-1">Uurtarief arbeid (€)</label><input type="number" step="0.5" name="labor_hourly_rate" value="72.50" required class="w-full border border-gcn-border bg-white px-2.5 py-2"></div>
            <div><label class="text-gcn-muted block mb-1">Glasindexatie (%)</label><input type="number" step="0.5" name="glass_price_adjustment_pct" value="6.0" required class="w-full border border-gcn-border bg-white px-2.5 py-2"></div>
            <div><label class="text-gcn-muted block mb-1">Min. factuuroppervlakte isolatieglas (m²)</label><input type="number" step="0.05" name="min_billing_area_m2" value="0.65" required class="w-full border border-gcn-border bg-white px-2.5 py-2"></div>
            <input type="hidden" name="travel_km_rate" value="0.90">
            <input type="hidden" name="callout_fee" value="47.50">
            <input type="hidden" name="default_margin_pct" value="18.5">
            <div class="sm:col-span-3 flex items-center justify-between pt-2">
                <label class="flex items-center gap-2 text-gcn-slate cursor-pointer"><input type="checkbox" name="activate_immediately" value="1" checked class="rounded text-gcn-green-dark"> Direct activeren voor nieuwe calculaties</label>
                <button type="submit" class="btn-apple-primary px-4 py-2 text-xs">Prijslijst aanmaken</button>
            </div>
        </form>

        <div class="divide-y divide-gcn-border/70 text-xs">
            @foreach($priceLists as $pl)
                <div class="px-6 py-4 space-y-3" x-data="{ editRates: false }">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-sm text-gcn-slate">{{ $pl->code }} — {{ $pl->name }}</span>
                                @if($pl->is_active)<span class="px-2.5 py-0.5 rounded-full bg-gcn-green-soft border border-gcn-green-border text-gcn-green-darker font-semibold text-[11px]">Actief</span>@endif
                            </div>
                            <div class="text-gcn-muted mt-1 tabular-nums">
                                Ingangsdatum {{ $pl->effective_from->format('d-m-Y') }} • Uurtarief € {{ number_format((float) $pl->labor_hourly_rate, 2, ',', '.') }} • Reis € {{ number_format((float) $pl->travel_km_rate, 2, ',', '.') }}/km + € {{ number_format((float) $pl->callout_fee, 2, ',', '.') }} • Standaardmarge {{ $pl->default_margin_pct }}% • Min. {{ number_format((float) $pl->min_billing_area_m2, 2, ',', '.') }} m² • {{ $pl->calculation_versions_count }} vergrendelde offerteversie(s)
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="editRates = !editRates" class="btn-apple-secondary px-3 py-1.5 text-xs">
                                <span x-text="editRates ? 'Sluiten' : 'Prijzen, normen & BTW bewerken'"></span>
                            </button>
                            @if(! $pl->is_active)
                                <form action="{{ route('settings.price-lists.activate', $pl) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-apple-dark px-3 py-1.5 text-xs">Activeren</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    {{-- Uitklapbare editor voor materiaalprijzen, arbeidsnormen, reis/materieel, marge & BTW-regels (§3) --}}
                    <form x-show="editRates" x-cloak x-transition action="{{ route('settings.price-lists.update', $pl) }}" method="POST"
                          class="p-5 rounded-xl bg-gcn-surface border border-gcn-border space-y-5">
                        @csrf @method('PUT')

                        <div>
                            <div class="font-semibold text-gcn-slate mb-2">1. Algemene normen, reiskosten, minimum m² & standaardmarge</div>
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                                <div><label class="text-gcn-muted block mb-1">Uurtarief arbeid (€)</label><input type="number" step="0.25" name="labor_hourly_rate" value="{{ $pl->labor_hourly_rate }}" class="w-full border border-gcn-border bg-white px-2.5 py-1.5"></div>
                                <div><label class="text-gcn-muted block mb-1">Reiskosten (€/km)</label><input type="number" step="0.05" name="travel_km_rate" value="{{ $pl->travel_km_rate }}" class="w-full border border-gcn-border bg-white px-2.5 py-1.5"></div>
                                <div><label class="text-gcn-muted block mb-1">Voorrijkosten (€)</label><input type="number" step="0.50" name="callout_fee" value="{{ $pl->callout_fee }}" class="w-full border border-gcn-border bg-white px-2.5 py-1.5"></div>
                                <div><label class="text-gcn-muted block mb-1">Standaard marge (%)</label><input type="number" step="0.5" name="default_margin_pct" value="{{ $pl->default_margin_pct }}" class="w-full border border-gcn-border bg-white px-2.5 py-1.5"></div>
                                <div><label class="text-gcn-muted block mb-1">Min. factuur m²/ruit</label><input type="number" step="0.05" name="min_billing_area_m2" value="{{ $pl->min_billing_area_m2 }}" class="w-full border border-gcn-border bg-white px-2.5 py-1.5"></div>
                            </div>
                        </div>

                        <div>
                            <div class="font-semibold text-gcn-slate mb-2">2. Glasprijzen per m² (€ excl. BTW)</div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                @foreach(\App\Services\CalculationRuleEngine::GLASS_TYPES as $gKey => $gMeta)
                                    <div>
                                        <label class="text-gcn-muted block mb-1 truncate">{{ $gMeta['label'] }}</label>
                                        <input type="number" step="0.50" name="glass[{{ $gKey }}]" value="{{ $pl->rates_json['glass'][$gKey] ?? 120 }}" class="w-full border border-gcn-border bg-white px-2.5 py-1.5">
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <div class="font-semibold text-gcn-slate mb-2">3. Glaslatten & roosters (€/m¹)</div>
                                <div class="space-y-2">
                                    @foreach(\App\Services\CalculationRuleEngine::GLAZING_BEADS as $bKey => $bLbl)
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-gcn-muted truncate">{{ $bLbl }}</span>
                                            <input type="number" step="0.25" name="glazing_bead[{{ $bKey }}]" value="{{ $pl->rates_json['glazing_bead'][$bKey] ?? 0 }}" class="w-20 border border-gcn-border bg-white px-2 py-1 text-right">
                                        </div>
                                    @endforeach
                                    @foreach(\App\Services\CalculationRuleEngine::VENTILATION_GRILLES as $vKey => $vLbl)
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-gcn-muted truncate">{{ $vLbl }}</span>
                                            <input type="number" step="0.50" name="ventilation_grille[{{ $vKey }}]" value="{{ $pl->rates_json['ventilation_grille'][$vKey] ?? 0 }}" class="w-20 border border-gcn-border bg-white px-2 py-1 text-right">
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <div class="font-semibold text-gcn-slate mb-2">4. Arbeidsnormen verwijderen (uur/ruit) & Materieel (€)</div>
                                <div class="space-y-2">
                                    @foreach(\App\Services\CalculationRuleEngine::REMOVAL_ACTIONS as $rKey => $rLbl)
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-gcn-muted truncate">{{ $rLbl }}</span>
                                            <input type="number" step="0.05" name="removal_hours[{{ $rKey }}]" value="{{ $pl->rates_json['removal_hours'][$rKey] ?? 0 }}" class="w-20 border border-gcn-border bg-white px-2 py-1 text-right">
                                        </div>
                                    @endforeach
                                    @foreach(\App\Services\CalculationRuleEngine::EQUIPMENT_OPTIONS as $eKey => $eLbl)
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-gcn-muted truncate">{{ $eLbl }}</span>
                                            <input type="number" step="5" name="equipment[{{ $eKey }}]" value="{{ $pl->rates_json['equipment'][$eKey] ?? 0 }}" class="w-20 border border-gcn-border bg-white px-2 py-1 text-right">
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <div class="font-semibold text-gcn-slate mb-2">5. Instelbare BTW-regels per objecttype (% arbeid / % materiaal)</div>
                                <div class="space-y-2">
                                    @foreach(\App\Models\Project::OBJECT_TYPES as $oKey => $oLbl)
                                        <div class="p-2.5 rounded-xl bg-white border border-gcn-border space-y-1">
                                            <div class="font-medium text-gcn-slate">{{ explode(' — ', $oLbl)[0] }}</div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <div>
                                                    <label class="text-[11px] text-gcn-muted">Arbeid %</label>
                                                    <input type="number" name="vat_rules[{{ $oKey }}][labor]" value="{{ $pl->vat_rules_json[$oKey]['labor'] ?? 21 }}" class="w-full border border-gcn-border px-2 py-1">
                                                </div>
                                                <div>
                                                    <label class="text-[11px] text-gcn-muted">Materiaal %</label>
                                                    <input type="number" name="vat_rules[{{ $oKey }}][material]" value="{{ $pl->vat_rules_json[$oKey]['material'] ?? 21 }}" class="w-full border border-gcn-border px-2 py-1">
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-2 border-t border-gcn-border">
                            <button type="submit" class="btn-apple-primary px-5 py-2 text-xs">
                                Tarieven, normen & BTW-regels opslaan
                            </button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Keuzeregels & Windlast/Veiligheidsbeglazing Tabel (§3) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
        <div class="apple-card p-6 space-y-3">
            <h3 class="font-semibold text-gcn-slate text-sm">Vastgelegde keuzeregels (§3)</h3>
            <div class="divide-y divide-gcn-border/70">
                <div class="py-2.5 flex justify-between gap-4"><span class="text-gcn-slate-light">Kozijn + Geen glas verwijderen</span><strong class="text-gcn-green-darker">Alleen Voorzetraam beschikbaar</strong></div>
                <div class="py-2.5 flex justify-between gap-4"><span class="text-gcn-slate-light">Raam + Geen glas verwijderen</span><strong class="text-gcn-green-darker">Voorzetraam en Nieuw uitzetraam</strong></div>
                <div class="py-2.5 flex justify-between gap-4"><span class="text-gcn-slate-light">Schuifpui + Geen glas verwijderen</span><strong class="text-red-600">Ongeldige combinatie geblokkeerd</strong></div>
                <div class="py-2.5 flex justify-between gap-4"><span class="text-gcn-slate-light">Wijziging primaire keuze</span><strong class="text-gcn-slate">Afhankelijke keuzes opnieuw bevestigen</strong></div>
            </div>
        </div>

        <div class="apple-card p-6 space-y-3">
            <h3 class="font-semibold text-gcn-slate text-sm">Tabel Windlast, Gebouwhoogte & Veiligheidsbeglazing (§3)</h3>
            <div class="divide-y divide-gcn-border/70">
                <div class="py-2.5 flex justify-between gap-4"><span class="text-gcn-slate-light">Deur / Balkondeur / Schuifpui (NEN 3569)</span><strong class="text-gcn-slate">2-zijdig gelaagd veiligheidsglas (33.1-15-33.1)</strong></div>
                <div class="py-2.5 flex justify-between gap-4"><span class="text-gcn-slate-light">Verdieping + grote ruit (≥ 1600 mm of ≥ 2,2 m²)</span><strong class="text-gcn-slate">Doorvalveilig gelaagd glas verplicht</strong></div>
                <div class="py-2.5 flex justify-between gap-4"><span class="text-gcn-slate-light">Windlastgebied I + hoogte ≥ 10 m / opp. ≥ 2,0 m²</span><strong class="text-gcn-slate">Zware windlastopbouw (44.2-15-6, klasse 3)</strong></div>
                <div class="py-2.5 flex justify-between gap-4"><span class="text-gcn-slate-light">Isolatieglas factuuroppervlakte</span><strong class="text-gcn-green-darker">Minimaal 0,65 m² per ruit</strong></div>
            </div>
        </div>
    </div>

    {{-- Gefaseerde uitvoering & Slaagcriteria eerste versie (§8 & §10) --}}
    <div class="apple-card p-6 space-y-4 text-xs">
        <div>
            <h2 class="font-semibold text-gcn-slate text-sm">Gefaseerde uitvoering (§8) & Slaagcriteria eerste versie (§10)</h2>
            <p class="text-gcn-muted mt-0.5">Hoe dit prototype de drie projectfasen en de acceptatiecriteria uit hoofdstuk 8 en 10 aantoont.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="p-4 rounded-xl bg-gcn-surface border border-gcn-border space-y-1.5">
                <div class="font-semibold text-gcn-slate">Fase 1 — Procesinventarisatie & FO</div>
                <p class="text-gcn-muted leading-relaxed">Volledige regelset (keuzematrix, 0,65 m², windlast/NEN, BTW-splitsing), prijslijststructuur met ingangsdatum en Robaws gegevensbeheer-matrix vastgelegd.</p>
            </div>
            <div class="p-4 rounded-xl bg-gcn-green-soft/60 border border-gcn-green-border space-y-1.5">
                <div class="font-semibold text-gcn-green-darker">Fase 2 — Eerste werkende versie (+ AI)</div>
                <p class="text-gcn-slate-light leading-relaxed">Opname, calculatie, reproduceerbare offerteversies, Robaws-overdracht zonder dubbele records, werkpakket met blokkade op onbevestigde bestelmaten en AI-aanvraaguitlezing.</p>
            </div>
            <div class="p-4 rounded-xl bg-gcn-surface border border-gcn-border space-y-1.5">
                <div class="font-semibold text-gcn-slate">Fase 3 — Bestellingen & Planning</div>
                <p class="text-gcn-muted leading-relaxed">Goedgekeurde bestelstromen per leverancier, AI-bevestigingsvergelijking, leverstatus, personeelsplanning op materiaalstatus en mobiele uitvoering + nacalculatie.</p>
            </div>
        </div>
    </div>

    {{-- Volledige Wijzigingshistorie (§9) --}}
    <div class="apple-card overflow-hidden">
        <div class="px-6 py-4 border-b border-gcn-border/80">
            <h2 class="font-semibold text-gcn-slate text-sm">Wijzigingshistorie & AI-correctielog (§9)</h2>
        </div>
        <div class="divide-y divide-gcn-border/70 text-xs">
            @foreach($auditLogs as $log)
                <div class="px-6 py-3 flex flex-wrap items-baseline justify-between gap-3 hover:bg-gcn-surface/70 transition">
                    <p class="text-gcn-slate-light">
                        <strong class="text-gcn-slate font-medium">{{ $log->user_name }} ({{ $log->user_role }})</strong>
                        <span class="text-gcn-muted mx-1">[{{ $log->source }}]</span>
                        — {{ $log->summary }}
                    </p>
                    <span class="text-gcn-muted tabular-nums shrink-0">{{ $log->created_at->format('d-m-Y H:i') }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
