<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\FonnteService;
use App\Services\NvidiaAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Conversation::forUser($user)
            ->with(['contact', 'branch', 'channel', 'assignee', 'latestMessage']);

        // Quick Counts for status tabs (cached with organization version)
        $version = Cache::get("org_{$user->organization_id}_cache_version", 1);
        $counts = Cache::remember("inbox_counts_v{$version}_u{$user->id}", now()->addMinutes(10), function () use ($user) {
            return [
                'all' => (clone Conversation::forUser($user))->count(),
                'open' => (clone Conversation::forUser($user))->where('status', 'open')->count(),
                'pending' => (clone Conversation::forUser($user))->where('status', 'pending')->count(),
                'resolved' => (clone Conversation::forUser($user))->where('status', 'resolved')->count(),
                'unassigned' => (clone Conversation::forUser($user))->whereIn('status', ['open', 'pending'])->whereNull('assigned_to')->count(),
            ];
        });

        $countAll = $counts['all'];
        $countOpen = $counts['open'];
        $countPending = $counts['pending'];
        $countResolved = $counts['resolved'];
        $countUnassigned = $counts['unassigned'];

        // Search
        if ($search = trim((string) $request->input('search'))) {
            $likeOperator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            $query->where(function ($q) use ($search, $likeOperator) {
                $q->where('subject', $likeOperator, "%{$search}%")
                    ->orWhereHas('contact', function ($cq) use ($search, $likeOperator) {
                        $cq->where('name', $likeOperator, "%{$search}%")
                            ->orWhere('phone', $likeOperator, "%{$search}%")
                            ->orWhere('email', $likeOperator, "%{$search}%");
                    })
                    ->orWhereHas('messages', function ($mq) use ($search, $likeOperator) {
                        $mq->where('body', $likeOperator, "%{$search}%");
                    });
            });
        }

        // Status Filter
        $status = $request->input('status');
        if ($status === 'unassigned') {
            $query->whereIn('status', ['open', 'pending'])->whereNull('assigned_to');
        } elseif (in_array($status, ['open', 'pending', 'resolved'])) {
            $query->where('status', $status);
        }

        // Priority Filter
        if ($priority = $request->input('priority')) {
            if (in_array($priority, ['low', 'normal', 'high', 'urgent'])) {
                $query->where('priority', $priority);
            }
        }

        // Branch Filter (allowed for Owner; others already constrained by scope)
        if ($user->isOwner() && $branchId = $request->input('branch_id')) {
            $query->where('branch_id', $branchId);
        }

        // Channel Filter
        if ($channelId = $request->input('channel_id')) {
            $query->where('channel_id', $channelId);
        }

        // Assignee Filter
        if ($assignedTo = $request->input('assigned_to')) {
            if ($assignedTo === 'unassigned') {
                $query->whereNull('assigned_to');
            } else {
                $query->where('assigned_to', $assignedTo);
            }
        }

        $conversations = $query->orderByRaw('COALESCE(last_message_at, updated_at) DESC')
            ->paginate(10)
            ->withQueryString();

        // Filter Options
        $branches = $user->isOwner()
            ? Branch::where('organization_id', $user->organization_id)->where('is_active', true)->orderBy('name')->get()
            : Branch::where('id', $user->branch_id)->get();

        $channels = Channel::where('organization_id', $user->organization_id)->where('is_active', true)->orderBy('name')->get();

        $agentsQuery = User::where('organization_id', $user->organization_id)->where('is_active', true);
        if ($user->isBranchManager() || $user->isAgent()) {
            $agentsQuery->where('branch_id', $user->branch_id);
        }
        $agents = $agentsQuery->orderBy('name')->get();

        return view('conversations.index', compact(
            'conversations',
            'branches',
            'channels',
            'agents',
            'countAll',
            'countOpen',
            'countPending',
            'countResolved',
            'countUnassigned'
        ));
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        $branches = $user->isOwner()
            ? Branch::where('organization_id', $user->organization_id)->where('is_active', true)->orderBy('name')->get()
            : Branch::where('id', $user->branch_id)->get();

        $channels = Channel::where('organization_id', $user->organization_id)->where('is_active', true)->orderBy('name')->get();
        $contacts = Contact::where('organization_id', $user->organization_id)->orderBy('name')->get();

        return view('conversations.create', compact('branches', 'channels', 'contacts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'branch_id' => [
                'required',
                Rule::exists('branches', 'id')->where('organization_id', $user->organization_id),
            ],
            'channel_id' => [
                'required',
                Rule::exists('channels', 'id')->where('organization_id', $user->organization_id),
            ],
            'contact_type' => ['required', 'in:existing,new'],
            'contact_id' => [
                'required_if:contact_type,existing',
                'nullable',
                Rule::exists('contacts', 'id')->where('organization_id', $user->organization_id),
            ],
            'new_contact_name' => ['required_if:contact_type,new', 'nullable', 'string', 'max:150'],
            'new_contact_phone' => ['nullable', 'string', 'max:50'],
            'new_contact_email' => ['nullable', 'email', 'max:150'],
            'subject' => ['required', 'string', 'max:255'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'initial_message' => ['required', 'string', 'max:5000'],
        ], [
            'branch_id.required' => 'Cabang wajib dipilih.',
            'channel_id.required' => 'Kanal wajib dipilih.',
            'subject.required' => 'Subjek percakapan wajib diisi.',
            'initial_message.required' => 'Pesan awal wajib diisi.',
            'new_contact_name.required_if' => 'Nama kontak baru wajib diisi.',
        ]);

        // Branch Manager & Agent cannot create conversation for other branches
        if (! $user->canAccessBranch((int) $request->branch_id)) {
            abort(403, 'Anda tidak memiliki hak untuk membuat percakapan di cabang ini.');
        }

        $conversation = DB::transaction(function () use ($request, $user) {
            // Resolve contact
            if ($request->contact_type === 'new') {
                $contact = Contact::create([
                    'organization_id' => $user->organization_id,
                    'name' => trim($request->new_contact_name),
                    'phone' => trim((string) $request->new_contact_phone) ?: null,
                    'email' => trim((string) $request->new_contact_email) ?: null,
                ]);
            } else {
                $contact = Contact::where('organization_id', $user->organization_id)
                    ->findOrFail($request->contact_id);
            }

            // Create conversation
            $conversation = Conversation::create([
                'organization_id' => $user->organization_id,
                'branch_id' => $request->branch_id,
                'contact_id' => $contact->id,
                'channel_id' => $request->channel_id,
                'assigned_to' => $user->isAgent() ? $user->id : null,
                'subject' => trim($request->subject),
                'status' => 'open',
                'priority' => $request->priority,
                'last_message_at' => now(),
                'first_response_at' => null,
            ]);

            // Create first message (customer inquiry)
            Message::create([
                'organization_id' => $user->organization_id,
                'conversation_id' => $conversation->id,
                'sender_type' => 'customer',
                'body' => trim($request->initial_message),
                'message_type' => 'text',
                'sent_at' => now(),
            ]);

            AuditLog::record(
                $user->organization_id,
                $user->id,
                'Conversation',
                $conversation->id,
                'conversation_created',
                ['subject' => $conversation->subject, 'channel_id' => $conversation->channel_id]
            );

            return $conversation;
        });

        return redirect()->route('inbox.show', $conversation->id)
            ->with('status', 'Percakapan berhasil dibuat.');
    }

    public function show(Request $request, int $id): View
    {
        $user = $request->user();

        $conversation = Conversation::where('organization_id', $user->organization_id)
            ->with(['contact', 'branch', 'channel', 'assignee', 'messages.senderUser'])
            ->findOrFail($id);

        if (! Gate::allows('view', $conversation)) {
            abort(403, 'Anda tidak memiliki hak akses ke percakapan cabang ini.');
        }

        // Available agents for assignment
        $availableAgents = User::where('organization_id', $user->organization_id)
            ->where('is_active', true)
            ->where(function ($q) use ($conversation) {
                $q->where('branch_id', $conversation->branch_id)
                    ->orWhere('role', 'owner');
            })
            ->orderBy('name')
            ->get();

        // Quick canned reply templates
        $cannedReplies = [
            'Halo Kak, terima kasih telah menghubungi kami. Mohon ditunggu sebentar ya, kami segera cek pesanan Kakak.',
            'Pesanan Kakak sedang kami koordinasikan dengan tim barista/dapur cabang. Kami akan segera kabari begitu siap.',
            'Mohon maaf sebesar-besarnya atas ketidaknyamanan ini. Kami akan kirimkan penggantian/solusi terbaik secepatnya.',
            'Terima kasih telah berkunjung ke outlet kami! Semoga harimu menyenangkan :)',
        ];

        return view('conversations.show', compact('conversation', 'availableAgents', 'cannedReplies'));
    }

    public function reply(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        $conversation = Conversation::where('organization_id', $user->organization_id)
            ->findOrFail($id);

        if (! Gate::allows('reply', $conversation)) {
            abort(403, 'Anda tidak memiliki hak untuk membalas percakapan ini.');
        }

        $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'sender_type' => ['required', 'in:agent,internal_note'],
            'quick_status' => ['nullable', 'in:open,pending,resolved'],
        ], [
            'body.required' => 'Pesan balasan tidak boleh kosong.',
            'body.max' => 'Pesan maksimal 5.000 karakter.',
        ]);

        $body = trim($request->body);
        if (empty($body)) {
            return back()->withErrors(['body' => 'Pesan balasan tidak boleh hanya berisi spasi kosong.']);
        }

        DB::transaction(function () use ($request, $user, $conversation, $body) {
            $senderType = $request->sender_type;

            Message::create([
                'organization_id' => $user->organization_id,
                'conversation_id' => $conversation->id,
                'sender_type' => $senderType,
                'sender_user_id' => $user->id,
                'body' => $body,
                'message_type' => 'text',
                'sent_at' => now(),
            ]);

            $updates = [
                'last_message_at' => now(),
            ];

            if ($senderType === 'agent' && $conversation->first_response_at === null) {
                $updates['first_response_at'] = now();
            }

            // If conversation had not been assigned yet, assign them automatically upon reply
            if ($conversation->assigned_to === null) {
                $updates['assigned_to'] = $user->id;
            }

            // Quick status update if supplied
            if ($quickStatus = $request->input('quick_status')) {
                if (in_array($quickStatus, ['open', 'pending', 'resolved'])) {
                    $updates['status'] = $quickStatus;
                    if ($quickStatus === 'resolved') {
                        $updates['resolved_at'] = now();
                        if ($conversation->assigned_to === null) {
                            $updates['assigned_to'] = $user->id;
                        }
                    } elseif ($conversation->status === 'resolved') {
                        $updates['resolved_at'] = null;
                    }
                }
            }

            $conversation->update($updates);

            AuditLog::record(
                $user->organization_id,
                $user->id,
                'Conversation',
                $conversation->id,
                $senderType === 'internal_note' ? 'internal_note_added' : 'message_sent',
                ['sender_type' => $senderType]
            );
        });

        $msg = $request->sender_type === 'internal_note' ? 'Catatan internal tersimpan.' : 'Balasan berhasil disimpan.';

        // Attempt delivery via Fonnte if conversation is on a WhatsApp channel
        if ($request->sender_type === 'agent' && $conversation->channel && $conversation->channel->type === 'whatsapp' && $conversation->contact && $conversation->contact->phone) {
            $fonnte = app(FonnteService::class);
            $sendResult = $fonnte->sendMessage($conversation->contact->phone, $body);
            if (! empty($sendResult['status'])) {
                $msg = 'Balasan berhasil dikirim langsung ke WhatsApp pelanggan!';
            }
        }

        return redirect()->route('inbox.show', $conversation->id)->with('status', $msg);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        $conversation = Conversation::where('organization_id', $user->organization_id)->findOrFail($id);

        if (! Gate::allows('updateStatus', $conversation)) {
            abort(403, 'Anda tidak berhak mengubah status percakapan ini.');
        }

        $request->validate([
            'status' => ['required', 'in:open,pending,resolved'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
        ]);

        $oldStatus = $conversation->status;
        $newStatus = $request->status;

        $updates = ['status' => $newStatus];
        if ($newStatus === 'resolved') {
            $updates['resolved_at'] = now();
            // Automatically assign to the current user who resolved it if still unassigned
            if ($conversation->assigned_to === null) {
                $updates['assigned_to'] = $user->id;
            }
        } elseif ($oldStatus === 'resolved') {
            $updates['resolved_at'] = null;
        }

        $priorityChanged = false;
        if ($request->filled('priority') && $request->priority !== $conversation->priority && Gate::allows('updatePriority', $conversation)) {
            $oldPriority = $conversation->priority;
            $updates['priority'] = $request->priority;
            $priorityChanged = true;
        }

        $conversation->update($updates);

        AuditLog::record(
            $user->organization_id,
            $user->id,
            'Conversation',
            $conversation->id,
            'status_updated',
            ['old_status' => $oldStatus, 'new_status' => $newStatus]
        );

        if ($priorityChanged) {
            AuditLog::record(
                $user->organization_id,
                $user->id,
                'Conversation',
                $conversation->id,
                'priority_updated',
                ['old_priority' => $oldPriority, 'new_priority' => $request->priority]
            );
        }

        return back()->with('status', 'Informasi percakapan berhasil diperbarui.');
    }

    public function updatePriority(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        $conversation = Conversation::where('organization_id', $user->organization_id)->findOrFail($id);

        if (! Gate::allows('updatePriority', $conversation)) {
            abort(403, 'Anda tidak berhak mengubah prioritas percakapan ini.');
        }

        $request->validate([
            'priority' => ['required', 'in:low,normal,high,urgent'],
        ]);

        $oldPriority = $conversation->priority;
        $newPriority = $request->priority;

        $conversation->update(['priority' => $newPriority]);

        AuditLog::record(
            $user->organization_id,
            $user->id,
            'Conversation',
            $conversation->id,
            'priority_updated',
            ['old_priority' => $oldPriority, 'new_priority' => $newPriority]
        );

        return back()->with('status', 'Prioritas percakapan diperbarui menjadi '.$conversation->priority_label.'.');
    }

    public function assign(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        $conversation = Conversation::where('organization_id', $user->organization_id)->findOrFail($id);

        if (! Gate::allows('assign', $conversation)) {
            abort(403, 'Hanya admin pusat atau manajer cabang yang dapat menugaskan percakapan ini.');
        }

        $request->validate([
            'assigned_to' => [
                'nullable',
                Rule::exists('users', 'id')->where('organization_id', $user->organization_id),
            ],
        ]);

        $assignedToId = $request->assigned_to ? (int) $request->assigned_to : null;

        if ($assignedToId !== null) {
            $assignee = User::where('organization_id', $user->organization_id)->findOrFail($assignedToId);

            // If user is branch manager, can only assign within their branch
            if ($user->isBranchManager() && (int) $assignee->branch_id !== (int) $user->branch_id) {
                abort(403, 'Manajer cabang hanya dapat menugaskan percakapan ke petugas di cabangnya.');
            }

            // Assignee cannot be from another branch if assignee is an agent
            if ($assignee->isAgent() && (int) $assignee->branch_id !== (int) $conversation->branch_id) {
                abort(403, 'Petugas yang ditugaskan harus berasal dari cabang percakapan terkait.');
            }
        }

        $oldAssignee = $conversation->assigned_to;
        $conversation->update(['assigned_to' => $assignedToId]);

        AuditLog::record(
            $user->organization_id,
            $user->id,
            'Conversation',
            $conversation->id,
            'assigned_updated',
            ['old_assigned_to' => $oldAssignee, 'new_assigned_to' => $assignedToId]
        );

        $msg = $assignedToId ? 'Percakapan berhasil ditugaskan.' : 'Penugasan percakapan berhasil dibatalkan.';

        return back()->with('status', $msg);
    }

    public function claim(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        $conversation = Conversation::where('organization_id', $user->organization_id)->findOrFail($id);

        if (! Gate::allows('claim', $conversation)) {
            abort(403, 'Anda tidak berhak mengambil percakapan ini.');
        }

        $conversation->update(['assigned_to' => $user->id]);

        AuditLog::record(
            $user->organization_id,
            $user->id,
            'Conversation',
            $conversation->id,
            'claimed_by_agent',
            ['agent_id' => $user->id]
        );

        return back()->with('status', 'Percakapan berhasil Anda ambil.');
    }

    /**
     * Generate smart AI reply suggestion using NVIDIA Llama model.
     */
    public function generateAiReply(Request $request, int $id, NvidiaAiService $aiService): JsonResponse
    {
        $user = $request->user();

        $conversation = Conversation::where('organization_id', $user->organization_id)
            ->with(['contact', 'branch', 'organization', 'messages'])
            ->findOrFail($id);

        if (! Gate::allows('view', $conversation)) {
            abort(403, 'Akses ditolak.');
        }

        $suggestion = $aiService->generateReplySuggestion($conversation);

        $contactName = $conversation->contact?->name ?: 'Kak';
        $orgName = $conversation->organization?->name ?: 'kami';

        return response()->json([
            'status' => ! empty($suggestion),
            'suggestion' => $suggestion ?: "Halo Kak {$contactName}, terima kasih telah menghubungi {$orgName}. Ada yang bisa kami bantu seputar pesanan atau layanan kami?",
        ]);
    }
}
