<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Glas Centrale Noord') — Bedrijfsapp</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gcn-canvas text-gcn-slate antialiased"
      x-data="{
          mobileNavOpen: false,
          spotlightOpen: false,
          spotlightQuery: '',
          openSpotlight() {
              this.spotlightOpen = true;
              this.$nextTick(() => this.$refs.spotlightInput?.focus());
          }
      }"
      @keydown.window.prevent.cmd.k="openSpotlight()"
      @keydown.window.prevent.ctrl.k="openSpotlight()"
      @keydown.window.escape="spotlightOpen = false; mobileNavOpen = false">
    @php
        $stats = $sidebarStats ?? [
            'projects_count' => 0,
            'open_measurements' => 0,
            'orders_count' => 0,
            'planned_count' => 0,
            'pending_ai' => 0,
            'failed_sync' => 0,
        ];
        $quickProjects = $sidebarProjects ?? collect();

        $navGroups = [
            'Bedrijfsproces (Stap 1–5)' => [
                [
                    'route' => 'dashboard',
                    'match' => 'dashboard',
                    'label' => 'Overzicht',
                    'sub' => 'Kerncijfers & proces',
                    'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                    'badge' => null,
                    'badgeTone' => 'neutral',
                ],
                [
                    'route' => 'projects.index',
                    'match' => 'projects.*',
                    'label' => 'Calculatie & Opname',
                    'sub' => 'Stap 1 • Regels & versies',
                    'icon' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z',
                    'badge' => $stats['projects_count'] ?: null,
                    'badgeTone' => 'neutral',
                ],
                [
                    'route' => 'orders.index',
                    'match' => 'orders.*',
                    'label' => 'Werkvoorb. & Bestellen',
                    'sub' => 'Stap 2–3 • Bestelmaten',
                    'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                    'badge' => $stats['open_measurements'] > 0 ? $stats['open_measurements'].' maat' : ($stats['orders_count'] ?: null),
                    'badgeTone' => $stats['open_measurements'] > 0 ? 'amber' : 'neutral',
                ],
                [
                    'route' => 'planning.index',
                    'match' => 'planning.*',
                    'label' => 'Personeelsplanning',
                    'sub' => 'Stap 4 • Ploeg & materieel',
                    'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                    'badge' => $stats['planned_count'] ?: null,
                    'badgeTone' => 'neutral',
                ],
                [
                    'route' => 'execution.index',
                    'match' => 'execution.*',
                    'label' => 'Uitvoering & Nacalc.',
                    'sub' => 'Stap 5 • Werkpakket mobiel',
                    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                    'badge' => 'Mobiel',
                    'badgeTone' => 'green',
                ],
            ],
            'Slimme Koppeling & Beheer' => [
                [
                    'route' => 'ai.index',
                    'match' => 'ai.*',
                    'label' => 'AI met Controle',
                    'sub' => 'Uitlezen & vergelijken',
                    'icon' => 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z',
                    'badge' => $stats['pending_ai'] > 0 ? $stats['pending_ai'] : null,
                    'badgeTone' => 'amber',
                ],
                [
                    'route' => 'robaws.index',
                    'match' => 'robaws.*',
                    'label' => 'Robaws Koppeling',
                    'sub' => 'API sync & idempotency',
                    'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
                    'badge' => $stats['failed_sync'] > 0 ? $stats['failed_sync'].' fout' : 'Sync',
                    'badgeTone' => $stats['failed_sync'] > 0 ? 'red' : 'green',
                ],
                [
                    'route' => 'settings.index',
                    'match' => 'settings.*',
                    'label' => 'Beheer & Prijslijsten',
                    'sub' => 'Normen, tarieven & BTW',
                    'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                    'badge' => null,
                    'badgeTone' => 'neutral',
                ],
            ],
        ];
    @endphp

    <div class="min-h-screen flex">
        {{-- Apple-geïnspireerde Sidebar met processtappen, tellers, snelzoeken en directe project-shortcuts --}}
        <aside class="hidden lg:flex lg:flex-col lg:w-72 bg-gcn-surface/95 backdrop-blur-xl border-r border-gcn-border/80 shrink-0 no-print select-none">
            {{-- Merkkop --}}
            <div class="px-5 pt-5 pb-4">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-white border border-gcn-border/90 shadow-[0_2px_6px_rgba(28,25,23,0.04)] flex items-center justify-center group-hover:border-gcn-green-border transition">
                        <svg class="w-7 h-5 shrink-0" viewBox="0 0 110 72" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <polygon points="4,4 38,4 38,38 21,21 4,38" fill="#1c1b19"/>
                            <polygon points="4,38 21,21 38,38 21,55" fill="#3ec916"/>
                            <polygon points="13,38 21,30 29,38 21,46" fill="#ffffff"/>
                            <polygon points="21,49 27,55 18,64 12,58" fill="#3ec916"/>
                            <polygon points="38,38 55,21 55,34 45,44 55,54 72,37 72,48 55,65 38,48" fill="#1c1b19"/>
                            <polygon points="38,38 55,55 72,38 72,68 38,68" fill="#3ec916"/>
                            <polygon points="45,38 55,28 65,38 55,48" fill="#ffffff"/>
                            <polygon points="72,4 106,4 106,38 89,21 72,38" fill="#1c1b19"/>
                            <polygon points="72,38 89,21 106,38 89,55" fill="#3ec916"/>
                            <polygon points="81,38 89,30 97,38 89,46" fill="#ffffff"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[12.5px] font-bold tracking-wide text-gcn-slate leading-none">
                            GLAS<span class="italic text-gcn-green-dark">CENTRALE</span>NOORD
                        </div>
                        <div class="text-[11px] text-gcn-muted mt-1 truncate">Norg • Bedrijfsproces & Robaws</div>
                    </div>
                </a>

                {{-- Snelzoeken trigger (Spotlight ⌘K) --}}
                <button type="button" @click="openSpotlight()"
                        class="mt-4 w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white/90 border border-gcn-border/90 text-xs text-gcn-muted hover:text-gcn-slate hover:border-gcn-slate/25 shadow-[0_1px_2px_rgba(28,25,23,0.03)] transition cursor-pointer">
                    <span class="flex items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-gcn-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>Snel naar project of stap...</span>
                    </span>
                    <kbd class="px-1.5 py-0.5 text-[10px] font-semibold bg-gcn-canvas border border-gcn-border rounded-md text-gcn-slate-light">⌘K</kbd>
                </button>
            </div>

            {{-- Hoofdnavigatie --}}
            <nav class="flex-1 px-3.5 py-2 space-y-6 overflow-y-auto">
                @foreach($navGroups as $groupName => $items)
                    <div>
                        <div class="px-3 mb-2 text-[10.5px] font-semibold uppercase tracking-wider text-gcn-muted/80">
                            {{ $groupName }}
                        </div>
                        <div class="space-y-1">
                            @foreach($items as $item)
                                @php
                                    $active = request()->routeIs($item['match']);
                                    $badgeClasses = match($item['badgeTone']) {
                                        'amber' => 'bg-amber-100/90 text-amber-800 border-amber-200/80',
                                        'red' => 'bg-red-100 text-red-700 border-red-200',
                                        'green' => 'bg-gcn-green-soft text-gcn-green-darker border-gcn-green-border',
                                        default => $active ? 'bg-white/90 text-gcn-green-darker border-gcn-green-border' : 'bg-gcn-canvas text-gcn-slate-light border-gcn-border/80',
                                    };
                                @endphp
                                <a href="{{ route($item['route']) }}"
                                   class="group relative flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl text-[13px] transition-all duration-150 {{ $active ? 'bg-white text-gcn-slate font-semibold shadow-[0_2px_8px_rgba(28,25,23,0.06)] border border-gcn-border/90' : 'text-gcn-slate-light hover:bg-white/65 hover:text-gcn-slate font-medium border border-transparent' }}">
                                    @if($active)
                                        <span class="absolute left-0 top-2.5 bottom-2.5 w-1 rounded-r-full bg-gcn-green-dark"></span>
                                    @endif
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition {{ $active ? 'bg-gcn-green-soft text-gcn-green-darker border border-gcn-green-border/80' : 'bg-gcn-canvas/80 text-gcn-muted group-hover:bg-white group-hover:text-gcn-slate' }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="truncate leading-tight">{{ $item['label'] }}</div>
                                            <div class="text-[10.5px] font-normal text-gcn-muted truncate mt-0.5">{{ $item['sub'] }}</div>
                                        </div>
                                    </div>
                                    @if($item['badge'])
                                        <span class="px-2 py-0.5 text-[10.5px] font-semibold rounded-full border shrink-0 tabular-nums {{ $badgeClasses }}">
                                            {{ $item['badge'] }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- Directe project-shortcuts in sidebar voor soepele flow --}}
                @if($quickProjects->isNotEmpty())
                    <div>
                        <div class="px-3 mb-2 flex items-center justify-between text-[10.5px] font-semibold uppercase tracking-wider text-gcn-muted/80">
                            <span>Actieve Dossiers</span>
                            <a href="{{ route('projects.index') }}" class="text-[10px] font-medium normal-case text-gcn-green-darker hover:underline">Alle →</a>
                        </div>
                        <div class="space-y-1">
                            @foreach($quickProjects->take(4) as $qp)
                                @php
                                    $isCurrentProject = request()->routeIs('projects.show') && optional(request()->route('project'))->id === $qp->id;
                                    $dotColor = in_array($qp->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'bg-gcn-green' : 'bg-gcn-ice';
                                @endphp
                                <a href="{{ route('projects.show', $qp) }}"
                                   class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-xl text-xs transition {{ $isCurrentProject ? 'bg-gcn-green-soft/90 text-gcn-green-darker font-semibold border border-gcn-green-border' : 'text-gcn-slate-light hover:bg-white/70 hover:text-gcn-slate' }}">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-2 h-2 rounded-full shrink-0 {{ $dotColor }}"></span>
                                        <div class="min-w-0">
                                            <div class="truncate font-medium">{{ $qp->calculation_number }}</div>
                                            <div class="text-[10.5px] text-gcn-muted truncate">{{ $qp->customer->name ?? $qp->site_city }}</div>
                                        </div>
                                    </div>
                                    <span class="text-[10px] text-gcn-muted tabular-nums shrink-0">v{{ $qp->active_version_number }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </nav>

            {{-- Onderzijde sidebar: Actieve medewerker & Robaws Live Status --}}
            <div class="p-3.5 border-t border-gcn-border/75 space-y-2.5 bg-white/50">
                @if(isset($activeUser))
                    <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl bg-white border border-gcn-border/80 shadow-[0_1px_2px_rgba(28,25,23,0.03)]">
                        <span class="w-8 h-8 rounded-full bg-gcn-green-soft border border-gcn-green-border text-gcn-green-darker text-xs font-bold flex items-center justify-center shrink-0">
                            {{ $activeUser->avatar_initials ?: 'GN' }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-semibold text-gcn-slate truncate">{{ $activeUser->name }}</div>
                            <div class="text-[10.5px] text-gcn-muted truncate">Rol: {{ $activeUser->roleLabel() }}</div>
                        </div>
                    </div>
                @endif

                <a href="{{ route('robaws.index') }}" class="px-2.5 py-1.5 rounded-lg flex items-center justify-between text-[11px] text-gcn-muted hover:text-gcn-slate transition">
                    <span class="flex items-center gap-2">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $stats['failed_sync'] > 0 ? 'bg-red-400' : 'bg-gcn-green' }} opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 {{ $stats['failed_sync'] > 0 ? 'bg-red-500' : 'bg-gcn-green' }}"></span>
                        </span>
                        <span>{{ $stats['failed_sync'] > 0 ? $stats['failed_sync'].' Robaws storing' : 'Robaws API gekoppeld' }}</span>
                    </span>
                    <span class="text-[10px] font-medium text-gcn-slate-light">v2 →</span>
                </a>
            </div>
        </aside>

        {{-- Mobiele navigatie (tablet & telefoon) --}}
        <div x-show="mobileNavOpen" x-cloak class="fixed inset-0 z-50 lg:hidden no-print">
            <div class="fixed inset-0 bg-gcn-slate/30 backdrop-blur-xs" @click="mobileNavOpen = false"></div>
            <div class="fixed inset-y-0 left-0 w-72 bg-gcn-surface shadow-2xl flex flex-col">
                <div class="h-16 px-5 flex items-center justify-between border-b border-gcn-border/70">
                    <div class="text-xs font-bold text-gcn-slate">GLAS<span class="italic text-gcn-green">CENTRALE</span>NOORD</div>
                    <button @click="mobileNavOpen = false" class="p-1.5 rounded-lg text-gcn-muted hover:text-gcn-slate hover:bg-gcn-canvas transition">✕</button>
                </div>
                <nav class="flex-1 p-3.5 space-y-6 overflow-y-auto">
                    @foreach($navGroups as $groupName => $items)
                        <div>
                            <div class="px-3 mb-2 text-[10.5px] font-semibold uppercase tracking-wider text-gcn-muted">{{ $groupName }}</div>
                            <div class="space-y-1">
                                @foreach($items as $item)
                                    @php $active = request()->routeIs($item['match']); @endphp
                                    <a href="{{ route($item['route']) }}" @click="mobileNavOpen = false"
                                       class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm transition {{ $active ? 'bg-white text-gcn-green-darker font-semibold shadow-xs border border-gcn-border' : 'text-gcn-slate-light hover:bg-gcn-canvas' }}">
                                        <span>{{ $item['label'] }}</span>
                                        @if($item['badge'])
                                            <span class="text-xs px-2 py-0.5 rounded-full bg-gcn-canvas text-gcn-slate-light">{{ $item['badge'] }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>
            </div>
        </div>

        {{-- Spotlight Snelzoeken Modal (⌘K) --}}
        <div x-show="spotlightOpen" x-cloak
             x-transition.opacity.duration.150ms
             class="fixed inset-0 z-50 flex items-start justify-center pt-20 px-4 no-print">
            <div class="fixed inset-0 bg-gcn-slate/30 backdrop-blur-xs" @click="spotlightOpen = false"></div>
            <div class="relative w-full max-w-xl bg-white rounded-2xl border border-gcn-border shadow-2xl overflow-hidden z-10">
                <div class="px-4 py-3.5 border-b border-gcn-border flex items-center gap-3">
                    <svg class="w-4 h-4 text-gcn-muted shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" x-ref="spotlightInput" x-model="spotlightQuery"
                           placeholder="Zoek op calculatienummer (GCN-2026-...), klant, plaats of scherm..."
                           class="w-full border-0! shadow-none! focus:ring-0! text-sm text-gcn-slate placeholder-gcn-muted px-0 py-0">
                    <button type="button" @click="spotlightOpen = false" class="text-[11px] px-2 py-0.5 rounded-md bg-gcn-canvas text-gcn-muted hover:text-gcn-slate cursor-pointer">ESC</button>
                </div>
                <div class="max-h-96 overflow-y-auto p-3 space-y-4 text-xs">
                    @if($quickProjects->isNotEmpty())
                        <div>
                            <div class="px-2.5 pb-1.5 text-[10.5px] font-semibold uppercase tracking-wider text-gcn-muted">Projectdossiers</div>
                            <div class="space-y-1">
                                @foreach($quickProjects as $sp)
                                    @php $searchText = strtolower($sp->calculation_number.' '.$sp->title.' '.($sp->customer->name ?? '').' '.$sp->site_city); @endphp
                                    <a href="{{ route('projects.show', $sp) }}"
                                       x-show="!spotlightQuery || '{{ addslashes($searchText) }}'.includes(spotlightQuery.toLowerCase())"
                                       class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl hover:bg-gcn-canvas transition">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-gcn-slate">{{ $sp->calculation_number }} <span class="font-normal text-gcn-muted">• {{ $sp->customer->name ?? '' }}</span></div>
                                            <div class="text-gcn-muted truncate mt-0.5">{{ $sp->title }} ({{ $sp->site_city }})</div>
                                        </div>
                                        <span class="px-2.5 py-0.5 rounded-full bg-gcn-surface border border-gcn-border text-gcn-slate-light shrink-0">{{ $sp->statusMeta()['label'] }} →</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div>
                        <div class="px-2.5 pb-1.5 text-[10.5px] font-semibold uppercase tracking-wider text-gcn-muted">Direct naar processtap</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1">
                            @foreach(collect($navGroups)->flatten(1) as $navItem)
                                <a href="{{ route($navItem['route']) }}"
                                   x-show="!spotlightQuery || '{{ strtolower($navItem['label'].' '.$navItem['sub']) }}'.includes(spotlightQuery.toLowerCase())"
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-gcn-canvas text-gcn-slate font-medium transition">
                                    <svg class="w-4 h-4 text-gcn-green-dark shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $navItem['icon'] }}"/>
                                    </svg>
                                    <div>
                                        <div>{{ $navItem['label'] }}</div>
                                        <div class="text-[10.5px] text-gcn-muted font-normal">{{ $navItem['sub'] }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Hoofdkolom --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 h-16 bg-gcn-canvas/85 backdrop-blur-md border-b border-gcn-border/80 px-5 lg:px-10 flex items-center justify-between gap-4 no-print">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="mobileNavOpen = true" class="lg:hidden p-2 rounded-xl text-gcn-slate hover:bg-white/80 transition" aria-label="Menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <div class="flex items-center gap-2 min-w-0">
                        <a href="{{ route('dashboard') }}" class="hidden sm:inline text-xs font-medium text-gcn-muted hover:text-gcn-slate transition">Glas Centrale Noord</a>
                        <span class="hidden sm:inline text-gcn-muted/50">/</span>
                        <h1 class="text-[15px] font-semibold text-gcn-slate truncate">@yield('header', 'Overzicht')</h1>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    {{-- Snelzoeken knop in header (voor mobiel/tablet of muisgebruik) --}}
                    <button type="button" @click="openSpotlight()"
                            class="hidden md:inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white/90 border border-gcn-border text-xs font-medium text-gcn-muted hover:text-gcn-slate transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>Zoeken</span>
                        <kbd class="text-[10px] text-gcn-muted bg-gcn-canvas px-1 rounded">⌘K</kbd>
                    </button>

                    {{-- Rol per functie (§9) --}}
                    @if(isset($activeUser) && isset($allRoleUsers))
                        <form action="{{ route('role.switch') }}" method="POST" class="flex items-center gap-2 shrink-0">
                            @csrf
                            <span class="hidden sm:inline-flex w-7 h-7 rounded-full bg-gcn-green-soft border border-gcn-green-border text-gcn-green-darker text-xs font-semibold items-center justify-center">
                                {{ $activeUser->avatar_initials ?: 'GN' }}
                            </span>
                            <select name="user_id" onchange="this.form.submit()" aria-label="Actieve rol"
                                    class="text-xs font-medium text-gcn-slate bg-white/95 border border-gcn-border rounded-xl px-3 py-1.5 shadow-[0_1px_2px_rgba(28,25,23,0.03)] cursor-pointer">
                                @foreach($allRoleUsers as $u)
                                    <option value="{{ $u->id }}" @selected($activeUser->id === $u->id)>
                                        {{ $u->name }} ({{ $u->roleLabel() }})
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                </div>
            </header>

            <main class="flex-1 px-5 lg:px-10 py-7 lg:py-8">
                <div class="max-w-6xl mx-auto space-y-7">
                    @if(session('status'))
                        <div class="flex items-center justify-between gap-3 px-4 py-3.5 rounded-2xl bg-gcn-green-soft border border-gcn-green-border text-gcn-green-darker text-sm shadow-[0_2px_8px_rgba(28,107,7,0.06)] no-print"
                             x-data="{ show: true }" x-show="show" x-transition>
                            <div class="flex items-center gap-3">
                                <span class="w-5 h-5 rounded-full bg-gcn-green-dark text-white flex items-center justify-center text-xs shrink-0">✓</span>
                                <span class="font-medium">{{ session('status') }}</span>
                            </div>
                            <button type="button" @click="show = false" class="text-xs text-gcn-green-darker/70 hover:text-gcn-green-darker cursor-pointer">✕</button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="px-5 py-4 rounded-2xl bg-red-50/95 border border-red-200 text-red-900 text-sm space-y-1.5 shadow-[0_2px_8px_rgba(185,28,28,0.06)] no-print">
                            <div class="font-semibold flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-red-600 text-white text-xs flex items-center justify-center shrink-0">!</span>
                                <span>Actie geblokkeerd door bedrijfsregel:</span>
                            </div>
                            <ul class="list-disc pl-6 space-y-0.5 text-xs text-red-800">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>
</body>
</html>
