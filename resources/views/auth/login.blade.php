@extends('layouts.guest')

@section('content')
<div x-data="{
    fillCredentials(email, pass) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = pass;
    }
}" class="bg-white border border-slate-200/80 rounded-2xl p-7 shadow-xl shadow-slate-900/5">

    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-900 tracking-tight font-display">Masuk ke Workspace</h2>
        <p class="text-xs text-slate-500 mt-1">Gunakan akun organisasi atau pilih akun demo di bawah untuk masuk.</p>
    </div>

    @if (session('status'))
        <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-medium flex items-center gap-2">
            <span class="text-emerald-600 font-bold">✓</span> {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 font-medium">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', 'owner@kopikita.id') }}" required autofocus
                class="w-full px-3.5 py-2.5 text-sm bg-slate-50/50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition text-slate-900"
                placeholder="nama@perusahaan.id">
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-xs font-semibold text-slate-700">Kata Sandi</label>
            </div>
            <input type="password" id="password" name="password" value="password" required
                class="w-full px-3.5 py-2.5 text-sm bg-slate-50/50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition text-slate-900"
                placeholder="••••••••">
        </div>

        <div class="flex items-center justify-between text-xs pt-1">
            <label class="inline-flex items-center gap-2 cursor-pointer text-slate-600 select-none">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                <span>Ingat saya di perangkat ini</span>
            </label>
        </div>

        <button type="submit"
            class="w-full py-2.5 px-4 bg-teal-600 hover:bg-teal-700 active:bg-teal-800 text-white font-bold text-sm rounded-xl shadow-lg shadow-teal-600/20 transition cursor-pointer">
            Masuk ke Dashboard →
        </button>
    </form>

    <!-- Quick Demo Accounts Switcher -->
    <div class="mt-6 pt-5 border-t border-slate-100">
        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2.5">Akun Demo Lokal (Klik untuk isi cepat):</p>
        <div class="grid grid-cols-1 gap-1.5 text-xs">
            <button type="button" @click="fillCredentials('owner@kopikita.id', 'password')"
                class="flex items-center justify-between p-2 rounded-lg border border-slate-100 hover:border-teal-200 hover:bg-teal-50/50 text-left transition group">
                <div>
                    <strong class="font-bold text-slate-800 group-hover:text-teal-700 block text-xs">Andi Rahman</strong>
                    <span class="text-[10px] text-slate-500">Admin Pusat &bull; Kopi Kita</span>
                </div>
                <span class="text-[10px] bg-slate-100 text-slate-600 px-2 py-0.5 rounded font-mono group-hover:bg-teal-100 group-hover:text-teal-800">Owner</span>
            </button>

            <button type="button" @click="fillCredentials('manager.semarang@kopikita.id', 'password')"
                class="flex items-center justify-between p-2 rounded-lg border border-slate-100 hover:border-teal-200 hover:bg-teal-50/50 text-left transition group">
                <div>
                    <strong class="font-bold text-slate-800 group-hover:text-teal-700 block text-xs">Siti Rahayu</strong>
                    <span class="text-[10px] text-slate-500">Manajer Cabang &bull; Semarang</span>
                </div>
                <span class="text-[10px] bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded font-mono">Branch Mgr</span>
            </button>

            <button type="button" @click="fillCredentials('agent.semarang@kopikita.id', 'password')"
                class="flex items-center justify-between p-2 rounded-lg border border-slate-100 hover:border-teal-200 hover:bg-teal-50/50 text-left transition group">
                <div>
                    <strong class="font-bold text-slate-800 group-hover:text-teal-700 block text-xs">Dimas Pratama</strong>
                    <span class="text-[10px] text-slate-500">Agen CS &bull; Semarang</span>
                </div>
                <span class="text-[10px] bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded font-mono">Agent</span>
            </button>

            <button type="button" @click="fillCredentials('owner@rotienak.id', 'password')"
                class="flex items-center justify-between p-2 rounded-lg border border-slate-100 hover:border-amber-200 hover:bg-amber-50/50 text-left transition group">
                <div>
                    <strong class="font-bold text-slate-800 group-hover:text-amber-800 block text-xs">Dewi Lestari</strong>
                    <span class="text-[10px] text-slate-500">Tenant Terpisah &bull; Roti Enak</span>
                </div>
                <span class="text-[10px] bg-amber-100 text-amber-800 px-2 py-0.5 rounded font-mono">Tenant 2</span>
            </button>
        </div>
    </div>
</div>
@endsection
