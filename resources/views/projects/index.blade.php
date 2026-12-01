@extends('layouts.app')

@section('title', 'Projecten')
@section('header', 'Projecten')

@section('content')
<div class="space-y-6" x-data="{ showNew: false, q: '' }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <div class="fi-tabs">
                <a href="{{ route('projects.index') }}" class="fi-tabs-item {{ ! $statusFilter ? 'fi-tabs-item-active' : '' }}">Alle</a>
                @foreach(['calculatie' => 'Calculatie', 'werkvoorbereiding' => 'Werkvoorb.', 'besteld' => 'Besteld', 'in_uitvoering' => 'Uitvoering', 'gereed' => 'Gereed'] as $key => $label)
                    <a href="{{ route('projects.index', ['status' => $key]) }}" class="fi-tabs-item {{ $statusFilter === $key ? 'fi-tabs-item-active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>
            <input type="search" x-model="q" placeholder="Filter op klant of plaats..." class="text-xs px-3.5 py-2 w-52">
        </div>
        <button @click="showNew = !showNew" class="fi-btn-primary text-sm">
            <span x-text="showNew ? 'Sluiten' : '+ Nieuw project'"></span>
        </button>
    </div>

    {{-- Uitklapbaar Nieuw Project Formulier --}}
    <div x-show="showNew" x-cloak x-transition class="fi-section p-6">
        <h2 class="font-display text-base font-bold text-gcn-ink mb-4">Nieuwe opname &amp; calculatie</h2>
        <form action="{{ route('projects.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Klant</label>
                <select name="customer_id" required class="w-full px-3 py-2">
                    @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->city }})</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Projectomschrijving</label>
                <input type="text" name="title" required placeholder="Bijv. HR++ voor- en achtergevel" class="w-full px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Opnamedatum</label>
                <input type="date" name="calculation_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Adres</label>
                <input type="text" name="site_address" required placeholder="Straat & huisnr." class="w-full px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gcn-muted mb-1">Postcode</label>
                    <input type="text" name="site_postal_code" required placeholder="9711 NV" class="w-full px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gcn-muted mb-1">Plaats</label>
                    <input type="text" name="site_city" required placeholder="Groningen" class="w-full px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gcn-muted mb-1">Afstand (km)</label>
                    <input type="number" name="distance_km" value="22" min="0" required class="w-full px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gcn-muted mb-1">Hoogte (m)</label>
                    <input type="number" step="0.1" name="building_height_m" value="6.5" min="1" required class="w-full px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Objecttype (BTW)</label>
                <select name="object_type" required class="w-full px-3 py-2">
                    @foreach(\App\Models\Project::OBJECT_TYPES as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Windlastgebied</label>
                <select name="wind_zone" required class="w-full px-3 py-2">
                    @foreach(\App\Models\Project::WIND_ZONES as $k => $lbl)<option value="{{ $k }}" @selected($k === 'II')>{{ $lbl }}</option>@endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="fi-btn-primary w-full">Project aanmaken →</button>
            </div>
        </form>
    </div>

    {{-- Projecten Tabel --}}
    <div class="fi-section overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs font-medium text-gcn-muted bg-[#f8f9fa] border-b border-[#eef0f3]">
                    <tr>
                        <th class="px-6 py-3.5">Klant &amp; Dossier</th>
                        <th class="px-4 py-3.5">Ruiten &amp; m²</th>
                        <th class="px-4 py-3.5">Bestelmaten</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Offerte incl. BTW</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eef0f3]">
                    @foreach($projects as $project)
                        @php
                            $v = $project->versions->first();
                            $elTotal = $project->elements->count();
                            $elOk = $project->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
                            $pct = $elTotal > 0 ? round(($elOk / $elTotal) * 100) : 0;
                            $pillClass = match($project->status) {
                                'gereed', 'in_uitvoering', 'opdracht' => 'fi-badge-success',
                                'werkvoorbereiding' => 'fi-badge-warning',
                                default => 'fi-badge-info',
                            };
                            $initials = collect(explode(' ', $project->customer->name))->filter()->take(2)->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))->implode('');
                            $rowQ = strtolower($project->calculation_number.' '.$project->customer->name.' '.$project->title.' '.$project->site_city);
                        @endphp
                        <tr x-show="!q || '{{ addslashes($rowQ) }}'.includes(q.toLowerCase())"
                            class="hover:bg-[#f8f9fa] transition group">
                            <td class="px-6 py-4">
                                <a href="{{ route('projects.show', $project) }}" class="flex items-center gap-3.5">
                                    <span class="w-9 h-9 rounded-lg bg-[#f1f5f8] text-[#465a69] font-display text-xs font-semibold flex items-center justify-center shrink-0">
                                        {{ $initials }}
                                    </span>
                                    <div>
                                        <div class="font-semibold text-gcn-ink group-hover:text-[#236e0f] transition">{{ $project->customer->name }}</div>
                                        <div class="text-xs text-gcn-muted mt-0.5">{{ $project->calculation_number }} · {{ $project->title }} ({{ $project->site_city }})</div>
                                    </div>
                                </a>
                            </td>
                            <td class="px-4 py-4 text-xs tabular-nums">
                                <div class="font-medium text-gcn-ink">{{ $project->elements->sum('quantity') }} ruiten</div>
                                <div class="text-gcn-muted">{{ number_format((float) ($v?->total_billing_m2 ?? $project->elements->sum('billing_area_m2')), 2, ',', '.') }} m²</div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="w-28 space-y-1">
                                    <div class="h-1.5 w-full rounded-full bg-[#eef0f3] overflow-hidden">
                                        <div class="h-full rounded-full {{ $pct === 100 ? 'bg-[#2b9610]' : 'bg-[#89a8ba]' }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <div class="text-[11px] text-gcn-muted tabular-nums">{{ $elOk }}/{{ $elTotal }} gereed</div>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <span class="fi-badge {{ $pillClass }}">{{ $project->statusMeta()['label'] }}</span>
                            </td>
                            <td class="px-6 py-4 text-right font-display font-semibold text-base text-gcn-ink tabular-nums">
                                {{ $v ? '€ '.number_format((float) $v->total_incl_vat, 0, ',', '.') : '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
