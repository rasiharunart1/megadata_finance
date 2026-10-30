<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\Account;
use App\Models\BumdesAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BumdesAdjustmentController extends Controller
{
    use HandlesBulkActions;

    public function index(Request $request)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $adjustments = BumdesAdjustment::with('account')
            ->orderByDesc('id')
            ->get();

        $accounts = Account::whereIn('category', ['biaya_produksi', 'biaya_operasional', 'beban_lain', 'beban_bhp_uso', 'pendapatan', 'pendapatan_lain'])
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'category']);

        return view('bumdes-adjustments.index', [
            'adjustments' => $adjustments,
            'accounts' => $accounts,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'adjustment' => ['required', 'numeric', 'min:0.01'],
            'note' => ['required', 'string', 'max:500'],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $adjustment = BumdesAdjustment::create($validated);

        activity('bumdes_adjustments')
            ->performedOn($adjustment)
            ->causedBy($request->user())
            ->withProperties(['account' => $adjustment->account?->code, 'adjustment' => $validated['adjustment']])
            ->log('Menambah penyesuaian BUMDes');

        return back()->with('success', 'Penyesuaian BUMDes ditambahkan.');
    }

    public function bulkStore(Request $request)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'payload' => ['required', 'string'],
        ]);

        $rows = \App\Support\BulkParser::skipHeader(\App\Support\BulkParser::parse($validated['payload']));
        $created = 0;
        $errors = [];

        foreach ($rows as $i => $row) {
            // Format: kode_akun|nilai|catatan|tahun|bulan
            [$code, $value, $note, $year, $month] = array_pad(array_map('trim', $row), 5, '');

            $account = Account::where('code', $code)->first();
            if (! $account) {
                $errors[] = 'Baris ' . ($i + 2) . ': akun ' . $code . ' tidak ditemukan.';
                continue;
            }

            if (! is_numeric($value) || (float) $value <= 0) {
                $errors[] = 'Baris ' . ($i + 2) . ': nilai harus angka positif.';
                continue;
            }

            BumdesAdjustment::create([
                'account_id' => $account->id,
                'adjustment' => (float) $value,
                'note' => $note ?: 'Penyesuaian BUMDes',
                'year' => $year !== '' ? (int) $year : null,
                'month' => $month !== '' ? (int) $month : null,
            ]);
            $created++;
        }

        activity('bumdes_adjustments')
            ->causedBy($request->user())
            ->withProperties(['created' => $created, 'errors' => count($errors)])
            ->log('Import massal penyesuaian BUMDes');

        $message = $created . ' penyesuaian ditambahkan.';
        if ($errors) {
            return back()->with('warning', $message . ' Error: ' . implode(' ', $errors));
        }

        return back()->with('success', $message);
    }

    public function update(Request $request, BumdesAdjustment $bumdesAdjustment)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'adjustment' => ['required', 'numeric', 'min:0.01'],
            'note' => ['required', 'string', 'max:500'],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $bumdesAdjustment->update($validated);

        activity('bumdes_adjustments')
            ->performedOn($bumdesAdjustment)
            ->causedBy($request->user())
            ->withProperties(['adjustment' => $validated['adjustment']])
            ->log('Mengubah penyesuaian BUMDes');

        return back()->with('success', 'Penyesuaian diperbarui.');
    }

    public function destroy(Request $request, BumdesAdjustment $bumdesAdjustment)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $bumdesAdjustment->delete();

        activity('bumdes_adjustments')
            ->performedOn($bumdesAdjustment)
            ->causedBy($request->user())
            ->log('Menghapus penyesuaian BUMDes');

        return back()->with('success', 'Penyesuaian dihapus.');
    }

    // ===== BULK ACTIONS (select / select-all di halaman index) =====

    /**
     * Bulk hapus penyesuaian BUMDes (hard delete, semantics sama dengan destroy tunggal).
     */
    public function bulkDestroy(Request $request)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $ids = $this->validateBulkIds($request);

        $deleted = DB::transaction(function () use ($ids, $request) {
            $deleted = 0;
            $adjustments = BumdesAdjustment::whereIn('id', $ids)->get();

            foreach ($adjustments as $adjustment) {
                activity('bumdes_adjustments')
                    ->performedOn($adjustment)
                    ->causedBy($request->user())
                    ->log('Menghapus penyesuaian BUMDes');

                $adjustment->delete();
                $deleted++;
            }

            return $deleted;
        });

        return back()->with('success', "Bulk hapus: {$deleted} penyesuaian dihapus.");
    }
}
