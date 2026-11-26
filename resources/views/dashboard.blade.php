@extends('layouts.app')

@section('title', 'Dashboard')
@section('header', 'Dashboard')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ route('projects.index') }}" class="fi-section fi-section-interactive p-5">
            <div class="text-sm text-zinc-500">Lopende projecten</div>
            <div class="mt-1 text-3xl font-bold tabular-nums">{{ $projects->where('status', '!=', 'gereed')->count() }}</div>
        </a>
        <a href="{{ route('orders.index') }}" class="fi-section fi-section-interactive p-5">
            <div class="text-sm text-zinc-500">Maten te controleren</div>
            <div class="mt-1 text-3xl font-bold tabular-nums {{ $openMeasurementsCount > 0 ? 'text-amber-600' : '' }}">{{ $openMeasurementsCount }}</div>
        </a>
        <a href="{{ route('planning.index') }}" class="fi-section fi-section-interactive p-5">
            <div class="text-sm text-zinc-500">Vandaag ingepland</div>
            <div class="mt-1 text-3xl font-bold tabular-nums">{{ $todaySchedules->count() }}</div>
        </a>
    </div>

    <div class="fi-section overflow-hidden">
        <div class="px-6 py-4 flex items-center justify-between">
            <h2 class="font-semibold">Projecten</h2>
            <a href="{{ route('projects.index') }}" class="text-sm text-gcn-green-darker hover:underline">Alle projecten</a>
        </div>
        <table class="w-full text-sm">
            <tbody class="divide-y divide-zinc-100 border-t border-zinc-100">
                @foreach($projects->take(6) as $project)
                    @php $v = $project->versions->first(); @endphp
                    <tr class="hover:bg-zinc-50">
                        <td class="px-6 py-3.5">
                            <a href="{{ route('projects.show', $project) }}" class="font-semibold hover:text-gcn-green-darker">{{ $project->customer->name }}</a>
                            <div class="text-xs text-zinc-400">{{ $project->calculation_number }} · {{ $project->site_city }}</div>
                        </td>
                        <td class="px-4 py-3.5"><span class="fi-badge {{ in_array($project->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'fi-badge-success' : 'fi-badge-gray' }}">{{ $project->statusMeta()['label'] }}</span></td>
                        <td class="px-6 py-3.5 text-right tabular-nums text-zinc-700">{{ $v ? '€ '.number_format((float) $v->total_incl_vat, 0, ',', '.') : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($todaySchedules->isNotEmpty())
        <div class="fi-section overflow-hidden">
            <h2 class="px-6 py-4 font-semibold">Vandaag</h2>
            <div class="divide-y divide-zinc-100 border-t border-zinc-100">
                @foreach($todaySchedules as $sched)
                    <a href="{{ route('execution.index', ['project_id' => $sched->project_id]) }}" class="px-6 py-3.5 flex items-center justify-between text-sm hover:bg-zinc-50">
                        <span class="font-medium">{{ $sched->project->customer->name }} <span class="text-zinc-400 font-normal">· {{ $sched->project->site_city }}</span></span>
                        <span class="text-zinc-400 tabular-nums">{{ $sched->start_time }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
