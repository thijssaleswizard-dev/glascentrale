@extends('layouts.app')

@section('title', 'Robaws Koppeling')
@section('header', 'Koppeling met Robaws')

@section('content')
<div class="space-y-8">
    {{-- Handmatige sync test + storing & herverwerking (§7) --}}
    <div class="bg-white rounded-xl border border-gcn-border p-6 space-y-4">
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
                <select name="project_id" class="w-full rounded-lg border border-gcn-border px-3 py-2">
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}">{{ $p->calculation_number }} — {{ $p->title }} ({{ $p->robaws_project_id ?: 'Nog niet in Robaws' }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-gcn-muted block mb-1">Gegevenssoort</label>
                <select name="entity_type" class="rounded-lg border border-gcn-border px-3 py-2">
                    <option value="offerte">Offerte (/api/v2/offers)</option>
                    <option value="project">Project (/api/v2/projects)</option>
                    <option value="inkoop">Inkoop (/api/v2/purchase-orders)</option>
                    <option value="uren">Uren & uitvoering (/api/v2/work-orders)</option>
                </select>
            </div>
            <label class="inline-flex items-center gap-1.5 pb-2 text-gcn-slate-light">
                <input type="checkbox" name="simulate_failure" value="1" class="rounded text-red-600">
                Simuleer storing (HTTP 503)
            </label>
            <button type="submit" class="px-4 py-2 rounded-lg bg-gcn-green-dark text-white font-semibold hover:bg-gcn-green-darker cursor-pointer">Synchroniseer</button>
        </form>
    </div>

    {{-- Logboek --}}
    <div class="bg-white rounded-xl border border-gcn-border overflow-hidden">
        <div class="px-6 py-4 border-b border-gcn-border flex items-center justify-between">
            <h2 class="font-semibold text-gcn-slate text-sm">Synchronisatie-logboek & herstelbare koppelfouten</h2>
            <span class="text-xs text-gcn-muted">{{ $logs->where('status', 'fout')->count() }} wacht op herverwerking</span>
        </div>
        <div class="divide-y divide-gcn-border text-xs">
            @foreach($logs as $log)
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 {{ $log->status === 'fout' ? 'bg-red-50/40' : '' }}">
                    <div class="space-y-0.5 max-w-2xl">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full {{ $log->status === 'gesynchroniseerd' ? 'bg-gcn-green' : 'bg-red-500' }}"></span>
                            <strong class="text-gcn-slate">{{ strtoupper($log->entity_type) }}</strong>
                            @if($log->project)<a href="{{ route('projects.show', $log->project) }}" class="text-gcn-green-darker font-medium hover:underline">{{ $log->project->calculation_number }}</a>@endif
                            @if($log->robaws_reference)<span class="text-gcn-muted font-mono">{{ $log->robaws_reference }}</span>@endif
                        </div>
                        <div class="text-gcn-muted">{{ $log->error_message ?: 'Gesynchroniseerd zonder dubbele records • poging #'.$log->attempts.' • key: '.$log->idempotency_key }}</div>
                    </div>
                    <div>
                        @if($log->status === 'fout')
                            <form action="{{ route('robaws.retry', $log) }}" method="POST">@csrf<button type="submit" class="px-3.5 py-1.5 rounded-lg bg-red-600 text-white font-semibold hover:bg-red-700 cursor-pointer">Veilig herverwerken ↻</button></form>
                        @else
                            <span class="text-gcn-muted">{{ $log->synced_at?->format('d-m-Y H:i') }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Gegevensbeheer-matrix & Bestaande Robaws-functies vs. Maatwerk (§5 & §7) --}}
    <div class="bg-white rounded-xl border border-gcn-border overflow-hidden">
        <div class="px-6 py-4 border-b border-gcn-border">
            <h2 class="font-semibold text-gcn-slate text-sm">Gegevensbeheer per gegevenssoort & verdeling Robaws vs. Maatwerk (§5 & §7)</h2>
            <p class="text-xs text-gcn-muted mt-0.5">Vastlegging waar elke gegevenssoort wordt beheerd, welke gegevens teruggaan naar Robaws en welk maatwerk de bedrijfsapp toevoegt.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gcn-canvas/50 text-gcn-muted border-b border-gcn-border">
                    <tr>
                        <th class="px-6 py-3 font-medium">Gegevenssoort</th>
                        <th class="px-4 py-3 font-medium">Leidend systeem</th>
                        <th class="px-4 py-3 font-medium">Koppelrichting & API</th>
                        <th class="px-6 py-3 font-medium">Bestaande Robaws-functie vs. Maatwerk in Bedrijfsapp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gcn-border">
                    @foreach($matrix as $row)
                        <tr>
                            <td class="px-6 py-3.5 font-semibold text-gcn-slate">{{ $row['domain'] }}</td>
                            <td class="px-4 py-3.5 text-gcn-green-darker font-medium">{{ $row['master'] }}</td>
                            <td class="px-4 py-3.5 text-gcn-slate-light">
                                <div>{{ $row['direction'] }}</div>
                                <div class="text-[11px] text-gcn-muted">{{ $row['api_status'] }}</div>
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
