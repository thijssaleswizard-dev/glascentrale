@extends('layouts.app')

@section('title', 'Beheer')
@section('header', 'Beheer')

@section('content')
<div class="space-y-6" x-data="{ showNewList: false }">
    <div class="flex justify-end gap-2">
        <a href="{{ route('settings.export-csv') }}" class="fi-btn-secondary px-3.5 py-2 text-sm">Export CSV</a>
        <button @click="showNewList = !showNewList" class="fi-btn-primary px-4 py-2 text-sm">Nieuwe prijslijst</button>
    </div>

    <form x-show="showNewList" x-cloak x-transition action="{{ route('settings.price-lists.store') }}" method="POST" class="fi-section p-6 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
        @csrf
        <input type="text" name="code" value="PL-2027-Q1" required class="px-3 py-2" title="Code">
        <input type="date" name="effective_from" value="2027-01-01" required class="px-3 py-2" title="Ingangsdatum">
        <input type="text" name="name" value="Prijslijst 2027" required class="px-3 py-2" title="Naam">
        <input type="number" step="0.5" name="labor_hourly_rate" value="72.50" required class="px-3 py-2" title="Uurtarief">
        <input type="number" step="0.5" name="glass_price_adjustment_pct" value="6.0" required class="px-3 py-2" title="Glasindexatie %">
        <input type="number" step="0.05" name="min_billing_area_m2" value="0.65" required class="px-3 py-2" title="Minimum m²">
        <input type="hidden" name="travel_km_rate" value="0.90"><input type="hidden" name="callout_fee" value="47.50"><input type="hidden" name="default_margin_pct" value="18.5">
        <label class="sm:col-span-2 flex items-center gap-2 text-zinc-500"><input type="checkbox" name="activate_immediately" value="1" checked> Direct activeren</label>
        <button type="submit" class="fi-btn-primary px-4 py-2">Aanmaken</button>
    </form>

    <div class="fi-section divide-y divide-zinc-100">
        @foreach($priceLists as $pl)
            <div class="px-6 py-4" x-data="{ edit: false }">
                <div class="flex items-center justify-between gap-4 text-sm">
                    <div>
                        <span class="font-semibold">{{ $pl->code }}</span>
                        @if($pl->is_active)<span class="fi-badge fi-badge-success ml-2">Actief</span>@endif
                        <div class="text-xs text-zinc-400 mt-0.5">Vanaf {{ $pl->effective_from->format('d-m-Y') }} · € {{ number_format((float) $pl->labor_hourly_rate, 2, ',', '.') }} per uur</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="edit = !edit" class="fi-btn-secondary px-3 py-1.5 text-xs">Bewerken</button>
                        @if(! $pl->is_active)
                            <form action="{{ route('settings.price-lists.activate', $pl) }}" method="POST">@csrf<button class="fi-btn-dark px-3 py-1.5 text-xs">Activeren</button></form>
                        @endif
                    </div>
                </div>

                <form x-show="edit" x-cloak action="{{ route('settings.price-lists.update', $pl) }}" method="POST" class="mt-4 p-5 rounded-lg bg-zinc-50 space-y-5 text-xs">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                        <label>Uurtarief<input type="number" step="0.25" name="labor_hourly_rate" value="{{ $pl->labor_hourly_rate }}" class="w-full mt-1 px-2.5 py-1.5"></label>
                        <label>€/km<input type="number" step="0.05" name="travel_km_rate" value="{{ $pl->travel_km_rate }}" class="w-full mt-1 px-2.5 py-1.5"></label>
                        <label>Voorrij<input type="number" step="0.50" name="callout_fee" value="{{ $pl->callout_fee }}" class="w-full mt-1 px-2.5 py-1.5"></label>
                        <label>Marge %<input type="number" step="0.5" name="default_margin_pct" value="{{ $pl->default_margin_pct }}" class="w-full mt-1 px-2.5 py-1.5"></label>
                        <label>Min. m²<input type="number" step="0.05" name="min_billing_area_m2" value="{{ $pl->min_billing_area_m2 }}" class="w-full mt-1 px-2.5 py-1.5"></label>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach(\App\Services\CalculationRuleEngine::GLASS_TYPES as $gKey => $gMeta)
                            <label class="truncate">{{ $gMeta['label'] }}<input type="number" step="0.50" name="glass[{{ $gKey }}]" value="{{ $pl->rates_json['glass'][$gKey] ?? 120 }}" class="w-full mt-1 px-2.5 py-1.5"></label>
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
                    <div class="flex justify-end"><button type="submit" class="fi-btn-primary px-5 py-2">Opslaan</button></div>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
