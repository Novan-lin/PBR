@extends('layouts.app')

@section('title', 'Laporan & Metrik Layanan')
@section('breadcrumb', 'Laporan & Metrik')

@section('content')
<div class="space-y-6">

    <!-- Top Heading -->
    <div>
        <h1 class="text-2xl font-black text-slate-900 font-display">Laporan &amp; Kinerja Layanan</h1>
        <p class="text-xs text-slate-500 mt-0.5">Analisis volume percakapan, kecepatan respons, dan rasio penyelesaian masalah cabang.</p>
    </div>

    <!-- Aggregate Overview Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('inbox.index') }}"
           title="Buka semua percakapan di Inbox"
           class="group bg-white border border-slate-200/90 hover:border-slate-400 hover:shadow-md hover:-translate-y-0.5 rounded-2xl p-4 shadow-sm transition-all duration-200 block cursor-pointer">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500 group-hover:text-slate-800 transition-colors mb-1">
                <span>Total Percakapan</span>
                <span class="text-slate-400 opacity-0 group-hover:opacity-100 transition-opacity font-bold">&rarr;</span>
            </div>
            <strong class="text-2xl font-black text-slate-900 font-display block">{{ $totalConversations }}</strong>
            <span class="text-[10px] text-slate-400">Diakumulasi dari seluruh kanal</span>
        </a>

        <a href="{{ route('inbox.index', ['status' => 'resolved']) }}"
           title="Buka percakapan Selesai di Inbox"
           class="group bg-white border border-slate-200/90 hover:border-emerald-400 hover:shadow-md hover:-translate-y-0.5 rounded-2xl p-4 shadow-sm transition-all duration-200 block cursor-pointer">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500 group-hover:text-emerald-700 transition-colors mb-1">
                <span>Status Selesai (Resolved)</span>
                <span class="text-emerald-500 opacity-0 group-hover:opacity-100 transition-opacity font-bold">&rarr;</span>
            </div>
            <strong class="text-2xl font-black text-emerald-600 font-display block">{{ $statusCounts['resolved'] }}</strong>
            <span class="text-[10px] text-emerald-700 font-semibold">
                {{ $totalConversations > 0 ? round(($statusCounts['resolved'] / $totalConversations) * 100, 1) : 0 }}% tingkat penyelesaian
            </span>
        </a>

        <a href="{{ route('inbox.index', ['status' => 'open']) }}"
           title="Buka percakapan Terbuka di Inbox"
           class="group bg-white border border-slate-200/90 hover:border-teal-400 hover:shadow-md hover:-translate-y-0.5 rounded-2xl p-4 shadow-sm transition-all duration-200 block cursor-pointer">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500 group-hover:text-teal-700 transition-colors mb-1">
                <span>Percakapan Terbuka</span>
                <span class="text-teal-500 opacity-0 group-hover:opacity-100 transition-opacity font-bold">&rarr;</span>
            </div>
            <strong class="text-2xl font-black text-teal-600 font-display block">{{ $statusCounts['open'] }}</strong>
            <span class="text-[10px] text-teal-700 font-semibold">Aktif membutuhkan penanganan</span>
        </a>

        <a href="{{ route('inbox.index', ['priority' => 'urgent']) }}"
           title="Buka percakapan Mendesak di Inbox"
           class="group bg-white border border-slate-200/90 hover:border-rose-400 hover:shadow-md hover:-translate-y-0.5 rounded-2xl p-4 shadow-sm transition-all duration-200 block cursor-pointer">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500 group-hover:text-rose-700 transition-colors mb-1">
                <span>Prioritas Mendesak (Urgent)</span>
                <span class="text-rose-500 opacity-0 group-hover:opacity-100 transition-opacity font-bold">&rarr;</span>
            </div>
            <strong class="text-2xl font-black text-rose-600 font-display block">{{ $priorityCounts['urgent'] }}</strong>
            <span class="text-[10px] text-rose-700 font-semibold">Membutuhkan eskalasi segera</span>
        </a>
    </div>

    <!-- 2 Column Breakdown: Channel Distribution & Priority Breakdown -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Channel Breakdown -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="pb-3 border-b border-slate-100">
                <h2 class="text-sm font-black text-slate-900 font-display">Distribusi Volume per Kanal</h2>
                <p class="text-xs text-slate-400 mt-0.5">Proporsi asal pesan pelanggan masuk</p>
            </div>

            <div class="space-y-3">
                @foreach ($channelStats as $ch)
                    <div>
                        <div class="flex justify-between text-xs font-bold text-slate-800 mb-1">
                            <span class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full {{ $ch['type'] === 'whatsapp' ? 'bg-emerald-500' : ($ch['type'] === 'instagram' ? 'bg-pink-500' : 'bg-blue-500') }}"></span>
                                {{ $ch['name'] }}
                            </span>
                            <span>{{ $ch['count'] }} pesan ({{ $ch['percent'] }}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div class="h-full rounded-full {{ $ch['type'] === 'whatsapp' ? 'bg-emerald-500' : ($ch['type'] === 'instagram' ? 'bg-pink-500' : 'bg-blue-500') }}"
                                style="width: {{ $ch['percent'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Priority Breakdown -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="pb-3 border-b border-slate-100">
                <h2 class="text-sm font-black text-slate-900 font-display">Tingkat Urgensi Masalah</h2>
                <p class="text-xs text-slate-400 mt-0.5">Komposisi prioritas pesan yang masuk</p>
            </div>

            <div class="grid grid-cols-2 gap-3 text-center">
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-100">
                    <span class="text-[10px] font-bold uppercase text-rose-700 tracking-wider">Mendesak</span>
                    <strong class="text-xl font-black text-rose-800 font-display block mt-1">{{ $priorityCounts['urgent'] }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-100">
                    <span class="text-[10px] font-bold uppercase text-amber-700 tracking-wider">Tinggi</span>
                    <strong class="text-xl font-black text-amber-800 font-display block mt-1">{{ $priorityCounts['high'] }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="text-[10px] font-bold uppercase text-slate-600 tracking-wider">Normal</span>
                    <strong class="text-xl font-black text-slate-800 font-display block mt-1">{{ $priorityCounts['normal'] }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Rendah</span>
                    <strong class="text-xl font-black text-slate-700 font-display block mt-1">{{ $priorityCounts['low'] }}</strong>
                </div>
            </div>
        </div>

    </div>

    <!-- Branch Performance Comparison Table -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
        <div class="pb-3 border-b border-slate-100">
            <h2 class="text-sm font-black text-slate-900 font-display">Perbandingan Kinerja Antar Cabang</h2>
            <p class="text-xs text-slate-400 mt-0.5">Evaluasi SLA, beban volume, dan rasio penyelesaian setiap outlet</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                    <tr>
                        <th class="p-3">Cabang</th>
                        <th class="p-3 text-center">Total Beban</th>
                        <th class="p-3 text-center">Terbuka</th>
                        <th class="p-3 text-center">Selesai</th>
                        <th class="p-3 text-center">Tingkat Resolusi</th>
                        <th class="p-3 text-right">Rata-rata Respon Pertama</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($branchStats as $bs)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="p-3 font-bold text-slate-900 flex items-center gap-2">
                                <span class="px-1.5 py-0.5 bg-teal-50 text-teal-800 font-mono text-[10px] rounded">
                                    {{ $bs['code'] }}
                                </span>
                                <span>{{ $bs['name'] }}</span>
                            </td>
                            <td class="p-3 text-center font-bold">{{ $bs['total'] }}</td>
                            <td class="p-3 text-center text-teal-700 font-bold">{{ $bs['open'] }}</td>
                            <td class="p-3 text-center text-emerald-700 font-bold">{{ $bs['resolved'] }}</td>
                            <td class="p-3 text-center">
                                <span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ $bs['rate'] >= 70 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $bs['rate'] }}%
                                </span>
                            </td>
                            <td class="p-3 text-right font-medium">
                                @if ($bs['avg_minutes'] !== null)
                                    <span class="font-bold text-slate-800">{{ $bs['avg_minutes'] }}</span> menit
                                @else
                                    <span class="text-slate-400 text-[11px]">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-4 text-center text-slate-400">Belum ada data cabang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
