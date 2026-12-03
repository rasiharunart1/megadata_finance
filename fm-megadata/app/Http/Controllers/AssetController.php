<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\Account;
use App\Models\Asset;
use App\Models\CashFlowCode;
use App\Models\Period;
use App\Rules\TenantAccount;
use App\Services\AssetDisposalService;
use App\Services\DepreciationService;
use App\Support\BulkParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssetController extends Controller
{
    use HandlesBulkActions;

    public function index(Request $request): View
    {
        $assets = Asset::query()
            ->when($request->input('search'), fn ($q, $search) => $q->where(fn ($q) => $q
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('code', 'ilike', "%{$search}%")))
            ->when(! $request->boolean('include_inactive'), fn ($q) => $q->where('is_active', true))
            ->with(['assetAccount', 'accumulatedDepreciationAccount', 'expenseAccount'])
            ->orderBy('code')
            ->paginate(20)
            ->withQueryString();

        return view('assets.index', $this->formOptions() + ['assets' => $assets]);
    }

    public function create(): View
    {
        return view('assets.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $this->validateAsset($request);

        $asset = Asset::create($validated + [
            'monthly_depreciation' => $request->filled('monthly_depreciation')
                ? $request->decimal('monthly_depreciation')
                : null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        activity('aset')
            ->performedOn($asset)
            ->causedBy($request->user())
            ->withProperties(['code' => $asset->code, 'name' => $asset->name, 'cost' => $asset->acquisition_cost])
            ->log("Membuat aset {$asset->code}");

        $redirect = redirect()->route('assets.index')->with('success', "Aset {$asset->code} berhasil dibuat.");

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => "Aset {$asset->code} berhasil dibuat.", 'redirect' => route('assets.index')]);
        }

        return $redirect;
    }

    /**
     * Bulk create aset dari teks paste Excel.
     * Format kolom: kode \t nama \t kode_akun_aset \t kode_akun_akum \t kode_akun_beban \t harga \t kuantitas (ops) \t satuan (ops) \t harga_satuan (ops) \t tanggal \t umur_bulan \t residu (ops) \t penyusutan_bulanan (ops) \t mulai_penyusutan (ops) \t catatan (ops)
     */
    public function bulkStore(Request $request): JsonResponse
    {
        $rows = BulkParser::skipHeader(BulkParser::parse((string) $request->input('data', '')));

        if (count($rows) === 0) {
            return response()->json(['ok' => false, 'errors' => [['row' => 0, 'message' => 'Tidak ada baris data yang terbaca.']]], 422);
        }

        $errors = [];
        $valid = [];
        $seenCodes = [];

        foreach ($rows as $i => $cols) {
            $row = $i + 1;
            $code = $cols[0] ?? '';
            $name = $cols[1] ?? '';
            $assetCode = $cols[2] ?? '';
            $accumCode = $cols[3] ?? '';
            $expenseCode = $cols[4] ?? '';
            $costRaw = $cols[5] ?? '';

            // Format lama (tanpa kuantitas): kolom 6 = tanggal. Format baru: kolom 6-8 = kuantitas/satuan/harga satuan.
            if (BulkParser::normalizeDate($cols[6] ?? '') !== null) {
                $qtyRaw = '';
                $unitRaw = '';
                $unitPriceRaw = '';
                $dateRaw = $cols[6] ?? '';
                $lifeRaw = $cols[7] ?? '';
                $salvageRaw = $cols[8] ?? '';
                $monthlyRaw = $cols[9] ?? '';
                $startDateRaw = $cols[10] ?? '';
                $notes = $cols[11] ?? '';
            } else {
                $qtyRaw = $cols[6] ?? '';
                $unitRaw = $cols[7] ?? '';
                $unitPriceRaw = $cols[8] ?? '';
                $dateRaw = $cols[9] ?? '';
                $lifeRaw = $cols[10] ?? '';
                $salvageRaw = $cols[11] ?? '';
                $monthlyRaw = $cols[12] ?? '';
                $startDateRaw = $cols[13] ?? '';
                $notes = $cols[14] ?? '';
            }

            if ($code === '' || $name === '') {
                $errors[] = ['row' => $row, 'message' => 'Kode dan nama aset wajib diisi.'];

                continue;
            }

            if (isset($seenCodes[$code]) || Asset::where('code', $code)->exists()) {
                $errors[] = ['row' => $row, 'message' => "Kode '{$code}' sudah ada (duplikat)."];

                continue;
            }
            $seenCodes[$code] = true;

            $cost = BulkParser::normalizeNumber($costRaw);
            if ($cost === null || $cost < 0) {
                $errors[] = ['row' => $row, 'message' => "Harga perolehan '{$costRaw}' tidak valid."];

                continue;
            }

            $qty = $qtyRaw === '' ? null : BulkParser::normalizeNumber($qtyRaw);
            if ($qty === null && $qtyRaw !== '') {
                $errors[] = ['row' => $row, 'message' => "Kuantitas '$qtyRaw' tidak valid."];

                continue;
            }
            $unitPrice = $unitPriceRaw === '' ? null : BulkParser::normalizeNumber($unitPriceRaw);
            if ($unitPrice === null && $unitPriceRaw !== '') {
                $errors[] = ['row' => $row, 'message' => "Harga satuan '$unitPriceRaw' tidak valid."];

                continue;
            }

            $date = BulkParser::normalizeDate($dateRaw);
            if ($date === null) {
                $errors[] = ['row' => $row, 'message' => "Tanggal perolehan '{$dateRaw}' tidak valid."];

                continue;
            }

            $life = BulkParser::normalizeNumber($lifeRaw);
            if ($life === null || $life < 1 || $life > 600 || floor($life) != $life) {
                $errors[] = ['row' => $row, 'message' => "Umur ekonomis '{$lifeRaw}' tidak valid (bulan, 1-600)."];

                continue;
            }

            $salvage = $salvageRaw === '' ? 0 : BulkParser::normalizeNumber($salvageRaw);
            if ($salvage === null || $salvage < 0) {
                $errors[] = ['row' => $row, 'message' => "Nilai residu '{$salvageRaw}' tidak valid."];

                continue;
            }

            $monthly = $monthlyRaw === '' ? null : BulkParser::normalizeNumber($monthlyRaw);
            if ($monthly === null && $monthlyRaw !== '') {
                $errors[] = ['row' => $row, 'message' => "Penyusutan per bulan '{$monthlyRaw}' tidak valid."];

                continue;
            }

            $startDate = $startDateRaw === '' ? null : BulkParser::normalizeDate($startDateRaw);
            if ($startDate === null && $startDateRaw !== '') {
                $errors[] = ['row' => $row, 'message' => "Tanggal mulai penyusutan '{$startDateRaw}' tidak valid."];

                continue;
            }

            $valid[] = [
                'code' => $code,
                'name' => $name,
                'asset_code' => $assetCode,
                'accum_code' => $accumCode,
                'expense_code' => $expenseCode,
                'acquisition_cost' => $cost,
                'quantity' => $qty,
                'unit' => $unitRaw !== '' ? $unitRaw : null,
                'unit_price' => $unitPrice,
                'acquisition_date' => $date,
                'useful_life_months' => (int) $life,
                'salvage_value' => $salvage,
                'monthly_depreciation' => $monthly,
                'depreciation_start_date' => $startDate,
                'notes' => $notes !== '' ? $notes : null,
                'row' => $row,
            ];
        }

        // Resolve kode akun
        $accountIds = [];
        foreach ($valid as $v) {
            foreach (['asset_code', 'accum_code', 'expense_code'] as $field) {
                $code = $v[$field];
                if ($code === '') {
                    $errors[] = ['row' => $v['row'], 'message' => 'Kode akun aset / akumulasi / beban wajib diisi.'];
                    $v['invalid'] = true;

                    continue 2;
                }
                $account = Account::where('code', $code)->first();
                if (! $account) {
                    $errors[] = ['row' => $v['row'], 'message' => "Kode akun '{$code}' tidak ditemukan."];
                    $v['invalid'] = true;

                    continue 2;
                }
                $accountIds[$v['code']][$field] = $account->id;
            }
        }
        $valid = array_values(array_filter($valid, fn ($v) => ! ($v['invalid'] ?? false)));

        if (count($errors) > 0) {
            return response()->json(['ok' => false, 'errors' => $errors], 422);
        }

        $created = DB::transaction(function () use ($valid, $accountIds, $request) {
            $count = 0;
            foreach ($valid as $v) {
                $asset = Asset::create([
                    'code' => $v['code'],
                    'name' => $v['name'],
                    'asset_account_id' => $accountIds[$v['code']]['asset_code'],
                    'accumulated_depreciation_account_id' => $accountIds[$v['code']]['accum_code'],
                    'expense_account_id' => $accountIds[$v['code']]['expense_code'],
                    'acquisition_cost' => $v['acquisition_cost'],
                    'quantity' => $v['quantity'] ?? 1,
                    'unit' => $v['unit'],
                    'unit_price' => $v['unit_price'],
                    'acquisition_date' => $v['acquisition_date'],
                    'useful_life_months' => $v['useful_life_months'],
                    'salvage_value' => $v['salvage_value'],
                    'monthly_depreciation' => $v['monthly_depreciation'],
                    'depreciation_start_date' => $v['depreciation_start_date'],
                    'notes' => $v['notes'],
                    'is_active' => true,
                ]);

                activity('aset')
                    ->performedOn($asset)
                    ->causedBy($request->user())
                    ->withProperties(['code' => $asset->code, 'name' => $asset->name])
                    ->log("Bulk input: membuat aset {$asset->code} {$asset->name}");

                $count++;
            }

            return $count;
        });

        redirect()->route('assets.index')->with('success', "Bulk input {$created} aset berhasil.");

        return response()->json(['ok' => true, 'created' => $created, 'redirect' => route('assets.index')]);
    }

    public function edit(Asset $asset): View
    {
        return view('assets.create', array_merge($this->formOptions(), ['asset' => $asset]));
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $this->validateAsset($request, $asset->id);

        $asset->update($validated + [
            'monthly_depreciation' => $request->filled('monthly_depreciation')
                ? $request->decimal('monthly_depreciation')
                : null,
            'is_active' => $validated['is_active'] ?? false,
        ]);

        activity('aset')
            ->performedOn($asset)
            ->causedBy($request->user())
            ->withProperties(['code' => $asset->code, 'perubahan' => $asset->getChanges()])
            ->log("Mengubah aset {$asset->code}");

        return redirect()->route('assets.index')->with('success', "Aset {$asset->code} berhasil diperbarui.");
    }

    /**
     * Hapus aset — dinamis: aset dengan histori penyusutan dinonaktifkan
     * (menjaga integritas jurnal), aset tanpa histori dihapus permanen.
     */
    public function destroy(Request $request, Asset $asset): RedirectResponse
    {
        $code = $asset->code;

        if ($asset->accumulatedDepreciation() > 0) {
            $asset->update(['is_active' => false]);

            activity('aset')
                ->performedOn($asset)
                ->causedBy($request->user())
                ->withProperties(['code' => $code, 'is_active' => false])
                ->log("Menonaktifkan aset {$code} (memiliki histori penyusutan)");

            return redirect()->route('assets.index')
                ->with('warning', "Aset {$code} memiliki histori penyusutan — dinonaktifkan, bukan dihapus, agar histori jurnal tetap utuh.");
        }

        DB::transaction(function () use ($asset, $code, $request) {
            activity('aset')
                ->performedOn($asset)
                ->causedBy($request->user())
                ->withProperties(['code' => $code])
                ->log("Menghapus aset {$code} (permanen)");

            $asset->delete();
        });

        return redirect()->route('assets.index')->with('success', "Aset {$code} berhasil dihapus permanen.");
    }

    public function disposeForm(Asset $asset): View|RedirectResponse
    {
        if ($asset->isDisposed()) {
            return redirect()->route('assets.index')->with('warning', "Aset {$asset->code} sudah dilepas.");
        }

        return view('assets.dispose', [
            'asset' => $asset,
            'cashAccounts' => Account::where('is_cash', true)->where('is_active', true)->orderBy('code')->get(),
            'gainLossAccounts' => AssetDisposalService::gainLossAccounts(),
            'cashFlowCodes' => CashFlowCode::active()->ordered()->get(),
        ]);
    }

    /**
     * Lepas aset (jual/hapus): buat jurnal draft pelepasan dan tandai aset terlepas.
     */
    public function dispose(Request $request, Asset $asset, AssetDisposalService $service): RedirectResponse
    {
        $validated = $request->validate([
            'disposal_date' => ['required', 'date'],
            'proceeds' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'cash_account_id' => ['nullable', 'integer', new TenantAccount],
            'cash_flow_code_id' => ['nullable', 'integer'],
            'gain_loss_account_id' => ['nullable', 'integer', new TenantAccount],
        ]);
        $validated['proceeds'] = $validated['proceeds'] ?? 0;

        $journal = $service->dispose($asset, $validated, $request->user()->id);

        activity('aset')
            ->performedOn($asset)
            ->causedBy($request->user())
            ->withProperties(['code' => $asset->code, 'jurnal' => $journal->journal_no, 'hasil' => $validated['proceeds']])
            ->log("Melepas aset {$asset->code}");

        return redirect()->route('journals.show', $journal)
            ->with('success', "Aset {$asset->code} dilepas. Jurnal pelepasan dibuat (draft), tinggal di-approve.");
    }

    // ===== BULK ACTIONS (select / select-all di halaman index) =====

    /**
     * Bulk activate/deactivate aset (soft delete semantics sama dengan destroy tunggal).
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
            $assets = Asset::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($assets as $asset) {
                if ($asset->is_active === $activate) {
                    $skipped++;

                    continue;
                }

                $asset->update(['is_active' => $activate]);

                activity('aset')
                    ->performedOn($asset)
                    ->causedBy($request->user())
                    ->withProperties(['code' => $asset->code, 'is_active' => $activate])
                    ->log($activate ? "Mengaktifkan aset {$asset->code}" : "Menonaktifkan aset {$asset->code}");

                $updated++;
            }

            return [$updated, $skipped];
        });

        $verb = $activate ? 'diaktifkan' : 'dinonaktifkan';
        $message = "Bulk update: {$updated} aset {$verb}.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (status sudah sesuai).";
        }

        return redirect()->route('assets.index')->with('success', $message);
    }

    /**
     * Bulk hapus aset — dinamis: aset dengan histori penyusutan dinonaktifkan,
     * aset tanpa histori dihapus permanen.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $this->validateBulkIds($request);

        [$deleted, $deactivated] = DB::transaction(function () use ($ids, $request) {
            $deleted = 0;
            $deactivated = 0;
            $assets = Asset::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($assets as $asset) {
                if ($asset->accumulatedDepreciation() > 0) {
                    $asset->update(['is_active' => false]);

                    activity('aset')
                        ->performedOn($asset)
                        ->causedBy($request->user())
                        ->withProperties(['code' => $asset->code, 'is_active' => false])
                        ->log("Menonaktifkan aset {$asset->code} (memiliki histori penyusutan)");

                    $deactivated++;

                    continue;
                }

                activity('aset')
                    ->performedOn($asset)
                    ->causedBy($request->user())
                    ->withProperties(['code' => $asset->code])
                    ->log("Menghapus aset {$asset->code} (permanen)");

                $asset->delete();
                $deleted++;
            }

            return [$deleted, $deactivated];
        });

        $message = "Bulk hapus: {$deleted} aset dihapus permanen.";
        if ($deactivated > 0) {
            $message .= " {$deactivated} dinonaktifkan (memiliki histori penyusutan).";
        }

        return redirect()->route('assets.index')->with('success', $message);
    }

    /**
     * Buat jurnal penyusutan bulanan untuk semua aset aktif pada periode.
     */
    public function generateDepreciation(Request $request, DepreciationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $period = Period::where('year', $validated['year'])->where('month', $validated['month'])->first();
        if (! $period) {
            return redirect()->route('assets.index')->withErrors(['period' => 'Periode belum dibuat.']);
        }

        $result = $service->createMonthlyJournals($period, $request->user()->id);

        activity('aset')
            ->causedBy($request->user())
            ->withProperties([
                'periode' => sprintf('%04d-%02d', $period->year, $period->month),
                'dibuat' => count($result['created']),
                'dilewati' => $result['skipped'],
            ])
            ->log('Generate jurnal penyusutan bulanan');

        $msg = count($result['created']).' jurnal penyusutan dibuat (draft).';
        if ($result['skipped']) {
            $msg .= ' Dilewati: '.implode('; ', $result['skipped']);
        }

        return redirect()->route('journals.index', ['type' => 'depreciation'])
            ->with('success', $msg);
    }

    private function validateAsset(Request $request, ?int $assetId = null): array
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:assets,code'.($assetId ? ','.$assetId : '')],
            'name' => ['required', 'string', 'max:255'],
            'asset_account_id' => ['required', new TenantAccount],
            'accumulated_depreciation_account_id' => ['required', new TenantAccount],
            'expense_account_id' => ['required', new TenantAccount],
            'acquisition_cost' => ['required', 'numeric', 'min:0'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:20'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'acquisition_date' => ['required', 'date'],
            'useful_life_months' => ['required', 'integer', 'min:1', 'max:600'],
            'salvage_value' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', 'in:'.implode(',', array_keys(Asset::METHODS))],
            'monthly_depreciation' => ['nullable', 'numeric', 'min:0'],
            'depreciation_start_date' => ['nullable', 'date'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['method'] ??= 'straight_line';
        // Form mengirim kuantitas kosong sebagai null; kolom NOT NULL dengan default 1.
        $validated['quantity'] ??= 1;

        return $validated;
    }

    private function formOptions(): array
    {
        return [
            'assetAccounts' => Account::whereIn('category', Account::ASSET_CATEGORIES)->where('is_active', true)->orderBy('code')->get(),
            'contraAccounts' => Account::whereIn('category', Account::ASSET_CATEGORIES)->where('is_active', true)->orderBy('code')->get(),
            'expenseAccounts' => Account::whereIn('category', Account::EXPENSE_CATEGORIES)->where('is_active', true)->orderBy('code')->get(),
        ];
    }
}
