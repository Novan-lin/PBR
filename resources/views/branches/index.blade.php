@extends('layouts.app')

@section('title', 'Manajemen Cabang')
@section('breadcrumb', 'Manajemen Cabang')

@section('content')
<div class="space-y-6" x-data="{
    showCreateModal: false,
    showEditModal: false,
    editBranch: { id: '', name: '', code: '', address: '', phone: '', is_active: 1 },
    openEdit(branch) {
        this.editBranch = { ...branch, is_active: branch.is_active ? 1 : 0 };
        this.showEditModal = true;
    }
}">

    <!-- Top Heading -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 font-display">Manajemen Cabang &amp; Outlet</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola daftar cabang usaha dan unit operasional di seluruh wilayah.</p>
        </div>
        <div>
            <button type="button" @click="showCreateModal = true"
                class="px-4 py-2.5 bg-teal-600 hover:bg-teal-700 active:bg-teal-800 text-white text-xs font-bold rounded-xl shadow-md shadow-teal-600/20 transition inline-flex items-center gap-1.5 cursor-pointer">
                <span>＋</span>
                <span>Tambah Cabang Baru</span>
            </button>
        </div>
    </div>

    <!-- Branch Table -->
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50/70 border-b border-slate-200 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                    <tr>
                        <th class="p-4">Kode</th>
                        <th class="p-4">Nama Cabang</th>
                        <th class="p-4">Alamat &amp; Kontak</th>
                        <th class="p-4 text-center">Petugas / Tim</th>
                        <th class="p-4 text-center">Percakapan</th>
                        <th class="p-4 text-center">Status</th>
                        <th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($branches as $branch)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="p-4 font-mono font-bold text-teal-800">
                                <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200">
                                    {{ $branch->code }}
                                </span>
                            </td>
                            <td class="p-4 font-extrabold text-slate-900">
                                {{ $branch->name }}
                            </td>
                            <td class="p-4 text-slate-500 max-w-xs">
                                <div>{{ $branch->address ?: 'Alamat belum diatur' }}</div>
                                <div class="font-mono text-[11px] text-slate-400 mt-0.5">{{ $branch->phone ?: '-' }}</div>
                            </td>
                            <td class="p-4 text-center font-bold text-slate-800">
                                {{ $branch->users_count }} Orang
                            </td>
                            <td class="p-4 text-center font-bold text-slate-800">
                                {{ $branch->conversations_count }}
                            </td>
                            <td class="p-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $branch->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $branch->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="p-4 text-right space-x-2">
                                <button type="button" @click="openEdit({{ json_encode($branch) }})"
                                    class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] rounded-lg transition cursor-pointer">
                                    Ubah
                                </button>
                                @if ($branch->is_active)
                                    <form method="POST" action="{{ route('branches.destroy', $branch->id) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menonaktifkan cabang ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] rounded-lg transition cursor-pointer">
                                            Nonaktifkan
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-400">
                                Belum ada cabang yang didaftarkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Branch Modal -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 z-50">
        <div @click.away="showCreateModal = false" class="bg-white border border-slate-200 rounded-2xl p-6 w-full max-w-md shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-black text-slate-900 font-display">Tambah Cabang Baru</h3>
                <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
            </div>

            <form method="POST" action="{{ route('branches.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Cabang *</label>
                    <input type="text" name="name" required placeholder="Contoh: Cabang Yogyakarta"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Unik Cabang *</label>
                    <input type="text" name="code" required placeholder="Contoh: YOG" maxlength="10"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none uppercase font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Outlet</label>
                    <input type="text" name="address" placeholder="Jl. Malioboro No. 20"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon Outlet</label>
                    <input type="text" name="phone" placeholder="0274-123456"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs rounded-xl shadow-md">Simpan Cabang</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Branch Modal -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 z-50">
        <div @click.away="showEditModal = false" class="bg-white border border-slate-200 rounded-2xl p-6 w-full max-w-md shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-black text-slate-900 font-display">Ubah Data Cabang</h3>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
            </div>

            <form :action="'{{ url('branches') }}/' + editBranch.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Cabang *</label>
                    <input type="text" name="name" x-model="editBranch.name" required
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Unik Cabang *</label>
                    <input type="text" name="code" x-model="editBranch.code" required maxlength="10"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none uppercase font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Outlet</label>
                    <input type="text" name="address" x-model="editBranch.address"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon Outlet</label>
                    <input type="text" name="phone" x-model="editBranch.phone"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Cabang</label>
                    <select name="is_active" x-model="editBranch.is_active" class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs rounded-xl shadow-md">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
