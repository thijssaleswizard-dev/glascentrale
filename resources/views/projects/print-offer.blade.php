<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <title>Offerte {{ $project->calculation_number }} — Glas Centrale Noord</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white text-gcn-slate p-8 max-w-4xl mx-auto">
    <div class="no-print mb-6 flex items-center justify-between p-3 rounded-xl bg-gcn-canvas border border-gcn-border">
        <a href="{{ route('projects.show', $project) }}" class="text-xs font-bold text-gcn-slate hover:underline">← Terug naar calculatie</a>
        <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-gcn-green-dark text-white text-xs font-bold cursor-pointer">Afdrukken / Opslaan als PDF</button>
    </div>

    {{-- Briefhoofd in officiële Glas Centrale Noord stijl --}}
    <div class="flex items-start justify-between border-b-4 border-gcn-green pb-5 mb-6">
        <div>
            <div class="text-2xl font-extrabold tracking-wide text-gcn-slate">
                GLAS<span class="italic text-gcn-green">CENTRALE</span>NOORD
            </div>
            <p class="text-xs text-gcn-muted mt-1">Oosteind 14 • 9331 AG Norg • Tel. 0592-612830 • info@glascentralenoord.nl</p>
        </div>
        <div class="text-right text-xs">
            <div class="text-lg font-bold text-gcn-slate">OFFERTE</div>
            <div>Nummer: <strong>{{ $project->calculation_number }}</strong></div>
            <div>Versie: <strong>v{{ $version?->version_number ?? $project->active_version_number }}</strong></div>
            <div>Prijslijst: <strong>{{ $version?->price_list_code ?? $project->priceList->code }}</strong> (vergrendeld)</div>
            <div>Datum: {{ $project->calculation_date->format('d-m-Y') }}</div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-6 mb-6 text-xs">
        <div class="p-4 rounded-lg bg-gcn-canvas border border-gcn-border">
            <div class="font-bold uppercase text-gcn-muted mb-1">Opdrachtgever</div>
            <div class="font-bold text-sm">{{ $project->customer->name }}</div>
            @if($project->customer->contact_person)<div>T.a.v. {{ $project->customer->contact_person }}</div>@endif
            <div>{{ $project->customer->address }}</div>
            <div>{{ $project->customer->postal_code }} {{ $project->customer->city }}</div>
        </div>
        <div class="p-4 rounded-lg bg-gcn-canvas border border-gcn-border">
            <div class="font-bold uppercase text-gcn-muted mb-1">Projectlocatie & Technische uitgangspunten</div>
            <div class="font-bold text-sm">{{ $project->title }}</div>
            <div>{{ $project->site_address }}, {{ $project->site_postal_code }} {{ $project->site_city }}</div>
            <div>Windlastgebied {{ $project->wind_zone }} • Gebouwhoogte {{ $project->building_height_m }} m</div>
            <div>Objecttype: {{ \App\Models\Project::OBJECT_TYPES[$project->object_type] ?? $project->object_type }}</div>
        </div>
    </div>

    <table class="w-full text-xs border-collapse mb-6 tabular-nums">
        <thead>
            <tr class="bg-gcn-slate text-white">
                <th class="p-2.5 text-left">Code</th>
                <th class="p-2.5 text-left">Positie & Specificatie</th>
                <th class="p-2.5 text-center">Aantal</th>
                <th class="p-2.5 text-right">Maten (mm)</th>
                <th class="p-2.5 text-right">Werk. m²</th>
                <th class="p-2.5 text-right">Fact. m²*</th>
                <th class="p-2.5 text-right">Bedrag excl.</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gcn-border border-b border-gcn-border">
            @foreach($totals['elements'] as $el)
                <tr>
                    <td class="p-2.5 font-bold">{{ $el['element_code'] }}</td>
                    <td class="p-2.5">
                        <div class="font-bold">{{ \App\Services\CalculationRuleEngine::NEW_SOLUTIONS[$el['new_solution']] ?? $el['new_solution'] }} ({{ $el['facade_location'] }}, {{ $el['floor_level'] }})</div>
                        <div class="text-gcn-muted">{{ \App\Services\CalculationRuleEngine::GLASS_TYPES[$el['glass_type']]['label'] ?? $el['glass_type'] }}</div>
                    </td>
                    <td class="p-2.5 text-center">{{ $el['quantity'] }}</td>
                    <td class="p-2.5 text-right">{{ $el['width_mm'] }} × {{ $el['height_mm'] }}</td>
                    <td class="p-2.5 text-right">{{ number_format((float) $el['actual_area_m2'], 3, ',', '.') }}</td>
                    <td class="p-2.5 text-right font-semibold">{{ number_format((float) $el['billing_area_m2'], 3, ',', '.') }}</td>
                    <td class="p-2.5 text-right font-semibold">€ {{ number_format((float) $el['line_total_excl_vat'], 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="flex justify-end mb-6">
        <div class="w-80 space-y-1.5 text-xs tabular-nums">
            <div class="flex justify-between"><span>Reis- en materieelkosten</span><span>€ {{ number_format((float) $totals['subtotal_travel_equipment'], 2, ',', '.') }}</span></div>
            <div class="flex justify-between"><span>Projectopslag & coördinatie</span><span>€ {{ number_format((float) $totals['margin_amount'], 2, ',', '.') }}</span></div>
            <div class="flex justify-between pt-2 border-t border-gcn-border font-bold"><span>Totaal excl. BTW</span><span>€ {{ number_format((float) $totals['total_excl_vat'], 2, ',', '.') }}</span></div>
            @if((float) $totals['vat_9_amount'] > 0)
                <div class="flex justify-between"><span>BTW 9% (arbeid)</span><span>€ {{ number_format((float) $totals['vat_9_amount'], 2, ',', '.') }}</span></div>
            @endif
            <div class="flex justify-between"><span>BTW 21%</span><span>€ {{ number_format((float) $totals['vat_21_amount'], 2, ',', '.') }}</span></div>
            <div class="flex justify-between pt-2 border-t-2 border-gcn-slate text-base font-bold text-gcn-green-darker">
                <span>Totaal incl. BTW</span>
                <span>€ {{ number_format((float) $totals['total_incl_vat'], 2, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <p class="text-[11px] text-gcn-muted border-t border-gcn-border pt-3">
        * Voor isolatieglas geldt een minimale factuuroppervlakte van {{ number_format((float) ($totals['min_billing_area_m2'] ?? 0.65), 2, ',', '.') }} m² per ruit conform leveranciersvoorwaarden. Definitieve productie volgt na fysieke controle-inmeting op locatie.
    </p>
</body>
</html>
