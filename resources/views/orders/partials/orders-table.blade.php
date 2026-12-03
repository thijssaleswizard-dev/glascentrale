@php
    $compact = $compact ?? false;
    $allOrderIds = $orders->pluck('id')->map(fn($id) => (string) $id)->values()->all();
@endphp

<div class="fi-ta"
     x-data="{
         oq: '',
         selected: [],
         allIds: @js($allOrderIds),
         toggleAll(e) {
             this.selected = e.target.checked ? [...this.allIds] : [];
         }
     }">
    <div class="fi-ta-header">
        <div class="flex items-center gap-2.5">
            <h3 class="font-display font-semibold text-base text-gcn-ink">Leveranciersbestellingen</h3>
            <span class="fi-badge fi-badge-gray tabular-nums">{{ $orders->count() }}</span>
        </div>

        <div class="fi-ta-search-wrap">
            <svg class="fi-ta-search-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="search" x-model="oq" placeholder="Zoek op bestelnr., klant of leverancier..." class="fi-ta-search-input w-60 sm:w-72">
        </div>
    </div>

    <div x-show="selected.length > 0" x-cloak class="fi-ta-selection-bar">
        <span x-text="selected.length + ' bestelling(en) geselecteerd'"></span>
        <button type="button" @click="selected = []" class="underline cursor-pointer">Deselecteren</button>
    </div>

    @if($orders->isEmpty())
        <div class="p-10 text-center text-sm text-gcn-muted">Geen bestelrecords gevonden.</div>
    @else
        <div class="overflow-x-auto">
            <table class="fi-ta-table">
                <thead class="fi-ta-thead">
                    <tr>
                        <th class="fi-ta-th w-10">
                            <input type="checkbox" class="fi-checkbox" @change="toggleAll($event)" :checked="selected.length > 0 && selected.length === allIds.length" aria-label="Selecteer alles">
                        </th>
                        <th class="fi-ta-th">Bestelnr.</th>
                        <th class="fi-ta-th">Leverancier</th>
                        @if(! $compact)
                            <th class="fi-ta-th">Dossier &amp; Klant</th>
                        @endif
                        <th class="fi-ta-th">Omvang</th>
                        <th class="fi-ta-th">Leverdatum</th>
                        <th class="fi-ta-th">Status</th>
                        <th class="fi-ta-th text-right">Inkoop excl.</th>
                        <th class="fi-ta-th text-right">Acties</th>
                    </tr>
                </thead>
                <tbody class="fi-ta-tbody">
                    @foreach($orders as $order)
                        @php
                            $pill = match(true) {
                                in_array($order->status, ['compleet', 'gereed_voor_uitvoering']) => 'fi-badge-success',
                                in_array($order->status, ['afwijking', 'gedeeltelijk_geleverd']) => 'fi-badge-warning',
                                $order->status === 'voorstel' => 'fi-badge-gray',
                                default => 'fi-badge-info',
                            };
                            $grp = match (true) {
                                in_array($order->status, ['gedeeltelijk_geleverd', 'afwijking']) => 'deellevering',
                                in_array($order->status, ['compleet', 'gereed_voor_uitvoering']) => 'gereed',
                                default => $order->status,
                            };
                            $pendingCheck = $order->relationLoaded('aiExtractions')
                                ? $order->aiExtractions->firstWhere('status', 'te_beoordelen')
                                : null;
                            $paneSum = collect($order->items_json)->sum('quantity');
                            $searchStr = strtolower($order->order_number.' '.$order->supplier_name.' '.($order->project->calculation_number ?? '').' '.($order->project->customer->name ?? ''));
                        @endphp

                        <tr x-show="(typeof filter === 'undefined' || filter === 'alle' || filter === '{{ $grp }}') && (!oq || '{{ addslashes($searchStr) }}'.includes(oq.toLowerCase()))"
                            :class="selected.includes('{{ $order->id }}') ? 'fi-ta-tr fi-ta-tr-selected' : 'fi-ta-tr'">
                            <td class="fi-ta-td">
                                <input type="checkbox" class="fi-checkbox" value="{{ $order->id }}" x-model="selected" aria-label="Selecteer {{ $order->order_number }}">
                            </td>
                            <td class="fi-ta-td whitespace-nowrap">
                                <a href="{{ route('orders.show', $order) }}" class="fi-ta-code hover:border-[#89a8ba]">
                                    {{ $order->order_number }}
                                </a>
                            </td>
                            <td class="fi-ta-td font-semibold text-gcn-ink whitespace-nowrap">
                                <a href="{{ route('orders.show', $order) }}" class="hover:text-[#2b9610] transition">
                                    {{ $order->supplier_name }}
                                </a>
                            </td>
                            @if(! $compact)
                                <td class="fi-ta-td">
                                    <a href="{{ route('projects.show', ['project' => $order->project, 'tab' => 'bestellingen']) }}" class="font-medium text-gcn-ink hover:text-[#2b9610]">
                                        {{ $order->project->customer->name }}
                                    </a>
                                    <div class="text-xs text-gcn-muted">{{ $order->project->calculation_number }} · {{ $order->project->site_city }}</div>
                                </td>
                            @endif
                            <td class="fi-ta-td text-xs tabular-nums whitespace-nowrap">
                                <span class="font-medium text-gcn-ink">{{ $paneSum }} ruiten</span>
                                <div class="text-gcn-muted">{{ count($order->items_json) }} {{ count($order->items_json) === 1 ? 'positie' : 'posities' }}</div>
                            </td>
                            <td class="fi-ta-td text-xs tabular-nums whitespace-nowrap">
                                {{ ($order->confirmed_delivery_date ?? $order->requested_delivery_date)->format('d-m-Y') }}
                            </td>
                            <td class="fi-ta-td whitespace-nowrap">
                                <span class="fi-badge {{ $pill }}">{{ $order->statusMeta()['label'] }}</span>
                                @if($pendingCheck)
                                    <span class="fi-badge fi-badge-danger ml-1">Controle</span>
                                @endif
                            </td>
                            <td class="fi-ta-td text-right font-display font-semibold text-gcn-ink tabular-nums whitespace-nowrap">
                                € {{ number_format((float) $order->total_excl_vat, 2, ',', '.') }}
                            </td>
                            <td class="fi-ta-td text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-3">
                                    <a href="{{ route('orders.show', $order) }}" class="fi-ta-action">Bekijken →</a>
                                    <a href="{{ route('orders.print', $order) }}" target="_blank" class="fi-ta-action-muted">PDF</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="fi-ta-footer">
            <span>Toont {{ $orders->count() }} {{ $orders->count() === 1 ? 'bestelrecord' : 'bestelrecords' }}</span>
            <span class="tabular-nums">Totaal inkoop excl. BTW: <strong class="text-gcn-ink">€ {{ number_format((float) $orders->sum('total_excl_vat'), 2, ',', '.') }}</strong></span>
        </div>
    @endif
</div>
