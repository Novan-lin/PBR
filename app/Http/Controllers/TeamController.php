<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user->isOwner()) {
            abort(403, 'Hanya admin pusat yang dapat mengelola anggota tim.');
        }

        $users = User::where('organization_id', $user->organization_id)
            ->with('branch')
            ->orderBy('name')
            ->get();

        $branches = Branch::where('organization_id', $user->organization_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('team.index', compact('users', 'branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isOwner()) {
            abort(403, 'Hanya admin pusat yang dapat menambahkan anggota tim.');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(6)],
            'role' => ['required', 'in:owner,branch_manager,agent'],
            'branch_id' => [
                'nullable',
                'required_if:role,branch_manager,agent',
                Rule::exists('branches', 'id')->where('organization_id', $user->organization_id),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'branch_id.required_if' => 'Cabang wajib dipilih untuk manajer cabang dan agen.',
        ]);

        $created = User::create([
            'organization_id' => $user->organization_id,
            'branch_id' => $request->role === 'owner' ? null : $request->branch_id,
            'name' => trim($request->name),
            'email' => strtolower(trim($request->email)),
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'phone' => trim((string) $request->phone) ?: null,
            'is_active' => true,
        ]);

        AuditLog::record(
            $user->organization_id,
            $user->id,
            'User',
            $created->id,
            'user_created',
            ['name' => $created->name, 'email' => $created->email, 'role' => $created->role]
        );

        return redirect()->route('team.index')
            ->with('status', 'Pengguna '.$created->name.' berhasil ditambahkan ke tim.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isOwner()) {
            abort(403, 'Hanya admin pusat yang dapat mengubah data anggota tim.');
        }

        $targetUser = User::where('organization_id', $user->organization_id)->findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($targetUser->id)],
            'password' => ['nullable', 'string', Password::min(6)],
            'role' => ['required', 'in:owner,branch_manager,agent'],
            'branch_id' => [
                'nullable',
                'required_if:role,branch_manager,agent',
                Rule::exists('branches', 'id')->where('organization_id', $user->organization_id),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['required', 'boolean'],
        ]);

        // Prevent self-demotion or self-deactivation if current user
        if ($targetUser->id === $user->id) {
            if ($request->role !== 'owner') {
                return back()->withErrors(['role' => 'Anda tidak dapat menurunkan role akun Anda sendiri.']);
            }
            if (! $request->is_active) {
                return back()->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
            }
        }

        $updates = [
            'name' => trim($request->name),
            'email' => strtolower(trim($request->email)),
            'role' => $request->role,
            'branch_id' => $request->role === 'owner' ? null : $request->branch_id,
            'phone' => trim((string) $request->phone) ?: null,
            'is_active' => (bool) $request->is_active,
        ];

        if (! empty($request->password)) {
            $updates['password'] = Hash::make($request->password);
        }

        $targetUser->update($updates);

        AuditLog::record(
            $user->organization_id,
            $user->id,
            'User',
            $targetUser->id,
            'user_updated',
            ['name' => $targetUser->name, 'role' => $targetUser->role, 'is_active' => $targetUser->is_active]
        );

        return redirect()->route('team.index')
            ->with('status', 'Data pengguna '.$targetUser->name.' berhasil diperbarui.');
    }
}
