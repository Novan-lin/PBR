<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user->isOwner()) {
            abort(403, 'Hanya admin pusat yang dapat mengelola cabang.');
        }

        $branches = Branch::where('organization_id', $user->organization_id)
            ->withCount(['conversations', 'users'])
            ->orderBy('name')
            ->get();

        return view('branches.index', compact('branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isOwner()) {
            abort(403, 'Hanya admin pusat yang dapat menambahkan cabang.');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('branches')->where(fn ($query) => $query->where('organization_id', $user->organization_id)),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama cabang wajib diisi.',
            'code.required' => 'Kode cabang wajib diisi.',
            'code.unique' => 'Kode cabang sudah digunakan di organisasi Anda.',
        ]);

        $branch = Branch::create([
            'organization_id' => $user->organization_id,
            'name' => trim($request->name),
            'code' => strtoupper(trim($request->code)),
            'address' => trim((string) $request->address) ?: null,
            'phone' => trim((string) $request->phone) ?: null,
            'is_active' => true,
        ]);

        AuditLog::record(
            $user->organization_id,
            $user->id,
            'Branch',
            $branch->id,
            'branch_created',
            ['name' => $branch->name, 'code' => $branch->code]
        );

        return redirect()->route('branches.index')->with('status', 'Cabang '.$branch->name.' berhasil ditambahkan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isOwner()) {
            abort(403, 'Hanya admin pusat yang dapat mengubah cabang.');
        }

        $branch = Branch::where('organization_id', $user->organization_id)->findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('branches')
                    ->where(fn ($query) => $query->where('organization_id', $user->organization_id))
                    ->ignore($branch->id),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama cabang wajib diisi.',
            'code.required' => 'Kode cabang wajib diisi.',
            'code.unique' => 'Kode cabang sudah digunakan di organisasi Anda.',
        ]);

        $branch->update([
            'name' => trim($request->name),
            'code' => strtoupper(trim($request->code)),
            'address' => trim((string) $request->address) ?: null,
            'phone' => trim((string) $request->phone) ?: null,
            'is_active' => (bool) $request->is_active,
        ]);

        AuditLog::record(
            $user->organization_id,
            $user->id,
            'Branch',
            $branch->id,
            'branch_updated',
            ['name' => $branch->name, 'is_active' => $branch->is_active]
        );

        return redirect()->route('branches.index')->with('status', 'Cabang '.$branch->name.' berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isOwner()) {
            abort(403, 'Hanya admin pusat yang dapat menonaktifkan cabang.');
        }

        $branch = Branch::where('organization_id', $user->organization_id)->findOrFail($id);

        // Deactivate safely rather than hard deleting to preserve conversation history and audit trails
        $branch->update(['is_active' => false]);
        $branch->delete(); // Soft delete

        AuditLog::record(
            $user->organization_id,
            $user->id,
            'Branch',
            $branch->id,
            'branch_soft_deleted',
            ['name' => $branch->name]
        );

        return redirect()->route('branches.index')->with('status', 'Cabang '.$branch->name.' dinonaktifkan.');
    }
}
