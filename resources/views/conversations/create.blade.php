@extends('layouts.app')

@section('title', 'Buat Percakapan Baru')
@section('breadcrumb', 'Buat Percakapan')

@section('content')
<div class="max-w-2xl mx-auto space-y-6" x-data="{ contactType: 'existing' }">

    <div class="flex items-center gap-3 pb-3 border-b border-slate-200">
        <a href="{{ route('inbox.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 font-bold text-xs transition">
            &larr;
        </a>
        <div>
            <h1 class="text-xl font-black text-slate-900 font-display">Buat Percakapan Baru (Demo Intake)</h1>
            <p class="text-xs text-slate-500 mt-0.5">Input pesan manual atau simulasi pesan masuk dari pelanggan.</p>
        </div>
    </div>

    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
        <form method="POST" action="{{ route('inbox.store') }}" class="space-y-5">
            @csrf

            <!-- Contact Selection (Existing or New) -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Pilih Pelanggan</label>
                <div class="flex gap-4 mb-3">
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="radio" name="contact_type" value="existing" x-model="contactType" class="text-teal-600 focus:ring-teal-500">
                        <span>Pilih Kontak yang Sudah Ada</span>
                    </label>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="radio" name="contact_type" value="new" x-model="contactType" class="text-teal-600 focus:ring-teal-500">
                        <span>Tambah Kontak Baru</span>
                    </label>
                </div>

                <!-- Existing Contact Dropdown -->
                <div x-show="contactType === 'existing'">
                    <select name="contact_id" class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-teal-500">
                        <option value="">-- Pilih Kontak --</option>
                        @foreach ($contacts as $contact)
                            <option value="{{ $contact->id }}" {{ old('contact_id') == $contact->id ? 'selected' : '' }}>
                                {{ $contact->name }} ({{ $contact->phone ?: $contact->email ?: 'Tanpa nomor' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- New Contact Form Inputs -->
                <div x-show="contactType === 'new'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-200/60">
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Nama Lengkap *</label>
                        <input type="text" name="new_contact_name" value="{{ old('new_contact_name') }}" placeholder="Contoh: Maya Indah"
                            class="w-full p-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Nomor Telepon / WA</label>
                        <input type="text" name="new_contact_phone" value="{{ old('new_contact_phone') }}" placeholder="0812-xxxx-xxxx"
                            class="w-full p-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Email</label>
                        <input type="email" name="new_contact_email" value="{{ old('new_contact_email') }}" placeholder="email@contoh.id"
                            class="w-full p-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- Branch & Channel Selection -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="branch_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Cabang Penanggung Jawab *</label>
                    <select id="branch_id" name="branch_id" required class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }} ({{ $branch->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="channel_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kanal Masuk *</label>
                    <select id="channel_id" name="channel_id" required class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                        @foreach ($channels as $ch)
                            <option value="{{ $ch->id }}" {{ old('channel_id') == $ch->id ? 'selected' : '' }}>
                                {{ $ch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Subject & Priority -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="subject" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Subjek / Topik Percakapan *</label>
                    <input type="text" id="subject" name="subject" value="{{ old('subject') }}" required placeholder="Contoh: Tanya stok promo outlet"
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                </div>

                <div>
                    <label for="priority" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Prioritas *</label>
                    <select id="priority" name="priority" required class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                        <option value="normal" {{ old('priority', 'normal') === 'normal' ? 'selected' : '' }}>Normal</option>
                        <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>Tinggi</option>
                        <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Mendesak</option>
                        <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>Rendah</option>
                    </select>
                </div>
            </div>

            <!-- Initial Message Body -->
            <div>
                <label for="initial_message" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pesan Pertama Pelanggan *</label>
                <textarea id="initial_message" name="initial_message" rows="4" required placeholder="Tuliskan isi pertanyaan atau keluhan pelanggan..."
                    class="w-full p-3 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">{{ old('initial_message') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <a href="{{ route('inbox.index') }}" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs rounded-xl shadow-md shadow-teal-600/20 transition cursor-pointer">
                    Simpan &amp; Buka Percakapan &rarr;
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
