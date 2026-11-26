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
          sidebarCollapsed: false,
          spotlightOpen: false,
          spotlightQuery: '',
          openGroups: { 'Bedrijfsproces': true, 'Koppeling & Beheer': true, 'Recente Dossiers': true },
          openSpotlight() {
              this.spotlightOpen = true;
              this.$nextTick(() => this.$refs.spotlightInput?.focus());
          },
          toggleGroup(g) {
              this.openGroups[g] = !this.openGroups[g];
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
            'Bedrijfsproces' => [
                [
                    'route' => 'dashboard',
                    'match' => 'dashboard',
                    'label' => 'Dashboard',
                    'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                    'badge' => null,
                    'badgeClass' => 'fi-badge-gray',
                ],
                [
                    'route' => 'projects.index',
                    'match' => 'projects.*',
                    'label' => 'Calculatie & Opname',
                    'icon' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z',
                    'badge' => $stats['projects_count'] ?: null,
                    'badgeClass' => 'fi-badge-gray',
                ],
                [
                    'route' => 'orders.index',
                    'match' => 'orders.*',
                    'label' => 'Werkvoorb. & Bestellen',
                    'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                    'badge' => $stats['open_measurements'] > 0 ? $stats['open_measurements'].' maat' : ($stats['orders_count'] ?: null),
                    'badgeClass' => $stats['open_measurements'] > 0 ? 'fi-badge-warning' : 'fi-badge-gray',
                ],
                [
                    'route' => 'planning.index',
                    'match' => 'planning.*',
                    'label' => 'Personeelsplanning',
                    'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                    'badge' => $stats['planned_count'] ?: null,
                    'badgeClass' => 'fi-badge-gray',
                ],
                [
                    'route' => 'execution.index',
                    'match' => 'execution.*',
                    'label' => 'Uitvoering (Werkpakket)',
                    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                    'badge' => 'Mobiel',
                    'badgeClass' => 'fi-badge-success',
                ],
            ],
            'Koppeling & Beheer' => [
                [
                    'route' => 'ai.index',
                    'match' => 'ai.*',
                    'label' => 'AI met Controle',
                    'icon' => 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z',
                    'badge' => $stats['pending_ai'] > 0 ? $stats['pending_ai'] : null,
                    'badgeClass' => 'fi-badge-warning',
                ],
                [
                    'route' => 'robaws.index',
                    'match' => 'robaws.*',
                    'label' => 'Robaws Koppeling',
                    'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
                    'badge' => $stats['failed_sync'] > 0 ? $stats['failed_sync'].' fout' : 'Sync',
                    'badgeClass' => $stats['failed_sync'] > 0 ? 'fi-badge-danger' : 'fi-badge-success',
                ],
                [
                    'route' => 'settings.index',
                    'match' => 'settings.*',
                    'label' => 'Beheer & Prijslijsten',
                    'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                    'badge' => null,
                    'badgeClass' => 'fi-badge-gray',
                ],
            ],
        ];
    @endphp

    <div class="min-h-screen flex">
        {{-- ==================== FILAMENT SIDEBAR (`fi-sidebar`) ==================== --}}
        <aside :class="sidebarCollapsed ? 'lg:w-20' : 'lg:w-72'"
               class="hidden lg:flex lg:flex-col bg-white border-r border-zinc-200/90 shrink-0 no-print transition-all duration-200 select-none">
            {{-- Filament Sidebar Header (`fi-sidebar-header`) --}}
            <div class="h-16 px-5 flex items-center justify-between border-b border-zinc-200/80 shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-zinc-900 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-6 h-4 shrink-0" viewBox="0 0 110 72" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <polygon points="4,4 38,4 38,38 21,21 4,38" fill="#ffffff"/>
                            <polygon points="4,38 21,21 38,38 21,55" fill="#3ec916"/>
                            <polygon points="21,49 27,55 18,64 12,58" fill="#3ec916"/>
                            <polygon points="38,38 55,21 55,34 45,44 55,54 72,37 72,48 55,65 38,48" fill="#ffffff"/>
                            <polygon points="38,38 55,55 72,38 72,68 38,68" fill="#3ec916"/>
                            <polygon points="72,4 106,4 106,38 89,21 72,38" fill="#ffffff"/>
                            <polygon points="72,38 89,21 106,38 89,55" fill="#3ec916"/>
                        </svg>
                    </div>
                    <div x-show="!sidebarCollapsed" class="min-w-0">
                        <div class="text-[12.5px] font-bold tracking-wide text-zinc-900 leading-none truncate">
                            GLAS<span class="italic text-gcn-green-dark">CENTRALE</span>NOORD
                        </div>
                        <div class="text-[11px] font-medium text-zinc-500 mt-1 truncate">
                            Bedrijfsportaal &amp; Robaws
                        </div>
                    </div>
                </a>
                <button type="button" @click="sidebarCollapsed = !sidebarCollapsed"
                        class="p-1.5 rounded-lg text-zinc-400 hover:text-zinc-700 hover:bg-zinc-100 transition cursor-pointer"
                        title="Sidebar inklappen / uitklappen">
                    <svg class="w-4 h-4 transition-transform" :class="sidebarCollapsed ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                    </svg>
                </button>
            </div>

            {{-- Filament Navigation Groups (`fi-sidebar-nav`) --}}
            <nav class="flex-1 px-3 py-4 space-y-5 overflow-y-auto">
                @foreach($navGroups as $groupName => $items)
                    <div class="space-y-1">
                        <button type="button"
                                x-show="!sidebarCollapsed"
                                @click="toggleGroup('{{ $groupName }}')"
                                class="w-full px-3 py-1 flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-zinc-400 hover:text-zinc-600 cursor-pointer">
                            <span>{{ $groupName }}</span>
                            <svg class="w-3.5 h-3.5 transition-transform" :class="openGroups['{{ $groupName }}'] ? '' : '-rotate-90'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="sidebarCollapsed || openGroups['{{ $groupName }}']" class="space-y-0.5">
                            @foreach($items as $item)
                                @php $active = request()->routeIs($item['match']); @endphp
                                <a href="{{ route($item['route']) }}"
                                   title="{{ $item['label'] }}"
                                   class="group flex items-center justify-between gap-2.5 px-3 py-2 rounded-lg text-[13.5px] font-medium transition {{ $active ? 'bg-gcn-green-soft text-gcn-green-darker font-semibold ring-1 ring-inset ring-gcn-green-border/70' : 'text-zinc-700 hover:bg-zinc-100/80 hover:text-zinc-950' }}">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <svg class="w-5 h-5 shrink-0 transition {{ $active ? 'text-gcn-green-dark' : 'text-zinc-400 group-hover:text-zinc-600' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                                        </svg>
                                        <span x-show="!sidebarCollapsed" class="truncate">{{ $item['label'] }}</span>
                                    </div>
                                    @if($item['badge'])
                                        <span x-show="!sidebarCollapsed" class="fi-badge {{ $item['badgeClass'] }} tabular-nums">
                                            {{ $item['badge'] }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- Recente Projectdossiers als Filament Resource Shortcuts --}}
                @if($quickProjects->isNotEmpty())
                    <div x-show="!sidebarCollapsed" class="space-y-1 pt-2 border-t border-zinc-200/70">
                        <button type="button"
                                @click="toggleGroup('Recente Dossiers')"
                                class="w-full px-3 py-1 flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-zinc-400 hover:text-zinc-600 cursor-pointer">
                            <span>Actieve Dossiers</span>
                            <svg class="w-3.5 h-3.5 transition-transform" :class="openGroups['Recente Dossiers'] ? '' : '-rotate-90'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="openGroups['Recente Dossiers']" class="space-y-0.5">
                            @foreach($quickProjects->take(4) as $qp)
                                @php
                                    $isCurrentProject = request()->routeIs('projects.show') && optional(request()->route('project'))->id === $qp->id;
                                    $dotColor = in_array($qp->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'bg-gcn-green' : 'bg-sky-400';
                                @endphp
                                <a href="{{ route('projects.show', $qp) }}"
                                   class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg text-xs transition {{ $isCurrentProject ? 'bg-gcn-green-soft text-gcn-green-darker font-semibold ring-1 ring-inset ring-gcn-green-border/70' : 'text-zinc-600 hover:bg-zinc-100/80 hover:text-zinc-950 font-medium' }}">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-2 h-2 rounded-full shrink-0 {{ $dotColor }}"></span>
                                        <span class="truncate">{{ $qp->calculation_number }}</span>
                                        <span class="text-zinc-400 truncate">• {{ $qp->customer->name ?? $qp->site_city }}</span>
                                    </div>
                                    <span class="text-[11px] text-zinc-400 tabular-nums shrink-0">v{{ $qp->active_version_number }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </nav>

            {{-- Filament Sidebar Footer: Robaws Status & Tenant Info --}}
            <div class="p-3 border-t border-zinc-200/80 bg-zinc-50/60">
                <a href="{{ route('robaws.index') }}" class="px-2.5 py-2 rounded-lg bg-white border border-zinc-200/80 shadow-2xs flex items-center justify-between text-xs text-zinc-700 hover:border-zinc-300 transition">
                    <span class="flex items-center gap-2 min-w-0">
                        <span class="relative flex h-2 w-2 shrink-0">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $stats['failed_sync'] > 0 ? 'bg-red-400' : 'bg-gcn-green' }} opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 {{ $stats['failed_sync'] > 0 ? 'bg-red-500' : 'bg-gcn-green' }}"></span>
                        </span>
                        <span x-show="!sidebarCollapsed" class="font-medium truncate">
                            {{ $stats['failed_sync'] > 0 ? $stats['failed_sync'].' Robaws storing' : 'Robaws API v2 synchroon' }}
                        </span>
                    </span>
                    <span x-show="!sidebarCollapsed" class="fi-badge {{ $stats['failed_sync'] > 0 ? 'fi-badge-danger' : 'fi-badge-success' }}">
                        {{ $stats['failed_sync'] > 0 ? 'Herstel' : 'Live' }}
                    </span>
                </a>
            </div>
        </aside>

        {{-- Mobiele navigatie (tablet & telefoon) --}}
        <div x-show="mobileNavOpen" x-cloak class="fixed inset-0 z-50 lg:hidden no-print">
            <div class="fixed inset-0 bg-zinc-950/40 backdrop-blur-xs" @click="mobileNavOpen = false"></div>
            <div class="fixed inset-y-0 left-0 w-72 bg-white shadow-2xl flex flex-col">
                <div class="h-16 px-5 flex items-center justify-between border-b border-zinc-200">
                    <div class="text-sm font-bold text-zinc-900">Glas Centrale Noord</div>
                    <button @click="mobileNavOpen = false" class="p-1.5 rounded-lg text-zinc-400 hover:text-zinc-700">✕</button>
                </div>
                <nav class="flex-1 p-3 space-y-5 overflow-y-auto">
                    @foreach($navGroups as $groupName => $items)
                        <div>
                            <div class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-zinc-400">{{ $groupName }}</div>
                            <div class="space-y-0.5">
                                @foreach($items as $item)
                                    @php $active = request()->routeIs($item['match']); @endphp
                                    <a href="{{ route($item['route']) }}" @click="mobileNavOpen = false"
                                       class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium {{ $active ? 'bg-gcn-green-soft text-gcn-green-darker font-semibold' : 'text-zinc-700 hover:bg-zinc-100' }}">
                                        <span>{{ $item['label'] }}</span>
                                        @if($item['badge'])
                                            <span class="fi-badge {{ $item['badgeClass'] }}">{{ $item['badge'] }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>
            </div>
        </div>

        {{-- ==================== FILAMENT GLOBAL SEARCH MODAL (`fi-global-search`) ==================== --}}
        <div x-show="spotlightOpen" x-cloak
             x-transition.opacity.duration.150ms
             class="fixed inset-0 z-50 flex items-start justify-center pt-16 px-4 no-print">
            <div class="fixed inset-0 bg-zinc-950/35 backdrop-blur-xs" @click="spotlightOpen = false"></div>
            <div class="relative w-full max-w-xl bg-white rounded-xl border border-zinc-200 shadow-2xl overflow-hidden z-10">
                <div class="px-4 py-3 border-b border-zinc-200 flex items-center gap-3 bg-zinc-50/50">
                    <svg class="w-4 h-4 text-zinc-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" x-ref="spotlightInput" x-model="spotlightQuery"
                           placeholder="Globaal zoeken in projecten, klanten, calculaties & modules..."
                           class="w-full border-0! shadow-none! focus:ring-0! bg-transparent! text-sm text-zinc-900 placeholder-zinc-400 px-0 py-0">
                    <button type="button" @click="spotlightOpen = false" class="text-[11px] font-semibold px-2 py-0.5 rounded bg-zinc-200/70 text-zinc-600 hover:text-zinc-900 cursor-pointer">ESC</button>
                </div>
                <div class="max-h-96 overflow-y-auto divide-y divide-zinc-100 text-xs">
                    @if($quickProjects->isNotEmpty())
                        <div class="p-2">
                            <div class="px-2.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-zinc-400">Projecten & Calculaties</div>
                            @foreach($quickProjects as $sp)
                                @php $searchText = strtolower($sp->calculation_number.' '.$sp->title.' '.($sp->customer->name ?? '').' '.$sp->site_city); @endphp
                                <a href="{{ route('projects.show', $sp) }}"
                                   x-show="!spotlightQuery || '{{ addslashes($searchText) }}'.includes(spotlightQuery.toLowerCase())"
                                   class="flex items-center justify-between gap-3 px-3 py-2 rounded-lg hover:bg-zinc-100/80 transition">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-zinc-900">{{ $sp->calculation_number }} <span class="font-normal text-zinc-500">• {{ $sp->customer->name ?? '' }}</span></div>
                                        <div class="text-zinc-500 truncate mt-0.5">{{ $sp->title }} ({{ $sp->site_city }})</div>
                                    </div>
                                    <span class="fi-badge fi-badge-gray">{{ $sp->statusMeta()['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                    <div class="p-2">
                        <div class="px-2.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-zinc-400">Modules</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1">
                            @foreach(collect($navGroups)->flatten(1) as $navItem)
                                <a href="{{ route($navItem['route']) }}"
                                   x-show="!spotlightQuery || '{{ strtolower($navItem['label']) }}'.includes(spotlightQuery.toLowerCase())"
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg hover:bg-zinc-100/80 text-zinc-800 font-medium transition">
                                    <svg class="w-4 h-4 text-gcn-green-dark shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $navItem['icon'] }}"/>
                                    </svg>
                                    <span>{{ $navItem['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================== FILAMENT MAIN COLUMN (`fi-main-ctn`) ==================== --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Filament Topbar (`fi-topbar`) --}}
            <header class="sticky top-0 z-30 h-16 bg-white border-b border-zinc-200/90 px-4 lg:px-8 flex items-center justify-between gap-4 no-print">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="mobileNavOpen = true" class="lg:hidden p-2 rounded-lg text-zinc-600 hover:bg-zinc-100 transition" aria-label="Menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    {{-- Filament Breadcrumbs in Topbar --}}
                    <nav class="flex items-center gap-2 text-xs font-medium text-zinc-500 min-w-0" aria-label="Breadcrumb">
                        <a href="{{ route('dashboard') }}" class="hidden sm:inline hover:text-zinc-900 transition">Portaal</a>
                        <svg class="hidden sm:inline w-3.5 h-3.5 text-zinc-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                        <span class="text-sm font-semibold text-zinc-900 truncate">@yield('header', 'Dashboard')</span>
                    </nav>
                </div>

                {{-- Filament Global Search Field + Role User Switcher --}}
                <div class="flex items-center gap-3 shrink-0">
                    <button type="button" @click="openSpotlight()"
                            class="hidden md:flex items-center justify-between gap-6 w-64 px-3 py-1.5 rounded-lg bg-zinc-50 border border-zinc-200/90 text-xs text-zinc-400 hover:border-zinc-300 hover:bg-white transition cursor-pointer">
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-zinc-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <span>Zoeken...</span>
                        </span>
                        <kbd class="px-1.5 py-0.5 text-[10px] font-semibold bg-white border border-zinc-200 rounded text-zinc-500 shadow-2xs">⌘K</kbd>
                    </button>

                    {{-- Rol per functie (§9) in Filament User Menu stijl --}}
                    @if(isset($activeUser) && isset($allRoleUsers))
                        <form action="{{ route('role.switch') }}" method="POST" class="flex items-center gap-2 shrink-0">
                            @csrf
                            <span class="hidden sm:inline-flex w-8 h-8 rounded-full bg-zinc-900 text-white text-xs font-bold items-center justify-center ring-2 ring-gcn-green/40">
                                {{ $activeUser->avatar_initials ?: 'GN' }}
                            </span>
                            <select name="user_id" onchange="this.form.submit()" aria-label="Actieve rol"
                                    class="text-xs font-semibold text-zinc-800 bg-white border border-zinc-200 rounded-lg px-2.5 py-1.5 hover:border-zinc-300 cursor-pointer">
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

            <main class="flex-1 px-4 lg:px-8 py-6 lg:py-8">
                <div class="max-w-7xl mx-auto space-y-6">
                    @if(session('status'))
                        <div class="fi-section px-4 py-3.5 border-l-4 border-l-gcn-green-dark flex items-center justify-between gap-3 text-sm no-print"
                             x-data="{ show: true }" x-show="show" x-transition>
                            <div class="flex items-center gap-3">
                                <span class="w-5 h-5 rounded-full bg-gcn-green-soft text-gcn-green-darker flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                                <span class="font-medium text-zinc-900">{{ session('status') }}</span>
                            </div>
                            <button type="button" @click="show = false" class="text-xs text-zinc-400 hover:text-zinc-700 cursor-pointer">✕</button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="fi-section px-5 py-4 border-l-4 border-l-red-600 bg-red-50/40 text-red-950 text-sm space-y-1.5 no-print">
                            <div class="font-semibold flex items-center gap-2 text-red-800">
                                <span class="w-5 h-5 rounded-full bg-red-100 text-red-700 text-xs font-bold flex items-center justify-center shrink-0">!</span>
                                <span>Actie geblokkeerd door bedrijfsregel:</span>
                            </div>
                            <ul class="list-disc pl-7 space-y-0.5 text-xs text-red-700">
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
