<?php

namespace App\Http\Controllers;

use App\Models\CashFlowCode;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Master Kode Arus Kas. Semua peran boleh melihat; tambah/ubah/hapus khusus admin (dijaga route).
 */
class CashFlowCodeController extends Controller
{
    public function index(): View
    {
        return view('cash-flow-codes.index', [
            'codes' => CashFlowCode::ordered()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validated($request);
        $code = CashFlowCode::create($validated);

        activity('kode-arus-kas')
            ->performedOn($code)
            ->causedBy($request->user())
            ->withProperties($validated)
            ->log("Membuat kode arus kas {$code->code}");

        return response()->json(['ok' => true, 'message' => "Kode arus kas {$code->code} ditambahkan."]);
    }

    public function update(Request $request, CashFlowCode $cashFlowCode): JsonResponse
    {
        $before = $cashFlowCode->only(['code', 'name', 'activity', 'is_active', 'sort_order']);
        $cashFlowCode->update($this->validated($request, $cashFlowCode));

        activity('kode-arus-kas')
            ->performedOn($cashFlowCode)
            ->causedBy($request->user())
            ->withProperties(['sebelum' => $before, 'sesudah' => $cashFlowCode->only(array_keys($before))])
            ->log("Mengubah kode arus kas {$cashFlowCode->code}");

        return response()->json(['ok' => true, 'message' => "Kode arus kas {$cashFlowCode->code} diperbarui."]);
    }

    /**
     * Hapus kode. Kode yang sudah dipakai di baris jurnal hanya dinonaktifkan agar laporan lama tetap utuh.
     */
    public function destroy(Request $request, CashFlowCode $cashFlowCode): RedirectResponse
    {
        $label = $cashFlowCode->code;

        if ($cashFlowCode->journalLines()->exists()) {
            $cashFlowCode->update(['is_active' => false]);

            activity('kode-arus-kas')
                ->performedOn($cashFlowCode)
                ->causedBy($request->user())
                ->withProperties(['code' => $label, 'alasan' => 'sudah dipakai di jurnal'])
                ->log("Menonaktifkan kode arus kas {$label}");

            return redirect()->route('cash-flow-codes.index')
                ->with('success', "Kode {$label} sudah dipakai di jurnal, jadi dinonaktifkan (tidak dihapus).");
        }
        $cashFlowCode->delete();

        activity('kode-arus-kas')
            ->causedBy($request->user())
            ->withProperties(['code' => $label])
            ->log("Menghapus kode arus kas {$label}");

        return redirect()->route('cash-flow-codes.index')->with('success', "Kode arus kas {$label} dihapus.");
    }

    /**
     * @return array{code: string, name: string, activity: string, is_active: bool, sort_order: int}
     */
    private function validated(Request $request, ?CashFlowCode $current = null): array
    {
        $request->merge(['code' => mb_strtoupper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'code' => [
                'required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/',
                Rule::unique('cash_flow_codes', 'code')
                    ->where('tenant_id', TenantContext::id())
                    ->ignore($current?->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'activity' => ['required', Rule::in(array_keys(CashFlowCode::ACTIVITY_LABELS))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.regex' => 'Kode hanya boleh huruf besar, angka, dan tanda hubung (contoh OPR-006).',
            'code.unique' => 'Kode arus kas ini sudah ada.',
        ]);

        return [
            'code' => $validated['code'],
            'name' => $validated['name'],
            'activity' => $validated['activity'],
            'sort_order' => (int) ($validated['sort_order'] ?? $current?->sort_order ?? 0),
            'is_active' => $request->boolean('is_active', $current === null),
        ];
    }
}
