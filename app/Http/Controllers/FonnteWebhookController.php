<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Organization;
use App\Services\FonnteService;
use App\Services\NvidiaAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FonnteWebhookController extends Controller
{
    /**
     * Handle incoming webhook from Fonnte.
     */
    public function handle(Request $request): JsonResponse
    {
        @set_time_limit(120);
        $data = $request->all();
        if (empty($data) || (! isset($data['sender']) && ! isset($data['from']))) {
            $raw = $request->getContent();
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $data = array_merge($data, $decoded);
            }
        }

        Log::info('Fonnte parsed payload', $data);

        // Extract parameters from Fonnte payload
        $sender = trim((string) ($data['sender'] ?? $data['from'] ?? ''));
        $body = trim((string) ($data['message'] ?? $data['text'] ?? ''));
        $name = trim((string) ($data['name'] ?? $data['pushname'] ?? ''));

        // If body is empty (e.g. device status ping or empty event), acknowledge safely
        if (empty($sender) || empty($body)) {
            return response()->json([
                'status' => true,
                'message' => 'Empty sender or message payload ignored.',
            ]);
        }

        // 1. Get Target Organization (Kopi Kita as default or first active)
        $organization = Organization::where('slug', 'kopi-kita')->first() ?? Organization::first();
        if (! $organization) {
            return response()->json(['status' => false, 'message' => 'No active organization found.'], 500);
        }

        // 2. Resolve WhatsApp Channel
        $channel = Channel::firstOrCreate(
            [
                'organization_id' => $organization->id,
                'type' => 'whatsapp',
            ],
            [
                'name' => 'WhatsApp Fonnte (Live)',
                'connection_mode' => 'connected',
                'is_active' => true,
            ]
        );
        if ($channel->connection_mode !== 'connected') {
            $channel->update(['connection_mode' => 'connected', 'name' => 'WhatsApp Fonnte (Live)']);
        }

        // 3. Resolve Target Branch (Default to first active branch or create HQ branch)
        $branch = Branch::where('organization_id', $organization->id)
            ->where('is_active', true)
            ->first();

        if (! $branch) {
            $branch = Branch::firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'code' => 'PST',
                ],
                [
                    'name' => 'Kantor Pusat',
                    'is_active' => true,
                ]
            );
        }

        // 4. Resolve or Create Contact
        $contact = Contact::where('organization_id', $organization->id)
            ->where(function ($q) use ($sender) {
                $q->where('phone', $sender)
                    ->orWhere('phone', 'like', '%'.substr($sender, -9));
            })
            ->first();

        if (! $contact) {
            $contact = Contact::create([
                'organization_id' => $organization->id,
                'name' => $name ?: 'Pelanggan WA ('.substr($sender, -4).')',
                'phone' => $sender,
                'notes' => 'Kontak otomatis dari pesan WhatsApp masuk.',
            ]);
        } elseif (! empty($name)) {
            $contact->update(['name' => $name]);
        }

        // 5. Resolve Existing Open/Pending Conversation or Create New
        $conversation = Conversation::where('organization_id', $organization->id)
            ->where('contact_id', $contact->id)
            ->where('channel_id', $channel->id)
            ->whereIn('status', ['open', 'pending'])
            ->latest('id')
            ->first();

        if (! $conversation) {
            $conversation = Conversation::create([
                'organization_id' => $organization->id,
                'branch_id' => $branch ? $branch->id : 1,
                'contact_id' => $contact->id,
                'channel_id' => $channel->id,
                'assigned_to' => null,
                'subject' => Str::limit($body, 50, '...'),
                'status' => 'open',
                'priority' => 'normal',
                'last_message_at' => now(),
                'first_response_at' => null,
            ]);
        } else {
            $conversation->update([
                'last_message_at' => now(),
                'status' => 'open',
                'resolved_at' => null,
            ]);
        }

        // 6. Save Incoming Message
        $message = Message::create([
            'organization_id' => $organization->id,
            'conversation_id' => $conversation->id,
            'sender_type' => 'customer',
            'sender_user_id' => null,
            'body' => $body,
            'message_type' => 'text',
            'sent_at' => now(),
        ]);

        // 7. Auto-reply from Store Manager AI (or triggered when testing / configured)
        $isAutoReply = str_contains(strtolower($name), 'titus')
            || str_contains(strtolower($contact->name), 'titus')
            || str_contains(strtolower($body), 'titus')
            || config('services.ai.auto_reply_all', false)
            || config('services.titus.auto_reply_all', false);

        $aiReply = null;
        if ($isAutoReply) {
            try {
                /** @var NvidiaAiService $aiService */
                $aiService = app(NvidiaAiService::class);
                $aiReply = $aiService->generateReplySuggestion($conversation);
            } catch (\Throwable $e) {
                Log::warning('NVIDIA AI error in webhook: '.$e->getMessage());
            }

            // Fallback response if AI is slow or cold-starting so WhatsApp user always gets immediate reply
            if (empty($aiReply)) {
                $orgName = $organization->name ?? 'Toko Kami';
                $branchName = $branch ? "Cabang {$branch->name}" : '';
                $aiReply = "Halo Kak {$contact->name}! Terima kasih telah menghubungi {$orgName} {$branchName}. "
                    .'Pesan Anda sudah kami terima dan tim pengelola toko kami akan segera membantu dengan senang hati.';
            }

            try {
                // Record agent message in conversation
                Message::create([
                    'organization_id' => $organization->id,
                    'conversation_id' => $conversation->id,
                    'sender_type' => 'agent',
                    'sender_user_id' => null, // AI Agent
                    'body' => $aiReply,
                    'message_type' => 'text',
                    'sent_at' => now(),
                ]);

                $conversation->update([
                    'last_message_at' => now(),
                    'first_response_at' => $conversation->first_response_at ?? now(),
                ]);

                // Send back to WhatsApp via Fonnte
                /** @var FonnteService $fonnteService */
                $fonnteService = app(FonnteService::class);
                $fonnteService->sendMessage($sender, $aiReply);

                AuditLog::record(
                    $organization->id,
                    null,
                    'Conversation',
                    $conversation->id,
                    'ai_store_auto_replied',
                    [
                        'recipient' => $sender,
                        'reply' => Str::limit($aiReply, 50),
                    ]
                );
            } catch (\Throwable $e) {
                Log::error('AI Auto-Reply dispatch failed: '.$e->getMessage());
            }
        }

        // 8. Record Audit Log for incoming message
        AuditLog::record(
            $organization->id,
            null,
            'Conversation',
            $conversation->id,
            'incoming_whatsapp_message',
            [
                'sender' => $sender,
                'channel' => 'fonnte_whatsapp',
                'snippet' => Str::limit($body, 30),
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Pesan WhatsApp berhasil diterima dan diproses oleh OmniDesk.',
            'conversation_id' => $conversation->id,
            'contact' => $contact->name,
            'ai_replied' => ! empty($aiReply),
            'titus_replied' => ! empty($aiReply),
            'reply' => $aiReply,
        ]);
    }
}
