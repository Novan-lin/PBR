@extends('layouts.app')

@section('title', 'Percakapan: ' . $conversation->subject)
@section('breadcrumb', 'Detail Percakapan')

@section('content')
<div class="space-y-5" x-data="{
    replyMode: 'agent',
    replyBody: '',
    generatingAi: false,
    insertTemplate(text) {
        this.replyBody = text;
    },
    generateAiReply() {
        this.generatingAi = true;
        fetch('{{ route('inbox.ai-reply', $conversation->id) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(res => res.json())
        .then(data => {
            this.generatingAi = false;
            if (data.suggestion) {
                this.replyBody = data.suggestion;
                this.replyMode = 'agent';
            }
        })
        .catch(err => {
            this.generatingAi = false;
            alert('Gagal mengambil balasan AI: ' + err.message);
        });
    }
}">

    <!-- Top Navigation & Actions -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-slate-200">
        <div class="flex items-center gap-3">
            <a href="{{ route('inbox.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 font-bold text-xs transition" title="Kembali ke Inbox">
                &larr;
            </a>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg font-black text-slate-900 font-display">
                        {{ $conversation->subject }}
                    </h1>
                    <!-- Status Badge -->
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $conversation->status === 'open' ? 'bg-teal-100 text-teal-800' : ($conversation->status === 'pending' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800') }}">
                        {{ $conversation->status_label }}
                    </span>
                    <!-- Priority Badge -->
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $conversation->priority === 'urgent' ? 'bg-rose-100 text-rose-700' : ($conversation->priority === 'high' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-700') }}">
                        {{ $conversation->priority_label }}
                    </span>
                </div>
                <div class="flex items-center gap-2 text-xs text-slate-500 mt-0.5">
                    <span class="font-bold text-slate-700">{{ $conversation->contact->name ?? 'Pelanggan' }}</span>
                    <span>&bull;</span>
                    <span>{{ $conversation->branch->name ?? 'Pusat' }}</span>
                    <span>&bull;</span>
                    <span class="font-semibold {{ $conversation->channel->type === 'whatsapp' ? 'text-emerald-600' : ($conversation->channel->type === 'instagram' ? 'text-pink-600' : 'text-blue-600') }}">
                        ● {{ $conversation->channel->name ?? 'Simulasi' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Quick Status & Claim Actions -->
        <div class="flex flex-wrap items-center gap-2">
            @if ($conversation->assigned_to === null && Gate::allows('claim', $conversation))
                <form method="POST" action="{{ route('inbox.claim', $conversation->id) }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-lg shadow-sm transition cursor-pointer">
                        Ambil Percakapan Ini
                    </button>
                </form>
            @endif

            <!-- Unified Status & Priority Form -->
            <form method="POST" action="{{ route('inbox.status', $conversation->id) }}" class="inline-flex items-center gap-1.5">
                @csrf
                @method('PATCH')
                <select name="status" class="px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg font-bold text-slate-700 focus:outline-none focus:ring-1 focus:ring-teal-500 cursor-pointer">
                    <option value="open" {{ $conversation->status === 'open' ? 'selected' : '' }}>Set: Terbuka</option>
                    <option value="pending" {{ $conversation->status === 'pending' ? 'selected' : '' }}>Set: Menunggu</option>
                    <option value="resolved" {{ $conversation->status === 'resolved' ? 'selected' : '' }}>Set: Selesai</option>
                </select>

                <select name="priority" class="px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg font-bold text-slate-700 focus:outline-none focus:ring-1 focus:ring-teal-500 cursor-pointer">
                    <option value="low" {{ $conversation->priority === 'low' ? 'selected' : '' }}>Prioritas: Rendah</option>
                    <option value="normal" {{ $conversation->priority === 'normal' ? 'selected' : '' }}>Prioritas: Normal</option>
                    <option value="high" {{ $conversation->priority === 'high' ? 'selected' : '' }}>Prioritas: Tinggi</option>
                    <option value="urgent" {{ $conversation->priority === 'urgent' ? 'selected' : '' }}>Prioritas: Mendesak</option>
                </select>

                <button type="submit" class="px-3.5 py-1.5 bg-teal-600 hover:bg-teal-700 active:bg-teal-800 text-white text-xs font-bold rounded-lg shadow-sm transition inline-flex items-center gap-1 cursor-pointer">
                    <span>✓</span>
                    <span>Simpan</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Simulation Mode Disclaimer Banner -->
    <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200/80 text-xs text-blue-900 flex items-start gap-2.5">
        <span class="text-blue-600 font-bold text-sm mt-0.5">ℹ</span>
        <div class="leading-relaxed">
            <strong>Kanal Simulasi (MVP):</strong> Pesan balasan yang dikirim dari OmniDesk disimpan secara internal di basis data. Aplikasi tidak mengirim pesan keluar langsung ke WhatsApp atau Instagram resmi pada tahap prototipe ini.
        </div>
    </div>

    <!-- 2-Column Main Layout: Messages Thread (Left) and Sidebar Info (Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        <!-- Message Thread Container & Composer -->
        <div class="lg:col-span-2 space-y-4">

            <!-- Message Stream Card -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4 min-h-[350px] max-h-[550px] overflow-y-auto custom-scrollbar flex flex-col">
                @if ($conversation->messages->isEmpty())
                    <div class="m-auto text-center py-12 text-slate-400 text-xs">
                        Belum ada pesan dalam percakapan ini.
                    </div>
                @else
                    @foreach ($conversation->messages as $msg)
                        @if ($msg->isCustomer())
                            <!-- Customer Message (Left) -->
                            <div class="flex items-start gap-3 max-w-[85%] self-start">
                                <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-bold text-xs grid place-items-center flex-shrink-0">
                                    {{ strtoupper(substr($conversation->contact->name ?? 'P', 0, 2)) }}
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="text-xs font-bold text-slate-800">{{ $conversation->contact->name ?? 'Pelanggan' }}</span>
                                        <span class="text-[10px] text-slate-400">{{ $msg->sent_at->translatedFormat('H:i') }} WIB</span>
                                    </div>
                                    <div class="bg-slate-100 text-slate-800 p-3.5 rounded-2xl rounded-tl-xs text-xs leading-relaxed border border-slate-200/60">
                                        {{ $msg->body }}
                                    </div>
                                </div>
                            </div>

                        @elseif ($msg->isAgent())
                            <!-- Agent Message (Right) -->
                            <div class="flex items-start gap-3 max-w-[85%] self-end flex-row-reverse text-right">
                                <div class="w-8 h-8 rounded-full bg-teal-600 text-white font-bold text-xs grid place-items-center flex-shrink-0">
                                    {{ strtoupper(substr($msg->senderUser->name ?? 'A', 0, 2)) }}
                                </div>
                                <div>
                                    <div class="flex items-center justify-end gap-2 mb-1">
                                        <span class="text-[10px] text-slate-400">{{ $msg->sent_at->translatedFormat('H:i') }} WIB</span>
                                        <span class="text-xs font-bold text-teal-900">{{ $msg->senderUser->name ?? 'Agen CS' }}</span>
                                        <span class="text-[9px] bg-teal-100 text-teal-800 px-1.5 py-0.2 rounded font-semibold">Petugas</span>
                                    </div>
                                    <div class="bg-teal-50 text-teal-950 p-3.5 rounded-2xl rounded-tr-xs text-xs leading-relaxed border border-teal-200 text-left">
                                        {{ $msg->body }}
                                    </div>
                                </div>
                            </div>

                        @elseif ($msg->isInternalNote())
                            <!-- Internal Note (Centered Alert Style) -->
                            <div class="w-full my-2 p-3.5 rounded-xl bg-amber-50/90 border border-amber-300 text-amber-900 text-xs">
                                <div class="flex items-center justify-between mb-1 text-[11px] font-bold">
                                    <span class="flex items-center gap-1.5">
                                        <span>🔒 Catatan Internal (Hanya Staf)</span>
                                        <span class="text-amber-700 font-normal">&bull; {{ $msg->senderUser->name ?? 'Staf' }}</span>
                                    </span>
                                    <span class="text-[10px] text-amber-700 font-normal">{{ $msg->sent_at->translatedFormat('d M H:i') }} WIB</span>
                                </div>
                                <p class="leading-relaxed whitespace-pre-wrap">{{ $msg->body }}</p>
                            </div>
                        @endif
                    @endforeach
                @endif
            </div>

            <!-- Composer Form -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-sm space-y-3">
                <form method="POST" action="{{ route('inbox.reply', $conversation->id) }}">
                    @csrf

                    <!-- Composer Mode Tabs -->
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 mb-2">
                        <div class="flex items-center gap-2">
                            <button type="button" @click="replyMode = 'agent'"
                                :class="replyMode === 'agent' ? 'bg-teal-600 text-white font-bold' : 'text-slate-500 hover:bg-slate-100'"
                                class="px-3 py-1 text-xs rounded-lg transition cursor-pointer">
                                Balas Pelanggan (Demo)
                            </button>
                            <button type="button" @click="replyMode = 'internal_note'"
                                :class="replyMode === 'internal_note' ? 'bg-amber-600 text-white font-bold' : 'text-slate-500 hover:bg-slate-100'"
                                class="px-3 py-1 text-xs rounded-lg transition cursor-pointer">
                                🔒 Catatan Internal
                            </button>
                        </div>

                        <!-- AI & Canned Quick Replies -->
                        <div class="flex items-center gap-2">
                            <button type="button" @click="generateAiReply()" :disabled="generatingAi"
                                class="text-[11px] px-2.5 py-1 bg-purple-50 hover:bg-purple-100 border border-purple-200 text-purple-800 font-bold rounded-lg transition flex items-center gap-1 cursor-pointer">
                                <span x-show="!generatingAi">✨ Rekomendasi AI (Pengelola Toko)</span>
                                <span x-show="generatingAi" class="animate-pulse">Sedang merumuskan balasan...</span>
                            </button>

                            <div class="hidden sm:block">
                                <select @change="insertTemplate($event.target.value); $event.target.value = ''"
                                    class="text-[11px] px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-slate-600 focus:outline-none">
                                    <option value="">+ Sisipkan Template Cepat</option>
                                    @foreach ($cannedReplies as $reply)
                                        <option value="{{ $reply }}">{{ Str::limit($reply, 35) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="sender_type" :value="replyMode">

                    <!-- Textarea with Live Character Count -->
                    <div>
                        <textarea name="body" rows="3" x-model="replyBody" required maxlength="5000"
                            :placeholder="replyMode === 'agent' ? 'Ketik balasan untuk pelanggan...' : 'Tulis catatan rahasia internal tim (misal kendala stok, info driver)...'"
                            class="w-full p-3 text-xs bg-slate-50/50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800 transition custom-scrollbar"></textarea>
                    </div>

                    <!-- Composer Footer Actions -->
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-2">
                        <div class="flex items-center gap-2 text-xs">
                            <span class="text-[11px] text-slate-400">Status setelah kirim:</span>
                            <select name="quick_status" class="text-xs px-2 py-1 bg-white border border-slate-200 rounded-lg font-medium text-slate-700">
                                <option value="">Tetap ({{ $conversation->status_label }})</option>
                                <option value="pending">Ubah ke Menunggu</option>
                                <option value="resolved">Ubah ke Selesai</option>
                            </select>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-3">
                            <span class="text-[10px] text-slate-400" x-text="replyBody.length + '/5000'"></span>
                            <button type="submit"
                                :class="replyMode === 'agent' ? 'bg-teal-600 hover:bg-teal-700' : 'bg-amber-600 hover:bg-amber-700'"
                                class="px-4 py-2 text-white font-bold text-xs rounded-xl shadow-md transition cursor-pointer">
                                <span x-text="replyMode === 'agent' ? 'Kirim Balasan' : 'Simpan Catatan'"></span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

        </div>

        <!-- Sidebar Info: Customer & Assignment (Right Column) -->
        <div class="space-y-5">

            <!-- Customer Details Card -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h2 class="text-sm font-black text-slate-900 font-display">Data Pelanggan</h2>
                    <a href="{{ route('contacts.show', $conversation->contact_id) }}" class="text-[11px] font-bold text-teal-700 hover:underline">
                        Lihat Riwayat &rarr;
                    </a>
                </div>

                <div class="space-y-2 text-xs">
                    <div>
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Nama Kontak</span>
                        <strong class="text-slate-800 text-xs">{{ $conversation->contact->name }}</strong>
                    </div>

                    <div>
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Nomor Telepon</span>
                        <span class="text-slate-700 font-mono">{{ $conversation->contact->phone ?: '-' }}</span>
                    </div>

                    <div>
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Email</span>
                        <span class="text-slate-700">{{ $conversation->contact->email ?: '-' }}</span>
                    </div>

                    @if ($conversation->contact->notes)
                        <div>
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Catatan Khusus</span>
                            <p class="text-slate-600 text-[11px] bg-slate-50 p-2 rounded-lg mt-0.5">{{ $conversation->contact->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Penugasan Petugas / Assignment Card -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-3">
                <div class="pb-2 border-b border-slate-100">
                    <h2 class="text-sm font-black text-slate-900 font-display">Penugasan &amp; Wilayah</h2>
                    <p class="text-[10px] text-slate-400 mt-0.5">Penanggung jawab percakapan</p>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Cabang Bertugas</span>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="px-2 py-0.5 rounded font-mono font-bold text-[10px] bg-slate-100 text-slate-700">
                                {{ $conversation->branch->code }}
                            </span>
                            <span class="font-bold text-slate-800">{{ $conversation->branch->name }}</span>
                        </div>
                    </div>

                    <!-- Assign / Reassign Form (Owner & Branch Manager) -->
                    @if (Gate::allows('assign', $conversation))
                        <form method="POST" action="{{ route('inbox.assign', $conversation->id) }}" class="space-y-2 pt-1">
                            @csrf
                            @method('PATCH')
                            <label for="assigned_to" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                Agen Penanggung Jawab
                            </label>
                            <select id="assigned_to" name="assigned_to" class="w-full p-2 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none">
                                <option value="">-- Belum Ditugaskan --</option>
                                @foreach ($availableAgents as $agent)
                                    <option value="{{ $agent->id }}" {{ $conversation->assigned_to == $agent->id ? 'selected' : '' }}>
                                        {{ $agent->name }} ({{ $agent->role === 'owner' ? 'Pusat' : ($agent->branch->code ?? 'Cabang') }})
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="w-full py-1.5 px-3 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs rounded-lg transition cursor-pointer">
                                Simpan Penugasan
                            </button>
                        </form>
                    @else
                        <div>
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Agen Penanggung Jawab</span>
                            <strong class="text-slate-800 block mt-0.5">{{ $conversation->assignee->name ?? 'Belum Ditugaskan' }}</strong>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Conversation Meta Card -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-2.5 text-xs">
                <h2 class="text-xs font-black text-slate-900 uppercase tracking-wider text-[10px] text-slate-400">Informasi Thread</h2>

                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-400">ID Percakapan</span>
                    <span class="font-mono font-bold text-slate-700">#{{ $conversation->id }}</span>
                </div>

                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-400">Masuk Pertama Kali</span>
                    <span class="text-slate-700">{{ $conversation->created_at->translatedFormat('d M Y, H:i') }}</span>
                </div>

                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-400">Respons Pertama</span>
                    <span class="text-slate-700">
                        {{ $conversation->first_response_at ? $conversation->first_response_at->translatedFormat('d M Y, H:i') : 'Belum direspon' }}
                    </span>
                </div>

                @if ($conversation->resolved_at)
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-400">Selesai Pada</span>
                        <span class="text-slate-700">{{ $conversation->resolved_at->translatedFormat('d M Y, H:i') }}</span>
                    </div>
                @endif

                <div class="flex justify-between py-1">
                    <span class="text-slate-400">Kanal Penghubung</span>
                    <span class="font-medium text-slate-700">{{ $conversation->channel->name ?? 'Simulasi' }}</span>
                </div>
            </div>

        </div>

    </div>

</div>
@endsection
