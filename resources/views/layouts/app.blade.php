<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Glas Centrale Noord')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gcn-canvas text-gcn-slate antialiased"
      x-data="viewportShell('{{ route('execution.index') }}')"
      @keydown.window.prevent.cmd.k="openCmd()"
      @keydown.window.prevent.ctrl.k="openCmd()"
      @keydown.window.escape="cmdOpen = false; mobileNavOpen = false">
    @php
        $counts = $navCounts ?? ['projects' => 0, 'orders' => 0, 'open_maten' => 0, 'today_runs' => 0, 'sync_errors' => 0];
        $searchProjects = $quickProjects ?? collect();

        $nav = [
            ['dashboard', 'dashboard', 'Dashboard', 'M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z', null],
            ['projects.index', 'projects.*', 'Projecten', 'M4 5a2 2 0 012-2h4.5l2 2H18a2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5z', $counts['projects'] ?: null],
            ['orders.index', 'orders.*', 'Bestellingen', 'M20 7.5l-8-4.5-8 4.5m16 0v9l-8 4.5m8-13.5l-8 4.5m0 9L4 16.5v-9m8 4.5v9', $counts['orders'] ?: null],
            ['planning.index', 'planning.*', 'Planning', 'M8 3v3m8-3v3M4 9.5h16M5.5 5h13A1.5 1.5 0 0120 6.5v12a1.5 1.5 0 01-1.5 1.5h-13A1.5 1.5 0 014 18.5v-12A1.5 1.5 0 015.5 5z', null],
            ['execution.index', 'execution.*', 'Uitvoering', 'M9 12.5l2 2 4.5-4.5M12 21a9 9 0 100-18 9 9 0 000 18z', null],
            ['settings.index', 'settings.*', 'Beheer', 'M12 15a3 3 0 100-6 3 3 0 000 6zm7.4-3a7.4 7.4 0 00-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 00-2-1.2L14.5 3h-5l-.4 2.6a7 7 0 00-2 1.2l-2.4-1-2 3.4 2 1.6a7.4 7.4 0 000 2.4l-2 1.6 2 3.4 2.4-1a7 7 0 002 1.2l.4 2.6h5l.4-2.6a7 7 0 002-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2z', null],
        ];
    @endphp

    {{-- Mobiele Telefoon-Simulator (390px) voor klantpresentaties --}}
    <div x-show="viewMode === 'mobile' && !inFrame" x-cloak class="min-h-screen bg-[#eaeef2] flex flex-col no-print">
        <div class="h-15 bg-white border-b border-[#dce1e7] px-4 lg:px-8 flex flex-wrap items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-3">
                <span class="font-display text-xs font-bold tracking-wider text-gcn-ink">
                    GLAS<span class="italic text-[#2b9610]">CENTRALE</span>NOORD
                </span>
                <span class="hidden md:inline-block text-xs text-gcn-muted">· Telefoonweergave (390 px)</span>
            </div>

            <div class="fi-tabs">
                <button type="button" @click="switchToDesktop()" class="fi-tabs-item !py-1 !px-3 !text-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path stroke-linecap="round" d="M8 20h8M12 16v4"/></svg>
                    <span>Desktop</span>
                </button>
                <button type="button" class="fi-tabs-item fi-tabs-item-active !py-1 !px-3 !text-xs">
                    <svg class="w-3.5 h-3.5 text-[#2b9610]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2.5"/><path stroke-linecap="round" d="M11 18h2"/></svg>
                    <span>Mobiel</span>
                </button>
            </div>

            <div class="hidden sm:flex items-center gap-2">
                <button type="button" @click="switchToMobile(uitvoeringUrl)" class="fi-btn-secondary !min-h-[32px] !py-1 !px-3 text-xs">
                    Open Monteur-app →
                </button>
            </div>
        </div>

        <div class="flex-1 flex items-center justify-center p-4 sm:p-6 overflow-y-auto">
            <div class="w-[408px] max-w-full rounded-[42px] bg-[#282b31] p-[9px] shadow-[0_24px_60px_-15px_rgba(35,38,43,0.3)] border border-white/10">
                <div class="h-5 flex items-center justify-center">
                    <span class="w-16 h-1.5 rounded-full bg-black/45"></span>
                </div>
                <div class="w-[390px] max-w-full h-[calc(100vh-132px)] max-h-[812px] min-h-[560px] rounded-[31px] overflow-hidden bg-white">
                    <iframe x-ref="mobileFrame" :src="frameSrc" @load="onFrameLoad($el)" title="Mobiele telefoonweergave" class="w-full h-full border-0 bg-white"></iframe>
                </div>
            </div>
        </div>
    </div>

    <div x-show="viewMode === 'desktop' || inFrame" class="min-h-screen flex">
        {{-- Rustige, matte Antraciet Sidebar (#282b31) --}}
        <aside class="hidden lg:flex lg:flex-col w-[244px] bg-[#282b31] shrink-0 no-print text-white select-none">
            {{-- Brand Lockup --}}
            <div class="h-16 px-5 flex items-center border-b border-white/[0.07]">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <svg class="w-8 h-5 shrink-0" viewBox="0 0 110 72" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <polygon points="4,4 38,4 38,38 21,21 4,38" fill="#FFFFFF" fill-opacity="0.88"/>
                        <polygon points="4,38 21,21 38,38 21,55" fill="#3ec916"/>
                        <polygon points="13,38 21,30 29,38 21,46" fill="#282b31"/>
                        <polygon points="21,49 27,55 18,64 12,58" fill="#3ec916"/>
                        <polygon points="38,38 55,21 55,34 45,44 55,54 72,37 72,48 55,65 38,48" fill="#afc5d2"/>
                        <polygon points="38,38 55,55 72,38 72,68 38,68" fill="#3ec916"/>
                        <polygon points="45,38 55,28 65,38 55,48" fill="#282b31"/>
                        <polygon points="72,4 106,4 106,38 89,21 72,38" fill="#FFFFFF" fill-opacity="0.88"/>
                        <polygon points="72,38 89,21 106,38 89,55" fill="#3ec916"/>
                        <polygon points="81,38 89,30 97,38 89,46" fill="#282b31"/>
                    </svg>
                    <div class="font-display text-[12px] font-bold tracking-wider text-white leading-none">
                        GLAS<span class="italic text-[#3ec916]">CENTRALE</span>NOORD
                    </div>
                </a>
            </div>

            {{-- Primary Navigation (6 rustige items) --}}
            <nav id="gcn-nav-list" class="flex-1 px-3 py-5 space-y-1 overflow-y-auto">
                @foreach($nav as [$route, $match, $label, $icon, $badge])
                    @php $active = request()->routeIs($match); @endphp
                    <a href="{{ route($route) }}"
                       class="group relative flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[13.5px] transition {{ $active ? 'bg-white/[0.10] text-white font-semibold' : 'text-zinc-400 hover:bg-white/[0.05] hover:text-zinc-100 font-medium' }}">
                        @if($active)
                            <span class="absolute left-0 top-3 bottom-3 w-[3px] rounded-r-full bg-[#3ec916]"></span>
                        @endif
                        <span class="flex items-center gap-3">
                            <svg class="w-[18px] h-[18px] shrink-0 {{ $active ? 'text-[#3ec916]' : 'text-zinc-500 group-hover:text-zinc-300' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
                            </svg>
                            <span>{{ $label }}</span>
                        </span>
                        @if($badge)
                            <span class="text-[11px] font-medium tabular-nums {{ $active ? 'text-zinc-200' : 'text-zinc-500' }}">{{ $badge }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            {{-- Subtiele footer: Gebruiker + stille sync-status --}}
            <div class="p-3.5 border-t border-white/[0.07] space-y-3">
                @if(isset($activeUser) && isset($allRoleUsers))
                    <form action="{{ route('role.switch') }}" method="POST" data-sync>
                        @csrf
                        <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl bg-white/[0.05]">
                            <span class="w-7 h-7 rounded-lg bg-[#373a41] text-[#afc5d2] font-display text-[11px] font-bold flex items-center justify-center shrink-0">
                                {{ $activeUser->avatar_initials ?: 'GN' }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <select name="user_id" onchange="this.form.submit()" aria-label="Gebruiker"
                                        class="w-full !bg-transparent !border-0 !shadow-none !min-h-0 !p-0 !rounded-none text-xs font-medium text-zinc-200 focus:!ring-0 cursor-pointer">
                                    @foreach($allRoleUsers as $u)
                                        <option value="{{ $u->id }}" class="text-[#23262b] bg-white" @selected($activeUser->id === $u->id)>
                                            {{ $u->name }} ({{ $u->roleLabel() }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </form>
                @endif

                <a id="gcn-robaws-pill" href="{{ route('robaws.index') }}" class="px-2.5 py-1 rounded-lg hover:bg-white/[0.04] flex items-center justify-between text-[11px] text-zinc-500 hover:text-zinc-300 transition">
                    <span class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full {{ $counts['sync_errors'] > 0 ? 'bg-amber-400' : 'bg-[#3ec916]/80' }}"></span>
                        <span>Robaws sync</span>
                    </span>
                    <span class="{{ $counts['sync_errors'] > 0 ? 'text-amber-300 font-medium' : '' }}">
                        {{ $counts['sync_errors'] > 0 ? $counts['sync_errors'].' fout' : 'Synchroon' }}
                    </span>
                </a>
            </div>
        </aside>

        {{-- Mobile Drawer --}}
        <div x-show="mobileNavOpen" x-cloak class="fixed inset-0 z-50 lg:hidden no-print">
            <div class="fixed inset-0 bg-black/45" @click="mobileNavOpen = false"></div>
            <div class="fixed inset-y-0 left-0 w-60 bg-[#282b31] text-white p-4 flex flex-col justify-between shadow-xl">
                <div class="space-y-4">
                    <div class="flex items-center justify-between px-2 pt-1 pb-3 border-b border-white/10">
                        <span class="font-display text-xs font-bold tracking-wider">GLAS<span class="italic text-[#3ec916]">CENTRALE</span>NOORD</span>
                        <button @click="mobileNavOpen = false" class="p-1.5 text-zinc-400 hover:text-white">✕</button>
                    </div>
                    <nav class="space-y-1">
                        @foreach($nav as [$route, $match, $label, $icon, $badge])
                            <a href="{{ route($route) }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs($match) ? 'bg-white/10 text-white font-semibold' : 'text-zinc-300' }}">
                                <span>{{ $label }}</span>
                                @if($badge)<span class="text-xs text-zinc-400">{{ $badge }}</span>@endif
                            </a>
                        @endforeach
                    </nav>
                </div>
                @if(isset($activeUser) && isset($allRoleUsers))
                    <form action="{{ route('role.switch') }}" method="POST" class="pt-3 border-t border-white/10">
                        @csrf
                        <label class="block text-[11px] text-zinc-400 px-2 mb-1">Actieve medewerker / rol</label>
                        <select name="user_id" onchange="this.form.submit()" class="w-full !bg-[#373a41] !border-white/10 !text-white text-xs px-3 py-2 rounded-xl">
                            @foreach($allRoleUsers as $u)
                                <option value="{{ $u->id }}" class="text-[#23262b] bg-white" @selected($activeUser->id === $u->id)>
                                    {{ $u->name }} ({{ $u->roleLabel() }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>
        </div>

        {{-- Spotlight Command Modal (⌘K) --}}
        <div x-show="cmdOpen" x-cloak x-transition.opacity.duration.150ms class="fixed inset-0 z-50 flex items-start justify-center pt-20 px-4 no-print">
            <div class="fixed inset-0 bg-black/35 backdrop-blur-[1px]" @click="cmdOpen = false"></div>
            <div class="relative w-full max-w-lg bg-white rounded-2xl border border-[#e3e6ea] shadow-xl overflow-hidden z-10">
                <div class="px-4 py-3 border-b border-[#e3e6ea] flex items-center gap-3">
                    <svg class="w-4 h-4 text-gcn-muted shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" x-ref="cmdInput" x-model="cmdQuery" placeholder="Zoek op klant, nummer of plaats..."
                           class="w-full !border-0 !shadow-none !min-h-0 !p-0 text-sm focus:!ring-0">
                    <button type="button" @click="cmdOpen = false" class="text-[11px] font-medium px-2 py-0.5 rounded bg-[#f6f7f9] text-gcn-muted">ESC</button>
                </div>
                <div class="max-h-80 overflow-y-auto p-2">
                    @foreach($searchProjects as $sp)
                        @php $qStr = strtolower($sp->calculation_number.' '.$sp->title.' '.($sp->customer->name ?? '').' '.$sp->site_city); @endphp
                        <a href="{{ route('projects.show', $sp) }}"
                           x-show="!cmdQuery || '{{ addslashes($qStr) }}'.includes(cmdQuery.toLowerCase())"
                           class="flex items-center justify-between px-3 py-2.5 rounded-xl hover:bg-[#f6f7f9] transition">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-gcn-ink">{{ $sp->customer->name ?? $sp->title }} <span class="text-xs font-normal text-gcn-muted">· {{ $sp->calculation_number }}</span></div>
                                <div class="text-xs text-gcn-muted truncate">{{ $sp->title }} · {{ $sp->site_city }}</div>
                            </div>
                            <span class="fi-badge fi-badge-info">{{ $sp->statusMeta()['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Main Content Area --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header id="gcn-header-bar" class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur-xs border-b border-[#e3e6ea] px-4 lg:px-10 flex items-center justify-between gap-4 no-print">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="mobileNavOpen = true" class="lg:hidden p-2 -ml-2 rounded-lg text-gcn-slate hover:bg-[#f6f7f9]" aria-label="Menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1 class="font-display text-lg font-semibold text-gcn-ink truncate">@yield('header', 'Dashboard')</h1>
                </div>

                <div class="flex items-center gap-2.5">
                    @yield('header_actions')

                    {{-- 1-Klik Desktop / Mobiel Weergave-knop voor klantdemo --}}
                    <div x-show="!inFrame" class="hidden md:inline-flex fi-tabs !p-0.5">
                        <button type="button" @click="switchToDesktop()" class="fi-tabs-item fi-tabs-item-active !py-1 !px-2.5 !text-xs" title="Desktopweergave">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path stroke-linecap="round" d="M8 20h8M12 16v4"/></svg>
                            <span>Desktop</span>
                        </button>
                        <button type="button" @click="switchToMobile()" class="fi-tabs-item !py-1 !px-2.5 !text-xs" title="Wissel naar mobiele telefoonweergave">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2.5"/><path stroke-linecap="round" d="M11 18h2"/></svg>
                            <span>Mobiel</span>
                        </button>
                    </div>

                    <button type="button" @click="openCmd()" class="hidden sm:inline-flex items-center gap-2.5 px-3 py-1.5 rounded-lg bg-[#f6f7f9] border border-[#e3e6ea] hover:border-[#c5d3dc] text-xs text-gcn-muted hover:text-gcn-ink transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Zoeken</span>
                        <kbd class="text-[10px] opacity-70">⌘K</kbd>
                    </button>
                </div>
            </header>

            <main id="gcn-main-view" class="flex-1 px-4 lg:px-10 py-8">
                <div class="max-w-6xl mx-auto space-y-7">
                    @if(session('status'))
                        <div class="fi-section px-4 py-3 text-sm text-[#236e0f] bg-[#f1f8ef] border-[#d3ecd0] flex items-center justify-between no-print" x-data="{ s: true }" x-show="s">
                            <span>{{ session('status') }}</span>
                            <button type="button" @click="s = false" class="text-xs opacity-60 hover:opacity-100 cursor-pointer">✕</button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="fi-section px-4 py-3.5 text-sm text-[#b8322f] bg-[#fbecec] border-red-200 space-y-1 no-print">
                            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>
</body>
</html>
