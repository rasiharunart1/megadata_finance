<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\Signatory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SignatoryController extends Controller
{
    use HandlesBulkActions;

    public function index(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $signatories = Signatory::orderBy('role_type')->orderBy('name')->get();

        return view('signatories.index', compact('signatories'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:100'],
            'role_type' => ['required', 'in:maker,approver'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $validated['is_active'] = $request->boolean('is_active', true);

        $signatory = Signatory::create($validated);

        activity('signatories')
            ->performedOn($signatory)
            ->causedBy($request->user())
            ->withProperties(['name' => $signatory->name, 'position' => $signatory->position, 'role_type' => $signatory->role_type])
            ->log('Tambah pejabat TTD');

        return response()->json(['ok' => true, 'message' => "Pejabat TTD {$signatory->name} ditambahkan."]);
    }

    public function update(Request $request, Signatory $signatory)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:100'],
            'role_type' => ['required', 'in:maker,approver'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $validated['is_active'] = $request->boolean('is_active', true);

        $signatory->update($validated);

        activity('signatories')
            ->performedOn($signatory)
            ->causedBy($request->user())
            ->withProperties(['name' => $signatory->name, 'position' => $signatory->position, 'role_type' => $signatory->role_type])
            ->log('Ubah pejabat TTD');

        return response()->json(['ok' => true, 'message' => "Pejabat TTD {$signatory->name} diperbarui."]);
    }

    public function destroy(Request $request, Signatory $signatory)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $name = $signatory->name;
        $signatory->delete();

        activity('signatories')
            ->performedOn($signatory)
            ->causedBy($request->user())
            ->withProperties(['name' => $name])
            ->log('Hapus pejabat TTD');

        return redirect()->route('signatories.index')->with('success', "Pejabat TTD {$name} dihapus.");
    }

    public function bulk(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'payload' => ['required', 'string'],
        ]);

        $rows = \App\Support\BulkParser::skipHeader(\App\Support\BulkParser::parse($validated['payload']));
        $created = 0;
        $errors = [];

        foreach ($rows as $i => $row) {
            [$name, $position, $roleType] = array_pad($row, 3, null);

            if (!$name || !$position || !in_array($roleType, ['maker', 'approver'], true)) {
                $errors[] = 'Baris ' . ($i + 1) . ': nama, jabatan, dan tipe (maker/approver) wajib.';
                continue;
            }

            $signatory = Signatory::create([
                'name' => trim($name),
                'position' => trim($position),
                'role_type' => $roleType,
                'is_active' => true,
            ]);
            $created++;

            activity('signatories')
                ->performedOn($signatory)
                ->causedBy($request->user())
                ->withProperties(['name' => $signatory->name, 'position' => $signatory->position, 'role_type' => $signatory->role_type])
                ->log("Bulk input: membuat pejabat TTD {$signatory->name}");
        }

        $msg = "{$created} pejabat TTD ditambahkan.";
        if ($errors) {
            $msg .= ' ' . count($errors) . ' baris gagal: ' . implode(' ', $errors);
        }

        return response()->json(['ok' => $created > 0, 'message' => $msg]);
    }

    // ===== BULK ACTIONS (select / select-all di halaman index) =====

    /**
     * Bulk hapus pejabat TTD (hard delete, semantics sama dengan destroy tunggal).
     */
    public function bulkDestroy(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $ids = $this->validateBulkIds($request);

        $deleted = DB::transaction(function () use ($ids, $request) {
            $deleted = 0;
            $signatories = Signatory::whereIn('id', $ids)->get();

            foreach ($signatories as $signatory) {
                activity('signatories')
                    ->performedOn($signatory)
                    ->causedBy($request->user())
                    ->withProperties(['name' => $signatory->name])
                    ->log('Hapus pejabat TTD');

                $signatory->delete();
                $deleted++;
            }

            return $deleted;
        });

        return redirect()->route('signatories.index')->with('success', "Bulk hapus: {$deleted} pejabat TTD dihapus.");
    }
}
