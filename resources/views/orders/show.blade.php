@extends('layouts.app')

@section('title', $order->order_number.' — '.$order->supplier_name)
@section('header', 'Bestelling '.$order->order_number)

@section('content')
@php
    $pill = match(true) {
        in_array($order->status, ['compleet', 'gereed_voor_uitvoering']) => 'fi-badge-success',
        in_array($order->status, ['afwijking', 'gedeeltelijk_geleverd']) => 'fi-badge-warning',
        $order->status === 'voorstel' => 'fi-badge-gray',
        default => 'fi-badge-info',
    };
    $channelLabel = match($order->dispatch_channel) {
        'csv_export' => 'CSV-bestelbestand',
        'leverancier_api' => 'Digitaal bestelformaat',
        default => 'Vast PDF / E-mailformaat',
    };
    $pendingCheck = $order->aiExtractions->firstWhere('status', 'te_beoordelen');
    $reviewedChecks = $order->aiExtractions->where('status', '!=', 'te_beoordelen');
    $materialSummary = $order->project->materialStatusSummary();
    $totalPanes = collect($order->items_json)->sum('quantity');
    $totalArea = collect($order->items_json)->sum(fn($i) => (float) ($i['billing_area_m2'] ?? 0));

    $sampleMatchLines = collect($order->items_json)->map(fn($i) => "{$i['element_code']}: {$i['quantity']} stuks {$i['order_width_mm']}x{$i['order_height_mm']} mm {$i['glass_label']}")->implode("\n");
    $sampleMatchText = "Orderbevestiging {$order->supplier_name}\nLeverdatum: {$order->requested_delivery_date->format('Y-m-d')}\n{$sampleMatchLines}";
    $sampleDiffLines = collect($order->items_json)->map(function ($i, $idx) {
        $w = $idx === 0 ? ((int) $i['order_width_mm'] + 25) : $i['order_width_mm'];
        return "{$i['element_code']}: {$i['quantity']} stuks {$w}x{$i['order_height_mm']} mm {$i['glass_label']}";
    })->implode("\n");
    $sampleDiffText = "Orderbevestiging {$order->supplier_name}\nLeverdatum: {$order->requested_delivery_date->copy()->addDays(4)->format('Y-m-d')}\n{$sampleDiffLines}";
@endphp

