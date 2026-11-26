@extends('layouts.app')

@section('title', 'Projecten')
@section('header', 'Projecten')

@section('content')
<div class="space-y-6" x-data="{ showNew: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="fi-tabs">
            <a href="{{ route('projects.index') }}" class="fi-tabs-item {{ ! $statusFilter ? 'fi-tabs-item-active' : '' }}">Alle</a>
            @foreach(['calculatie' => 'Calculatie', 'besteld' => 'Besteld', 'in_uitvoering' => 'Uitvoering', 'gereed' => 'Gereed'] as $key => $label)
                <a href="{{ route('projects.index', ['status' => $key]) }}" class="fi-tabs-item {{ $statusFilter === $key ? 'fi-tabs-item-active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
        <button @click="showNew = !showNew" class="fi-btn-primary px-4 py-2 text-sm">Nieuw project</button>
    </div>

    <div x-show="showNew" x-cloak x-transition class="fi-section p-6">
        <form action="{{ route('projects.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            @csrf
            <select name="customer_id" required class="px-3 py-2">
                @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
            <input type="text" name="title" required placeholder="Omschrijving" class="px-3 py-2">
            <input type="date" name="calculation_date" value="{{ now()->toDateString() }}" required class="px-3 py-2">
            <input type="text" name="site_address" required placeholder="Adres" class="px-3 py-2">
            <input type="text" name="site_postal_code" required placeholder="Postcode" class="px-3 py-2">
            <input type="text" name="site_city" required placeholder="Plaats" class="px-3 py-2">
            <input type="number" name="distance_km" value="22" min="0" required class="px-3 py-2" title="Afstand (km)">
            <select name="object_type" required class="px-3 py-2">
                @foreach(\App\Models\Project::OBJECT_TYPES as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
            </select>
            <select name="wind_zone" required class="px-3 py-2">
                @foreach(\App\Models\Project::WIND_ZONES as $k => $lbl)<option value="{{ $k }}" @selected($k === 'II')>{{ $lbl }}</option>@endforeach
            </select>
            <input type="number" step="0.1" name="building_height_m" value="6.5" min="1" required class="px-3 py-2" title="Gebouwhoogte (m)">
            <div class="md:col-span-2 flex flex-wrap gap-4 items-center text-xs text-zinc-600">
                @foreach(\App\Services\CalculationRuleEngine::EQUIPMENT_OPTIONS as $eqKey => $eqLabel)
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="required_equipment[]" value="{{ $eqKey }}"> {{ $eqLabel }}</label>
                @endforeach
            </div>
            <div class="md:col-span-3 flex justify-end"><button type="submit" class="fi-btn-primary px-5 py-2 text-sm">Aanmaken</button></div>
        </form>
    </div>

    <div class="fi-section overflow-hidden">
        <table class="w-full text-sm">
            <tbody class="divide-y divide-zinc-100">
                @foreach($projects as $project)
                    @php $v = $project->versions->first(); @endphp
                    <tr class="hover:bg-zinc-50">
                        <td class="px-6 py-4">
                            <a href="{{ route('projects.show', $project) }}" class="font-semibold hover:text-gcn-green-darker">{{ $project->customer->name }}</a>
                            <div class="text-xs text-zinc-400 mt-0.5">{{ $project->calculation_number }} · {{ $project->title }}</div>
                        </td>
                        <td class="px-4 py-4"><span class="fi-badge {{ in_array($project->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'fi-badge-success' : 'fi-badge-gray' }}">{{ $project->statusMeta()['label'] }}</span></td>
                        <td class="px-6 py-4 text-right tabular-nums text-zinc-700">{{ $v ? '€ '.number_format((float) $v->total_incl_vat, 0, ',', '.') : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
