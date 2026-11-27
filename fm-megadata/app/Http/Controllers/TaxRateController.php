<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\TaxRate;
use App\Support\BulkParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaxRateController extends Controller
{
    use HandlesBulkActions;

    public function index(): View
    {
        $taxRates = TaxRate::orderByDesc('effective_from')->paginate(20);

        return view('tax-rates.index', compact('taxRates'));
    }

    public function create(): View
    {
        return view('tax-rates.create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rate' => ['required', 'numeric', 'between:0,100', 'decimal:0,4'],
            'effective_from' => ['required', 'date'],
            'is_active' => ['boolean'],
        ]);

        $validated['rate'] = TaxRate::percentToFraction($validated['rate']);
        $taxRate = TaxRate::create($validated + ['is_active' => $validated['is_active'] ?? false]);

        activity('pajak')
            ->performedOn($taxRate)
            ->causedBy($request->user())
            ->withProperties(['name' => $taxRate->name, 'rate' => $taxRate->rate_percent.'%'])
            ->log("Membuat tarif pajak {$taxRate->name} {$taxRate->rate_percent}%");

        $redirect = redirect()->route('tax-rates.index')->with('success', 'Tarif pajak berhasil dibuat.');

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Tarif pajak berhasil dibuat.', 'redirect' => route('tax-rates.index')]);
        }

        return $redirect;
    }

    /**
     * Bulk create tarif pajak dari teks paste Excel.
     * Format kolom: nama \t rate \t berlaku_dari
     */
    public function bulkStore(Request $request): JsonResponse
    {
        $rows = BulkParser::skipHeader(BulkParser::parse((string) $request->input('data', '')));

        if (count($rows) === 0) {
            return response()->json(['ok' => false, 'errors' => [['row' => 0, 'message' => 'Tidak ada baris data yang terbaca.']]], 422);
        }

        $errors = [];
        $valid = [];

        foreach ($rows as $i => $cols) {
            $row = $i + 1;
            $name = $cols[0] ?? '';
            $rateRaw = $cols[1] ?? '';
            $dateRaw = $cols[2] ?? '';

            if ($name === '') {
                $errors[] = ['row' => $row, 'message' => 'Nama tarif wajib diisi.'];

                continue;
            }

            $rate = BulkParser::normalizeNumber($rateRaw);
            if ($rate === null || $rate < 0 || $rate > 100) {
                $errors[] = ['row' => $row, 'message' => "Tarif '{$rateRaw}' tidak valid (harus angka 0-100)."];

                continue;
            }

            $date = BulkParser::normalizeDate($dateRaw);
            if ($date === null) {
                $errors[] = ['row' => $row, 'message' => "Tanggal '{$dateRaw}' tidak valid. Gunakan YYYY-MM-DD atau DD/MM/YYYY."];

                continue;
            }

            $valid[] = ['name' => $name, 'rate' => TaxRate::percentToFraction($rate), 'effective_from' => $date];
        }

        if (count($errors) > 0) {
            return response()->json(['ok' => false, 'errors' => $errors], 422);
        }

        $created = DB::transaction(function () use ($valid, $request) {
            $count = 0;
            foreach ($valid as $v) {
                $taxRate = TaxRate::create($v + ['is_active' => true]);

                activity('pajak')
                    ->performedOn($taxRate)
                    ->causedBy($request->user())
                    ->withProperties(['nama' => $taxRate->name, 'rate' => $taxRate->rate_percent.'%'])
                    ->log("Bulk input: membuat tarif pajak {$taxRate->name}");

                $count++;
            }

            return $count;
        });

        redirect()->route('tax-rates.index')->with('success', "Bulk input {$created} tarif pajak berhasil.");

        return response()->json(['ok' => true, 'created' => $created, 'redirect' => route('tax-rates.index')]);
    }

    public function edit(TaxRate $taxRate): View
    {
        return view('tax-rates.edit', compact('taxRate'));
    }

    public function update(Request $request, TaxRate $taxRate): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rate' => ['required', 'numeric', 'between:0,100', 'decimal:0,4'],
            'effective_from' => ['required', 'date'],
            'is_active' => ['boolean'],
        ]);

        $validated['rate'] = TaxRate::percentToFraction($validated['rate']);
        $taxRate->update($validated + ['is_active' => $validated['is_active'] ?? false]);

        activity('pajak')
            ->performedOn($taxRate)
            ->causedBy($request->user())
            ->withProperties(['name' => $taxRate->name, 'rate' => $taxRate->rate_percent.'%', 'perubahan' => $taxRate->getChanges()])
            ->log("Mengubah tarif pajak {$taxRate->name}");

        return redirect()->route('tax-rates.index')->with('success', 'Tarif pajak berhasil diperbarui.');
    }

    /**
     * Hapus permanen tarif pajak.
     */
    public function destroy(TaxRate $taxRate): RedirectResponse
    {
        $name = $taxRate->name;

        DB::transaction(function () use ($taxRate, $name) {
            activity('pajak')
                ->performedOn($taxRate)
                ->causedBy(auth()->user())
                ->withProperties(['name' => $name, 'rate' => $taxRate->rate_percent.'%'])
                ->log("Menghapus tarif pajak {$name} (permanen)");

            $taxRate->delete();
        });

        return redirect()->route('tax-rates.index')->with('success', "Tarif pajak {$name} berhasil dihapus permanen.");
    }

    // ===== BULK ACTIONS (select / select-all di halaman index) =====

    /**
     * Bulk activate/deactivate tarif pajak (semantics sama dengan destroy tunggal).
     */
    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer'],
            'action' => ['required', 'in:activate,deactivate'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $activate = $validated['action'] === 'activate';

        [$updated, $skipped] = DB::transaction(function () use ($ids, $activate, $request) {
            $updated = 0;
            $skipped = 0;
            $taxRates = TaxRate::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($taxRates as $taxRate) {
                if ($taxRate->is_active === $activate) {
                    $skipped++;

                    continue;
                }

                $taxRate->update(['is_active' => $activate]);

                activity('pajak')
                    ->performedOn($taxRate)
                    ->causedBy($request->user())
                    ->withProperties(['name' => $taxRate->name, 'is_active' => $activate])
                    ->log($activate ? "Mengaktifkan tarif pajak {$taxRate->name}" : "Menonaktifkan tarif pajak {$taxRate->name}");

                $updated++;
            }

            return [$updated, $skipped];
        });

        $verb = $activate ? 'diaktifkan' : 'dinonaktifkan';
        $message = "Bulk update: {$updated} tarif pajak {$verb}.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (status sudah sesuai).";
        }

        return redirect()->route('tax-rates.index')->with('success', $message);
    }

    /**
     * Bulk hapus permanen tarif pajak.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $this->validateBulkIds($request);

        $deleted = DB::transaction(function () use ($ids, $request) {
            $deleted = 0;
            $taxRates = TaxRate::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($taxRates as $taxRate) {
                activity('pajak')
                    ->performedOn($taxRate)
                    ->causedBy($request->user())
                    ->withProperties(['name' => $taxRate->name, 'rate' => $taxRate->rate_percent.'%'])
                    ->log("Menghapus tarif pajak {$taxRate->name} (permanen)");

                $taxRate->delete();
                $deleted++;
            }

            return $deleted;
        });

        return redirect()->route('tax-rates.index')
            ->with('success', "Bulk hapus: {$deleted} tarif pajak dihapus permanen.");
    }
}
