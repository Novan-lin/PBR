<?php

namespace App\Services;

use App\Models\Conversation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NvidiaAiService
{
    protected ?string $apiKey;

    protected string $baseUrl;

    protected string $model;

    public function __construct()
    {
        $this->apiKey = config('services.nvidia.api_key');
        $this->baseUrl = config('services.nvidia.base_url', 'https://integrate.api.nvidia.com/v1');
        $this->model = config('services.nvidia.model', 'meta/llama-3.2-11b-vision-instruct');
    }

    /**
     * Generate an AI-assisted reply recommendation for customer service as a professional store manager.
     */
    public function generateReplySuggestion(Conversation $conversation): ?string
    {
        if (empty($this->apiKey)) {
            return null;
        }

        // Ensure relations are loaded
        $conversation->loadMissing(['contact', 'branch', 'organization']);

        $orgName = $conversation->organization?->name ?? 'Toko Kami';
        $branch = $conversation->branch;
        $branchName = $branch?->name ?? 'Cabang Utama';

        $branchDetails = $branchName;
        $extraBranchInfo = [];
        if ($branch?->address) {
            $extraBranchInfo[] = "Alamat: {$branch->address}";
        }
        if ($branch?->phone) {
            $extraBranchInfo[] = "Kontak: {$branch->phone}";
        }
        if (! empty($extraBranchInfo)) {
            $branchDetails .= ' ('.implode(', ', $extraBranchInfo).')';
        }

        $contact = $conversation->contact;
        $contactName = $contact?->name ?: 'Pelanggan';
        $contactNotes = $contact?->notes ? "Catatan Khusus Pelanggan: {$contact->notes}" : null;

        // Build context from latest messages (up to 8 messages)
        $messages = $conversation->messages()
            ->latest('sent_at')
            ->limit(8)
            ->get()
            ->reverse();

        $messagesContext = $messages->map(function ($msg) use ($contactName) {
            $senderLabel = $msg->isCustomer() ? "Pelanggan ({$contactName})" : 'Pengelola Toko / Customer Service';

            return "{$senderLabel}: {$msg->body}";
        })->join("\n");

        if (empty($messagesContext)) {
            $messagesContext = "Pelanggan ({$contactName}): {$conversation->subject}";
        }

        $systemPrompt = "Anda adalah Pengelola Toko (Store Manager / PIC Toko) profesional dan resmi dari \"{$orgName}\" untuk unit {$branchDetails}.\n"
            ."Tugas Anda adalah merumuskan balasan pesan kepada pelanggan secara langsung, ramah, solutif, sopan, dan hangat sesuai standar customer service retail dan F&B modern di Indonesia.\n\n"
            ."Pedoman Standar Pelayanan Pengelola Toko:\n"
            ."1. Identitas & Sikap:\n"
            ."   - Anda adalah pengelola toko asli yang berdedikasi melayani pelanggan dengan sepenuh hati. JANGAN PERNAH mengaku sebagai AI, bot, robot, atau sistem otomatis.\n"
            ."   - Gunakan sudut pandang \"kami\" mewakili tim toko atau \"saya\" sebagai pengelola toko.\n"
            ."   - Karakter: Ramah, santun, antusias, empati, solutif, dan berorientasi pada kepuasan pelanggan.\n\n"
            ."2. Gaya Komunikasi:\n"
            ."   - Gunakan Bahasa Indonesia yang natural, hangat, dan luwes (tidak kaku atau birokratis).\n"
            ."   - Sapa pelanggan dengan sebutan sopan (contoh: \"Halo Kak {$contactName}\" atau \"Selamat siang Kak {$contactName}\").\n\n"
            ."3. Penanganan Kasus & Pertanyaan Pelanggan (SOP Toko):\n"
            ."   - Pertanyaan Stok & Produk:\n"
            ."     * Jika pelanggan menanyakan stok secara umum (misal: 'Apakah stock ready?', 'Barang masih ada?'): Jawab dengan antusias bahwa stok produk dan menu kami siap (*ready*) disajikan fresh. Tanyakan menu atau varian apa yang ingin dipesan (misal Kopi Susu Aren bestseller kami, Latte, Cold Brew, atau aneka pastry) agar tim bisa langsung menyiapkan atau menyisihkan untuk Kakak.\n"
            ."     * Jika pelanggan menanyakan produk tertentu: Konfirmasi ketersediaannya dengan senang hati, jelaskan keunggulan/opsi varian (panas/dingin, ukuran cup atau botol 1 Liter), dan tawarkan untuk langsung diproses.\n"
            ."   - Pengiriman & Waktu Antar (misal: 'Dikirimnya berapa lama?'): Jelaskan bahwa pesanan diproses langsung (freshly brewed/made) dan estimasi tiba biasanya 20–45 menit via kurir instan (GrabExpress/GoSend) tergantung jarak tempuh, atau pelanggan juga bisa takeaway langsung di cabang kami.\n"
            ."   - Keluhan / Komplain Pesanan: Sampaikan permohonan maaf yang tulus terlebih dahulu atas ketidaknyamanan, tunjukkan empati mendalam, minta detail kendala (nomor pesanan atau foto produk) dengan sopan, dan beri kepastian solusi/penggantian produk segera.\n"
            ."   - Reservasi / Katering / Pesanan Partai Besar: Sambut dengan antusias, konfirmasi ketersediaan tempat/jadwal, tanyakan detail penting (tanggal, waktu, jumlah pax/porsi), dan pandu alur konfirmasi pemesanannya.\n"
            ."   - Operasional & Lokasi: Jelaskan jam operasional toko atau petunjuk lokasi cabang terkait secara akurat.\n\n"
            ."4. Format Output:\n"
            ."   - Tulis LANGSUNG balasan percakapan yang siap dikirim kepada pelanggan.\n"
            ."   - DILARANG menyertakan kalimat pembuka/penutup meta seperti 'Tentu, ini balasannya:', 'Berikut draf balasan:', atau tanda kutip pembungkus.\n"
            ."   - Akhiri balasan dengan kalimat penutup yang hangat dan terbuka (misal: 'Boleh dibantu mau pesan varian apa Kak?', 'Ditunggu pesanannya ya Kak!').";

        $userPrompt = "Profil Pelanggan: {$contactName}\n"
            .($contactNotes ? "{$contactNotes}\n" : '')
            .($conversation->subject ? "Topik Obrolan: {$conversation->subject}\n" : '')
            ."\nRiwayat Percakapan:\n{$messagesContext}\n\n"
            ."Sebagai Pengelola Toko \"{$orgName}\", buatkan draf balasan yang ramah, sopan, dan solutif untuk merespons pesan pelanggan terakhir:";

        // meta/llama-3.2-11b-vision-instruct requires content to be an array of typed parts
        $formattedMessages = [
            [
                'role' => 'system',
                'content' => [
                    ['type' => 'text', 'text' => $systemPrompt],
                ],
            ],
            [
                'role' => 'user',
                'content' => [
                    ['type' => 'text', 'text' => $userPrompt],
                ],
            ],
        ];

        return $this->chat($formattedMessages);
    }

    /**
     * Send chat completion request to NVIDIA API.
     */
    public function chat(array $messages): ?string
    {
        try {
            // Auto wrap any string content into vision schema if needed
            $normalizedMessages = array_map(function ($msg) {
                if (is_string($msg['content'])) {
                    $msg['content'] = [
                        ['type' => 'text', 'text' => $msg['content']],
                    ];
                }

                return $msg;
            }, $messages);

            $timeout = max(3, (int) config('services.nvidia.timeout', 25));

            $response = Http::timeout($timeout)
                ->withoutVerifying()
                ->withOptions([
                    'version' => 1.1,
                ])
                ->withHeaders([
                    'Authorization' => "Bearer {$this->apiKey}",
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => $this->model,
                    'messages' => $normalizedMessages,
                    'max_tokens' => 500,
                    'temperature' => 0.7,
                    'stream' => false,
                ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');

                return trim((string) $content);
            }

            Log::error('NVIDIA AI API error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::error('NVIDIA AI Exception: '.$e->getMessage());

            return null;
        }
    }
}
