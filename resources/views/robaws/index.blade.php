@extends('layouts.app')

@section('title', 'Robaws')
@section('header', 'Robaws')

@section('content')
<div class="space-y-6">
    <div class="fi-section p-6">
        <form action="{{ route('robaws.sync') }}" method="POST" class="flex flex-wrap items-end gap-3 text-sm">
            @csrf
            <select name="project_id" class="flex-1 min-w-48 px-3 py-2">
                @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->customer->name }} · {{ $p->calculation_number }}</option>@endforeach
            </select>
            <select name="entity_type" class="px-3 py-2">
                <option value="offerte">Offerte</option><option value="project">Project</option><option value="inkoop">Inkoop</option><option value="uren">Uren</option>
            </select>
            <button type="submit" class="fi-btn-primary px-4 py-2">Synchroniseer</button>
        </form>
    </div>

    <div class="fi-section overflow-hidden">
        <div class="divide-y divide-zinc-100">
            @foreach($logs as $log)
                <div class="px-6 py-3.5 flex items-center justify-between gap-4 text-sm">
                    <div>
                        <span class="font-semibold">{{ ucfirst($log->entity_type) }}</span>
                        @if($log->project)<a href="{{ route('projects.show', $log->project) }}" class="text-zinc-400 hover:underline"> · {{ $log->project->calculation_number }}</a>@endif
                        @if($log->status === 'fout')<div class="text-xs text-red-600 mt-0.5">{{ \Illuminate\Support\Str::limit($log->error_message, 80) }}</div>@endif
                    </div>
                    @if($log->status === 'fout')
                        <form action="{{ route('robaws.retry', $log) }}" method="POST">@csrf<button class="fi-btn-secondary px-3 py-1.5 text-xs">Opnieuw proberen</button></form>
                    @else
                        <span class="fi-badge fi-badge-success">Gesynchroniseerd</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
