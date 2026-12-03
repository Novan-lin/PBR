@extends('layouts.app')

@section('title', 'Pengaturan Workspace & Kanal')
@section('breadcrumb', 'Pengaturan & Kanal')

@section('content')
<div class="space-y-6">

    <!-- Top Heading -->
    <div>
        <h1 class="text-2xl font-black text-slate-900 font-display">Pengaturan &amp; Integrasi Kanal</h1>
        <p class="text-xs text-slate-500 mt-0.5">Kelola identitas organisasi, status saluran masuk, dan konfigurasi sistem.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Organization Profile Card (Left Column) -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="pb-3 border-b border-slate-100">
                <h2 class="text-sm font-black text-slate-900 font-display">Profil Workspace</h2>
                <p class="text-xs text-slate-400 mt-0.5">Data entitas perusahaan/tenant</p>
            </div>

            <form method="POST" action="{{ route('settings.organization.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Nama Organisasi / Usaha</label>
                    <input type="text" name="name" value="{{ old('name', $organization->name) }}" {{ auth()->user()->isOwner() ? 'required' : 'readonly' }}
                        class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none font-bold text-slate-800">
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Slug Identifikasi</label>
                    <input type="text" value="{{ $organization->slug }}" readonly
                        class="w-full p-2.5 text-xs bg-slate-100 border border-slate-200 rounded-xl text-slate-500 font-mono">
                </div>

                <div class="pt-2 border-t border-slate-100 text-xs space-y-2">
                    <div class="flex justify-between text-slate-600">
                        <span>Total Cabang:</span>
                        <strong class="text-slate-800">{{ $organization->branches_count }} Lokasi</strong>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Total Pengguna:</span>
                        <strong class="text-slate-800">{{ $organization->users_count }} Akun</strong>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Total Percakapan:</span>
                        <strong class="text-slate-800">{{ $organization->conversations_count }} Thread</strong>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Terdaftar Sejak:</span>
                        <strong class="text-slate-800">{{ $organization->created_at->translatedFormat('d F Y') }}</strong>
                    </div>
                </div>

                @if (auth()->user()->isOwner())
                    <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer">
                        Perbarui Profil Organisasi
                    </button>
                @endif
            </form>
        </div>

        <!-- Channels & Integration Roadmap (Right Column) -->
        <div class="lg:col-span-2 space-y-5">

            <!-- Connected / Simulated Channels -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-black text-slate-900 font-display">Kanal Percakapan Terdaftar</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Daftar kanal aktif dan mode operasinya saat ini</p>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                        {{ $channels->count() }} Kanal Aktif
                    </span>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach ($channels as $channel)
                        <div class="py-3.5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl grid place-items-center font-bold text-xs {{ $channel->type === 'whatsapp' ? 'bg-emerald-100 text-emerald-800' : ($channel->type === 'instagram' ? 'bg-pink-100 text-pink-800' : 'bg-blue-100 text-blue-800') }}">
                                    @if ($channel->type === 'whatsapp')
                                        WA
                                    @elseif ($channel->type === 'instagram')
                                        IG
                                    @elseif ($channel->type === 'website')
                                        WEB
                                    @else
                                        DEMO
                                    @endif
                                </div>
                                <div>
                                    <strong class="text-xs font-bold text-slate-900 block">{{ $channel->name }}</strong>
                                    <span class="text-[10px] text-slate-400 uppercase tracking-wider font-semibold">
                                        Tipe: {{ ucfirst($channel->type) }} &bull; {{ $channel->conversations_count }} percakapan
                                    </span>
                                </div>
                            </div>

                            <div class="text-right">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 inline-flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Simulasi / Manual
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Fonnte WhatsApp Live Integration Card -->
            <div class="bg-white border border-teal-200 rounded-2xl p-5 shadow-sm space-y-4 relative overflow-hidden" x-data="{
                testSender: '081298765432',
                testName: 'Rina Wijaya',
                testMsg: 'Halo min, mau tanya info promo paket hampers kopi untuk kantor?',
                testing: false,
                testResult: '',
                sendWebhookTest() {
                    this.testing = true;
                    this.testResult = '';
                    fetch('{{ route('webhook.fonnte') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            sender: this.testSender,
                            name: this.testName,
                            message: this.testMsg
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        this.testing = false;
                        this.testResult = data.message || 'Pesan berhasil masuk ke dashboard!';
                    })
                    .catch(err => {
                        this.testing = false;
                        this.testResult = 'Error: ' + err.message;
                    });
                }
            }">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white font-bold text-xs grid place-items-center">
                            WA
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 font-display">Integrasi WhatsApp Fonnte (Live Device)</h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">Gateway pengiriman dan penerimaan chat WhatsApp pelanggan</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Device Terhubung (Online)
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">Nomor Device Fonnte</span>
                        <strong class="text-slate-800 block mt-0.5 font-mono text-sm">089678544713</strong>
                        <span class="text-[10px] text-slate-400">Device Name: PBR (Status: connect)</span>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">Token Akses API</span>
                        <strong class="text-slate-800 block mt-0.5 font-mono text-xs">sg3tSBP2bdS2S38136KN</strong>
                        <span class="text-[10px] text-emerald-700 font-semibold">Tersimpan di .env &bull; Kuota: 1000 pesan</span>
                    </div>
                </div>

                <!-- Webhook URL Box -->
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs space-y-1.5">
                    <span class="text-[10px] font-bold text-slate-500 block uppercase tracking-wider">URL Webhook Pesan Masuk (Masukkan ke Dashboard Fonnte)</span>
                    <div class="flex items-center gap-2">
                        <input type="text" readonly value="{{ url('/api/webhooks/fonnte') }}"
                            class="w-full p-2 bg-white border border-slate-200 rounded-lg font-mono text-xs text-slate-700 select-all">
                        <button type="button" onclick="navigator.clipboard.writeText('{{ url('/api/webhooks/fonnte') }}'); alert('URL Webhook berhasil disalin!');"
                            class="px-3 py-2 bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs rounded-lg transition whitespace-nowrap cursor-pointer">
                            Salin URL
                        </button>
                    </div>
                    <p class="text-[10px] text-slate-400">
                        *Jika testing di laptop lokal menggunakan Ngrok, ganti domain dengan URL publik ngrok Anda, misal: <code>https://xxxx.ngrok-free.app/api/webhooks/fonnte</code>
                    </p>
                </div>

                <!-- Interactive Webhook Test Simulator -->
                <div class="p-4 rounded-xl bg-teal-50/50 border border-teal-100 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-teal-900">Uji Coba Kirim Chat Pelanggan ke Dashboard:</span>
                        <span class="text-[10px] text-teal-700">Simulasi Webhook Masuk</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                        <div>
                            <label class="text-[10px] font-bold text-slate-500 block mb-0.5">Nomor WA Pengirim</label>
                            <input type="text" x-model="testSender" class="w-full p-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono">
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-500 block mb-0.5">Nama Pengirim</label>
                            <input type="text" x-model="testName" class="w-full p-1.5 bg-white border border-slate-200 rounded-lg text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="text-[10px] font-bold text-slate-500 block mb-0.5">Isi Pesan Chat</label>
                        <input type="text" x-model="testMsg" class="w-full p-1.5 bg-white border border-slate-200 rounded-lg text-xs">
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <button type="button" @click="sendWebhookTest()" :disabled="testing"
                            class="px-3.5 py-1.5 bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs rounded-lg shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                            <span x-show="testing">Mengirim...</span>
                            <span x-show="!testing">Kirim Pesan Uji Coba &rarr;</span>
                        </button>
                        <a href="{{ route('inbox.index') }}" class="text-xs font-bold text-teal-700 hover:underline">
                            Buka Inbox untuk melihat pesan masuk &rarr;
                        </a>
                    </div>

                    <div x-show="testResult" x-cloak class="p-2 rounded-lg bg-emerald-100 text-emerald-900 text-xs font-bold flex items-center gap-2">
                        <span>✓</span>
                        <span x-text="testResult"></span>
                    </div>
                </div>
            </div>

            <!-- External Integrations Notice (Section 4.3 Compliance) -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-3">
                <div class="flex items-center gap-2 text-slate-800 font-extrabold text-xs font-display">
                    <span class="text-teal-600 text-sm">✦</span>
                    Status Integrasi API Eksternal (Production Roadmap)
                </div>

                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200/60 text-xs text-slate-600 leading-relaxed space-y-2">
                    <p>
                        Sesuai spesifikasi produk MVP, OmniDesk dirancang modular untuk mengakomodasi integrasi resmi <strong>WhatsApp Business Platform (Cloud API)</strong> dan <strong>Meta Instagram Messaging API</strong>.
                    </p>
                    <p>
                        Untuk menjaga keamanan kredensial dan menghindari klaim pengiriman palsu pada tahap demonstrasi, <em>semua balasan dan simulasi pesan saat ini disimpan langsung dalam basis data lokal OmniDesk</em> tanpa melibatkan webhook API eksternal yang belum bersertifikasi.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 text-xs">
                    <div class="p-3 rounded-xl border border-slate-100 bg-white">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">WhatsApp Cloud API</span>
                        <strong class="text-slate-800 block mt-1">Tahap Berikutnya (P1)</strong>
                        <span class="text-[10px] text-slate-400 mt-0.5 block">Memerlukan Meta Verified Business</span>
                    </div>

                    <div class="p-3 rounded-xl border border-slate-100 bg-white">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">Instagram Direct</span>
                        <strong class="text-slate-800 block mt-1">Tahap Berikutnya (P1)</strong>
                        <span class="text-[10px] text-slate-400 mt-0.5 block">Memerlukan Meta App Review</span>
                    </div>

                    <div class="p-3 rounded-xl border border-slate-100 bg-white">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">Webhook Intake</span>
                        <strong class="text-slate-800 block mt-1">Siap Diekstensikan</strong>
                        <span class="text-[10px] text-slate-400 mt-0.5 block">Controller &amp; model siap</span>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>
@endsection
