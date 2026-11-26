<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Glas Centrale Noord')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gcn-canvas text-gcn-slate antialiased" x-data="{ mobileNavOpen: false }">
    @php
        $nav = [
            ['dashboard', 'dashboard', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
            ['projects.index', 'projects.*', 'Projecten', 'M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z'],
            ['orders.index', 'orders.*', 'Bestellingen', 'M20 7l-8-4-8 4m16 0v10l-8 4m8-14l-8 4m0 10L4 17V7m8 4v10'],
            ['planning.index', 'planning.*', 'Planning', 'M8 7V3m8 4V3M5 11h14M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z'],
            ['execution.index', 'execution.*', 'Uitvoering', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['ai.index', 'ai.*', 'AI', 'M12 3v2m0 14v2M3 12h2m14 0h2m-4.5-6.5l-1.5 1.5m-8 8l-1.5 1.5m0-11l1.5 1.5m8 8l1.5 1.5M12 8a4 4 0 100 8 4 4 0 000-8z'],
            ['robaws.index', 'robaws.*', 'Robaws', 'M4 4v5h5m11 11v-5h-5M5.6 9A8 8 0 0119 8m-.6 7A8 8 0 015 16'],
            ['settings.index', 'settings.*', 'Beheer', 'M12 15a3 3 0 100-6 3 3 0 000 6zm7.4-3a7.4 7.4 0 00-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 00-2-1.2L14.5 3h-4l-.4 2.6a7 7 0 00-2 1.2l-2.4-1-2 3.4 2 1.6a7.400 7.400 0 000 2.400l-2 1.600 2 3.400 2.400-1a7 7 0 002 1.200l.4 2.600h4l.4-2.600a7 7 0 002-1.200l2.400 1 2-3.400-2-1.600c.1-.4.1-.8.1-1.200z'],
        ];
    @endphp

    <div class="min-h-screen flex">
        <aside class="hidden lg:flex lg:flex-col w-56 bg-white border-r border-zinc-200 shrink-0 no-print">
            <a href="{{ route('dashboard') }}" class="h-16 px-5 flex items-center border-b border-zinc-100 text-[12.5px] font-bold tracking-wide text-zinc-900">
                GLAS<span class="italic text-gcn-green-dark">CENTRALE</span>NOORD
            </a>
            <nav class="flex-1 p-3 space-y-0.5">
                @foreach($nav as [$route, $match, $label, $icon])
                    @php $active = request()->routeIs($match); @endphp
                    <a href="{{ route($route) }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition {{ $active ? 'bg-gcn-green-soft text-gcn-green-darker font-semibold' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 {{ $active ? 'text-gcn-green-dark' : 'text-zinc-400' }}" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </aside>

        <div x-show="mobileNavOpen" x-cloak class="fixed inset-0 z-50 lg:hidden no-print">
            <div class="fixed inset-0 bg-zinc-900/30" @click="mobileNavOpen = false"></div>
            <div class="fixed inset-y-0 left-0 w-56 bg-white p-3 space-y-0.5">
                @foreach($nav as [$route, $match, $label, $icon])
                    <a href="{{ route($route) }}" class="block px-3 py-2 rounded-lg text-sm {{ request()->routeIs($match) ? 'bg-gcn-green-soft text-gcn-green-darker font-semibold' : 'text-zinc-600' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="h-16 bg-white border-b border-zinc-200 px-4 lg:px-10 flex items-center justify-between no-print">
                <div class="flex items-center gap-3">
                    <button @click="mobileNavOpen = true" class="lg:hidden p-2 -ml-2 text-zinc-600" aria-label="Menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1 class="text-base font-semibold text-zinc-900">@yield('header', 'Dashboard')</h1>
                </div>
                @if(isset($activeUser) && isset($allRoleUsers))
                    <form action="{{ route('role.switch') }}" method="POST">
                        @csrf
                        <select name="user_id" onchange="this.form.submit()" aria-label="Gebruiker" class="text-xs px-2.5 py-1.5 cursor-pointer">
                            @foreach($allRoleUsers as $u)
                                <option value="{{ $u->id }}" @selected($activeUser->id === $u->id)>{{ $u->name }} ({{ $u->roleLabel() }})</option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </header>

            <main class="flex-1 px-4 lg:px-10 py-8">
                <div class="max-w-5xl mx-auto space-y-6">
                    @if(session('status'))
                        <div class="fi-section px-4 py-3 text-sm text-gcn-green-darker border-l-4 border-l-gcn-green-dark no-print">{{ session('status') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="fi-section px-4 py-3 text-sm text-red-800 border-l-4 border-l-red-600 no-print">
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
