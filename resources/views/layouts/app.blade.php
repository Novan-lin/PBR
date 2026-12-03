<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — OmniDesk Service Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f7f9fc] text-slate-800 antialiased font-sans selection:bg-teal-500 selection:text-white" x-data="{ mobileSidebarOpen: false }">
    <div class="min-h-screen flex">

        <!-- Mobile Sidebar Overlay Backdrop -->
        <div x-show="mobileSidebarOpen" x-cloak
            @click="mobileSidebarOpen = false"
            class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 lg:hidden transition-opacity">
        </div>

        <!-- Sidebar Navigation -->
        <aside :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="w-64 bg-white border-r border-slate-200/90 flex flex-col fixed inset-y-0 left-0 z-50 transition-transform duration-200 ease-in-out">
            
            <!-- Brand -->
            <div class="p-5 pb-4 flex items-center justify-between border-b border-slate-100">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-teal-600 text-white font-extrabold text-xl shadow-md shadow-teal-600/25 grid place-items-center -rotate-6">
                        O
                    </div>
                    <div>
                        <strong class="block font-black text-slate-900 text-lg tracking-tight font-display leading-tight">OmniDesk</strong>
                        <span class="block text-[9px] uppercase tracking-widest text-slate-400 font-bold">Service Hub</span>
                    </div>
                </a>
                <button @click="mobileSidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-600 p-1">
                    ✕
                </button>
            </div>

            <!-- Workspace Context Switcher -->
            <div class="px-4 pt-3.5 pb-2">
                <div class="border border-slate-200/80 rounded-xl p-2.5 bg-slate-50/70 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-teal-100 text-teal-800 font-bold text-xs grid place-items-center">
                        {{ strtoupper(substr(auth()->user()->organization->name ?? 'O', 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="block text-[9px] text-slate-400 font-semibold uppercase tracking-wider">Workspace</span>
                        <strong class="block text-xs font-bold text-slate-800 truncate">{{ auth()->user()->organization->name ?? 'OmniDesk' }}</strong>
                    </div>
                    <span class="text-[10px] px-1.5 py-0.5 rounded font-mono font-semibold {{ auth()->user()->isOwner() ? 'bg-amber-100 text-amber-800' : (auth()->user()->isBranchManager() ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800') }}">
                        {{ auth()->user()->isOwner() ? 'Pusat' : (auth()->user()->branch->code ?? 'Cabang') }}
                    </span>
                </div>
            </div>

            <!-- Nav Links -->
            <nav class="flex-1 overflow-y-auto px-3 py-2 space-y-0.5 custom-scrollbar" aria-label="Navigasi Utama">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase px-3 pt-2 pb-1.5">WORKSPACE</p>

                <a href="{{ route('dashboard') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-teal-50 text-teal-800 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="text-base opacity-80">⌂</span>
                    <span>Overview</span>
                </a>

                <a href="{{ route('inbox.index') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('inbox.*') ? 'bg-teal-50 text-teal-800 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <div class="flex items-center gap-3">
                        <span class="text-base opacity-80">▣</span>
                        <span>Inbox</span>
                    </div>
                    <span class="text-[10px] px-2 py-0.5 rounded-full font-bold bg-rose-100 text-rose-700">
                        {{ \App\Models\Conversation::forUser(auth()->user())->whereIn('status', ['open', 'pending'])->whereNull('assigned_to')->count() }}
                    </span>
                </a>

                <a href="{{ route('contacts.index') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('contacts.*') ? 'bg-teal-50 text-teal-800 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="text-base opacity-80">🗂</span>
                    <span>Kontak Pelanggan</span>
                </a>

                @if (auth()->user()->isOwner())
                    <a href="{{ route('branches.index') }}"
                        class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('branches.*') ? 'bg-teal-50 text-teal-800 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <span class="text-base opacity-80">⌘</span>
                        <span>Cabang</span>
                    </a>

                    <a href="{{ route('team.index') }}"
                        class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('team.*') ? 'bg-teal-50 text-teal-800 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <span class="text-base opacity-80">👥</span>
                        <span>Tim &amp; Peran</span>
                    </a>
                @endif

                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase px-3 pt-4 pb-1.5">OPERASIONAL</p>

                <a href="{{ route('reports.index') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('reports.*') ? 'bg-teal-50 text-teal-800 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="text-base opacity-80">◒</span>
                    <span>Laporan &amp; Metrik</span>
                </a>

                <a href="{{ route('settings.index') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('settings.*') ? 'bg-teal-50 text-teal-800 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="text-base opacity-80">⚙</span>
                    <span>Pengaturan &amp; Kanal</span>
                </a>
            </nav>

            <!-- Sidebar Bottom / User Mini Profile -->
            <div class="p-3 border-t border-slate-100 bg-white">
                <!-- Simulation Info Note -->
                <div class="mb-2 p-2 rounded-lg bg-amber-50/70 border border-amber-200/60 text-[10px] text-amber-800 leading-tight">
                    <span class="font-bold">Mode Simulasi:</span> Balasan tersimpan internal di OmniDesk.
                </div>

                <div class="flex items-center justify-between p-2 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-slate-800 text-teal-400 font-bold text-xs grid place-items-center flex-shrink-0">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </div>
                        <div class="min-w-0">
                            <strong class="block text-xs font-bold text-slate-800 truncate">{{ auth()->user()->name }}</strong>
                            <span class="block text-[10px] text-slate-500 capitalize">
                                {{ auth()->user()->isOwner() ? 'Admin Pusat' : (auth()->user()->isBranchManager() ? 'Manajer Cabang' : 'Agen CS') }}
                            </span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Keluar" class="p-1.5 text-slate-400 hover:text-rose-600 transition cursor-pointer">
                            <span class="text-sm font-bold">⎋</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 lg:ml-64 flex flex-col min-w-0">

            <!-- Topbar Header -->
            <header class="h-16 bg-white border-b border-slate-200/90 px-5 lg:px-8 flex items-center justify-between sticky top-0 z-30">
                <div class="flex items-center gap-3">
                    <button @click="mobileSidebarOpen = true" class="lg:hidden p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 cursor-pointer" aria-label="Buka Menu">
                        ☰
                    </button>
                    <div class="flex items-center gap-2 text-xs text-slate-400">
                        <span>Workspace</span>
                        <span class="text-slate-300">/</span>
                        <strong class="text-slate-800 font-bold">@yield('breadcrumb', 'Overview')</strong>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Simulation Mode Indicator Badge -->
                    <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Simulasi Aktif
                    </span>

                    <a href="{{ route('inbox.create') }}" class="px-3.5 py-1.5 bg-teal-600 hover:bg-teal-700 active:bg-teal-800 text-white text-xs font-bold rounded-lg shadow-sm shadow-teal-600/20 transition flex items-center gap-1.5 cursor-pointer">
                        <span>＋</span>
                        <span class="hidden sm:inline">Percakapan Baru</span>
                    </a>
                </div>
            </header>

            <!-- Alerts / Toast Messages -->
            <main class="flex-1 p-5 lg:p-8 max-w-7xl w-full mx-auto">
                @if (session('status'))
                    <div class="mb-6 p-4 rounded-xl bg-teal-50 border border-teal-200 text-xs text-teal-900 font-medium flex items-center justify-between shadow-xs">
                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-teal-600 text-white font-bold text-xs grid place-items-center">✓</span>
                            <span>{{ session('status') }}</span>
                        </div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-900 font-medium shadow-xs">
                        <div class="font-bold mb-1">Terjadi kesalahan pada tindakan Anda:</div>
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <!-- Footer -->
            <footer class="p-6 text-center text-xs text-slate-400 border-t border-slate-200/60 bg-white">
                OmniDesk MVP &bull; Workspace {{ auth()->user()->organization->name ?? 'Demo' }} &bull; Waktu server: {{ now()->translatedFormat('d M Y, H:i') }} WIB
            </footer>
        </div>
    </div>
</body>
</html>
