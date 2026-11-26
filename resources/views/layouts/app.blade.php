<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Glas Centrale Noord') — Bedrijfsapp</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gcn-canvas text-gcn-slate antialiased" x-data="{ mobileNavOpen: false }">
    @php
        $navGroups = [
            'Bedrijfsproces' => [
                ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Overzicht', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                ['route' => 'projects.index', 'match' => 'projects.*', 'label' => 'Calculatie & Opname', 'icon' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
                ['route' => 'orders.index', 'match' => 'orders.*', 'label' => 'Werkvoorb. & Bestellen', 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
                ['route' => 'planning.index', 'match' => 'planning.*', 'label' => 'Personeelsplanning', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                ['route' => 'execution.index', 'match' => 'execution.*', 'label' => 'Uitvoering (Werkpakket)', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
            ],
            'Koppeling & Beheer' => [
                ['route' => 'ai.index', 'match' => 'ai.*', 'label' => 'AI met Controle', 'icon' => 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z'],
                ['route' => 'robaws.index', 'match' => 'robaws.*', 'label' => 'Robaws Koppeling', 'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
                ['route' => 'settings.index', 'match' => 'settings.*', 'label' => 'Beheer & Prijslijsten', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
            ],
        ];
    @endphp

    <div class="min-h-screen flex">
        {{-- Rustige, warme Sidebar in Apple / Glas Centrale Noord stijl --}}
        <aside class="hidden lg:flex lg:flex-col lg:w-64 bg-gcn-surface border-r border-gcn-border/80 shrink-0 no-print">
            <div class="h-16 px-6 flex items-center border-b border-gcn-border/70">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                    <svg class="w-9 h-7 shrink-0" viewBox="0 0 110 72" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <polygon points="4,4 38,4 38,38 21,21 4,38" fill="#1d1d1f"/>
                        <polygon points="4,38 21,21 38,38 21,55" fill="#3ec916"/>
                        <polygon points="13,38 21,30 29,38 21,46" fill="#ffffff"/>
                        <polygon points="21,49 27,55 18,64 12,58" fill="#3ec916"/>
                        <polygon points="38,38 55,21 55,34 45,44 55,54 72,37 72,48 55,65 38,48" fill="#1d1d1f"/>
                        <polygon points="38,38 55,55 72,38 72,68 38,68" fill="#3ec916"/>
                        <polygon points="45,38 55,28 65,38 55,48" fill="#ffffff"/>
                        <polygon points="72,4 106,4 106,38 89,21 72,38" fill="#1d1d1f"/>
                        <polygon points="72,38 89,21 106,38 89,55" fill="#3ec916"/>
                        <polygon points="81,38 89,30 97,38 89,46" fill="#ffffff"/>
                    </svg>
                    <div class="text-[12.5px] font-bold tracking-wide text-gcn-slate leading-none">
                        GLAS<span class="italic text-gcn-green">CENTRALE</span>NOORD
                    </div>
                </a>
            </div>

            <nav class="flex-1 px-3.5 py-6 space-y-7 overflow-y-auto">
                @foreach($navGroups as $groupName => $items)
                    <div>
                        <div class="px-3.5 mb-2 text-[10.5px] font-semibold uppercase tracking-wider text-gcn-muted/75">
                            {{ $groupName }}
                        </div>
                        <div class="space-y-1">
                            @foreach($items as $item)
                                @php $active = request()->routeIs($item['match']); @endphp
                                <a href="{{ route($item['route']) }}"
                                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] transition-all duration-150 {{ $active ? 'bg-gcn-green-soft text-gcn-green-darker font-semibold shadow-[0_1px_2px_rgba(28,25,23,0.04)]' : 'text-gcn-slate-light hover:bg-gcn-canvas hover:text-gcn-slate font-medium' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ $active ? 'text-gcn-green-dark' : 'text-gcn-muted' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                                    </svg>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="px-6 py-4 border-t border-gcn-border/70 text-[11px] text-gcn-muted flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-gcn-green"></span>
                    Robaws gekoppeld
                </span>
                <span>Kantoor & Mobiel</span>
            </div>
        </aside>

        {{-- Mobiele navigatie (tablet & telefoon) --}}
        <div x-show="mobileNavOpen" x-cloak class="fixed inset-0 z-50 lg:hidden no-print">
            <div class="fixed inset-0 bg-gcn-slate/25 backdrop-blur-xs" @click="mobileNavOpen = false"></div>
            <div class="fixed inset-y-0 left-0 w-68 bg-gcn-surface shadow-2xl flex flex-col">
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
                                       class="block px-3.5 py-2.5 rounded-xl text-sm transition {{ $active ? 'bg-gcn-green-soft text-gcn-green-darker font-semibold' : 'text-gcn-slate-light hover:bg-gcn-canvas' }}">
                                        {{ $item['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>
            </div>
        </div>

        {{-- Hoofdkolom --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 h-16 bg-gcn-canvas/80 backdrop-blur-md border-b border-gcn-border/75 px-5 lg:px-10 flex items-center justify-between gap-4 no-print">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="mobileNavOpen = true" class="lg:hidden p-2 rounded-xl text-gcn-slate hover:bg-white/80 transition" aria-label="Menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <h1 class="text-[15px] font-semibold text-gcn-slate truncate">@yield('header', 'Overzicht')</h1>
                </div>

                {{-- Rol per functie (§9) --}}
                <form action="{{ route('role.switch') }}" method="POST" class="flex items-center gap-2.5 shrink-0">
                    @csrf
                    <span class="hidden sm:inline-flex w-7 h-7 rounded-full bg-gcn-green-soft border border-gcn-green-border/70 text-gcn-green-darker text-xs font-semibold items-center justify-center">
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
            </header>

            <main class="flex-1 px-5 lg:px-10 py-7 lg:py-9">
                <div class="max-w-6xl mx-auto space-y-7">
                    @if(session('status'))
                        <div class="flex items-center gap-3 px-4 py-3.5 rounded-2xl bg-gcn-green-soft/90 border border-gcn-green-border text-gcn-green-darker text-sm shadow-[0_1px_2px_rgba(28,25,23,0.03)] no-print">
                            <span class="w-2 h-2 rounded-full bg-gcn-green shrink-0"></span>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="px-4 py-3.5 rounded-2xl bg-red-50/90 border border-red-200/80 text-red-800 text-sm space-y-1 shadow-[0_1px_2px_rgba(28,25,23,0.03)] no-print">
                            <div class="font-semibold">Actie geblokkeerd door bedrijfsregel:</div>
                            <ul class="list-disc pl-4 space-y-0.5 text-xs">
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
