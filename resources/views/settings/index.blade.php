@extends('layouts.app')

@section('title', 'Beheer')
@section('header', 'Beheer & Prijslijsten')

@section('header_actions')
    <a href="{{ route('settings.export-csv') }}" class="fi-btn-secondary text-xs !min-h-[38px] !py-1.5">Export CSV</a>
@endsection

@section('content')
<div class="space-y-6" x-data="{ showNewList: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-display text-base font-semibold text-gcn-ink">Prijslijsten &amp; Tarieven</h2>
        <button @click="showNewList = !showNewList" class="fi-btn-primary text-xs">
            <span x-text="showNewList ? 'Sluiten' : '+ Nieuwe prijslijst'"></span>
        </button>
    </div>

    <form x-show="showNewList" x-cloak x-transition action="{{ route('settings.price-lists.store') }}" method="POST"
        class="fi-section p-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-gcn-muted mb-1">Code</label>
            <input type="text" name="code" value="PL-2027-Q1" required class="w-full px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gcn-muted mb-1">Ingangsdatum</label>
            <input type="date" name="effective_from" value="2027-01-01" required class="w-full px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gcn-muted mb-1">Omschrijving</label>
            <input type="text" name="name" value="Prijslijst 2027" required class="w-full px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gcn-muted mb-1">Uurtarief (€)</label>
            <input type="number" step="0.5" name="labor_hourly_rate" value="72.50" required class="w-full px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gcn-muted mb-1">Glasindexatie (%)</label>
            <input type="number" step="0.5" name="glass_price_adjustment_pct" value="6.0" required class="w-full px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gcn-muted mb-1">Min. oppervlak (m²)</label>
            <input type="number" step="0.05" name="min_billing_area_m2" value="0.65" required class="w-full px-3 py-2">
        </div>
        <input type="hidden" name="travel_km_rate" value="0.90">
        <input type="hidden" name="callout_fee" value="47.50">
        <input type="hidden" name="default_margin_pct" value="18.5">
        <label class="sm:col-span-2 flex items-center gap-2 text-xs text-gcn-muted cursor-pointer">
            <input type="checkbox" name="activate_immediately" value="1" checked>
            Direct activeren voor nieuwe projecten
        </label>
        <button type="submit" class="fi-btn-primary text-xs">Prijslijst aanmaken</button>
    </form>

    <div class="space-y-4">
        @foreach($priceLists as $pl)
            <div class="fi-section p-6" x-data="{ edit: false }">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-11 h-11 rounded-lg {{ $pl->is_active ? 'bg-[#f1f8ef] text-[#236e0f]' : 'bg-[#f1f5f8] text-[#465a69]' }} font-display text-xs font-semibold flex items-center justify-center shrink-0">
                            {{ substr($pl->code, -2) }}
                        </div>
                        <div>
                            <div class="flex items-center gap-2.5">
                                <span class="font-display font-semibold text-base text-gcn-ink">{{ $pl->code }}</span>
                                <span class="text-sm text-gcn-muted">· {{ $pl->name }}</span>
                                @if($pl->is_active)<span class="fi-badge fi-badge-success">Actief</span>@endif
                            </div>
                            <div class="flex flex-wrap gap-4 text-xs text-gcn-muted mt-1 tabular-nums">
                                <span>Ingang: <strong>{{ $pl->effective_from->format('d-m-Y') }}</strong></span>
                                <span>Arbeid: <strong>€ {{ number_format((float) $pl->labor_hourly_rate, 2, ',', '.') }}/u</strong></span>
                                <span>Min. isolatieglas: <strong>{{ number_format((float) $pl->min_billing_area_m2, 2, ',', '.') }} m²</strong></span>

                                <div class="flex items-center gap-2">
                                    <button type="button" @click="edit = !edit" class="fi-btn-secondary !min-h-[38px] text-xs"
                                        x-text="edit ? 'Sluiten' : 'Tarieven bewerken'"></button>
                                    @if(!$pl->is_active)
                                        <form action="{{ route('settings.price-lists.activate', $pl) }}" method="POST">@csrf<button
                                                class="fi-btn-dark !min-h-[38px] text-xs">Activeren</button></form>
                                    @endif
                                </div>
                            </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="edit = !edit" class="fi-btn-secondary !min-h-[38px] text-xs"
                            x-text="edit ? 'Sluiten' : 'Tarieven bewerken'"></button>
                        @if(!$pl->is_active)
                            <form action="{{ route('settings.price-lists.activate', $pl) }}" method="POST">
                                @csrf
                                <button class="fi-btn-dark !min-h-[38px] text-xs">Activeren</button>
                            </form>
                        @endif
                </div>

                <form x-show="edit" x-cloak x-transition action="{{ route('settings.price-lists.update', $pl) }}" method="POST"
                    class="mt-5 pt-5 border-t border-[#eef0f3] space-y-5 text-xs">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                        <label class="font-medium text-gcn-muted">Uurtarief (€)<input type="number" step="0.25" name="labor_hourly_rate" value="{{ $pl->labor_hourly_rate }}" class="w-full mt-1 px-2.5 py-1.5 font-semibold text-gcn-ink"></label>
                        <label class="font-medium text-gcn-muted">Reis (€/km)<input type="number" step="0.05" name="travel_km_rate" value="{{ $pl->travel_km_rate }}" class="w-full mt-1 px-2.5 py-1.5 font-semibold text-gcn-ink"></label>
                        <label class="font-medium text-gcn-muted">Voorrij (€)<input type="number" step="0.50" name="callout_fee" value="{{ $pl->callout_fee }}" class="w-full mt-1 px-2.5 py-1.5 font-semibold text-gcn-ink"></label>
                        <label class="font-medium text-gcn-muted">Opslag (%)<input type="number" step="0.5" name="default_margin_pct" value="{{ $pl->default_margin_pct }}" class="w-full mt-1 px-2.5 py-1.5 font-semibold text-gcn-ink"></label>
                        <label class="font-medium text-gcn-muted">Min. m²<input type="number" step="0.05" name="min_billing_area_m2" value="{{ $pl->min_billing_area_m2 }}" class="w-full mt-1 px-2.5 py-1.5 font-semibold text-gcn-ink"></label>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach(\App\Services\CalculationRuleEngine::GLASS_TYPES as $gKey => $gMeta)
                            <label class="truncate text-gcn-muted">{{ $gMeta['label'] }}<input type="number" step="0.50" name="glass[{{ $gKey }}]" value="{{ $pl->rates_json['glass'][$gKey] ?? 120 }}" class="w-full mt-1 px-2.5 py-1.5 font-semibold text-gcn-ink"></label>
                        @endforeach
                    </div>
                    <div class="hidden">
                        @foreach(\App\Services\CalculationRuleEngine::GLAZING_BEADS as $bKey => $bLbl)<input type="number" step="0.25" name="glazing_bead[{{ $bKey }}]" value="{{ $pl->rates_json['glazing_bead'][$bKey] ?? 0 }}">@endforeach
                        @foreach(\App\Services\CalculationRuleEngine::VENTILATION_GRILLES as $vKey => $vLbl)<input type="number" step="0.50" name="ventilation_grille[{{ $vKey }}]" value="{{ $pl->rates_json['ventilation_grille'][$vKey] ?? 0 }}">@endforeach
                        @foreach(\App\Services\CalculationRuleEngine::REMOVAL_ACTIONS as $rKey => $rLbl)<input type="number" step="0.05" name="removal_hours[{{ $rKey }}]" value="{{ $pl->rates_json['removal_hours'][$rKey] ?? 0 }}">@endforeach
                        @foreach(\App\Services\CalculationRuleEngine::EQUIPMENT_OPTIONS as $eKey => $eLbl)<input type="number" step="5" name="equipment[{{ $eKey }}]" value="{{ $pl->rates_json['equipment'][$eKey] ?? 0 }}">@endforeach
                        @foreach(\App\Models\Project::OBJECT_TYPES as $oKey => $oLbl)
                            <input type="number" name="vat_rules[{{ $oKey }}][labor]" value="{{ $pl->vat_rules_json[$oKey]['labor'] ?? 21 }}">
                            <input type="number" name="vat_rules[{{ $oKey }}][material]" value="{{ $pl->vat_rules_json[$oKey]['material'] ?? 21 }}">
                        @endforeach
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="fi-btn-primary text-xs">Wijzigingen opslaan</button>
                    </div>
                </form>
            </div>
</div>
@endsection