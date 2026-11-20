<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\JournalService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Form sederhana uang masuk / uang keluar. Pengguna cukup memilih akun kas/bank,
 * akun lawan, jumlah, dan keterangan; sistem menyusun jurnal dua baris (draft):
 *   Uang masuk : Debit kas/bank, Kredit akun lawan
 *   Uang keluar: Debit akun lawan, Kredit kas/bank
 */
class CashTransactionController extends Controller
{
    public function create(): View
    {
        return view('cash-transactions.create', [
            'cashAccounts' => Account::where('is_cash', true)->where('is_active', true)->orderBy('code')->get(),
            'counterAccounts' => Account::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request, JournalService $service): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', 'in:in,out'],
            'transaction_date' => ['required', 'date'],
            'cash_account_id' => ['required', 'integer'],
            'counter_account_id' => ['required', 'integer', 'different:cash_account_id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        $cash = Account::where('is_cash', true)->where('is_active', true)->find($validated['cash_account_id']);
        if ($cash === null) {
            throw ValidationException::withMessages(['cash_account_id' => 'Pilih akun kas/bank yang valid.']);
        }

        $isIn = $validated['direction'] === 'in';
        $amount = (float) $validated['amount'];
        $date = Carbon::parse($validated['transaction_date']);

        $lines = $isIn
            ? [
                ['account_id' => $cash->id, 'debit' => $amount, 'credit' => 0],
                ['account_id' => (int) $validated['counter_account_id'], 'debit' => 0, 'credit' => $amount],
            ]
            : [
                ['account_id' => (int) $validated['counter_account_id'], 'debit' => $amount, 'credit' => 0],
                ['account_id' => $cash->id, 'debit' => 0, 'credit' => $amount],
            ];

        try {
            $journal = $service->create([
                'transaction_date' => $date->toDateString(),
                'type' => 'transaction',
                'description' => $validated['description'],
                'year' => $date->year,
                'month' => $date->month,
                'lines' => $lines,
            ], $request->user()->id);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        activity('jurnal')
            ->performedOn($journal)
            ->causedBy($request->user())
            ->withProperties(['journal_no' => $journal->journal_no, 'type' => $journal->type, 'total' => $journal->total_debit, 'status' => 'draft', 'sumber' => $isIn ? 'uang masuk' : 'uang keluar'])
            ->log('Membuat jurnal draft dari form uang '.($isIn ? 'masuk' : 'keluar'));

        return redirect()->route('journals.show', $journal)
            ->with('success', "Jurnal {$journal->journal_no} dibuat sebagai draft dari form uang ".($isIn ? 'masuk' : 'keluar').'.');
    }
}
