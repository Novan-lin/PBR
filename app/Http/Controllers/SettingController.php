<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Channel;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $organization = Organization::withCount(['branches', 'users', 'contacts', 'conversations'])
            ->findOrFail($user->organization_id);

        $channels = Channel::where('organization_id', $user->organization_id)
            ->withCount('conversations')
            ->orderBy('name')
            ->get();

        return view('settings.index', compact('organization', 'channels'));
    }

    public function updateOrganization(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isOwner()) {
            abort(403, 'Hanya admin pusat yang dapat mengubah profil organisasi.');
        }

        $organization = Organization::findOrFail($user->organization_id);

        $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        $organization->update(['name' => trim($request->name)]);

        AuditLog::record(
            $organization->id,
            $user->id,
            'Organization',
            $organization->id,
            'organization_updated',
            ['name' => $organization->name]
        );

        return back()->with('status', 'Profil organisasi berhasil diperbarui.');
    }
}
