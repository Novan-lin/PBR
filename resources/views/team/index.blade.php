@extends('layouts.app')

@section('title', 'Manajemen Tim & Peran')
@section('breadcrumb', 'Tim & Peran')

@section('content')
<div class="space-y-6" x-data="{
    showCreateModal: false,
    showEditModal: false,
    editUser: { id: '', name: '', email: '', role: 'agent', branch_id: '', phone: '', is_active: 1 },
    openEdit(user) {
        this.editUser = { ...user, is_active: user.is_active ? 1 : 0 };
        this.showEditModal = true;
    }
}">

    <!-- Top Heading -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 font-display">Manajemen Tim &amp; Hak Akses</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola akun staf, penugasan cabang, dan peranan pengguna dalam organisasi.</p>
        </div>
        <div>
            <button type="button" @click="showCreateModal = true"
                class="px-4 py-2.5 bg-teal-600 hover:bg-teal-700 active:bg-teal-800 text-white text-xs font-bold rounded-xl shadow-md shadow-teal-600/20 transition inline-flex items-center gap-1.5 cursor-pointer">
                <span>＋</span>
                <span>Tambah Anggota Tim</span>
            </button>
        </div>
    </div>

    <!-- Team Members Table -->
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50/70 border-b border-slate-200 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                    <tr>
                        <th class="p-4">Anggota</th>
                        <th class="p-4">Peran / Role</th>
                        <th class="p-4">Wilayah Cabang</th>
                        <th class="p-4">Kontak Telepon</th>
                        <th class="p-4 text-center">Status</th>
                        <th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $member)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-800 font-bold text-xs grid place-items-center">
                                        {{ strtoupper(substr($member->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <strong class="font-extrabold text-slate-900 block">{{ $member->name }}</strong>
                                        <span class="text-slate-400 text-[11px]">{{ $member->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="p-4">
                                @if ($member->role === 'owner')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        Owner / Admin Pusat
                                    </span>
                                @elseif ($member->role === 'branch_manager')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800">
                                        Manajer Cabang
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        Agen CS
                                    </span>
                                @endif
                            </td>
                            <td class="p-4">
                                @if ($member->role === 'owner')
                                    <span class="text-slate-400 italic">Semua Cabang (Global)</span>
                                @else
                                    <span class="font-bold text-slate-800">{{ $member->branch->name ?? 'Belum Diatur' }}</span>
                                    <span class="font-mono text-[10px] text-slate-400">({{ $member->branch->code ?? '-' }})</span>
                                @endif
                            </td>
                            <td class="p-4 font-mono text-slate-600">
                                {{ $member->phone ?: '-' }}
                            </td>
                            <td class="p-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $member->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $member->is_active ? 'Aktif' : 'Dinonaktifkan' }}
                                </span>
                            </td>
                            <td class="p-4 text-right">
                                <button type="button" @click="openEdit({{ json_encode($member) }})"
                                    class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] rounded-lg transition cursor-pointer">
                                    Ubah Akses
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-400">
                                Belum ada anggota tim selain Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create User Modal -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 z-50">
        <div @click.away="showCreateModal = false" class="bg-white border border-slate-200 rounded-2xl p-6 w-full max-w-md shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-black text-slate-900 font-display">Tambah Anggota Tim Baru</h3>
                <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
            </div>

            <form method="POST" action="{{ route('team.store') }}" class="space-y-4" x-data="{ newRole: 'agent' }">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" required placeholder="Nama Petugas"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email *</label>
                    <input type="email" name="email" required placeholder="email@kopikita.id"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Awal *</label>
                    <input type="password" name="password" required placeholder="Minimal 6 karakter" minlength="6"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Peran / Hak Akses *</label>
                    <select name="role" x-model="newRole" required class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                        <option value="agent">Agen Customer Service (Hanya Cabang Sendiri)</option>
                        <option value="branch_manager">Manajer Cabang (Kelola Cabang Sendiri)</option>
                        <option value="owner">Admin Pusat / Owner (Semua Cabang)</option>
                    </select>
                </div>
                <div x-show="newRole !== 'owner'">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cabang Penugasan *</label>
                    <select name="branch_id" :required="newRole !== 'owner'" class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                        <option value="">-- Pilih Cabang --</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }} ({{ $branch->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon</label>
                    <input type="text" name="phone" placeholder="0812-xxxx-xxxx"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs rounded-xl shadow-md">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 z-50">
        <div @click.away="showEditModal = false" class="bg-white border border-slate-200 rounded-2xl p-6 w-full max-w-md shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-black text-slate-900 font-display">Ubah Data Pengguna</h3>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
            </div>

            <form :action="'{{ url('team') }}/' + editUser.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" x-model="editUser.name" required
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email *</label>
                    <input type="email" name="email" x-model="editUser.email" required
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ganti Kata Sandi (Kosongkan jika tidak diubah)</label>
                    <input type="password" name="password" placeholder="Minimal 6 karakter"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Peran / Hak Akses *</label>
                    <select name="role" x-model="editUser.role" required class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                        <option value="agent">Agen Customer Service</option>
                        <option value="branch_manager">Manajer Cabang</option>
                        <option value="owner">Admin Pusat / Owner</option>
                    </select>
                </div>
                <div x-show="editUser.role !== 'owner'">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cabang Penugasan *</label>
                    <select name="branch_id" x-model="editUser.branch_id" :required="editUser.role !== 'owner'" class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                        <option value="">-- Pilih Cabang --</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }} ({{ $branch->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon</label>
                    <input type="text" name="phone" x-model="editUser.phone"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Akun</label>
                    <select name="is_active" x-model="editUser.is_active" class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                        <option value="1">Aktif</option>
                        <option value="0">Dinonaktifkan</option>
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
