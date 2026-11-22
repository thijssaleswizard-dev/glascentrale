<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <title>Bestelbon {{ $order->order_number }} — Glas Centrale Noord</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white text-gcn-slate p-8 max-w-4xl mx-auto">
    <div class="no-print mb-6 flex items-center justify-between p-3 rounded-xl bg-gcn-canvas border border-gcn-border">
        <a href="{{ route('orders.index') }}" class="text-xs font-bold text-gcn-slate hover:underline">← Terug naar bestellingen</a>
        <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-gcn-green-dark text-white text-xs font-bold cursor-pointer">Bestelbon Afdrukken / PDF</button>
    </div>

    <div class="flex items-start justify-between border-b-4 border-gcn-green pb-4 mb-6">
        <div>
            <div class="text-2xl font-extrabold text-gcn-slate">GLAS<span class="italic text-gcn-green">CENTRALE</span>NOORD</div>
            <div class="text-xs text-gcn-muted">Inkoop & Werkvoorbereiding • Oosteind 14, 9331 AG Norg • inkoop@glascentralenoord.nl</div>
        </div>
        <div class="text-right text-xs">
            <div class="text-lg font-bold">INKOOPBESTELLING</div>
            <div>Bestelnummer: <strong>{{ $order->order_number }}</strong></div>
            <div>Projectref.: <strong>{{ $order->project->calculation_number }}</strong></div>
            <div>Gewenste leverdatum: <strong>{{ $order->requested_delivery_date->format('d-m-Y') }}</strong></div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 mb-6 text-xs">
        <div class="p-3.5 rounded-lg bg-gcn-canvas border border-gcn-border">
            <div class="font-bold uppercase text-gcn-muted mb-1">Leverancier</div>
            <div class="font-bold text-sm">{{ $order->supplier_name }}</div>
            <div>Kanaal: {{ $order->dispatch_channel === 'leverancier_api' ? 'EDI / Leveranciers-API' : 'E-mail / PDF' }}</div>
        </div>
        <div class="p-3.5 rounded-lg bg-gcn-canvas border border-gcn-border">
            <div class="font-bold uppercase text-gcn-muted mb-1">Afleveradres & Bok-referentie</div>
            <div class="font-semibold">{{ $order->delivery_address }}</div>
            <div>Vrijgegeven door: {{ $order->released_by ?: 'Concept (nog niet vrijgegeven)' }}</div>
        </div>
    </div>

    <table class="w-full text-xs border-collapse mb-6 tabular-nums">
        <thead>
            <tr class="bg-gcn-slate text-white">
                <th class="p-2.5 text-left">Element</th>
                <th class="p-2.5 text-center">Aantal</th>
                <th class="p-2.5 text-right">Bestelmaat (B × H mm)</th>
                <th class="p-2.5 text-left">Glassamenstelling</th>
                <th class="p-2.5 text-left">Ventilatierooster</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gcn-border border-b border-gcn-border">
            @foreach($order->items_json as $item)
                <tr>
                    <td class="p-2.5 font-bold">{{ $item['element_code'] }}</td>
                    <td class="p-2.5 text-center font-bold">{{ $item['quantity'] }}</td>
                    <td class="p-2.5 text-right font-bold">{{ $item['order_width_mm'] }} × {{ $item['order_height_mm'] }} mm</td>
                    <td class="p-2.5">{{ $item['glass_label'] }}</td>
                    <td class="p-2.5">{{ $item['ventilation_grille'] ?? 'Geen' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="text-[11px] text-gcn-muted">
        Gelieve orderbevestiging met vermelding van <strong>{{ $order->order_number }}</strong> en elementcodes ({{ collect($order->items_json)->pluck('element_code')->implode(', ') }}) te retourneren voor automatische controle.
    </p>
</body>
</html>