<div class="space-y-6">
    {{-- Filament Breadcrumb --}}
    <nav class="flex items-center gap-2 text-xs text-gcn-muted">
        <a href="{{ route('orders.index') }}" class="hover:text-gcn-ink transition">Bestellingen</a>
        <span>/</span>
        <a href="{{ route('projects.show', ['project' => $order->project, 'tab' => 'bestellingen']) }}" class="hover:text-gcn-ink transition">{{ $order->project->calculation_number }} ({{ $order->project->customer->name }})</a>
        <span>/</span>
        <span class="font-medium text-gcn-ink">{{ $order->order_number }}</span>
    </nav>

    {{-- Bestelling Hoofdkaart + Directe Ketenactie --}}
    <div class="fi-section overflow-hidden">
        <div class="p-6 flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="fi-ta-code">{{ $order->order_number }}</span>
                    <span class="fi-badge {{ $pill }}">{{ $order->statusMeta()['label'] }}</span>
                    <span class="text-xs text-gcn-muted">{{ $channelLabel }}</span>
                </div>
                <h2 class="font-display text-xl font-bold text-gcn-ink">{{ $order->supplier_name }}</h2>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gcn-muted">
                    <span>Dossier: <a href="{{ route('projects.show', ['project' => $order->project, 'tab' => 'bestellingen']) }}" class="font-medium text-gcn-ink hover:underline">{{ $order->project->calculation_number }} · {{ $order->project->customer->name }}</a></span>
                    <span>·</span>
                    <span>Locatie: {{ $order->project->site_address }}, {{ $order->project->site_city }}</span>
                    @if($order->released_by)
                        <span>·</span>
                        <span>Vrijgegeven door {{ $order->released_by }} ({{ $order->released_at?->format('d-m-Y H:i') }})</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('orders.print', $order) }}" target="_blank" class="fi-btn-secondary text-xs !min-h-[38px]">
                    Bestelbon PDF
                </a>
                <a href="{{ route('orders.csv', $order) }}" class="fi-btn-secondary text-xs !min-h-[38px]">
                    Export CSV
                </a>
                <a href="{{ route('projects.show', ['project' => $order->project, 'tab' => 'bestellingen']) }}" class="fi-btn-secondary text-xs !min-h-[38px]">
                    Dossier openen →
                </a>
            </div>
        </div>

        {{-- Contextuele Vrijgave- of Leveringsbalk --}}
        <div class="px-6 py-3.5 bg-[#f8fafb] border-t border-[#eef0f3] flex flex-wrap items-center justify-between gap-3 text-xs">
            @if($order->status === 'voorstel')
                <span class="text-gcn-slate-light">
                    <strong class="text-gcn-ink">Concept bestelvoorstel:</strong> Controleer de bestelmaten en geef vrij om het document klaar te zetten en Robaws inkoop te koppelen.
                </span>
                <form action="{{ route('orders.release', $order) }}" method="POST" data-sync class="flex flex-wrap items-center gap-2">
                    @csrf
                    <select name="dispatch_channel" class="px-2.5 py-1.5 !min-h-[36px]">
                        <option value="email_pdf">PDF + E-mail (concept)</option>
                        <option value="csv_export">CSV-bestelbestand</option>
                    </select>
                    <input type="date" name="requested_delivery_date" value="{{ $order->requested_delivery_date->format('Y-m-d') }}" class="px-2.5 py-1.5 !min-h-[36px]">
                    <button type="submit" class="fi-btn-primary text-xs !min-h-[36px]">Bestelling vrijgeven →</button>
                </form>
            @elseif(! in_array($order->status, ['compleet', 'gereed_voor_uitvoering']))
                <span class="text-gcn-slate-light">
                    <strong class="text-gcn-ink">Bestelling loopt bij leverancier:</strong> Controleer de orderbevestiging of meld de levering compleet bij ontvangst op de glasbok.
                </span>
                <form action="{{ route('orders.update-status', $order) }}" method="POST" data-sync>
                    @csrf @method('PUT')
                    <input type="hidden" name="status" value="compleet">
                    <input type="hidden" name="confirmed_delivery_date" value="{{ ($order->confirmed_delivery_date ?? $order->requested_delivery_date)->format('Y-m-d') }}">
                    <button type="submit" class="fi-btn-primary text-xs !min-h-[36px]">Meld compleet geleverd ✓</button>
                </form>
            @else
                <span class="text-[#236e0f] font-medium">
                    ✓ Deze bestelling is compleet geleverd en gecontroleerd.
                </span>
                <a href="{{ route('projects.show', ['project' => $order->project, 'tab' => 'planning']) }}" class="fi-btn-primary text-xs !min-h-[36px]">
                    Naar personeelsplanning →
                </a>
            @endif
        </div>
    </div>

    {{-- 2-Koloms Filament Detailopbouw --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Linker Hoofdkolom (2/3): Bestelposities, AI Bevestigingscheck & Historie --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- 1. Bestelde Glas- & Roosterposities (Filament RelationManager Tabel) --}}
            <div class="fi-ta">
                <div class="fi-ta-header">
                    <div class="flex items-center gap-2.5">
                        <h3 class="font-display font-semibold text-base text-gcn-ink">Bestelde posities</h3>
                        <span class="fi-badge fi-badge-gray tabular-nums">{{ count($order->items_json) }}</span>
                    </div>
                    <span class="text-xs text-gcn-muted tabular-nums">{{ $totalPanes }} ruiten totaal</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="fi-ta-table">
                        <thead class="fi-ta-thead">
                            <tr>
                                <th class="fi-ta-th">Positie</th>
                                <th class="fi-ta-th">Glassoort / Omschrijving</th>
                                <th class="fi-ta-th">Rooster</th>
                                <th class="fi-ta-th">Aantal</th>
                                <th class="fi-ta-th">Bestelmaat (mm)</th>
                                <th class="fi-ta-th text-right">Factuur m²</th>
                            </tr>
                        </thead>
                        <tbody class="fi-ta-tbody text-xs">
                            @foreach($order->items_json as $item)
                                <tr class="fi-ta-tr">
                                    <td class="fi-ta-td"><span class="fi-ta-code">{{ $item['element_code'] }}</span></td>
                                    <td class="fi-ta-td font-medium text-gcn-ink">{{ $item['glass_label'] }}</td>
                                    <td class="fi-ta-td text-gcn-muted">{{ $item['ventilation_grille'] ?? 'Geen' }}</td>
                                    <td class="fi-ta-td font-semibold tabular-nums whitespace-nowrap">{{ $item['quantity'] }}×</td>
                                    <td class="fi-ta-td font-display font-semibold tabular-nums whitespace-nowrap">
                                        {{ $item['order_width_mm'] }} × {{ $item['order_height_mm'] }} mm
                                    </td>
                                    <td class="fi-ta-td text-right tabular-nums whitespace-nowrap">
                                        {{ number_format((float) ($item['billing_area_m2'] ?? 0), 2, ',', '.') }} m²
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="fi-ta-tfoot">
                            <tr>
                                <td colspan="3" class="fi-ta-td text-gcn-ink">Totaal bestelling excl. BTW</td>
                                <td class="fi-ta-td tabular-nums">{{ $totalPanes }}×</td>
                                <td class="fi-ta-td text-right tabular-nums text-gcn-muted">{{ number_format($totalArea, 2, ',', '.') }} m²</td>
                                <td class="fi-ta-td text-right font-display text-sm font-bold text-gcn-ink tabular-nums">
                                    € {{ number_format((float) $order->total_excl_vat, 2, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- 2. AI Orderbevestiging-vergelijker (Offerte Fase 3) --}}
            <div class="fi-ta" x-data="{ rawConf: '', showRaw: false }">
                <div class="fi-ta-header">
                    <div class="flex items-center gap-2.5">
                        <h3 class="font-display font-semibold text-base text-gcn-ink">Orderbevestiging controle (AI-assistent)</h3>
                        @if($pendingCheck)
                            <span class="fi-badge {{ empty($pendingCheck->discrepancies_json) ? 'fi-badge-success' : 'fi-badge-danger' }}">
                                {{ empty($pendingCheck->discrepancies_json) ? '100% match' : count($pendingCheck->discrepancies_json).' afwijking(en)' }}
                            </span>
                        @endif
                    </div>
                    @if($pendingCheck)
                        <button type="button" @click="showRaw = !showRaw" class="fi-ta-action-muted">
                            <span x-text="showRaw ? 'Verberg brontekst' : 'Toon brontekst'"></span>
                        </button>
                    @endif
                </div>

                @if($pendingCheck)
                    <div x-show="showRaw" x-cloak class="px-5 py-3 bg-[#f6f7f9] border-b border-[#e3e6ea] font-mono text-[11px] text-gcn-slate whitespace-pre-line">{{ $pendingCheck->raw_input }}</div>

                    @if(! empty($pendingCheck->discrepancies_json))
                        <div class="overflow-x-auto">
                            <table class="fi-ta-table">
                                <thead class="fi-ta-thead">
                                    <tr>
                                        <th class="fi-ta-th">Onderdeel</th>
                                        <th class="fi-ta-th">Besteld door GCN</th>
                                        <th class="fi-ta-th">Bevestigd door leverancier</th>
                                        <th class="fi-ta-th">Signalering</th>
                                    </tr>
                                </thead>
                                <tbody class="fi-ta-tbody text-xs">
                                    @foreach($pendingCheck->discrepancies_json as $disc)
                                        <tr class="fi-ta-tr">
                                            <td class="fi-ta-td font-semibold text-gcn-ink whitespace-nowrap">{{ $disc['scope'] }}</td>
                                            <td class="fi-ta-td font-mono whitespace-nowrap">{{ $disc['ordered'] }}</td>
                                            <td class="fi-ta-td font-mono font-semibold text-[#b8322f] whitespace-nowrap">{{ $disc['confirmed'] }}</td>
                                            <td class="fi-ta-td text-[#b8322f]">{{ $disc['message'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-5 text-xs text-[#236e0f] bg-[#f1f8ef]">
                            Alle bestelde aantallen, afmetingen (mm), glassamenstellingen en leverdata komen overeen met de bevestiging van {{ $order->supplier_name }}.
                        </div>
                    @endif

                    <form action="{{ route('ai.decide-confirmation', $pendingCheck) }}" method="POST" data-sync class="p-5 bg-[#fafbfc] border-t border-[#e3e6ea] flex flex-wrap items-center justify-between gap-3 text-xs">
                        @csrf
                        <input type="text" name="note" placeholder="Optionele notitie of concept-reclamatie voor leverancier..." class="flex-1 min-w-[220px] px-3 py-1.5 !min-h-[36px]">
                        <div class="flex items-center gap-2">
                            <button type="submit" name="decision" value="afwijking" class="fi-btn-secondary text-xs !min-h-[36px] !text-[#b8322f]">
                                Afwijking vastleggen
                            </button>
                            <button type="submit" name="decision" value="akkoord" class="fi-btn-primary text-xs !min-h-[36px]">
                                Akkoord → Status op Bevestigd
                            </button>
                        </div>
                    </form>
                @elseif($order->status === 'voorstel')
                    <div class="p-6 text-xs text-gcn-muted">
                        Geef het bestelvoorstel eerst vrij voor verzending; daarna kunt u hier de ontvangen orderbevestiging van {{ $order->supplier_name }} automatisch laten vergelijken.
                    </div>
                @else
                    <div class="p-5 space-y-3 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-gcn-muted">Plak de ontvangen orderbevestiging (PDF-tekst of e-mail) om afmetingen, aantallen, 33.1-veiligheidsglas en leverdatum te controleren:</span>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" @click="rawConf = @js($sampleMatchText)" class="fi-ta-action-muted">Voorbeeld kloppend</button>
                                <span>·</span>
                                <button type="button" @click="rawConf = @js($sampleDiffText)" class="text-xs text-[#b8322f] hover:underline cursor-pointer">Voorbeeld maatafwijking</button>
                            </div>
                        </div>

                        <form action="{{ route('ai.compare-confirmation') }}" method="POST" data-sync class="space-y-3">
                            @csrf
                            <input type="hidden" name="inline" value="1">
                            <input type="hidden" name="supplier_order_id" value="{{ $order->id }}">
                            <input type="hidden" name="source_label" value="Orderbevestiging {{ $order->supplier_name }}">
                            <textarea name="raw_input" x-model="rawConf" rows="4" required placeholder="Plak hier de tekst uit de orderbevestiging..." class="w-full px-3 py-2 font-mono text-[11px]"></textarea>
                            <div class="flex justify-end">
                                <button type="submit" class="fi-btn-dark text-xs !min-h-[36px]">Bevestiging vergelijken →</button>
                            </div>
                        </form>
                    </div>
                @endif

                @if($reviewedChecks->isNotEmpty())
                    <div class="fi-ta-footer">
                        <span>Laatst gecontroleerd: {{ $reviewedChecks->first()->source_label }}</span>
                        <span>Beoordeeld door {{ $reviewedChecks->first()->reviewer?->name ?? 'Medewerker' }}</span>
                    </div>
                @endif
            </div>

            {{-- 3. Wijzigingshistorie van deze bestelling --}}
            <div class="fi-ta">
                <div class="fi-ta-header">
                    <h3 class="font-display font-semibold text-base text-gcn-ink">Bestelhistorie</h3>
                    <span class="fi-badge fi-badge-gray tabular-nums">{{ $auditLogs->count() }}</span>
                </div>
                @if($auditLogs->isEmpty())
                    <div class="p-6 text-xs text-gcn-muted">Nog geen logregels voor deze bestelling.</div>
                @else
                    <table class="fi-ta-table">
                        <thead class="fi-ta-thead">
                            <tr>
                                <th class="fi-ta-th">Tijdstip</th>
                                <th class="fi-ta-th">Medewerker</th>
                                <th class="fi-ta-th">Gebeurtenis</th>
                            </tr>
                        </thead>
                        <tbody class="fi-ta-tbody text-xs">
                            @foreach($auditLogs as $log)
                                <tr class="fi-ta-tr">
                                    <td class="fi-ta-td tabular-nums whitespace-nowrap text-gcn-muted">{{ $log->created_at->format('d-m-Y H:i') }}</td>
                                    <td class="fi-ta-td font-medium text-gcn-ink whitespace-nowrap">{{ $log->user_name }}</td>
                                    <td class="fi-ta-td text-gcn-muted">{{ $log->summary }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        {{-- Rechter Zijkolom (1/3): Levering & Logistiek + Ketenstatus --}}
        <div class="space-y-6">
            {{-- Leverings- & Aflevergegevens bewerken --}}
            <div class="fi-section p-6 space-y-4">
                <h3 class="font-display font-semibold text-base text-gcn-ink">Levering &amp; Logistiek</h3>

                <dl class="grid grid-cols-2 gap-3 pb-3 border-b border-[#eef0f3] text-xs">
                    <div>
                        <dt class="text-gcn-muted">Gevraagde levering</dt>
                        <dd class="font-display font-semibold text-gcn-ink mt-0.5 tabular-nums">{{ $order->requested_delivery_date->format('d-m-Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gcn-muted">Bevestigde levering</dt>
                        <dd class="font-display font-semibold text-gcn-ink mt-0.5 tabular-nums">{{ $order->confirmed_delivery_date?->format('d-m-Y') ?? 'Nog niet bevestigd' }}</dd>
                    </div>
                </dl>

                <form action="{{ route('orders.update-status', $order) }}" method="POST" data-sync class="space-y-3.5 text-xs">
                    @csrf @method('PUT')
                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Leverstatus</label>
                        <select name="status" class="w-full px-3 py-2">
                            @foreach(\App\Models\SupplierOrder::STATUSES as $sKey => $sMeta)
                                <option value="{{ $sKey }}" @selected($order->status === $sKey)>{{ $sMeta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Bevestigde leverdatum</label>
                        <input type="date" name="confirmed_delivery_date" value="{{ ($order->confirmed_delivery_date ?? $order->requested_delivery_date)->format('Y-m-d') }}" class="w-full px-3 py-2">
                    </div>

                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Afleveradres &amp; glasbok-referentie</label>
                        <textarea name="delivery_address" rows="2" class="w-full px-3 py-2">{{ $order->delivery_address }}</textarea>
                    </div>

                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Ontvangst- / bevestigingsnotitie</label>
                        <textarea name="confirmation_notes" rows="2" placeholder="Bijv. boknummer, pakbon of deellevering..." class="w-full px-3 py-2">{{ $order->confirmation_notes }}</textarea>
                    </div>

                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Afwijking / concept-reclamatie</label>
                        <textarea name="discrepancy_notes" rows="2" placeholder="Alleen invullen bij breuk, nalevering of maatafwijking..." class="w-full px-3 py-2">{{ $order->discrepancy_notes }}</textarea>
                    </div>

                    <button type="submit" class="fi-btn-secondary w-full text-xs">
                        Levergegevens bijwerken
                    </button>
                </form>
            </div>

            {{-- Ketenstatus & Robaws Inkoop + Nevenbestellingen --}}
            <div class="fi-section p-6 space-y-4 text-xs">
                <h3 class="font-display font-semibold text-base text-gcn-ink">Dossier- &amp; Robaws-koppeling</h3>

                <dl class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <dt class="text-gcn-muted">Projectmateriaal</dt>
                        <dd class="font-semibold {{ $materialSummary['ready'] ? 'text-[#236e0f]' : 'text-gcn-ink' }}">{{ $materialSummary['label'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gcn-muted">Robaws inkoop</dt>
                        <dd>
                            @if($robawsInkoopLog && $robawsInkoopLog->status === 'gesynchroniseerd')
                                <span class="fi-ta-code">{{ $robawsInkoopLog->robaws_reference }}</span>
                            @elseif($order->status === 'voorstel')
                                <span class="text-gcn-muted">Na vrijgave</span>
                            @else
                                <form action="{{ route('robaws.sync') }}" method="POST" data-sync class="inline">
                                    @csrf
                                    <input type="hidden" name="project_id" value="{{ $order->project_id }}">
                                    <input type="hidden" name="entity_type" value="inkoop">
                                    <button type="submit" class="fi-ta-action">Nu koppelen →</button>
                                </form>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gcn-muted">Idempotency-sleutel</dt>
                        <dd class="font-mono text-[10.5px] text-gcn-muted truncate max-w-[165px]" title="{{ $order->idempotency_key }}">{{ $order->idempotency_key }}</dd>
                    </div>
                </dl>

                @if($siblingOrders->isNotEmpty())
                    <div class="pt-3 border-t border-[#eef0f3] space-y-2">
                        <div class="font-semibold text-gcn-ink">Overige bestellingen binnen dit dossier</div>
                        @foreach($siblingOrders as $sib)
                            <a href="{{ route('orders.show', $sib) }}" class="flex items-center justify-between p-2.5 rounded-xl bg-[#f6f7f9] hover:bg-[#f1f5f8] border border-[#e3e6ea] transition">
                                <div class="min-w-0">
                                    <div class="font-semibold text-gcn-ink truncate">{{ $sib->supplier_name }}</div>
                                    <div class="text-[11px] text-gcn-muted">{{ $sib->order_number }}</div>
                                </div>
                                <span class="fi-badge {{ in_array($sib->status, ['compleet', 'gereed_voor_uitvoering']) ? 'fi-badge-success' : 'fi-badge-info' }}">
                                    {{ $sib->statusMeta()['label'] }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
