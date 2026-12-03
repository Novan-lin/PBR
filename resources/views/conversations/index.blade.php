@extends('layouts.app')

@section('title', 'Inbox Percakapan')
@section('breadcrumb', 'Inbox')

@section('content')
<div class="space-y-5">

    <!-- Top Heading & Quick Create -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 font-display">Inbox Percakapan</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola pesan dan tindak lanjut pelanggan di seluruh kanal dan cabang.</p>
        </div>
        <div>
            <a href="{{ route('inbox.create') }}" class="px-4 py-2.5 bg-teal-600 hover:bg-teal-700 active:bg-teal-800 text-white text-xs font-bold rounded-xl shadow-md shadow-teal-600/20 transition inline-flex items-center gap-1.5 cursor-pointer">
                <span>＋</span>
                <span>Buat Percakapan</span>
            </a>
        </div>
    </div>

    <!-- Status Filter Tabs -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 border-b border-slate-200">
        <a href="{{ route('inbox.index', request()->except('status', 'page')) }}"
            class="px-3 py-2 text-xs font-bold rounded-lg whitespace-nowrap transition flex items-center gap-1.5 {{ !request('status') ? 'bg-teal-50 text-teal-800 border-b-2 border-teal-600' : 'text-slate-500 hover:text-slate-800' }}">
            <span>Semua</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ !request('status') ? 'bg-teal-200/60 text-teal-900' : 'bg-slate-100 text-slate-600' }}">{{ $countAll }}</span>
        </a>

        <a href="{{ route('inbox.index', array_merge(request()->except('page'), ['status' => 'unassigned'])) }}"
            class="px-3 py-2 text-xs font-bold rounded-lg whitespace-nowrap transition flex items-center gap-1.5 {{ request('status') === 'unassigned' ? 'bg-amber-50 text-amber-800 border-b-2 border-amber-600' : 'text-slate-500 hover:text-slate-800' }}">
            <span>Belum Ditugaskan</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ request('status') === 'unassigned' ? 'bg-amber-200/60 text-amber-900' : 'bg-slate-100 text-slate-600' }}">{{ $countUnassigned }}</span>
        </a>

        <a href="{{ route('inbox.index', array_merge(request()->except('page'), ['status' => 'open'])) }}"
            class="px-3 py-2 text-xs font-bold rounded-lg whitespace-nowrap transition flex items-center gap-1.5 {{ request('status') === 'open' ? 'bg-teal-50 text-teal-800 border-b-2 border-teal-600' : 'text-slate-500 hover:text-slate-800' }}">
            <span>Terbuka</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ request('status') === 'open' ? 'bg-teal-200/60 text-teal-900' : 'bg-slate-100 text-slate-600' }}">{{ $countOpen }}</span>
        </a>

        <a href="{{ route('inbox.index', array_merge(request()->except('page'), ['status' => 'pending'])) }}"
            class="px-3 py-2 text-xs font-bold rounded-lg whitespace-nowrap transition flex items-center gap-1.5 {{ request('status') === 'pending' ? 'bg-indigo-50 text-indigo-800 border-b-2 border-indigo-600' : 'text-slate-500 hover:text-slate-800' }}">
            <span>Menunggu</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ request('status') === 'pending' ? 'bg-indigo-200/60 text-indigo-900' : 'bg-slate-100 text-slate-600' }}">{{ $countPending }}</span>
        </a>

        <a href="{{ route('inbox.index', array_merge(request()->except('page'), ['status' => 'resolved'])) }}"
            class="px-3 py-2 text-xs font-bold rounded-lg whitespace-nowrap transition flex items-center gap-1.5 {{ request('status') === 'resolved' ? 'bg-emerald-50 text-emerald-800 border-b-2 border-emerald-600' : 'text-slate-500 hover:text-slate-800' }}">
            <span>Selesai</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ request('status') === 'resolved' ? 'bg-emerald-200/60 text-emerald-900' : 'bg-slate-100 text-slate-600' }}">{{ $countResolved }}</span>
        </a>
    </div>

    <!-- Filter & Search Controls Form -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-sm">
        <form method="GET" action="{{ route('inbox.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif

            <!-- Search Field -->
            <div class="lg:col-span-2">
                <label for="search" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Cari Kontak / Pesan</label>
                <div class="relative">
                    <input type="text" id="search" name="search" value="{{ request('search') }}"
                        placeholder="Nama, nomor telepon, isi pesan..."
                        class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-1 focus:ring-teal-500">
                    <span class="absolute left-2.5 top-2 text-slate-400 text-xs">⌕</span>
                </div>
            </div>

            <!-- Branch Filter (Owner Only) -->
            @if (auth()->user()->isOwner())
                <div>
                    <label for="branch_id" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Cabang</label>
                    <select id="branch_id" name="branch_id" class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none">
                        <option value="">Semua Cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Priority Filter -->
            <div>
                <label for="priority" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Prioritas</label>
                <select id="priority" name="priority" class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none">
                    <option value="">Semua Prioritas</option>
                    <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Mendesak</option>
                    <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>Tinggi</option>
                    <option value="normal" {{ request('priority') === 'normal' ? 'selected' : '' }}>Normal</option>
                    <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Rendah</option>
                </select>
            </div>

            <!-- Channel Filter -->
            <div>
                <label for="channel_id" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Kanal</label>
                <select id="channel_id" name="channel_id" class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none">
                    <option value="">Semua Kanal</option>
                    @foreach ($channels as $ch)
                        <option value="{{ $ch->id }}" {{ request('channel_id') == $ch->id ? 'selected' : '' }}>
                            {{ $ch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Buttons -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-1.5 px-3 bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs rounded-lg transition cursor-pointer">
                    Terapkan
                </button>
                @if (request()->hasAny(['search', 'branch_id', 'priority', 'channel_id', 'assigned_to']))
                    <a href="{{ route('inbox.index', request()->only('status')) }}" class="py-1.5 px-2 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs rounded-lg transition" title="Reset filter">
                        ✕
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Conversation List -->
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm overflow-hidden">
        @if ($conversations->isEmpty())
            <div class="py-16 text-center px-4">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 grid place-items-center mx-auto mb-3 text-lg font-bold">
                    ∅
                </div>
                <strong class="block text-sm font-bold text-slate-800">Tidak ada percakapan ditemukan</strong>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                    Cobalah mereset pencarian atau filter yang Anda terapkan.
                </p>
                <a href="{{ route('inbox.index') }}" class="inline-block mt-3 text-xs font-bold text-teal-600 hover:underline">
                    Reset Filter
                </a>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($conversations as $conv)
                    <div class="p-4 hover:bg-slate-50/70 transition flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        
                        <!-- Left: Avatar + Details -->
                        <div class="flex items-start gap-3.5 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-700 font-bold text-xs grid place-items-center flex-shrink-0">
                                {{ strtoupper(substr($conv->contact->name ?? 'P', 0, 2)) }}
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('inbox.show', $conv->id) }}" class="text-xs font-black text-slate-900 hover:text-teal-700 transition">
                                        {{ $conv->contact->name ?? 'Pelanggan' }}
                                    </a>

                                    <!-- Status Pill -->
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $conv->status === 'open' ? 'bg-teal-100 text-teal-800' : ($conv->status === 'pending' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800') }}">
                                        {{ $conv->status_label }}
                                    </span>

                                    <!-- Priority Badge -->
                                    @if ($conv->priority === 'urgent')
                                        <span class="px-1.5 py-0.2 rounded text-[10px] bg-rose-100 text-rose-700 font-bold">Mendesak</span>
                                    @elseif ($conv->priority === 'high')
                                        <span class="px-1.5 py-0.2 rounded text-[10px] bg-amber-100 text-amber-700 font-bold">Tinggi</span>
                                    @endif

                                    <!-- Channel -->
                                    <span class="text-[10px] font-bold {{ $conv->channel->type === 'whatsapp' ? 'text-emerald-600' : ($conv->channel->type === 'instagram' ? 'text-pink-600' : 'text-blue-600') }}">
                                        ● {{ $conv->channel->name ?? 'Simulasi' }}
                                    </span>

                                    <!-- Branch -->
                                    <span class="text-[10px] text-slate-400 font-medium">
                                        &bull; {{ $conv->branch->name ?? 'Pusat' }}
                                    </span>
                                </div>

                                <a href="{{ route('inbox.show', $conv->id) }}" class="block mt-1">
                                    <strong class="text-xs font-semibold text-slate-700 block truncate hover:text-teal-600 transition">
                                        {{ $conv->subject }}
                                    </strong>
                                    <p class="text-[11px] text-slate-500 truncate mt-0.5">
                                        {{ $conv->latestMessage->body ?? 'Belum ada pesan tersimpan' }}
                                    </p>
                                </a>
                            </div>
                        </div>

                        <!-- Right: Assignment & Action -->
                        <div class="flex items-center gap-4 self-end sm:self-center flex-shrink-0 text-right">
                            <div class="text-right">
                                <span class="block text-[11px] font-semibold text-slate-700">
                                    {{ $conv->assignee ? $conv->assignee->name : 'Belum Ditugaskan' }}
                                </span>
                                <span class="block text-[10px] text-slate-400">
                                    {{ $conv->last_message_at ? $conv->last_message_at->diffForHumans() : $conv->updated_at->diffForHumans() }}
                                </span>
                            </div>

                            <a href="{{ route('inbox.show', $conv->id) }}"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-bold text-slate-700 hover:bg-teal-50 hover:text-teal-700 hover:border-teal-200 transition">
                                Buka &rarr;
                            </a>
                        </div>

                    </div>
                @endforeach
            </div>

            <!-- Pagination -->
            @if ($conversations->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $conversations->links() }}
                </div>
            @endif
        @endif
    </div>

</div>
@endsection
