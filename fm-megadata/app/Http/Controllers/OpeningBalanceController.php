<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\OpeningBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Halaman Saldo Awal: semua akun dalam satu tabel, total Debit vs Kredit, dan selisih.
 * Keputusan pemilik (Q4): selisih tetap diserap Laba Ditahan agar laporan seimbang, tetapi
 * ditampilkan sebagai peringatan. Penyimpanan memakai OpeningBalanceService::sync() yang sama
 * dengan form akun, sehingga aturan kunci setelah tutup buku (FIN-005) tetap berlaku.
 */
class OpeningBalanceController extends Controller
{
    public function __construct(private readonly OpeningBalanceService $openingBalances) {}

    public function index(): View
    {
        return view('opening-balances.index', [
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
            'summary' => $this->openingBalances->summary(),
            'editable' => $this->openingBalances->isEditable(),
            'retained' => Account::where('is_retained_earnings', true)->first(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'balances' => ['required', 'array'],
            'balances.*' => ['nullable', 'numeric', 'regex:/^-?\d+(\.\d{1,2})?$/', 'between:-9999999999999,9999999999999'],
        ], [
            'balances.*.regex' => 'Saldo awal maksimal 2 angka di belakang koma.',
            'balances.*.numeric' => 'Saldo awal harus berupa angka.',
        ]);

        $accounts = Account::where('is_active', true)
            ->where('is_retained_earnings', false)
            ->whereIn('id', array_keys($validated['balances']))
            ->get()
            ->keyBy('id');

        $changes = [];
        DB::transaction(function () use ($validated, $accounts, $request, &$changes) {
            foreach ($validated['balances'] as $accountId => $raw) {
                $account = $accounts->get((int) $accountId);
                if ($account === null) {
                    continue;
                }

                $new = bcadd((string) ($raw ?? '0'), '0', 2);
                $old = bcadd((string) $account->opening_balance, '0', 2);
                if (bccomp($new, $old, 2) !== 0) {
                    $account->update(['opening_balance' => $new]);
                    $changes[$account->code] = ['sebelum' => $old, 'sesudah' => $new];
                }
            }

            if ($changes !== []) {
                $this->openingBalances->sync($request->user()->id);
            }
        });

        if ($changes === []) {
            return redirect()->route('opening-balances.index')->with('success', 'Tidak ada saldo awal yang berubah.');
        }

        activity('akun')
            ->causedBy($request->user())
            ->withProperties(['perubahan' => $changes])
            ->log('Mengubah saldo awal '.count($changes).' akun lewat halaman Saldo Awal');

        return redirect()->route('opening-balances.index')->with('success', 'Saldo awal '.count($changes).' akun disimpan.');
    }
}
