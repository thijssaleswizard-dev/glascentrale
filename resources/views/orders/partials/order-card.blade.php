@php
    $supInitials = collect(explode(' ', $order->supplier_name))->take(2)->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))->implode('');
    $pill = match(true) {
        in_array($order->status, ['compleet', 'gereed_voor_uitvoering']) => 'fi-badge-success',
        in_array($order->status, ['afwijking', 'gedeeltelijk_geleverd']) => 'fi-badge-warning',
        $order->status === 'voorstel' => 'fi-badge-gray',
        default => 'fi-badge-info',
    };
@endphp
<div class="fi-section p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-[#f1f5f8] text-[#465a69] font-display text-xs font-semibold flex items-center justify-center shrink-0">
                {{ $supInitials }}
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="font-display font-semibold text-base text-gcn-ink">{{ $order->supplier_name }}</span>
                    <span class="fi-badge {{ $pill }}">{{ $order->statusMeta()['label'] }}</span>
                </div>
                <div class="text-xs text-gcn-muted mt-0.5">
                    {{ $order->order_number }} ·
                    <a href="{{ route('projects.show', $order->project) }}" class="text-gcn-ink hover:underline">{{ $order->project->customer->name }}</a> ·
                    levering {{ ($order->confirmed_delivery_date ?? $order->requested_delivery_date)->format('d-m-Y') }}
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <span class="font-display text-base font-semibold text-gcn-ink tabular-nums">€ {{ number_format((float) $order->total_excl_vat, 0, ',', '.') }}</span>
            <a href="{{ route('orders.print', $order) }}" target="_blank" class="fi-btn-secondary text-xs !min-h-[34px] !py-1 !px-3">PDF</a>
        </div>
    </div>

    <div class="rounded-xl bg-[#f6f7f9] border border-[#e3e6ea] px-4 py-2.5 divide-y divide-[#eef0f3] text-xs">
        @foreach($order->items_json as $item)
            <div class="py-1.5 flex flex-wrap items-center justify-between gap-2">
                <span class="text-gcn-ink">
                    <strong class="font-display">{{ $item['element_code'] }}</strong> · {{ $item['quantity'] }}× {{ $item['order_width_mm'] }} × {{ $item['order_height_mm'] }} mm
                </span>
                <span class="text-gcn-muted">{{ $item['glass_label'] }}</span>
            </div>
        @endforeach
    </div>

    @if($order->discrepancy_notes)
        <p class="text-xs text-[#b8322f] bg-[#fbecec] px-3.5 py-2 rounded-xl">{{ $order->discrepancy_notes }}</p>
    @endif

    <div class="flex flex-wrap items-center justify-end gap-2 text-xs">
        @if($order->status === 'voorstel')
            <form action="{{ route('orders.release', $order) }}" method="POST" class="flex items-center gap-2">
                @csrf
                <input type="hidden" name="dispatch_channel" value="leverancier_api">
                <input type="date" name="requested_delivery_date" value="{{ $order->requested_delivery_date->format('Y-m-d') }}" class="px-2.5 py-1.5 !min-h-[36px]">
                <button type="submit" class="fi-btn-primary text-xs !min-h-[36px]">Vrijgeven</button>
            </form>
        @else
            <form action="{{ route('orders.update-status', $order) }}" method="POST" class="flex items-center gap-2">
                @csrf @method('PUT')
                <select name="status" class="px-2.5 py-1.5 !min-h-[36px]">
                    @foreach(\App\Models\SupplierOrder::STATUSES as $sKey => $sMeta)<option value="{{ $sKey }}" @selected($order->status === $sKey)>{{ $sMeta['label'] }}</option>@endforeach
                </select>
                <input type="hidden" name="confirmed_delivery_date" value="{{ $order->confirmed_delivery_date?->format('Y-m-d') ?? $order->requested_delivery_date->format('Y-m-d') }}">
                <button type="submit" class="fi-btn-secondary text-xs !min-h-[36px]">Opslaan</button>
            </form>
        @endif
    </div>
</div>
</div>