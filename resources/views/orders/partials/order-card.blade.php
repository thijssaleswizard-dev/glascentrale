@php
    $supInitials = collect(explode(' ', $order->supplier_name))->take(2)->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))->implode('');
    $pill = match (true) {
        in_array($order->status, ['compleet', 'gereed_voor_uitvoering']) => 'fi-badge-success',
        in_array($order->status, ['afwijking', 'gedeeltelijk_geleverd']) => 'fi-badge-warning',
        $order->status === 'voorstel' => 'fi-badge-gray',
        default => 'fi-badge-info',
    };
    $pendingCheck = $order->relationLoaded('aiExtractions')
        ? $order->aiExtractions->firstWhere('status', 'te_beoordelen')
        : null;

    $sampleMatchLines = collect($order->items_json)->map(fn($i) => "{$i['element_code']}: {$i['quantity']} stuks {$i['order_width_mm']}x{$i['order_height_mm']} mm {$i['glass_label']}")->implode("\n");
    $sampleMatchText = "Orderbevestiging {$order->supplier_name}\nLeverdatum: {$order->requested_delivery_date->format('Y-m-d')}\n{$sampleMatchLines}";

    $firstItem = $order->items_json[0] ?? null;
    $sampleDiffLines = collect($order->items_json)->map(function ($i, $idx) {
        $w = $idx === 0 ? ((int) $i['order_width_mm'] + 25) : $i['order_width_mm'];
        return "{$i['element_code']}: {$i['quantity']} stuks {$w}x{$i['order_height_mm']} mm {$i['glass_label']}";
    })->implode("\n");
    $sampleDiffText = "Orderbevestiging {$order->supplier_name}\nLeverdatum: {$order->requested_delivery_date->copy()->addDays(4)->format('Y-m-d')}\n{$sampleDiffLines}";
@endphp

