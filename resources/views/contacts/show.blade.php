@extends('layouts.app')

@section('title', 'Riwayat Kontak: ' . $contact->name)
@section('breadcrumb', 'Detail Kontak')

@section('content')
<div class="space-y-6">

    <!-- Header Navigation -->
    <div class="flex items-center gap-3 pb-3 border-b border-slate-200">
        <a href="{{ route('contacts.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 font-bold text-xs transition">
            &larr;
        </a>
        <div>
            <h1 class="text-xl font-black text-slate-900 font-display">{{ $contact->name }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">Riwayat interaksi dan percakapan pelanggan dengan cabang-cabang bisnis.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Contact Profile & Edit Form (Left Column) -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                <div class="w-12 h-12 rounded-2xl bg-teal-100 text-teal-800 font-black text-base grid place-items-center">
                    {{ strtoupper(substr($contact->name, 0, 2)) }}
                </div>
                <div>
                    <strong class="block text-sm font-bold text-slate-900">{{ $contact->name }}</strong>
                    <span class="text-xs text-slate-400">ID Pelanggan #{{ $contact->id }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('contacts.update', $contact->id) }}" class="space-y-3.5">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name', $contact->name) }}" required
                        class="w-full p-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none">
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Nomor Telepon / WA</label>
                    <input type="text" name="phone" value="{{ old('phone', $contact->phone) }}"
                        class="w-full p-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none">
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email', $contact->email) }}"
                        class="w-full p-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none">
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Catatan Pelanggan</label>
                    <textarea name="notes" rows="3"
                        class="w-full p-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none">{{ old('notes', $contact->notes) }}</textarea>
                </div>

                <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer">
                    Perbarui Profil Kontak
                </button>
            </form>
        </div>

        <!-- Past Conversations History (Right Column) -->
        <div class="lg:col-span-2 bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-sm font-black text-slate-900 font-display">Riwayat Thread Percakapan</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Semua riwayat komplain, tanya jawab, dan konsultasi pelanggan</p>
                </div>
                <span class="text-xs font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-full">
                    {{ $conversations->count() }} Percakapan
                </span>
            </div>

            @if ($conversations->isEmpty())
                <div class="py-12 text-center text-slate-400 text-xs">
                    Belum ada riwayat percakapan yang tercatat untuk kontak ini.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($conversations as $conv)
                        <div class="py-3 flex items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $conv->status === 'open' ? 'bg-teal-100 text-teal-800' : ($conv->status === 'pending' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800') }}">
                                        {{ $conv->status_label }}
                                    </span>
                                    <span class="text-xs font-bold text-slate-700">
                                        {{ $conv->branch->name }}
                                    </span>
                                    <span class="text-[10px] text-slate-400">
                                        &bull; {{ $conv->channel->name ?? 'Simulasi' }}
                                    </span>
                                </div>
                                <a href="{{ route('inbox.show', $conv->id) }}" class="text-xs font-bold text-slate-800 hover:text-teal-600 block truncate">
                                    {{ $conv->subject }}
                                </a>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5">
                                    {{ $conv->latestMessage->body ?? '-' }}
                                </p>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="block text-[10px] text-slate-400">
                                    {{ $conv->created_at->translatedFormat('d M Y, H:i') }}
                                </span>
                                <a href="{{ route('inbox.show', $conv->id) }}" class="inline-block mt-1 text-xs font-bold text-teal-700 hover:underline">
                                    Lihat Thread &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

</div>
@endsection
