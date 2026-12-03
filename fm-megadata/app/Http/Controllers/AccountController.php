<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\Account;
use App\Services\ChartOfAccountsTemplateService;
use App\Services\OpeningBalanceService;
use App\Support\BulkParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    use HandlesBulkActions;

    public const CATEGORY_PREFIX = Account::CATEGORY_PREFIX;

    public const CATEGORY_LABEL = Account::CATEGORY_LABEL;

    private const BALANCE_BLOCK_MESSAGE = 'Akun masih bersaldo sehingga tidak bisa dinonaktifkan. Nolkan dulu saldonya lewat jurnal (dan kosongkan saldo awal), agar Neraca Saldo dan Neraca tetap seimbang.';

    public function __construct(private readonly OpeningBalanceService $openingBalances) {}

    public function index(Request $request): View
    {
        // Setiap filter berdiri sendiri: kategori saja menampilkan semua akun di kategori itu.
        $category = trim((string) $request->input('category', ''));
        $search = mb_strtolower(trim((string) $request->input('search', '')));

        $query = Account::query()
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(code) LIKE ?', ["%{$search}%"])))
            ->when($request->boolean('include_inactive') === false, fn ($q) => $q->where('is_active', true))
            ->orderBy('code');

        $accounts = $query->get();

        return view('accounts.index', [
            'accounts' => $accounts,
            'total' => $accounts->count(),
            'canInstallTemplate' => app(ChartOfAccountsTemplateService::class)->canInstall(),
        ]);
    }

    /**
     * Pasang COA template 39 akun (hanya bila COA perusahaan masih kosong).
     */
    public function installTemplate(Request $request, ChartOfAccountsTemplateService $template): RedirectResponse
    {
        $created = $template->install();

        activity('akun')
            ->causedBy($request->user())
            ->withProperties(['jumlah_akun' => $created])
            ->log("Memasang COA template ({$created} akun)");

        return redirect()->route('accounts.index')->with('success', "COA template dipasang: {$created} akun.");
    }

    /**
     * Usulan kode akun berikutnya untuk kategori terpilih (dipakai form akun baru).
     */
    public function nextCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(self::CATEGORY_PREFIX))],
        ]);

        return response()->json(['code' => Account::suggestNextCode($validated['category'])]);
    }

    public function create(): View
    {
        return view('accounts.create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[0-9.-]+$/', 'unique:accounts,code'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:'.implode(',', array_keys(self::CATEGORY_PREFIX))],
            'normal_balance' => ['required', 'in:D,K'],
            'opening_balance' => ['nullable', 'numeric', 'between:-9999999999999,9999999999999'],
            'report_note' => ['nullable', 'string', 'max:500'],
            'is_contra' => ['boolean'],
            'is_cash' => ['boolean'],
            'cash_flow_activity' => ['nullable', 'in:'.implode(',', Account::CASH_FLOW_ACTIVITIES)],
            'tax_role' => ['nullable', 'in:'.implode(',', array_keys(Account::TAX_ROLES))],
            'is_active' => ['boolean'],
        ]);

        $this->validatePrefix($validated['code'], $validated['category']);
        $validated['is_contra'] = $this->resolveContraFlag($validated);
        $validated['tax_role'] = $this->resolveTaxRole($validated);

        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;
        $validated['is_cash'] = ($validated['is_cash'] ?? false) && in_array($validated['category'], Account::ASSET_CATEGORIES, true);
        $validated['cash_flow_activity'] = $validated['is_cash'] ? null : (($validated['cash_flow_activity'] ?? null) ?: null);

        $account = DB::transaction(function () use ($validated, $request) {
            $this->releaseTaxRole($validated['tax_role'], null);
            $account = Account::create($validated + ['is_active' => $validated['is_active'] ?? false]);
            $this->openingBalances->sync($request->user()->id);

            return $account;
        });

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
     * Format kolom: kode \t nama \t kategori \t normal_balance (D/K, opsional) \t saldo_awal (opsional) \t catatan_laporan (opsional)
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
            $openingRaw = $cols[4] ?? '';
            $reportNote = $cols[5] ?? '';

            if ($code === '' || $name === '') {
                $errors[] = ['row' => $row, 'message' => 'Kode dan nama akun wajib diisi.'];

                continue;
            }

            if (! preg_match('/^[0-9.-]+$/', $code)) {
                $errors[] = ['row' => $row, 'message' => "Kode '{$code}' hanya boleh angka, tanda hubung, dan titik."];

                continue;
            }

            $categoryKey = $this->resolveCategory($category, $code);
            if ($categoryKey === null) {
                $errors[] = ['row' => $row, 'message' => "Kategori '{$category}' pada kode '{$code}' tidak dikenal. Gunakan: ".implode(', ', Account::CATEGORY_LABEL).'.'];

                continue;
            }

            if (! str_starts_with($code, Account::CATEGORY_PREFIX[$categoryKey])) {
                $errors[] = ['row' => $row, 'message' => "Kode '{$code}' harus diawali '".Account::CATEGORY_PREFIX[$categoryKey]."' untuk kategori ".Account::CATEGORY_LABEL[$categoryKey].'.'];

                continue;
            }

            if ($normalBalance === '') {
                $normalBalance = Account::normalBalanceFor($categoryKey);
            }
            if (! in_array($normalBalance, ['D', 'K'])) {
                $errors[] = ['row' => $row, 'message' => "Saldo normal '{$normalBalance}' harus D atau K."];

                continue;
            }

            $openingBalance = 0.0;
            if ($openingRaw !== '') {
                $openingBalance = BulkParser::normalizeNumber($openingRaw);
                if ($openingBalance === null) {
                    $errors[] = ['row' => $row, 'message' => "Saldo awal '{$openingRaw}' bukan angka yang valid."];

                    continue;
                }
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
                'opening_balance' => $openingBalance,
                'report_note' => $reportNote !== '' ? $reportNote : null,
                'existing_id' => $existingAccount?->id,
            ];
        }

        if (count($errors) > 0) {
            return response()->json(['ok' => false, 'errors' => $errors], 422);
        }

        $created = DB::transaction(function () use ($valid, $request) {
            $count = 0;

            foreach ($valid as $v) {
                $payload = [
                    'code' => $v['code'],
                    'name' => $v['name'],
                    'category' => $v['category'],
                    'normal_balance' => $v['normal_balance'],
                    'is_contra' => $v['normal_balance'] !== Account::normalBalanceFor($v['category']),
                    'opening_balance' => $v['opening_balance'],
                    'is_cash' => Account::looksLikeCash($v['name'], $v['category']),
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

                activity('akun')
                    ->performedOn($account)
                    ->causedBy($request->user())
                    ->withProperties(['code' => $account->code, 'name' => $account->name, 'category' => $account->category])
                    ->log("Bulk input: {$actionText} akun {$account->code} {$account->name}");

                $count++;
            }

            $this->openingBalances->sync($request->user()->id);

            return $count;
        });

        redirect()->route('accounts.index')->with('success', "Bulk input {$created} akun berhasil.");

        return response()->json(['ok' => true, 'created' => $created, 'redirect' => route('accounts.index')]);
    }

    public function edit(Account $account): View
    {
        return view('accounts.edit', ['account' => $account, 'codeLocked' => $account->isCodeLocked()]);
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[0-9.-]+$/', 'unique:accounts,code,'.$account->id],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:'.implode(',', array_keys(self::CATEGORY_PREFIX))],
            'normal_balance' => ['required', 'in:D,K'],
            'opening_balance' => ['nullable', 'numeric', 'between:-9999999999999,9999999999999'],
            'report_note' => ['nullable', 'string', 'max:500'],
            'is_contra' => ['boolean'],
            'is_cash' => ['boolean'],
            'cash_flow_activity' => ['nullable', 'in:'.implode(',', Account::CASH_FLOW_ACTIVITIES)],
            'is_active' => ['boolean'],
            'is_current_earnings' => ['boolean'],
            'tax_role' => ['nullable', 'in:'.implode(',', array_keys(Account::TAX_ROLES))],
        ]);

        $this->validatePrefix($validated['code'], $validated['category']);
        $validated['is_contra'] = $this->resolveContraFlag($validated);
        // Peran pajak hanya diubah bila field-nya dikirim (form edit); permintaan lain tidak menghapusnya.
        if ($request->has('tax_role')) {
            $validated['tax_role'] = $this->resolveTaxRole($validated);
        } else {
            unset($validated['tax_role']);
        }
        $validated['is_current_earnings'] = ($validated['is_current_earnings'] ?? false)
            && $validated['category'] === 'ekuitas' && ! $account->is_retained_earnings;

        if ($validated['code'] !== $account->code && $account->isCodeLocked()) {
            throw ValidationException::withMessages(['code' => 'Kode akun tidak bisa diubah karena akun sudah dipakai di jurnal.']);
        }

        if ($account->is_active && ! ($validated['is_active'] ?? false) && ! $account->is_retained_earnings && ! $account->canBeDeactivated()) {
            throw ValidationException::withMessages(['is_active' => self::BALANCE_BLOCK_MESSAGE]);
        }

        $validated['is_cash'] = ($validated['is_cash'] ?? false) && in_array($validated['category'], Account::ASSET_CATEGORIES, true);
        $validated['cash_flow_activity'] = $validated['is_cash'] ? null : (($validated['cash_flow_activity'] ?? null) ?: null);

        // Saldo awal Laba Ditahan dihitung otomatis sebagai penyeimbang.
        if ($account->is_retained_earnings) {
            unset($validated['opening_balance']);
            $validated['is_active'] = true;
        } else {
            $validated['opening_balance'] = $validated['opening_balance'] ?? 0;
        }

        DB::transaction(function () use ($account, $validated, $request) {
            $this->releaseTaxRole($validated['tax_role'] ?? null, $account->id);
            // Hanya satu akun Laba Periode Berjalan per perusahaan.
            if ($validated['is_current_earnings']) {
                Account::where('id', '!=', $account->id)->where('is_current_earnings', true)->update(['is_current_earnings' => false]);
            }
            $account->update($validated + ['is_active' => $validated['is_active'] ?? false]);
            $this->openingBalances->sync($request->user()->id);
        });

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
        if ($account->is_retained_earnings) {
            return redirect()->route('accounts.index')
                ->with('error', 'Akun Laba Ditahan adalah akun sistem dan tidak dapat dihapus atau dinonaktifkan.');
        }

        if ($account->journalLines()->exists()) {
            if (! $account->canBeDeactivated()) {
                return redirect()->route('accounts.index')
                    ->with('error', self::BALANCE_BLOCK_MESSAGE);
            }

            DB::transaction(function () use ($account) {
                $account->update(['is_active' => false]);
                $this->openingBalances->sync(request()->user()->id);
            });

            activity('akun')
                ->performedOn($account)
                ->causedBy(request()->user())
                ->withProperties(['code' => $account->code, 'is_active' => false, 'alasan' => 'punya histori jurnal'])
                ->log("Menonaktifkan akun {$account->code} (punya histori jurnal)");

            return redirect()->route('accounts.index')
                ->with('success', 'Akun memiliki histori jurnal — dinonaktifkan (bukan dihapus) agar saldo historis tetap terjaga.');
        }

        if ($account->isReferencedByMasterData()) {
            $account->update(['is_active' => false]);

            activity('akun')
                ->performedOn($account)
                ->causedBy(request()->user())
                ->withProperties(['code' => $account->code, 'is_active' => false, 'alasan' => 'dipakai master data'])
                ->log("Menonaktifkan akun {$account->code} (dipakai master data)");

            return redirect()->route('accounts.index')
                ->with('success', 'Akun masih dipakai master data (template jurnal / aset) — dinonaktifkan, bukan dihapus.');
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

    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer'],
            'action' => ['required', 'in:activate,deactivate'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $activate = $validated['action'] === 'activate';

        [$updated, $skipped, $blocked] = DB::transaction(function () use ($ids, $activate, $request) {
            $updated = 0;
            $skipped = 0;
            $blocked = 0;

            foreach (Account::whereIn('id', $ids)->get() as $account) {
                if (! $activate && $account->is_retained_earnings) {
                    $skipped++;

                    continue;
                }

                if (! $activate && $account->is_active && ! $account->canBeDeactivated()) {
                    $blocked++;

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

            $this->openingBalances->sync($request->user()->id);

            return [$updated, $skipped, $blocked];
        });

        $verb = $activate ? 'diaktifkan' : 'dinonaktifkan';
        $message = "Bulk update: {$updated} akun {$verb}.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (akun sistem Laba Ditahan).";
        }
        if ($blocked > 0) {
            $message .= " {$blocked} tetap aktif karena masih bersaldo.";
        }

        return redirect()->route('accounts.index')->with('success', $message);
    }

    /**
     * Bulk hapus akun mengikuti semantics destroy tunggal:
     * dipakai jurnal/template/aset → dinonaktifkan (FK restrict);
     * akun Laba Ditahan dilewati; sisanya dihapus permanen.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $this->validateBulkIds($request);

        [$deleted, $deactivated, $skipped, $blocked] = DB::transaction(function () use ($ids, $request) {
            $deleted = 0;
            $deactivated = 0;
            $skipped = 0;
            $blocked = 0;
            $accounts = Account::whereIn('id', $ids)->with([
                'journalLines',
                'journalTemplateLines',
                'assets',
                'depreciationAssets',
                'expenseAssets',
            ])->get();

            foreach ($accounts as $account) {
                if ($account->is_retained_earnings) {
                    $skipped++;

                    continue;
                }

                $inUse = $account->journalLines->isNotEmpty()
                    || $account->journalTemplateLines->isNotEmpty()
                    || $account->assets->isNotEmpty()
                    || $account->depreciationAssets->isNotEmpty()
                    || $account->expenseAssets->isNotEmpty();

                if ($inUse && $account->is_active && ! $account->canBeDeactivated()) {
                    $blocked++;

                    continue;
                }

                if ($inUse) {
                    $account->update(['is_active' => false]);
                    $deactivated++;

                    activity('akun')
                        ->performedOn($account)
                        ->causedBy($request->user())
                        ->withProperties(['code' => $account->code])
                        ->log("Menonaktifkan akun {$account->code} (dipakai jurnal/template/aset)");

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

            $this->openingBalances->sync($request->user()->id);

            return [$deleted, $deactivated, $skipped, $blocked];
        });

        $message = "Bulk hapus: {$deleted} akun dihapus, {$deactivated} dinonaktifkan (dipakai jurnal/template/aset).";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (akun sistem Laba Ditahan).";
        }
        if ($blocked > 0) {
            $message .= " {$blocked} tetap aktif karena masih bersaldo.";
        }

        return redirect()->route('accounts.index')->with('success', $message);
    }

    /**
     * Saldo normal harus sesuai kategori (Aset/Biaya = D, lainnya = K), kecuali akun
     * pengurang (contra) yang sengaja berlawanan, mis. Akumulasi Penyusutan.
     *
     * @param  array<string, mixed>  $validated
     */
    private function resolveContraFlag(array $validated): bool
    {
        $expected = Account::normalBalanceFor($validated['category']);

        if ($validated['normal_balance'] === $expected) {
            return false;
        }

        if (empty($validated['is_contra'])) {
            $label = Account::CATEGORY_LABEL[$validated['category']] ?? $validated['category'];

            throw ValidationException::withMessages([
                'normal_balance' => "Saldo normal kategori {$label} biasanya {$expected}. Centang \"Akun pengurang (contra)\" bila memang disengaja, mis. Akumulasi Penyusutan.",
            ]);
        }

        return true;
    }

    /**
     * Peran pajak harus cocok dengan kategori akun (mis. PPN Keluaran = hutang), agar jurnal pajak
     * tidak terbalik sisi (FIN-013).
     */
    private function resolveTaxRole(array $validated): ?string
    {
        $role = ($validated['tax_role'] ?? null) ?: null;
        if ($role !== null && ! in_array($validated['category'], Account::TAX_ROLES[$role]['categories'], true)) {
            $label = Account::TAX_ROLES[$role]['label'];
            $allowed = implode(', ', array_map(fn ($c) => Account::CATEGORY_LABEL[$c] ?? $c, Account::TAX_ROLES[$role]['categories']));
            throw ValidationException::withMessages(['tax_role' => "Peran {$label} hanya untuk akun kategori {$allowed}."]);
        }

        return $role;
    }

    /** Satu akun per peran pajak per perusahaan: peran dipindah dari akun lain bila dipilih di akun ini. */
    private function releaseTaxRole(?string $role, ?int $exceptId): void
    {
        if ($role !== null) {
            Account::where('tax_role', $role)->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->update(['tax_role' => null]);
        }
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
            return $code !== null ? Account::categoryForCode($code) : null;
        }

        // Pendapatan berkode 7 selalu pendapatan lain
        if ($firstChar === '7' && in_array($input, ['pendapatan', 'revenue', 'income', 'penjualan', 'penghasilan'])) {
            return 'pendapatan_lain';
        }

        if (array_key_exists($input, Account::CATEGORY_PREFIX)) {
            return $input;
        }

        foreach (Account::CATEGORY_LABEL as $key => $label) {
            if (mb_strtolower($label) === $input) {
                return $key;
            }
        }

        $aliases = [
            'aset' => 'aset_lancar', 'aktiva' => 'aset_lancar', 'harta' => 'aset_lancar', 'asset' => 'aset_lancar', 'assets' => 'aset_lancar',
            'aset lancar' => 'aset_lancar', 'aktiva lancar' => 'aset_lancar', 'current asset' => 'aset_lancar',
            'aset tidak lancar' => 'aset_tidak_lancar', 'aset tetap' => 'aset_tidak_lancar', 'aktiva tetap' => 'aset_tidak_lancar', 'fixed asset' => 'aset_tidak_lancar',
            'kewajiban' => 'hutang', 'liabilitas' => 'hutang', 'liability' => 'hutang', 'liabilities' => 'hutang', 'utang' => 'hutang',
            'modal' => 'ekuitas', 'equity' => 'ekuitas',
            'penjualan' => 'pendapatan', 'revenue' => 'pendapatan', 'income' => 'pendapatan', 'pendapatan usaha' => 'pendapatan', 'pendapatan operasional' => 'pendapatan',
            'hpp' => 'biaya_produksi', 'biaya produksi' => 'biaya_produksi', 'harga pokok penjualan' => 'biaya_produksi', 'beban pokok penjualan' => 'biaya_produksi',
            'beban pokok' => 'biaya_produksi', 'biaya pokok' => 'biaya_produksi', 'cogs' => 'biaya_produksi', 'beban produksi' => 'biaya_produksi',
            'beban usaha' => 'biaya_operasional', 'biaya usaha' => 'biaya_operasional', 'beban operasional' => 'biaya_operasional', 'operasional' => 'biaya_operasional',
            'beban umum' => 'biaya_operasional', 'biaya umum' => 'biaya_operasional', 'opex' => 'biaya_operasional',
            'pendapatan lain' => 'pendapatan_lain', 'pendapatan lain-lain' => 'pendapatan_lain', 'pendapatan non operasional' => 'pendapatan_lain', 'other income' => 'pendapatan_lain',
            'beban lain' => 'beban_lain', 'beban lain-lain' => 'beban_lain', 'biaya lain' => 'beban_lain', 'biaya lain-lain' => 'beban_lain',
            'biaya non operasional' => 'beban_lain', 'beban non operasional' => 'beban_lain', 'other expense' => 'beban_lain',
        ];

        if (isset($aliases[$input])) {
            // 'aset' generik: kode selain 1-1xxxx dianggap aset tidak lancar
            $isGenericAsset = in_array($input, ['aset', 'aktiva', 'harta', 'asset', 'assets'], true);
            if ($isGenericAsset && $code !== null && ! str_starts_with($code, '1-1')) {
                return 'aset_tidak_lancar';
            }

            return $aliases[$input];
        }

        // Biaya/beban generik: tentukan dari awalan kode
        if (in_array($input, ['biaya', 'beban', 'expense', 'expenses', 'pengeluaran'], true)) {
            return match ($firstChar) {
                '5' => 'biaya_produksi',
                '6' => 'biaya_operasional',
                '8' => 'beban_lain',
                default => null,
            };
        }

        return null;
    }
}
