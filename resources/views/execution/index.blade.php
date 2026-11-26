@extends('layouts.app')

@section('title', 'Uitvoering')
@section('header', 'Uitvoering')

@section('content')
<div class="max-w-xl mx-auto space-y-6">
    <form method="GET" action="{{ route('execution.index') }}">
        <select name="project_id" onchange="this.form.submit()" class="w-full px-4 py-2.5 text-sm font-semibold">
            @foreach($allActiveProjects as $p)
                <option value="{{ $p->id }}" @selected($activeProject?->id === $p->id)>{{ $p->customer->name }} · {{ $p->site_city }}</option>
            @endforeach
        </select>
    </form>

    @if($activeProject)
        <div class="fi-section p-6 space-y-3">
            <div>
                <h2 class="text-lg font-bold">{{ $activeProject->title }}</h2>
                <p class="text-sm text-zinc-400">{{ $activeProject->site_address }}, {{ $activeProject->site_city }}</p>
            </div>
            <div class="divide-y divide-zinc-100 text-sm">
                @foreach($activeProject->elements as $el)
                    <div class="py-2.5 flex justify-between gap-3">
                        <span><span class="font-semibold">{{ $el->element_code }}</span> <span class="text-zinc-500">· {{ $el->quantity }}× {{ $el->facade_location }}</span></span>
                        <span class="tabular-nums text-zinc-700">{{ $el->effectiveWidthMm() }} × {{ $el->effectiveHeightMm() }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="fi-section p-6" x-data="{ logType: 'uren' }">
            <form action="{{ route('execution.log.store', $activeProject) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-sm">
                @csrf
                <div class="fi-tabs w-full">
                    @foreach(\App\Models\ExecutionLog::TYPES as $typeKey => $typeLabel)
                        <button type="button" @click="logType = '{{ $typeKey }}'" :class="logType === '{{ $typeKey }}' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item flex-1 justify-center">{{ $typeLabel }}</button>
                    @endforeach
                </div>
                <input type="hidden" name="log_type" x-model="logType">
                <input type="hidden" name="work_date" value="{{ now()->toDateString() }}">
                <div x-show="['uren', 'meerwerk'].includes(logType)"><input type="number" step="0.25" name="hours" placeholder="Uren" class="w-full px-3 py-2"></div>
                <div x-show="logType === 'materiaal'" class="space-y-2">
                    <input type="number" step="0.01" name="material_cost" placeholder="Kosten (€)" class="w-full px-3 py-2">
                    <input type="text" name="material_description" placeholder="Materiaal" class="w-full px-3 py-2">
                </div>
                <div x-show="logType === 'meerwerk'"><input type="number" step="0.01" name="extra_work_amount" placeholder="Bedrag (€)" class="w-full px-3 py-2"></div>
                <div x-show="logType === 'gereedmelding'"><input type="text" name="customer_signature_name" placeholder="Naam klant" class="w-full px-3 py-2"></div>
                <textarea name="description" rows="2" required placeholder="Toelichting" class="w-full px-3 py-2"></textarea>
                <input type="file" name="photo" accept="image/*" class="w-full text-xs text-zinc-500">
                <button type="submit" class="fi-btn-primary w-full py-2.5">Vastleggen</button>
            </form>
        </div>

        @if($activeProject->executionLogs->isNotEmpty())
            <div class="fi-section p-6 space-y-2 text-sm">
                @foreach($activeProject->executionLogs as $log)
                    <div class="flex justify-between gap-3">
                        <span class="text-zinc-600">{{ \App\Models\ExecutionLog::TYPES[$log->log_type] ?? $log->log_type }} · {{ $log->user?->name }}</span>
                        <span class="text-zinc-400">{{ $log->work_date->format('d-m') }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
@endsection
