@extends('layouts.app')

@section('title', 'Kontak Pelanggan')
@section('breadcrumb', 'Kontak Pelanggan')

@section('content')
<div class="space-y-6" x-data="{ showModal: false }">

    <!-- Heading & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 font-display">Direktori Kontak Pelanggan</h1>
            <p class="text-xs text-slate-500 mt-0.5">Daftar pelanggan terdaftar dalam organisasi Anda.</p>
        </div>
        <div>
            <button type="button" @click="showModal = true"
                class="px-4 py-2.5 bg-teal-600 hover:bg-teal-700 active:bg-teal-800 text-white text-xs font-bold rounded-xl shadow-md shadow-teal-600/20 transition inline-flex items-center gap-1.5 cursor-pointer">
                <span>＋</span>
                <span>Tambah Kontak Baru</span>
            </button>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-sm">
        <form method="GET" action="{{ route('contacts.index') }}" class="flex items-center gap-3">
            <div class="relative flex-1">
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Cari berdasarkan nama, nomor telepon, atau email..."
                    class="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-teal-500">
                <span class="absolute left-2.5 top-2.5 text-slate-400 text-xs">⌕</span>
            </div>
            <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs rounded-xl transition cursor-pointer">
                Cari
            </button>
            @if(request('search'))
                <a href="{{ route('contacts.index') }}" class="px-3 py-2 bg-slate-100 text-slate-600 font-bold text-xs rounded-xl hover:bg-slate-200 transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Contacts Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse ($contacts as $contact)
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm hover:border-teal-300 transition flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-800 font-bold text-sm grid place-items-center">
                            {{ strtoupper(substr($contact->name, 0, 2)) }}
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                            {{ $contact->conversations_count }} Percakapan
                        </span>
                    </div>

                    <h2 class="text-sm font-extrabold text-slate-900">{{ $contact->name }}</h2>
                    <p class="text-xs text-slate-600 font-mono mt-1">{{ $contact->phone ?: 'Tidak ada telepon' }}</p>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">{{ $contact->email ?: 'Tidak ada email' }}</p>

                    @if ($contact->notes)
                        <div class="mt-3 p-2 bg-slate-50 rounded-lg text-[11px] text-slate-500 italic line-clamp-2">
                            "{{ $contact->notes }}"
                        </div>
                    @endif
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[10px] text-slate-400">ID #{{ $contact->id }}</span>
                    <a href="{{ route('contacts.show', $contact->id) }}" class="text-xs font-bold text-teal-700 hover:text-teal-900 transition flex items-center gap-1">
                        Lihat Riwayat &rarr;
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center bg-white border border-slate-200/90 rounded-2xl p-8">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 grid place-items-center mx-auto mb-3 text-lg font-bold">
                    🗂
                </div>
                <strong class="block text-sm font-bold text-slate-700">Belum ada kontak pelanggan</strong>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                    Tambahkan kontak pelanggan baru untuk memudahkan pencatatan riwayat percakapan.
                </p>
            </div>
        @endforelse
    </div>

    @if ($contacts->hasPages())
        <div class="p-4 bg-white border border-slate-200/90 rounded-2xl">
            {{ $contacts->links() }}
        </div>
    @endif

    <!-- Add Contact Modal -->
    <div x-show="showModal" x-cloak class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 z-50">
        <div @click.away="showModal = false" class="bg-white border border-slate-200 rounded-2xl p-6 w-full max-w-md shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-black text-slate-900 font-display">Tambah Kontak Pelanggan</h3>
                <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
            </div>

            <form method="POST" action="{{ route('contacts.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" required placeholder="Contoh: Budi Santoso"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon / WhatsApp</label>
                    <input type="text" name="phone" placeholder="Contoh: 08123456789"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email</label>
                    <input type="email" name="email" placeholder="budi@contoh.id"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan</label>
                    <textarea name="notes" rows="2" placeholder="Preferensi pesanan, catatan alergi, dsb..."
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showModal = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs rounded-xl shadow-md">Simpan Kontak</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
