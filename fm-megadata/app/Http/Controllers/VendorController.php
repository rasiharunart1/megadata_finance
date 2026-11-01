<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\Account;
use App\Models\Vendor;
use App\Support\BulkParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VendorController extends Controller
{
    use HandlesBulkActions;

    public const TYPES = [
        'upstream' => 'Upstream (Pemasok Bandwidth)',
        'downstream' => 'Downstream (Pelanggan)',
        'operasional' => 'Operasional (Listrik, Sewa, dll)',
        'karyawan' => 'Karyawan',
        'pajak' => 'Pajak & Pemerintah',
        'lainnya' => 'Lainnya',
    ];

    public function index(Request $request): View
    {
        $vendors = Vendor::query()
            ->when($request->input('search'), fn ($q, $search) => $q->where('name', 'ilike', "%{$search}%"))
            ->when($request->input('type'), fn ($q, $type) => $q->where('type', $type))
            ->when(! $request->boolean('include_inactive'), fn ($q) => $q->where('is_active', true))
            ->with('payableAccount')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('vendors.index', [
            'vendors' => $vendors,
            'payableAccounts' => Account::where('category', 'hutang')->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function create(): View
    {
        return view('vendors.create', [
            'payableAccounts' => Account::where('category', 'hutang')->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:vendors,name'],
            'type' => ['required', 'in:'.implode(',', array_keys(self::TYPES))],
            'payable_account_id' => ['nullable', 'exists:accounts,id'],
            'is_active' => ['boolean'],
        ]);

        $vendor = Vendor::create($validated + ['is_active' => $validated['is_active'] ?? false]);

        activity('vendor')
            ->performedOn($vendor)
            ->causedBy($request->user())
            ->withProperties(['name' => $vendor->name, 'type' => $vendor->type])
            ->log("Membuat vendor {$vendor->name}");

        $redirect = redirect()->route('vendors.index')->with('success', 'Vendor berhasil dibuat.');

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Vendor berhasil dibuat.', 'redirect' => route('vendors.index')]);
        }

        return $redirect;
    }

    /**
     * Bulk create vendor dari teks paste Excel.
     * Format kolom: nama \t tipe \t kode_akun_hutang (opsional)
     */
    public function bulkStore(Request $request): JsonResponse
    {
        $rows = BulkParser::skipHeader(BulkParser::parse((string) $request->input('data', '')));

        if (count($rows) === 0) {
            return response()->json(['ok' => false, 'errors' => [['row' => 0, 'message' => 'Tidak ada baris data yang terbaca.']]], 422);
        }

        $errors = [];
        $valid = [];
        $seenNames = [];

        foreach ($rows as $i => $cols) {
            $row = $i + 1;
            $name = $cols[0] ?? '';
            $type = mb_strtolower(trim($cols[1] ?? ''));
            $payableCode = $cols[2] ?? '';

            if ($name === '') {
                $errors[] = ['row' => $row, 'message' => 'Nama vendor wajib diisi.'];
                continue;
            }

            // Tipe: terima key atau label
            $typeKey = null;
            foreach (self::TYPES as $key => $label) {
                if ($type === $key || mb_strtolower($label) === $type) {
                    $typeKey = $key;
                    break;
                }
            }
            if ($typeKey === null) {
                $errors[] = ['row' => $row, 'message' => "Tipe '{$type}' tidak dikenal. Gunakan: ".implode(', ', array_keys(self::TYPES)).'.'];
                continue;
            }

            if (isset($seenNames[$name]) || Vendor::where('name', $name)->exists()) {
                $errors[] = ['row' => $row, 'message' => "Nama '{$name}' sudah ada (duplikat)."];
                continue;
            }
            $seenNames[$name] = true;

            $valid[] = [
                'name' => $name,
                'type' => $typeKey,
                'payable_code' => $payableCode,
                'row' => $row,
            ];
        }

        // Resolve kode akun hutang
        $payableIds = [];
        foreach ($valid as $v) {
            if ($v['payable_code'] === '') {
                continue;
            }
            $account = Account::where('code', $v['payable_code'])->first();
            if (! $account) {
                $errors[] = ['row' => $v['row'], 'message' => "Kode akun hutang '{$v['payable_code']}' tidak ditemukan."];
                $v['invalid'] = true;
            } else {
                $payableIds[$v['name']] = $account->id;
            }
        }
        $valid = array_values(array_filter($valid, fn ($v) => ! ($v['invalid'] ?? false)));

        if (count($errors) > 0) {
            return response()->json(['ok' => false, 'errors' => $errors], 422);
        }

        $created = DB::transaction(function () use ($valid, $payableIds, $request) {
            $count = 0;
            foreach ($valid as $v) {
                $vendor = Vendor::create([
                    'name' => $v['name'],
                    'type' => $v['type'],
                    'payable_account_id' => $payableIds[$v['name']] ?? null,
                    'is_active' => true,
                ]);

                activity('vendor')
                    ->performedOn($vendor)
                    ->causedBy($request->user())
                    ->withProperties(['name' => $vendor->name, 'type' => $vendor->type])
                    ->log("Bulk input: membuat vendor {$vendor->name}");

                $count++;
            }

            return $count;
        });

        redirect()->route('vendors.index')->with('success', "Bulk input {$created} vendor berhasil.");

        return response()->json(['ok' => true, 'created' => $created, 'redirect' => route('vendors.index')]);
    }

    public function edit(Vendor $vendor): View
    {
        return view('vendors.edit', [
            'vendor' => $vendor,
            'payableAccounts' => Account::where('category', 'hutang')->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:vendors,name,'.$vendor->id],
            'type' => ['required', 'in:'.implode(',', array_keys(self::TYPES))],
            'payable_account_id' => ['nullable', 'exists:accounts,id'],
            'is_active' => ['boolean'],
        ]);

        $vendor->update($validated + ['is_active' => $validated['is_active'] ?? false]);

        activity('vendor')
            ->performedOn($vendor)
            ->causedBy($request->user())
            ->withProperties(['name' => $vendor->name, 'type' => $vendor->type, 'perubahan' => $vendor->getChanges()])
            ->log("Mengubah vendor {$vendor->name}");

        return redirect()->route('vendors.index')->with('success', 'Vendor berhasil diperbarui.');
    }

    /**
     * Hapus permanen vendor (histori jurnal tidak terpengaruh — tidak ada FK ke vendors).
     */
    public function destroy(Vendor $vendor): RedirectResponse
    {
        $name = $vendor->name;

        DB::transaction(function () use ($vendor, $name) {
            activity('vendor')
                ->performedOn($vendor)
                ->causedBy(auth()->user())
                ->withProperties(['name' => $name, 'type' => $vendor->type])
                ->log("Menghapus vendor {$name} (permanen)");

            $vendor->delete();
        });

        return redirect()->route('vendors.index')->with('success', "Vendor {$name} berhasil dihapus permanen.");
    }

    // ===== BULK ACTIONS (select / select-all di halaman index) =====

    /**
     * Bulk activate/deactivate vendor (semantics sama dengan destroy tunggal).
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
            $vendors = Vendor::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($vendors as $vendor) {
                if ($vendor->is_active === $activate) {
                    $skipped++;
                    continue;
                }

                $vendor->update(['is_active' => $activate]);

                activity('vendor')
                    ->performedOn($vendor)
                    ->causedBy($request->user())
                    ->withProperties(['name' => $vendor->name, 'is_active' => $activate])
                    ->log($activate ? "Mengaktifkan vendor {$vendor->name}" : "Menonaktifkan vendor {$vendor->name}");

                $updated++;
            }

            return [$updated, $skipped];
        });

        $verb = $activate ? 'diaktifkan' : 'dinonaktifkan';
        $message = "Bulk update: {$updated} vendor {$verb}.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (status sudah sesuai).";
        }

        return redirect()->route('vendors.index')->with('success', $message);
    }

    /**
     * Bulk hapus permanen vendor (histori jurnal tidak terpengaruh — tidak ada FK ke vendors).
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $this->validateBulkIds($request);

        $deleted = DB::transaction(function () use ($ids, $request) {
            $deleted = 0;
            $vendors = Vendor::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($vendors as $vendor) {
                activity('vendor')
                    ->performedOn($vendor)
                    ->causedBy($request->user())
                    ->withProperties(['name' => $vendor->name, 'type' => $vendor->type])
                    ->log("Menghapus vendor {$vendor->name} (permanen)");

                $vendor->delete();
                $deleted++;
            }

            return $deleted;
        });

        return redirect()->route('vendors.index')
            ->with('success', "Bulk hapus: {$deleted} vendor dihapus permanen.");
    }
}
