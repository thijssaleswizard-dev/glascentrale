<div class="fi-section p-6 space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="font-semibold">{{ $order->supplier_name }}</div>
            <div class="text-xs text-zinc-400 mt-0.5">
                {{ $order->order_number }} ·
                <a href="{{ route('projects.show', $order->project) }}" class="hover:underline">{{ $order->project->calculation_number }}</a> ·
                levering {{ ($order->confirmed_delivery_date ?? $order->requested_delivery_date)->format('d-m') }}
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span class="fi-badge {{ in_array($order->status, ['compleet', 'gereed_voor_uitvoering']) ? 'fi-badge-success' : ($order->status === 'afwijking' ? 'fi-badge-danger' : 'fi-badge-gray') }}">{{ $order->statusMeta()['label'] }}</span>
            <span class="text-sm font-semibold tabular-nums">€ {{ number_format((float) $order->total_excl_vat, 0, ',', '.') }}</span>
        </div>
    </div>

    <div class="text-sm text-zinc-600 space-y-1">
        @foreach($order->items_json as $item)
            <div class="flex justify-between"><span>{{ $item['quantity'] }}× {{ $item['order_width_mm'] }} × {{ $item['order_height_mm'] }} mm</span><span class="text-zinc-400">{{ $item['glass_label'] }}</span></div>
        @endforeach
    </div>

    @if($order->discrepancy_notes)
        <p class="text-xs text-red-700 bg-red-50 px-3 py-2 rounded-lg">{{ $order->discrepancy_notes }}</p>
    @endif

    <div class="pt-3 border-t border-zinc-100 flex flex-wrap items-center justify-end gap-2 text-xs">
        @if($order->status === 'voorstel')
            <form action="{{ route('orders.release', $order) }}" method="POST" class="flex items-center gap-2">
                @csrf
                <input type="hidden" name="dispatch_channel" value="leverancier_api">
                <input type="date" name="requested_delivery_date" value="{{ $order->requested_delivery_date->format('Y-m-d') }}" class="px-2.5 py-1.5">
                <button type="submit" class="fi-btn-primary px-4 py-1.5">Vrijgeven</button>
            </form>
        @else
            <form action="{{ route('orders.update-status', $order) }}" method="POST" class="flex items-center gap-2">
                @csrf @method('PUT')
                <select name="status" class="px-2.5 py-1.5">
                    @foreach(\App\Models\SupplierOrder::STATUSES as $sKey => $sMeta)<option value="{{ $sKey }}" @selected($order->status === $sKey)>{{ $sMeta['label'] }}</option>@endforeach
                </select>
                <input type="hidden" name="confirmed_delivery_date" value="{{ $order->confirmed_delivery_date?->format('Y-m-d') ?? $order->requested_delivery_date->format('Y-m-d') }}">
                <button type="submit" class="fi-btn-secondary px-3 py-1.5">Opslaan</button>
            </form>
        @endif
    </div>
</div>
