<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\Account;
use App\Support\BulkParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountController extends Controller
{
    use HandlesBulkActions;
    /** Prefix kode akun per kategori (dari struktur Excel). */
    public const CATEGORY_PREFIX = [
        'aset' => '1',
        'hutang' => '2',
        'ekuitas' => '3',
        'pendapatan' => '4',
        'biaya_produksi' => '5',
        'biaya_operasional' => '6',
        'pendapatan_lain' => '7',
        'beban_lain' => '8',
        'beban_bhp_uso' => '9',
    ];

    public const CATEGORY_LABEL = [
        'aset' => 'Aset',
        'hutang' => 'Hutang',
        'ekuitas' => 'Ekuitas',
        'pendapatan' => 'Pendapatan',
        'biaya_produksi' => 'Biaya Produksi',
        'biaya_operasional' => 'Biaya Operasional',
        'pendapatan_lain' => 'Pendapatan Lain',
        'beban_lain' => 'Beban Lain',
        'beban_bhp_uso' => 'Beban BHP USO',
    ];

    public function index(Request $request): View
    {
        $query = Account::query()
            ->when($request->filled('category'), fn ($q, $cat) => $q->where('category', $cat))
            ->when($request->filled('search'), fn ($q, $search) => $q->where(fn ($w) => $w
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('code', 'ilike', "%{$search}%")))
            ->when($request->boolean('include_inactive') === false, fn ($q) => $q->where('is_active', true))
            ->orderBy('code');

        $accounts = $query->with('parent')->get();

        // Build tree structure
        $tree = $this->buildTree($accounts);

        return view('accounts.index', [
            'tree' => $tree,
            'flat' => $accounts,
            'total' => $accounts->count(),
            'parents' => Account::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function create(): View
    {
        return view('accounts.create', [
            'parents' => Account::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[0-9.-]+$/', 'unique:accounts,code'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:'.implode(',', array_keys(self::CATEGORY_PREFIX))],
            'normal_balance' => ['required', 'in:D,K'],
            'parent_id' => ['nullable', 'exists:accounts,id'],
            'report_note' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);

        $this->validatePrefix($validated['code'], $validated['category']);

        $account = Account::create($validated + ['is_active' => $validated['is_active'] ?? false]);

        activity('akun')
            ->performedOn($account)
            ->causedBy($request->user())
            ->withProperties(['code' => $account->code, 'name' => $account->name, 'category' => $account->category])
            ->log("Membuat akun {$account->code} {$account->name}");

        $redirect = redirect()->route('accounts.index')->with('success', 'Akun berhasil dibuat.');

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Akun berhasil dibuat.', 'redirect' => route('accounts.index')]);
        }

        return $redirect;
    }

    /**
     * Bulk create akun dari teks paste Excel.
     * Format kolom: kode \t nama \t kategori \t normal_balance (D/K, opsional) \t kode_induk (opsional) \t catatan_laporan (opsional)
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
            $category = mb_strtolower($cols[2] ?? '');
            $normalBalance = strtoupper($cols[3] ?? '');
            $parentCode = $cols[4] ?? '';
            $reportNote = $cols[5] ?? '';

            if ($code === '' || $name === '') {
                $errors[] = ['row' => $row, 'message' => 'Kode dan nama akun wajib diisi.'];
                continue;
            }

            if (! preg_match('/^[0-9.-]+$/', $code)) {
                $errors[] = ['row' => $row, 'message' => "Kode '{$code}' hanya boleh angka, tanda hubung, dan titik."];
                continue;
            }

            // Kategori: terima key, label, alias, atau infer dari kode untuk generic 'biaya'/'beban'
            $categoryKey = $this->resolveCategory($category, $code);
            if ($categoryKey === null) {
                if (in_array(trim(mb_strtolower($category)), ['biaya', 'beban', 'expense', 'expenses', 'pengeluaran'])) {
                    $errors[] = ['row' => $row, 'message' => "Kategori '{$category}' pada kode '{$code}' tidak dapat ditentukan. Untuk biaya/beban, gunakan kode berawalan 5 (Biaya Produksi), 6 (Biaya Operasional), 8 (Beban Lain), atau 9 (Beban BHP USO)."];
                } else {
                    $errors[] = ['row' => $row, 'message' => "Kategori '{$category}' tidak dikenal. Gunakan: ".implode(', ', array_keys(self::CATEGORY_PREFIX)).' atau labelnya.'];
                }
                continue;
            }

            if (! str_starts_with($code, self::CATEGORY_PREFIX[$categoryKey])) {
                $errors[] = ['row' => $row, 'message' => "Kode '{$code}' harus diawali '".self::CATEGORY_PREFIX[$categoryKey]."' untuk kategori {$categoryKey}."];
                continue;
            }

            // Normal balance: default derive dari kategori
            if ($normalBalance === '') {
                $normalBalance = in_array($categoryKey, ['aset', 'biaya_produksi', 'biaya_operasional', 'beban_lain', 'beban_bhp_uso']) ? 'D' : 'K';
            }
            if (! in_array($normalBalance, ['D', 'K'])) {
                $errors[] = ['row' => $row, 'message' => "Saldo normal '{$normalBalance}' harus D atau K."];
                continue;
            }

            if (isset($seenCodes[$code])) {
                $errors[] = ['row' => $row, 'message' => "Kode '{$code}' sudah ada (duplikat)."];
                continue;
            }

            $existingAccount = Account::where('code', $code)->first();
            if ($existingAccount) {
                if ($existingAccount->is_active) {
                    $errors[] = ['row' => $row, 'message' => "Kode '{$code}' sudah ada (duplikat)."];
                    continue;
                }

                // Jika akun nonaktif dan memiliki riwayat jurnal keuangan riil, lindungi integritas audit
                if ($existingAccount->journalLines()->exists()) {
                    $errors[] = ['row' => $row, 'message' => "Kode '{$code}' sudah pernah digunakan pada transaksi jurnal sebelumnya (status nonaktif). Tidak dapat ditimpa."];
                    continue;
                }
            }
            $seenCodes[$code] = true;

            $valid[] = [
                'code' => $code,
                'name' => $name,
                'category' => $categoryKey,
                'normal_balance' => $normalBalance,
                'parent_code' => $parentCode,
                'report_note' => $reportNote !== '' ? $reportNote : null,
                'existing_id' => $existingAccount?->id,
                'row' => $row,
            ];
        }

        // Resolve parent codes: parent bisa di DB atau di batch ini.
        // Insert parent dulu (topological order) supaya child dapat parent_id.
        $parentIds = [];
        foreach ($valid as $v) {
            if ($v['parent_code'] === '') {
                continue;
            }
            $parent = Account::where('code', $v['parent_code'])->first();
            if ($parent) {
                $parentIds[$v['code']] = $parent->id;
            } elseif (isset($seenCodes[$v['parent_code']])) {
                // Parent ada di batch ini — akan di-resolve saat insert berurutan
                $parentIds[$v['code']] = null;
            } else {
                $errors[] = ['row' => $v['row'], 'message' => "Kode induk '{$v['parent_code']}' tidak ditemukan."];
                $v['invalid'] = true;
            }
        }
        $valid = array_values(array_filter($valid, fn ($v) => ! ($v['invalid'] ?? false)));

        if (count($errors) > 0) {
            return response()->json(['ok' => false, 'errors' => $errors], 422);
        }

        $created = DB::transaction(function () use ($valid, $parentIds, $request) {
            $count = 0;
            $batchIds = [];
            $accountsToUpdateParent = [];

            foreach ($valid as $v) {
                $parentId = $parentIds[$v['code']] ?? null;
                if ($parentId === null && $v['parent_code'] !== '' && isset($batchIds[$v['parent_code']])) {
                    $parentId = $batchIds[$v['parent_code']];
                }

                $payload = [
                    'code' => $v['code'],
                    'name' => $v['name'],
                    'category' => $v['category'],
                    'normal_balance' => $v['normal_balance'],
                    'parent_id' => $parentId,
                    'report_note' => $v['report_note'],
                    'is_active' => true,
                ];

                if (! empty($v['existing_id'])) {
                    $account = Account::find($v['existing_id']);
                    $account->update($payload);
                    $actionText = 'mengaktifkan kembali & memperbarui';
                } else {
                    $account = Account::create($payload);
                    $actionText = 'membuat';
                }

                $batchIds[$v['code']] = $account->id;

                if ($parentId === null && $v['parent_code'] !== '') {
                    $accountsToUpdateParent[] = [
                        'account' => $account,
                        'parent_code' => $v['parent_code'],
                    ];
                }

                activity('akun')
                    ->performedOn($account)
                    ->causedBy($request->user())
                    ->withProperties(['code' => $account->code, 'name' => $account->name, 'category' => $account->category])
                    ->log("Bulk input: {$actionText} akun {$account->code} {$account->name}");

                $count++;
            }

            // Second pass: pastikan jika parent berada di baris setelah child di batch ini,
            // parent_id tetap terhubung dengan benar
            foreach ($accountsToUpdateParent as $item) {
                if (isset($batchIds[$item['parent_code']])) {
                    $item['account']->update(['parent_id' => $batchIds[$item['parent_code']]]);
                }
            }

            return $count;
        });

        redirect()->route('accounts.index')->with('success', "Bulk input {$created} akun berhasil.");

        return response()->json(['ok' => true, 'created' => $created, 'redirect' => route('accounts.index')]);
    }

    public function edit(Account $account): View
    {
        return view('accounts.edit', [
            'account' => $account,
            'parents' => Account::where('is_active', true)
                ->where('id', '!=', $account->id)
                ->orderBy('code')->get(),
        ]);
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[0-9.-]+$/', 'unique:accounts,code,'.$account->id],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:'.implode(',', array_keys(self::CATEGORY_PREFIX))],
            'normal_balance' => ['required', 'in:D,K'],
            'parent_id' => ['nullable', 'exists:accounts,id'],
            'report_note' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);

        $this->validatePrefix($validated['code'], $validated['category']);

        // Guard: parent cannot be self or descendant
        if (! empty($validated['parent_id']) && $this->isDescendant($account, (int) $validated['parent_id'])) {
            return redirect()->route('accounts.edit', $account)
                ->with('error', 'Parent tidak valid: akun tidak boleh menjadi parent dari dirinya sendiri atau turunannya.');
        }

        $account->update($validated + ['is_active' => $validated['is_active'] ?? false]);

        activity('akun')
            ->performedOn($account)
            ->causedBy($request->user())
            ->withProperties(['code' => $account->code, 'perubahan' => $account->getChanges()])
            ->log("Mengubah akun {$account->code}");

        return redirect()->route('accounts.index')->with('success', 'Akun berhasil diperbarui.');
    }

    /**
     * Nonaktifkan akun (soft state, tidak hapus agar histori jurnal aman).
     */
    public function destroy(Account $account): RedirectResponse
    {
        if ($account->children()->exists()) {
            return redirect()->route('accounts.index')
                ->with('error', 'Akun memiliki sub-akun. Nonaktifkan sub-akun terlebih dahulu.');
        }

        if ($account->journalLines()->exists()) {
            $account->update(['is_active' => false]);

            activity('akun')
                ->performedOn($account)
                ->causedBy(request()->user())
                ->withProperties(['code' => $account->code, 'is_active' => false, 'alasan' => 'punya histori jurnal'])
                ->log("Menonaktifkan akun {$account->code} (punya histori jurnal)");

            return redirect()->route('accounts.index')
                ->with('success', 'Akun memiliki histori jurnal ? dinonaktifkan (bukan dihapus) agar saldo historis tetap terjaga.');
        }

        if ($account->isReferencedByMasterData()) {
            $account->update(['is_active' => false]);

            activity('akun')
                ->performedOn($account)
                ->causedBy(request()->user())
                ->withProperties(['code' => $account->code, 'is_active' => false, 'alasan' => 'dipakai master data'])
                ->log("Menonaktifkan akun {$account->code} (dipakai master data)");

            return redirect()->route('accounts.index')
                ->with('success', 'Akun masih dipakai master data (template jurnal / aset / rekonsiliasi) ? dinonaktifkan, bukan dihapus.');
        }

        $code = $account->code;
        $name = $account->name;

        $account->delete();

        activity('akun')
            ->performedOn($account)
            ->causedBy(request()->user())
            ->withProperties(['code' => $code, 'name' => $name])
            ->log("Menghapus akun {$code} (permanen)");

        return redirect()->route('accounts.index')->with('success', 'Akun berhasil dihapus.');
    }

    // ===== BULK ACTIONS (select / select-all di halaman index) =====

    /**
     * Bulk activate/deactivate akun. Akun dengan sub-akun aktif tidak
     * dinonaktifkan (dilewati) agar struktur pohon tetap konsisten.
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
            $accounts = Account::whereIn('id', $ids)->with('children')->get();

            foreach ($accounts as $account) {
                if (! $activate && $account->children->contains(fn ($c) => $c->is_active)) {
                    $skipped++;
                    continue;
                }

                $account->update(['is_active' => $activate]);

                activity('akun')
                    ->performedOn($account)
                    ->causedBy($request->user())
                    ->withProperties(['code' => $account->code, 'is_active' => $activate])
                    ->log($activate ? "Mengaktifkan akun {$account->code}" : "Menonaktifkan akun {$account->code}");

                $updated++;
            }

            return [$updated, $skipped];
        });

        $verb = $activate ? 'diaktifkan' : 'dinonaktifkan';
        $message = "Bulk update: {$updated} akun {$verb}.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (memiliki sub-akun aktif).";
        }

        return redirect()->route('accounts.index')->with('success', $message);
    }

    /**
     * Bulk hapus akun mengikuti semantics destroy tunggal:
     * punya sub-akun → dilewati; dipakai jurnal/template/aset/rekonsiliasi
     * → dinonaktifkan (FK restrict); sisanya dihapus permanen.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $this->validateBulkIds($request);

        [$deleted, $deactivated, $skipped] = DB::transaction(function () use ($ids, $request) {
            $deleted = 0;
            $deactivated = 0;
            $skipped = 0;
            $accounts = Account::whereIn('id', $ids)->with([
                'children',
                'journalLines',
                'journalTemplateLines',
                'assets',
                'depreciationAssets',
                'expenseAssets',
                'reconciliationTargets',
            ])->get();

            foreach ($accounts as $account) {
                if ($account->children->isNotEmpty()) {
                    $skipped++;
                    continue;
                }

                $inUse = $account->journalLines->isNotEmpty()
                    || $account->journalTemplateLines->isNotEmpty()
                    || $account->assets->isNotEmpty()
                    || $account->depreciationAssets->isNotEmpty()
                    || $account->expenseAssets->isNotEmpty()
                    || $account->reconciliationTargets->isNotEmpty();

                if ($inUse) {
                    $account->update(['is_active' => false]);
                    $deactivated++;

                    activity('akun')
                        ->performedOn($account)
                        ->causedBy($request->user())
                        ->withProperties(['code' => $account->code])
                        ->log("Menonaktifkan akun {$account->code} (dipakai jurnal/template/aset/rekonsiliasi)");

                    continue;
                }

                activity('akun')
                    ->performedOn($account)
                    ->causedBy($request->user())
                    ->withProperties(['code' => $account->code])
                    ->log("Menghapus akun {$account->code}");

                $account->delete();
                $deleted++;
            }

            return [$deleted, $deactivated, $skipped];
        });

        $message = "Bulk hapus: {$deleted} akun dihapus, {$deactivated} dinonaktifkan (dipakai jurnal/template/aset/rekonsiliasi).";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (memiliki sub-akun).";
        }

        return redirect()->route('accounts.index')->with('success', $message);
    }

    private function validatePrefix(string $code, string $category): void
    {
        $prefix = self::CATEGORY_PREFIX[$category];
        if (! str_starts_with($code, $prefix)) {
            abort(422, "Kode akun untuk kategori {$category} harus diawali '{$prefix}'.");
        }
    }

    private function resolveCategory(string $input, ?string $code = null): ?string
    {
        $input = trim(mb_strtolower($input));
        $firstChar = ($code !== null && $code !== '') ? substr(ltrim($code), 0, 1) : null;

        if ($input === '') {
            if ($firstChar !== null) {
                $flipped = array_flip(self::CATEGORY_PREFIX);

                return $flipped[$firstChar] ?? null;
            }

            return null;
        }

        // Special handling: jika input bertema pendapatan ('pendapatan', 'revenue', 'income', dll)
        // tapi kodenya berawalan 7, arahkan langsung ke pendapatan_lain (7-xxxx)
        if ($firstChar === '7' && in_array($input, ['pendapatan', 'revenue', 'income', 'penjualan', 'penghasilan', 'pendapatan lain', 'pendapatan lain-lain', 'pendapatan non operasional', 'other income'])) {
            return 'pendapatan_lain';
        }

        if (array_key_exists($input, self::CATEGORY_PREFIX)) {
            return $input;
        }

        foreach (self::CATEGORY_LABEL as $key => $label) {
            if (mb_strtolower($label) === $input) {
                return $key;
            }
        }

        // Common accounting aliases
        $aliases = [
            // Aset (1)
            'aktiva' => 'aset',
            'harta' => 'aset',
            'asset' => 'aset',
            'assets' => 'aset',

            // Hutang (2)
            'kewajiban' => 'hutang',
            'liabilitas' => 'hutang',
            'liability' => 'hutang',
            'liabilities' => 'hutang',
            'utang' => 'hutang',

            // Ekuitas (3)
            'modal' => 'ekuitas',
            'equity' => 'ekuitas',

            // Pendapatan (4)
            'penjualan' => 'pendapatan',
            'revenue' => 'pendapatan',
            'income' => 'pendapatan',
            'pendapatan usaha' => 'pendapatan',
            'pendapatan operasional' => 'pendapatan',

            // Biaya Produksi (5)
            'hpp' => 'biaya_produksi',
            'harga pokok penjualan' => 'biaya_produksi',
            'beban pokok penjualan' => 'biaya_produksi',
            'beban pokok' => 'biaya_produksi',
            'biaya pokok' => 'biaya_produksi',
            'cogs' => 'biaya_produksi',
            'beban produksi' => 'biaya_produksi',

            // Biaya Operasional (6)
            'beban usaha' => 'biaya_operasional',
            'biaya usaha' => 'biaya_operasional',
            'beban operasional' => 'biaya_operasional',
            'operasional' => 'biaya_operasional',
            'beban umum' => 'biaya_operasional',
            'biaya umum' => 'biaya_operasional',
            'opex' => 'biaya_operasional',

            // Pendapatan Lain (7)
            'pendapatan lain' => 'pendapatan_lain',
            'pendapatan lain-lain' => 'pendapatan_lain',
            'pendapatan non operasional' => 'pendapatan_lain',
            'other income' => 'pendapatan_lain',

            // Beban Lain (8)
            'beban lain' => 'beban_lain',
            'beban lain-lain' => 'beban_lain',
            'biaya lain' => 'beban_lain',
            'biaya lain-lain' => 'beban_lain',
            'biaya non operasional' => 'beban_lain',
            'beban non operasional' => 'beban_lain',
            'other expense' => 'beban_lain',

            // Beban BHP USO (9)
            'bhp' => 'beban_bhp_uso',
            'uso' => 'beban_bhp_uso',
            'bhp uso' => 'beban_bhp_uso',
            'bhp/uso' => 'beban_bhp_uso',
            'beban bhp' => 'beban_bhp_uso',
            'beban uso' => 'beban_bhp_uso',
            'biaya bhp uso' => 'beban_bhp_uso',
        ];

        if (isset($aliases[$input])) {
            return $aliases[$input];
        }

        // Generic "biaya", "beban", "expense", "expenses", "pengeluaran"
        if (in_array($input, ['biaya', 'beban', 'expense', 'expenses', 'pengeluaran'])) {
            if ($code !== null && $code !== '') {
                $firstChar = substr(ltrim($code), 0, 1);

                return match ($firstChar) {
                    '5' => 'biaya_produksi',
                    '6' => 'biaya_operasional',
                    '8' => 'beban_lain',
                    '9' => 'beban_bhp_uso',
                    default => null,
                };
            }
        }

        return null;
    }

    private function isDescendant(Account $account, int $candidateParentId): bool
    {
        if ($account->id === $candidateParentId) {
            return true;
        }

        $childIds = $account->children()->pluck('id');

        foreach ($childIds as $childId) {
            if ($childId === $candidateParentId) {
                return true;
            }
            $child = Account::find($childId);
            if ($child && $this->isDescendant($child, $candidateParentId)) {
                return true;
            }
        }

        return false;
    }

    private function buildTree($accounts, $parentId = null): array
    {
        $branch = [];
        foreach ($accounts as $account) {
            if ($account->parent_id === $parentId) {
                $children = $this->buildTree($accounts, $account->id);
                $branch[] = [
                    'account' => $account,
                    'children' => $children,
                ];
            }
        }

        return $branch;
    }
}
