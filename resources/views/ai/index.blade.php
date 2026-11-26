@extends('layouts.app')

@section('title', 'AI')
@section('header', 'AI')

@section('content')
<div class="space-y-6" x-data="{ tool: 'aanvraag' }">
    <div class="fi-section overflow-hidden">
        <div class="px-6 py-4 border-b border-zinc-100">
            <div class="fi-tabs">
                <button type="button" @click="tool = 'aanvraag'" :class="tool === 'aanvraag' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item">Aanvraag</button>
                <button type="button" @click="tool = 'bevestiging'" :class="tool === 'bevestiging' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item">Bevestiging</button>
                <button type="button" @click="tool = 'foto'" :class="tool === 'foto' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item">Fotomaat</button>
            </div>
        </div>

        <div x-show="tool === 'aanvraag'" class="p-6">
            <form action="{{ route('ai.parse-inquiry') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <input type="text" name="source_label" required placeholder="Bron, bijv. e-mail klant" class="w-full px-3 py-2">
                <textarea name="raw_input" rows="5" required placeholder="Plak de tekst hier" class="w-full px-3 py-2"></textarea>
                <div class="flex justify-end"><button type="submit" class="fi-btn-primary px-5 py-2">Uitlezen</button></div>
            </form>
        </div>

        <div x-show="tool === 'bevestiging'" x-cloak class="p-6">
            <form action="{{ route('ai.compare-confirmation') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <select name="supplier_order_id" required class="px-3 py-2">
                        @foreach($orders as $ord)<option value="{{ $ord->id }}">{{ $ord->order_number }} · {{ $ord->supplier_name }}</option>@endforeach
                    </select>
                    <input type="text" name="source_label" required placeholder="Referentie" class="px-3 py-2">
                </div>
                <textarea name="raw_input" rows="4" required placeholder="Plak de leveranciersbevestiging" class="w-full px-3 py-2"></textarea>
                <div class="flex justify-end"><button type="submit" class="fi-btn-primary px-5 py-2">Vergelijken</button></div>
            </form>
        </div>

        <div x-show="tool === 'foto'" x-cloak class="p-6">
            <form action="{{ route('ai.estimate-photo') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <select name="project_id" class="w-full px-3 py-2">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->customer->name }} · {{ $p->site_city }}</option>@endforeach</select>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                    <input type="text" name="reference_object" value="Referentielat 1000 mm" required class="px-2.5 py-2">
                    <input type="number" name="reference_real_mm" value="1000" required class="px-2.5 py-2" title="Referentie (mm)">
                    <input type="number" name="reference_pixels" value="420" required class="px-2.5 py-2" title="Referentie (px)">
                    <input type="number" name="pane_width_pixels" value="395" required class="px-2.5 py-2" title="Breedte (px)">
                    <input type="number" name="pane_height_pixels" value="580" required class="px-2.5 py-2" title="Hoogte (px)">
                </div>
                <div class="flex justify-end"><button type="submit" class="fi-btn-primary px-5 py-2">Berekenen</button></div>
            </form>
        </div>
    </div>

    <div class="space-y-4">
        @foreach($extractions as $ex)
            <div class="fi-section p-6 space-y-4 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-semibold">{{ $ex->source_label }}</span>
                    <span class="fi-badge {{ $ex->status === 'te_beoordelen' ? 'fi-badge-warning' : 'fi-badge-success' }}">{{ $ex->status === 'te_beoordelen' ? 'Te beoordelen' : 'Afgehandeld' }}</span>
                </div>

                @if($ex->type === 'aanvraag_uitlezen')
                    @php $data = $ex->extracted_json; @endphp
                    @if($ex->status === 'te_beoordelen')
                        <form action="{{ route('ai.confirm-inquiry', $ex) }}" method="POST" class="space-y-3 text-xs">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <input type="text" name="customer_name" value="{{ $data['customer_name']['value'] ?? '' }}" required placeholder="Klant" class="px-2.5 py-2">
                                <input type="text" name="site_address" value="{{ $data['site_address']['value'] ?? '' }}" required placeholder="Adres" class="px-2.5 py-2">
                                <input type="text" name="site_postal_code" value="{{ $data['site_postal_code']['value'] ?? '' }}" required placeholder="Postcode" class="px-2.5 py-2">
                                <input type="text" name="site_city" value="{{ $data['site_city']['value'] ?? '' }}" required placeholder="Plaats" class="px-2.5 py-2">
                                <select name="object_type" class="px-2.5 py-2">@foreach(\App\Models\Project::OBJECT_TYPES as $ok => $ol)<option value="{{ $ok }}" @selected(($data['object_type']['value'] ?? 'woning_oud') === $ok)>{{ $ol }}</option>@endforeach</select>
                                <input type="number" step="0.1" name="building_height_m" value="{{ $data['building_height_m']['value'] ?? 6.5 }}" required class="px-2.5 py-2 {{ empty($data['building_height_m']['value']) ? 'border-amber-400!' : '' }}" title="Gebouwhoogte (m)">
                            </div>
                            <input type="hidden" name="wind_zone" value="II">
                            @if(! empty($data['elements']))
                                <div class="text-zinc-500 space-y-1">
                                    @foreach($data['elements'] as $el)<div>{{ $el['quantity'] }}× {{ $el['width_mm'] }} × {{ $el['height_mm'] }} mm · {{ $el['facade_location'] }}</div>@endforeach
                                </div>
                            @endif
                            <div class="flex justify-end"><button type="submit" class="fi-btn-primary px-4 py-2">Bevestigen &amp; calculatie maken</button></div>
                        </form>
                    @else
                        <a href="{{ route('projects.show', $ex->project_id) }}" class="text-gcn-green-darker hover:underline">Naar {{ $ex->project?->calculation_number }}</a>
                    @endif

                @elseif($ex->type === 'bevestiging_vergelijken')
                    @foreach(($ex->discrepancies_json ?? []) as $disc)
                        <div class="text-xs px-3 py-2 rounded-lg {{ $disc['severity'] === 'kritiek' ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-900' }}">{{ $disc['message'] }}</div>
                    @endforeach
                    @if($ex->status === 'te_beoordelen')
                        <form action="{{ route('ai.decide-confirmation', $ex) }}" method="POST" class="flex justify-end gap-2 text-xs">
                            @csrf
                            <button type="submit" name="decision" value="afwijking" class="fi-btn-secondary px-3.5 py-1.5">Afwijking</button>
                            <button type="submit" name="decision" value="akkoord" class="fi-btn-primary px-3.5 py-1.5">Akkoord</button>
                        </form>
                    @endif

                @elseif($ex->type === 'fotomaat_schatting')
                    @php $fd = $ex->extracted_json; @endphp
                    <div class="text-zinc-600">{{ $fd['estimated_width_mm'] }} × {{ $fd['estimated_height_mm'] }} mm <span class="text-zinc-400">(± {{ $fd['uncertainty_mm'] }} mm, indicatief)</span></div>
                    @if($ex->status === 'te_beoordelen')
                        <form action="{{ route('ai.attach-photo', $ex) }}" method="POST" class="flex flex-wrap items-center gap-2 text-xs">
                            @csrf
                            <select name="project_id" required class="px-2.5 py-1.5">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->calculation_number }}</option>@endforeach</select>
                            <input type="hidden" name="facade_location" value="Voorgevel"><input type="hidden" name="floor_level" value="Begane grond">
                            <button type="submit" class="fi-btn-primary px-3.5 py-1.5">Toevoegen aan project</button>
                        </form>
                    @endif
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