<div class="fi-section p-5 space-y-4" x-data="{ showAiCheck: {{ $pendingCheck ? 'true' : 'false' }}, rawConf: '' }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div
                class="w-10 h-10 rounded-xl bg-[#f1f5f8] text-[#465a69] font-display text-xs font-semibold flex items-center justify-center shrink-0">
                {{ $supInitials }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-display font-semibold text-base text-gcn-ink">{{ $order->supplier_name }}</span>
                    <span class="fi-badge {{ $pill }}">{{ $order->statusMeta()['label'] }}</span>
                </div>
                <div class="text-xs text-gcn-muted mt-0.5">
                    {{ $order->order_number }} ·
                    <a href="{{ route('projects.show', ['project' => $order->project, 'tab' => 'bestellingen']) }}" class="text-gcn-ink hover:underline">{{ $order->project->customer->name }}</a> ·
                    levering {{ ($order->confirmed_delivery_date ?? $order->requested_delivery_date)->format('d-m-Y') }}
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <span class="font-display text-base font-semibold text-gcn-ink tabular-nums mr-1">€ {{ number_format((float) $order->total_excl_vat, 0, ',', '.') }}</span>
            <a href="{{ route('orders.print', $order) }}" target="_blank" class="fi-btn-secondary text-xs !min-h-[34px] !py-1 !px-3">PDF</a>
            <a href="{{ route('orders.csv', $order) }}" class="fi-btn-secondary text-xs !min-h-[34px] !py-1 !px-3">CSV</a>
        </div>
    </div>

    <div class="rounded-xl bg-[#f6f7f9] border border-[#e3e6ea] px-4 py-2.5 divide-y divide-[#eef0f3] text-xs">
        @foreach($order->items_json as $item)
            <div class="py-1.5 flex flex-wrap items-center justify-between gap-2">
                <span class="text-gcn-ink">
                    <strong class="font-display">{{ $item['element_code'] }}</strong> · {{ $item['quantity'] }}×
                    {{ $item['order_width_mm'] }} × {{ $item['order_height_mm'] }} mm
                </span>
                <span class="text-gcn-muted">{{ $item['glass_label'] }}</span>
            </div>
        @endforeach
    </div>

    @if($order->discrepancy_notes)
        <p class="text-xs text-[#b8322f] bg-[#fbecec] px-3.5 py-2 rounded-xl">{{ $order->discrepancy_notes }}</p>
    @endif

    {{-- Inline AI Orderbevestiging-vergelijker (Offerte Fase 3) --}}
    @if($pendingCheck)
        <div class="rounded-xl border border-[#d6e2ea] bg-[#f8fafc] p-4 space-y-3 text-xs">
            <div class="flex items-center justify-between gap-2">
                <span class="font-semibold text-gcn-ink">AI Bevestigingscheck · {{ $pendingCheck->source_label }}</span>
                <span class="fi-badge {{ empty($pendingCheck->discrepancies_json) ? 'fi-badge-success' : 'fi-badge-danger' }}">
                    {{ empty($pendingCheck->discrepancies_json) ? '100% match' : count($pendingCheck->discrepancies_json).' afwijking(en)' }}
                </span>
            </div>

            @if(! empty($pendingCheck->discrepancies_json))
                <div class="space-y-1.5">
                    @foreach($pendingCheck->discrepancies_json as $disc)
                        <div class="px-3 py-2 rounded-lg bg-[#fbecec] text-[#b8322f]">
                            <strong>{{ $disc['scope'] }}:</strong> {{ $disc['message'] }}
                            <div class="text-[11px] opacity-80 mt-0.5">Besteld: {{ $disc['ordered'] }} · Bevestigd: {{ $disc['confirmed'] }}</div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-[#236e0f] bg-[#f1f8ef] px-3 py-2 rounded-lg">Alle aantallen, bestelmaten, glassoorten en leverdatum komen overeen met {{ $order->order_number }}.</p>
            @endif

            <form action="{{ route('ai.decide-confirmation', $pendingCheck) }}" method="POST" data-sync class="flex flex-wrap items-center justify-end gap-2 pt-1">
                @csrf
                <input type="text" name="note" placeholder="Optionele notitie / reclamatieconcept..." class="flex-1 min-w-[180px] px-2.5 py-1.5 !min-h-[34px]">
                <button type="submit" name="decision" value="afwijking" class="fi-btn-secondary text-xs !min-h-[34px] !text-[#b8322f]">Afwijking vastleggen</button>
                <button type="submit" name="decision" value="akkoord" class="fi-btn-primary text-xs !min-h-[34px]">Akkoord → Bevestigd</button>
            </form>
        </div>
    @elseif($order->status !== 'voorstel')
        <div x-show="showAiCheck" x-cloak x-transition class="rounded-xl border border-[#e3e6ea] bg-[#fafbfc] p-4 space-y-3 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-semibold text-gcn-ink">Leveranciersbevestiging vergelijken (AI-assistent)</span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="rawConf = @js($sampleMatchText)" class="text-gcn-muted hover:text-gcn-ink underline cursor-pointer">Voorbeeld kloppend</button>
                    <span>·</span>
                    <button type="button" @click="rawConf = @js($sampleDiffText)" class="text-gcn-muted hover:text-[#b8322f] underline cursor-pointer">Voorbeeld afwijking</button>
                </div>
            </div>
            <form action="{{ route('ai.compare-confirmation') }}" method="POST" data-sync class="space-y-2.5">
                @csrf
                <input type="hidden" name="inline" value="1">
                <input type="hidden" name="supplier_order_id" value="{{ $order->id }}">
                <input type="hidden" name="source_label" value="Orderbevestiging {{ $order->supplier_name }}">
                <textarea name="raw_input" x-model="rawConf" rows="3" required placeholder="Plak hier de tekst uit de orderbevestiging van de leverancier..." class="w-full px-3 py-2 font-mono text-[11px]"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showAiCheck = false" class="fi-btn-secondary text-xs !min-h-[34px]">Annuleren</button>
                    <button type="submit" class="fi-btn-dark text-xs !min-h-[34px]">Controleer op afwijkingen</button>
                </div>
            </form>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs">
        <div>
            @if($order->status !== 'voorstel' && ! $pendingCheck)
                <button type="button" @click="showAiCheck = !showAiCheck" class="text-gcn-muted hover:text-gcn-ink font-medium cursor-pointer">
                    <span x-text="showAiCheck ? 'Sluit bevestigingscheck' : 'Bevestiging controleren (AI)'"></span>
                </button>
            @elseif($order->status === 'voorstel')
                <span class="text-gcn-muted">Concept bestelling · verzending pas na vrijgave</span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($order->status === 'voorstel')
                <form action="{{ route('orders.release', $order) }}" method="POST" data-sync class="flex flex-wrap items-center gap-2">
                    @csrf
                    <select name="dispatch_channel" class="px-2.5 py-1.5 !min-h-[36px]">
                        <option value="email_pdf">PDF + E-mail (concept)</option>
                        <option value="csv_export">CSV-bestelbestand</option>
                    </select>
                    <input type="date" name="requested_delivery_date" value="{{ $order->requested_delivery_date->format('Y-m-d') }}" class="px-2.5 py-1.5 !min-h-[36px]">
                    <button type="submit" class="fi-btn-primary text-xs !min-h-[36px]">Vrijgeven →</button>
                </form>
            @else
                @if(! in_array($order->status, ['compleet', 'gereed_voor_uitvoering']))
                    <form action="{{ route('orders.update-status', $order) }}" method="POST" data-sync>
                        @csrf @method('PUT')
                        <input type="hidden" name="status" value="compleet">
                        <input type="hidden" name="confirmed_delivery_date" value="{{ ($order->confirmed_delivery_date ?? $order->requested_delivery_date)->format('Y-m-d') }}">
                        <button type="submit" class="fi-btn-primary text-xs !min-h-[36px]">Meld compleet geleverd ✓</button>
                    </form>
                @endif

                <form action="{{ route('orders.update-status', $order) }}" method="POST" data-sync class="flex items-center gap-1.5">
                    @csrf @method('PUT')
                    <select name="status" onchange="this.form.requestSubmit()" class="px-2.5 py-1.5 !min-h-[36px]">
                        @foreach(\App\Models\SupplierOrder::STATUSES as $sKey => $sMeta)
                            <option value="{{ $sKey }}" @selected($order->status === $sKey)>{{ $sMeta['label'] }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="confirmed_delivery_date" value="{{ $order->confirmed_delivery_date?->format('Y-m-d') ?? $order->requested_delivery_date->format('Y-m-d') }}">
                </form>
            @endif
        </div>
    </div>
</div>