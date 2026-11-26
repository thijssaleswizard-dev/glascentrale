@extends('layouts.app')

@section('title', 'Robaws Koppeling')
@section('header', 'Koppeling met Robaws')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs font-medium text-zinc-500">Koppeling &amp; Beheer › Synchronisatie</div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-950 mt-0.5">Koppeling met Robaws (§7)</h1>
        </div>
        <span class="fi-badge {{ $logs->where('status', 'fout')->count() > 0 ? 'fi-badge-danger' : 'fi-badge-success' }}">
            {{ $logs->where('status', 'fout')->count() > 0 ? $logs->where('status', 'fout')->count().' storing(en) te herverwerken' : 'API v2 Operationeel' }}
        </span>
    </div>
    {{-- Handmatige sync test + storing & herverwerking (§7) --}}
    <div class="apple-card p-6 space-y-4">
        <div>
            <h2 class="font-semibold text-gcn-slate text-sm">Robaws API-synchronisatie, foutmeldingen & veilige herverwerking (§7)</h2>
            <p class="text-xs text-gcn-muted mt-0.5">
                Robaws blijft leidend voor klanten, artikelen, offertes en projecten. Bij storingen toont de app zichtbare foutmeldingen, veilige herverwerking en bescherming tegen dubbele records via een idempotency-sleutel.
            </p>
        </div>
        <form action="{{ route('robaws.sync') }}" method="POST" class="flex flex-wrap items-end gap-3 text-xs">
            @csrf
            <div class="min-w-60 flex-1">
                <label class="text-gcn-muted block mb-1">Project (project-, offerte- en elementnummers blijven gekoppeld)</label>
                <select name="project_id" class="w-full border border-gcn-border px-3 py-2">
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}">{{ $p->calculation_number }} — {{ $p->title }} ({{ $p->robaws_project_id ?: 'Nog niet in Robaws' }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-gcn-muted block mb-1">Gegevenssoort</label>
                <select name="entity_type" class="border border-gcn-border px-3 py-2">
                    <option value="offerte">Offerte (/api/v2/offers)</option>
                    <option value="project">Project (/api/v2/projects)</option>
                    <option value="inkoop">Inkoop (/api/v2/purchase-orders)</option>
                    <option value="uren">Uren & uitvoering (/api/v2/work-orders)</option>
                </select>
            </div>
            <label class="inline-flex items-center gap-1.5 pb-2 text-gcn-slate-light cursor-pointer">
                <input type="checkbox" name="simulate_failure" value="1" class="rounded text-red-600">
                Simuleer storing (HTTP 503)
            </label>
            <button type="submit" class="btn-apple-primary px-4 py-2 text-xs">Synchroniseer</button>
        </form>
    </div>

    {{-- Logboek --}}
    <div class="apple-card overflow-hidden">
        <div class="px-6 py-4 border-b border-gcn-border/80 flex items-center justify-between">
            <h2 class="font-semibold text-gcn-slate text-sm">Synchronisatie-logboek & herstelbare koppelfouten</h2>
            <span class="px-2.5 py-0.5 rounded-full bg-gcn-canvas text-xs font-medium text-gcn-slate-light">{{ $logs->where('status', 'fout')->count() }} wacht op herverwerking</span>
        </div>
        <div class="divide-y divide-gcn-border/70 text-xs">
            @foreach($logs as $log)
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 {{ $log->status === 'fout' ? 'bg-red-50/45' : 'hover:bg-gcn-surface/70 transition' }}">
                    <div class="space-y-0.5 max-w-2xl">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full {{ $log->status === 'gesynchroniseerd' ? 'bg-gcn-green' : 'bg-red-500' }}"></span>
                            <strong class="text-gcn-slate">{{ strtoupper($log->entity_type) }}</strong>
                            @if($log->project)<a href="{{ route('projects.show', $log->project) }}" class="text-gcn-green-darker font-semibold hover:underline">{{ $log->project->calculation_number }}</a>@endif
                            @if($log->robaws_reference)<span class="text-gcn-muted font-mono">{{ $log->robaws_reference }}</span>@endif
                        </div>
                        <div class="text-gcn-muted">{{ $log->error_message ?: 'Gesynchroniseerd zonder dubbele records • poging #'.$log->attempts.' • key: '.$log->idempotency_key }}</div>
                    </div>
                    <div>
                        @if($log->status === 'fout')
                            <form action="{{ route('robaws.retry', $log) }}" method="POST">@csrf<button type="submit" class="px-3.5 py-1.5 rounded-xl bg-red-600 text-white font-semibold hover:bg-red-700 cursor-pointer">Veilig herverwerken ↻</button></form>
                        @else
                            <span class="text-gcn-muted">{{ $log->synced_at?->format('d-m-Y H:i') }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Gegevensbeheer-matrix & Bestaande Robaws-functies vs. Maatwerk (§5 & §7) --}}
    <div class="apple-card overflow-hidden">
        <div class="px-6 py-4 border-b border-gcn-border/80">
            <h2 class="font-semibold text-gcn-slate text-sm">Gegevensbeheer per gegevenssoort & verdeling Robaws vs. Maatwerk (§5 & §7)</h2>
            <p class="text-xs text-gcn-muted mt-0.5">Vastlegging waar elke gegevenssoort wordt beheerd, welke gegevens teruggaan naar Robaws en welk maatwerk de bedrijfsapp toevoegt.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gcn-surface text-gcn-muted border-b border-gcn-border/80">
                    <tr>
                        <th class="px-6 py-3 font-medium">Gegevenssoort</th>
                        <th class="px-4 py-3 font-medium">Leidend systeem</th>
                        <th class="px-4 py-3 font-medium">Koppelrichting & API</th>
                        <th class="px-6 py-3 font-medium">Bestaande Robaws-functie vs. Maatwerk in Bedrijfsapp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gcn-border/70">
                    @foreach($matrix as $row)
                        <tr class="hover:bg-gcn-surface/70 transition">
                            <td class="px-6 py-3.5 font-semibold text-gcn-slate">{{ $row['domain'] }}</td>
                            <td class="px-4 py-3.5 text-gcn-green-darker font-semibold">{{ $row['master'] }}</td>
                            <td class="px-4 py-3.5 text-gcn-slate-light">
                                <div>{{ $row['direction'] }}</div>
                                <div class="text-[11px] text-gcn-muted font-mono">{{ $row['api_status'] }}</div>
                            </td>
                            <td class="px-6 py-3.5 text-gcn-muted">{{ $row['notes'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
