@extends('layouts.app')

@section('title', 'Overview Dashboard')
@section('breadcrumb', 'Overview')

@section('content')
<div class="space-y-6">

    <!-- Page Heading -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold tracking-widest uppercase text-slate-400 mb-1">
                {{ strtoupper(now()->translatedFormat('l, d F Y')) }}
            </p>
            <h1 class="text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight font-display">
                Selamat datang, {{ $user->name }} <span class="text-teal-600">✦</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                @if ($user->isOwner())
                    Pantau kinerja penanganan pelanggan dari seluruh cabang bisnis dalam satu dashboard pusat.
                @elseif ($user->isBranchManager())
                    Kelola antrean pesan dan penugasan agen untuk {{ $user->branch->name ?? 'cabang Anda' }}.
                @else
                    Tinjau dan tangani percakapan pelanggan yang ditugaskan ke Anda di {{ $user->branch->name ?? 'cabang' }}.
                @endif
            </p>
        </div>
        <div>
            <a href="{{ route('inbox.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-teal-600 hover:bg-teal-700 active:bg-teal-800 text-white text-xs font-bold rounded-xl shadow-md shadow-teal-600/20 transition cursor-pointer">
                <span>＋</span>
                <span>Buat Percakapan Baru</span>
            </a>
        </div>
    </div>

    <!-- Metric Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <!-- Open Card -->
        <a href="{{ route('inbox.index', ['status' => 'open']) }}"
           title="Buka percakapan Terbuka"
           class="group bg-white border border-slate-200/90 hover:border-teal-400 hover:shadow-md hover:-translate-y-0.5 rounded-2xl p-4 shadow-sm relative overflow-hidden transition-all duration-200 block cursor-pointer">
            <div class="flex items-center justify-between text-slate-500 text-xs mb-2">
                <span class="font-semibold group-hover:text-teal-700 transition-colors">Terbuka</span>
                <span class="w-6 h-6 rounded-lg bg-teal-50 text-teal-600 group-hover:bg-teal-600 group-hover:text-white transition-colors grid place-items-center text-xs font-bold">✉</span>
            </div>
            <strong class="text-2xl font-black text-slate-900 group-hover:text-teal-900 font-display block transition-colors">{{ $openCount }}</strong>
            <div class="text-[10px] text-teal-700 font-semibold mt-1 flex items-center justify-between">
                <span>Percakapan aktif</span>
                <span class="text-teal-500 opacity-0 group-hover:opacity-100 transition-opacity font-bold">&rarr;</span>
            </div>
        </a>

        <!-- Pending Card -->
        <a href="{{ route('inbox.index', ['status' => 'pending']) }}"
           title="Buka percakapan Menunggu"
           class="group bg-white border border-slate-200/90 hover:border-indigo-400 hover:shadow-md hover:-translate-y-0.5 rounded-2xl p-4 shadow-sm relative overflow-hidden transition-all duration-200 block cursor-pointer">
            <div class="flex items-center justify-between text-slate-500 text-xs mb-2">
                <span class="font-semibold group-hover:text-indigo-700 transition-colors">Menunggu</span>
                <span class="w-6 h-6 rounded-lg bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition-colors grid place-items-center text-xs font-bold">◷</span>
            </div>
            <strong class="text-2xl font-black text-slate-900 group-hover:text-indigo-900 font-display block transition-colors">{{ $pendingCount }}</strong>
            <div class="text-[10px] text-indigo-700 font-semibold mt-1 flex items-center justify-between">
                <span>Menunggu respon/tindak lanjut</span>
                <span class="text-indigo-500 opacity-0 group-hover:opacity-100 transition-opacity font-bold">&rarr;</span>
            </div>
        </a>

        <!-- Unassigned Card -->
        <a href="{{ route('inbox.index', ['status' => 'unassigned']) }}"
           title="Buka percakapan Belum Ditugaskan"
           class="group bg-white border border-slate-200/90 hover:border-amber-400 hover:shadow-md hover:-translate-y-0.5 rounded-2xl p-4 shadow-sm relative overflow-hidden transition-all duration-200 block cursor-pointer">
            <div class="flex items-center justify-between text-slate-500 text-xs mb-2">
                <span class="font-semibold group-hover:text-amber-700 transition-colors">Belum Ditugaskan</span>
                <span class="w-6 h-6 rounded-lg bg-amber-50 text-amber-600 group-hover:bg-amber-600 group-hover:text-white transition-colors grid place-items-center text-xs font-bold">⚠</span>
            </div>
            <strong class="text-2xl font-black text-amber-600 group-hover:text-amber-700 font-display block transition-colors">{{ $unassignedCount }}</strong>
            <div class="text-[10px] text-amber-700 font-semibold mt-1 flex items-center justify-between">
                <span>Perlu ditugaskan ke agen</span>
                <span class="text-amber-500 opacity-0 group-hover:opacity-100 transition-opacity font-bold">&rarr;</span>
            </div>
        </a>

        <!-- Resolved Card -->
        <a href="{{ route('inbox.index', ['status' => 'resolved']) }}"
           title="Buka percakapan Selesai"
           class="group bg-white border border-slate-200/90 hover:border-emerald-400 hover:shadow-md hover:-translate-y-0.5 rounded-2xl p-4 shadow-sm relative overflow-hidden transition-all duration-200 block cursor-pointer">
            <div class="flex items-center justify-between text-slate-500 text-xs mb-2">
                <span class="font-semibold group-hover:text-emerald-700 transition-colors">Selesai</span>
                <span class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition-colors grid place-items-center text-xs font-bold">✓</span>
            </div>
            <strong class="text-2xl font-black text-slate-900 group-hover:text-emerald-900 font-display block transition-colors">{{ $resolvedCount }}</strong>
            <div class="text-[10px] text-emerald-700 font-semibold mt-1 flex items-center justify-between">
                <span>Berhasil ditangani</span>
                <span class="text-emerald-500 opacity-0 group-hover:opacity-100 transition-opacity font-bold">&rarr;</span>
            </div>
        </a>

        <!-- Avg First Response Time -->
        <a href="{{ route('reports.index') }}"
           title="Buka Laporan & Metrik Respons"
           class="col-span-2 lg:col-span-1 group bg-white border border-slate-200/90 hover:border-purple-400 hover:shadow-md hover:-translate-y-0.5 rounded-2xl p-4 shadow-sm relative overflow-hidden transition-all duration-200 block cursor-pointer">
            <div class="flex items-center justify-between text-slate-500 text-xs mb-2">
                <span class="font-semibold group-hover:text-purple-700 transition-colors">Rata-rata Respons</span>
                <span class="w-6 h-6 rounded-lg bg-purple-50 text-purple-600 group-hover:bg-purple-600 group-hover:text-white transition-colors grid place-items-center text-xs font-bold">⏱</span>
            </div>
            <strong class="text-2xl font-black text-slate-900 group-hover:text-purple-900 font-display block transition-colors">
                @if ($avgResponseMinutes !== null)
                    {{ $avgResponseMinutes }} <small class="text-xs font-medium text-slate-400">menit</small>
                @else
                    <span class="text-sm font-semibold text-slate-400">Belum cukup data</span>
                @endif
            </strong>
            <div class="text-[10px] text-purple-700 font-semibold mt-1 flex items-center justify-between">
                <span>Waktu respons pertama</span>
                <span class="text-purple-500 opacity-0 group-hover:opacity-100 transition-opacity font-bold">&rarr;</span>
            </div>
        </a>
    </div>

    <!-- Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Inbox Need Attention (2 Columns on large) -->
        <div class="lg:col-span-2 bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900 font-display">Inbox Perlu Ditangani</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Percakapan terbaru dari antrean layanan</p>
                </div>
                <a href="{{ route('inbox.index') }}" class="text-xs font-bold text-teal-700 hover:text-teal-900 transition flex items-center gap-1">
                    Lihat Semua Inbox &rarr;
                </a>
            </div>

            @if ($recentConversations->isEmpty())
                <div class="py-12 text-center">
                    <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 grid place-items-center mx-auto mb-3 text-lg font-bold">
                        ✉
                    </div>
                    <strong class="block text-sm font-bold text-slate-700">Belum ada percakapan</strong>
                    <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                        Percakapan yang masuk dari kontak simulasi atau dibuat lewat form akan muncul di sini.
                    </p>
                    <a href="{{ route('inbox.create') }}" class="inline-block mt-4 text-xs font-bold text-teal-600 hover:underline">
                        ＋ Buat percakapan pertama
                    </a>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($recentConversations as $conv)
                        <a href="{{ route('inbox.show', $conv->id) }}" class="flex items-start gap-3.5 py-3 hover:bg-slate-50/70 p-2 rounded-xl transition group">
                            <!-- Avatar -->
                            <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-700 font-bold text-xs grid place-items-center flex-shrink-0 group-hover:bg-teal-100 group-hover:text-teal-800 transition">
                                {{ strtoupper(substr($conv->contact->name ?? 'P', 0, 2)) }}
                            </div>

                            <!-- Body -->
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <strong class="text-xs font-bold text-slate-800 group-hover:text-teal-700 truncate">
                                        {{ $conv->contact->name ?? 'Pelanggan' }}
                                    </strong>
                                    <span class="text-[10px] text-slate-400 whitespace-nowrap">
                                        {{ $conv->last_message_at ? $conv->last_message_at->diffForHumans() : $conv->updated_at->diffForHumans() }}
                                    </span>
                                </div>

                                <p class="text-xs text-slate-600 font-medium truncate mt-0.5">
                                    {{ $conv->subject }}
                                </p>

                                <div class="flex flex-wrap items-center gap-2 mt-1.5 text-[10px]">
                                    <!-- Status Badge -->
                                    <span class="px-2 py-0.5 rounded-full font-bold {{ $conv->status === 'open' ? 'bg-teal-50 text-teal-700' : ($conv->status === 'pending' ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700') }}">
                                        ● {{ $conv->status_label }}
                                    </span>

                                    <!-- Channel Badge -->
                                    <span class="px-2 py-0.5 rounded-full font-bold {{ $conv->channel->type === 'whatsapp' ? 'bg-emerald-50 text-emerald-700' : ($conv->channel->type === 'instagram' ? 'bg-pink-50 text-pink-700' : 'bg-blue-50 text-blue-700') }}">
                                        {{ $conv->channel->name ?? 'Simulasi' }}
                                    </span>

                                    <!-- Branch Badge -->
                                    <span class="text-slate-500 font-medium">
                                        {{ $conv->branch->name ?? 'Pusat' }}
                                    </span>

                                    <!-- Priority Badge -->
                                    @if ($conv->priority === 'urgent')
                                        <span class="px-1.5 py-0.2 rounded bg-rose-100 text-rose-700 font-bold">Mendesak</span>
                                    @elseif ($conv->priority === 'high')
                                        <span class="px-1.5 py-0.2 rounded bg-amber-100 text-amber-700 font-bold">Tinggi</span>
                                    @endif

                                    <!-- Assignee -->
                                    <span class="text-slate-400 ml-auto font-medium">
                                        {{ $conv->assignee ? 'Petugas: ' . $conv->assignee->name : ($conv->status === 'resolved' ? 'Selesai' : 'Belum Ditugaskan') }}
                                    </span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Right Column: Branch Summary & Recent Activity -->
        <div class="space-y-6">

            <!-- Branch Performance Summary -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900 font-display">Kondisi Cabang</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Beban antrean per outlet</p>
                    </div>
                    @if (auth()->user()->isOwner())
                        <a href="{{ route('branches.index') }}" class="text-xs font-bold text-teal-700 hover:text-teal-900 transition">
                            Kelola &rarr;
                        </a>
                    @endif
                </div>

                @if ($activeBranches->isEmpty())
                    <p class="text-xs text-slate-400 py-4 text-center">Belum ada data cabang aktif.</p>
                @else
                    <div class="space-y-3.5">
                        @foreach ($activeBranches as $branch)
                            @php
                                $total = $branch->total_conversations_count ?: 1;
                                $resolved = $total - $branch->active_conversations_count;
                                $rate = round(($resolved / $total) * 100);
                            @endphp
                            <div class="p-2.5 rounded-xl border border-slate-100 bg-slate-50/50">
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-md bg-teal-100 text-teal-800 font-mono font-bold text-[10px] grid place-items-center">
                                            {{ $branch->code }}
                                        </span>
                                        <strong class="text-slate-800 font-bold">{{ $branch->name }}</strong>
                                    </div>
                                    <span class="text-[11px] font-bold text-slate-600">
                                        {{ $branch->active_conversations_count }} aktif
                                    </span>
                                </div>
                                <div class="w-full bg-slate-200/70 h-1.5 rounded-full overflow-hidden">
                                    <div class="bg-teal-600 h-full rounded-full" style="width: {{ $rate }}%"></div>
                                </div>
                                <div class="flex justify-between text-[10px] text-slate-400 mt-1 font-medium">
                                    <span>Tingkat resolusi</span>
                                    <span>{{ $rate }}%</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Recent Operational Audit Log -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3 pb-3 border-b border-slate-100">
                    <h2 class="text-sm font-extrabold text-slate-900 font-display">Aktivitas Tim</h2>
                    <span class="text-[10px] text-slate-400 font-medium">Audit Trail</span>
                </div>

                @if ($recentActivities->isEmpty())
                    <p class="text-xs text-slate-400 py-3 text-center">Belum ada aktivitas tercatat.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($recentActivities as $act)
                            <div class="text-xs text-slate-600 flex items-start gap-2">
                                <span class="text-teal-600 font-bold mt-0.5">•</span>
                                <div class="min-w-0">
                                    <strong class="text-slate-800 font-bold">{{ $act->actor->name ?? 'Sistem' }}</strong>
                                    <span class="text-slate-500">
                                        @if ($act->action === 'message_sent')
                                            mengirim balasan pada percakapan #{{ $act->entity_id }}
                                        @elseif ($act->action === 'internal_note_added')
                                            menambahkan catatan internal #{{ $act->entity_id }}
                                        @elseif ($act->action === 'status_updated')
                                            memperbarui status #{{ $act->entity_id }}
                                        @elseif ($act->action === 'claimed_by_agent')
                                            mengambil percakapan #{{ $act->entity_id }}
                                        @elseif ($act->action === 'assigned_updated')
                                            menugaskan percakapan #{{ $act->entity_id }}
                                        @else
                                            melakukan tindakan {{ $act->action }}
                                        @endif
                                    </span>
                                    <span class="block text-[10px] text-slate-400 mt-0.5">
                                        {{ $act->created_at->diffForHumans() }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

    </div>

</div>
@endsection
