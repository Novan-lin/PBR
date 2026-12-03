<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Contact::where('organization_id', $user->organization_id)
            ->withCount('conversations');

        if ($search = trim((string) $request->input('search'))) {
            $likeOperator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            $query->where(function ($q) use ($search, $likeOperator) {
                $q->where('name', $likeOperator, "%{$search}%")
                    ->orWhere('phone', $likeOperator, "%{$search}%")
                    ->orWhere('email', $likeOperator, "%{$search}%");
            });
        }

        $contacts = $query->orderBy('name')->paginate(12)->withQueryString();

        return view('contacts.index', compact('contacts'));
    }

    public function show(Request $request, int $id): View
    {
        $user = $request->user();

        $contact = Contact::where('organization_id', $user->organization_id)
            ->findOrFail($id);

        // Fetch past conversations scoped to user's permissions
        $conversations = Conversation::forUser($user)
            ->where('contact_id', $contact->id)
            ->with(['branch', 'channel', 'assignee', 'latestMessage'])
            ->orderByRaw('COALESCE(last_message_at, updated_at) DESC')
            ->get();

        return view('contacts.show', compact('contact', 'conversations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Nama kontak wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $contact = Contact::create([
            'organization_id' => $user->organization_id,
            'name' => trim($request->name),
            'phone' => trim((string) $request->phone) ?: null,
            'email' => trim((string) $request->email) ?: null,
            'notes' => trim((string) $request->notes) ?: null,
        ]);

        return redirect()->route('contacts.show', $contact->id)
            ->with('status', 'Kontak baru berhasil disimpan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        $contact = Contact::where('organization_id', $user->organization_id)
            ->findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $contact->update([
            'name' => trim($request->name),
            'phone' => trim((string) $request->phone) ?: null,
            'email' => trim((string) $request->email) ?: null,
            'notes' => trim((string) $request->notes) ?: null,
        ]);

        return back()->with('status', 'Data kontak berhasil diperbarui.');
    }
}
