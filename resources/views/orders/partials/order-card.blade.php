<div class="apple-card overflow-hidden">
    <div class="px-6 py-4 border-b border-gcn-border/80 bg-gcn-surface/60 flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-bold text-gcn-slate text-sm">{{ $order->order_number }}</span>
                <span class="text-gcn-muted">·</span>
                <span class="text-sm font-semibold text-gcn-slate">{{ $order->supplier_name }}</span>
                <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-0.5 rounded-full bg-white border border-gcn-border text-gcn-slate">
                    <span class="w-1.5 h-1.5 rounded-full {{ in_array($order->status, ['compleet', 'gereed_voor_uitvoering']) ? 'bg-gcn-green' : ($order->status === 'afwijking' ? 'bg-red-500' : 'bg-gcn-ice') }}"></span>
                    {{ $order->statusMeta()['label'] }}
                </span>
            </div>
            <div class="text-xs text-gcn-muted">
                Projectnr.: <a href="{{ route('projects.show', $order->project) }}" class="font-semibold text-gcn-green-darker hover:underline">{{ $order->project->calculation_number }}</a>
                • Gewenste leverdatum: <strong class="text-gcn-slate">{{ $order->requested_delivery_date->format('d-m-Y') }}</strong>
                @if($order->confirmed_delivery_date)
                    • Bevestigd: <strong class="{{ $order->confirmed_delivery_date->gt($order->requested_delivery_date) ? 'text-amber-700' : 'text-gcn-slate' }}">{{ $order->confirmed_delivery_date->format('d-m-Y') }}</strong>
                @endif
            </div>
            <div class="text-xs text-gcn-muted">
                Afleveradres: <span class="text-gcn-slate-light">{{ $order->delivery_address }}</span>
            </div>
        </div>
        <div class="flex items-center gap-3 text-xs shrink-0">
            <span class="font-bold text-gcn-slate tabular-nums text-sm">€ {{ number_format((float) $order->total_excl_vat, 2, ',', '.') }} excl. BTW</span>
            <a href="{{ route('orders.print', $order) }}" target="_blank" class="btn-apple-secondary px-3 py-1.5 text-xs">Bestelbon PDF</a>
        </div>
    </div>

    <div class="px-6 py-4 space-y-4">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left tabular-nums">
                <thead class="text-gcn-muted border-b border-gcn-border/80">
                    <tr>
                        <th class="py-2 pr-3 font-medium">Ruit-/elementnr.</th>
                        <th class="py-2 pr-3 font-medium">Aantal</th>
                        <th class="py-2 pr-3 font-medium">Bestelmaten (mm)</th>
                        <th class="py-2 pr-3 font-medium">Glassamenstelling</th>
                        <th class="py-2 pr-3 font-medium">Rooster</th>
                        <th class="py-2 text-right font-medium">Factuur m²</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gcn-border/60">
                    @foreach($order->items_json as $item)
                        <tr>
                            <td class="py-2.5 pr-3 font-semibold text-gcn-slate">{{ $item['element_code'] }}</td>
                            <td class="py-2.5 pr-3">{{ $item['quantity'] }}×</td>
                            <td class="py-2.5 pr-3 font-semibold text-gcn-green-darker">{{ $item['order_width_mm'] }} × {{ $item['order_height_mm'] }} mm</td>
                            <td class="py-2.5 pr-3 text-gcn-slate-light">{{ $item['glass_label'] }}</td>
                            <td class="py-2.5 pr-3 text-gcn-muted">{{ $item['ventilation_grille'] ?? 'Geen' }}</td>
                            <td class="py-2.5 text-right text-gcn-muted">{{ number_format((float) ($item['billing_area_m2'] ?? 0), 2, ',', '.') }} m²</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($order->confirmation_notes)
            <p class="text-xs text-gcn-slate-light bg-gcn-surface border border-gcn-border/75 px-3.5 py-2.5 rounded-xl"><strong>Leverbevestiging:</strong> {{ $order->confirmation_notes }}</p>
        @endif
        @if($order->discrepancy_notes)
            <p class="text-xs text-red-800 bg-red-50 px-3.5 py-2.5 rounded-xl border border-red-200"><strong>Afwijking:</strong> {{ $order->discrepancy_notes }}</p>
        @endif

        <div class="pt-3 border-t border-gcn-border/80 flex flex-wrap items-center justify-between gap-3 text-xs">
            @if($order->status === 'voorstel')
                <form action="{{ route('orders.release', $order) }}" method="POST" class="flex flex-wrap items-center justify-between gap-3 w-full">
                    @csrf
                    <div class="flex flex-wrap items-center gap-2">
                        <select name="dispatch_channel" class="border border-gcn-border px-2.5 py-1.5">
                            <option value="leverancier_api">Leverancierskoppeling (API / EDI)</option>
                            <option value="email_pdf">Vast document / E-mailformaat (PDF)</option>
                        </select>
                        <input type="date" name="requested_delivery_date" value="{{ $order->requested_delivery_date->format('Y-m-d') }}" class="border border-gcn-border px-2.5 py-1.5">
                    </div>
                    <button type="submit" class="btn-apple-primary px-4 py-2 text-xs">
                        Controleer & geef bestelling vrij
                    </button>
                </form>
            @else
                <span class="text-gcn-muted">Vrijgegeven door <strong class="text-gcn-slate">{{ $order->released_by }}</strong> via {{ $order->dispatch_channel === 'leverancier_api' ? 'leverancierskoppeling' : 'vast PDF/e-mailformaat' }}</span>
                <form action="{{ route('orders.update-status', $order) }}" method="POST" class="flex flex-wrap items-center gap-2">
                    @csrf @method('PUT')
                    <select name="status" class="border border-gcn-border px-2.5 py-1.5">
                        @foreach(\App\Models\SupplierOrder::STATUSES as $sKey => $sMeta)
                            <option value="{{ $sKey }}" @selected($order->status === $sKey)>{{ $sMeta['label'] }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="confirmed_delivery_date" value="{{ $order->confirmed_delivery_date?->format('Y-m-d') ?? $order->requested_delivery_date->format('Y-m-d') }}" class="border border-gcn-border px-2.5 py-1.5">
                    <button type="submit" class="btn-apple-dark px-3.5 py-1.5 text-xs">Status opslaan</button>
                </form>
            @endif
        </div>
    </div>
</div>
