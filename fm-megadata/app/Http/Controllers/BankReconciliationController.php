<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\BankReconciliation;
use App\Models\BankReconciliationItem;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BankReconciliationController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $reconciliations = BankReconciliation::with(['account', 'creator', 'confirmer'])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderByDesc('id')
            ->paginate(20);

        return view('bank-reconciliations.index', compact('reconciliations'));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $bankAccounts = Account::where('is_active', true)
            ->where('code', 'like', '1-100%')
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $default = Period::defaultReportPeriod();

        return view('bank-reconciliations.form', [
            'bankAccounts' => $bankAccounts,
            'defaultYear' => $default->year,
            'defaultMonth' => $default->month,
            'reconciliation' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'year' => ['required', 'integer', 'min:2020', 'max:2099'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'bank_balance' => ['required', 'numeric'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array'],
            'items.*.type' => ['required', 'string', 'in:outstanding_check,deposit_in_transit,bank_charge,bank_interest,book_error,bank_error,other'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.amount' => ['required', 'numeric', 'min:0.01'],
            'items.*.side' => ['required', 'string', 'in:add_to_book,subtract_from_book,add_to_bank,subtract_from_bank'],
        ]);

        $exists = BankReconciliation::where('account_id', $validated['account_id'])
            ->where('year', $validated['year'])
            ->where('month', $validated['month'])
            ->exists();
        abort_if($exists, 422, 'Rekonsiliasi untuk akun dan periode ini sudah ada.');

        $bookBalance = $this->calculateBookBalance(
            (int) $validated['account_id'],
            (int) $validated['year'],
            (int) $validated['month']
        );

        $reconciliation = DB::transaction(function () use ($validated, $bookBalance, $request) {
            $rec = BankReconciliation::create([
                'account_id' => $validated['account_id'],
                'year' => $validated['year'],
                'month' => $validated['month'],
                'bank_balance' => $validated['bank_balance'],
                'book_balance' => $bookBalance,
                'difference' => 0,
                'status' => 'draft',
                'note' => $validated['note'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            if (! empty($validated['items'])) {
                foreach ($validated['items'] as $item) {
                    $rec->items()->create($item);
                }
            }

            $rec->load('items');
            $rec->recalculate();
            $rec->save();

            return $rec;
        });

        activity('bank_reconciliations')
            ->performedOn($reconciliation)
            ->causedBy($request->user())
            ->withProperties([
                'account' => $reconciliation->account->code,
                'period' => $reconciliation->periodLabel(),
                'bank_balance' => $reconciliation->bank_balance,
                'book_balance' => $reconciliation->book_balance,
                'difference' => $reconciliation->difference,
            ])
            ->log('Membuat rekonsiliasi bank');

        return redirect()->route('bank-reconciliations.show', $reconciliation)
            ->with('success', 'Rekonsiliasi bank berhasil dibuat.');
    }

    public function show(Request $request, BankReconciliation $bankReconciliation): View
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $bankReconciliation->load(['account', 'items', 'creator', 'confirmer']);

        return view('bank-reconciliations.show', [
            'reconciliation' => $bankReconciliation,
        ]);
    }

    public function edit(Request $request, BankReconciliation $bankReconciliation): View
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);
        abort_unless($bankReconciliation->status === 'draft', 422, 'Hanya rekonsiliasi draft yang bisa diedit.');

        $bankReconciliation->load(['account', 'items']);

        $bankAccounts = Account::where('is_active', true)
            ->where('code', 'like', '1-100%')
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        return view('bank-reconciliations.form', [
            'reconciliation' => $bankReconciliation,
            'bankAccounts' => $bankAccounts,
            'defaultYear' => $bankReconciliation->year,
            'defaultMonth' => $bankReconciliation->month,
        ]);
    }

    public function update(Request $request, BankReconciliation $bankReconciliation): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);
        abort_unless($bankReconciliation->status === 'draft', 422, 'Hanya rekonsiliasi draft yang bisa diedit.');

        $validated = $request->validate([
            'bank_balance' => ['required', 'numeric'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array'],
            'items.*.type' => ['required', 'string', 'in:outstanding_check,deposit_in_transit,bank_charge,bank_interest,book_error,bank_error,other'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.amount' => ['required', 'numeric', 'min:0.01'],
            'items.*.side' => ['required', 'string', 'in:add_to_book,subtract_from_book,add_to_bank,subtract_from_bank'],
        ]);

        $bookBalance = $this->calculateBookBalance(
            $bankReconciliation->account_id,
            $bankReconciliation->year,
            $bankReconciliation->month
        );

        DB::transaction(function () use ($bankReconciliation, $validated, $bookBalance) {
            $bankReconciliation->update([
                'bank_balance' => $validated['bank_balance'],
                'book_balance' => $bookBalance,
                'note' => $validated['note'] ?? $bankReconciliation->note,
            ]);

            $bankReconciliation->items()->delete();

            if (! empty($validated['items'])) {
                foreach ($validated['items'] as $item) {
                    $bankReconciliation->items()->create($item);
                }
            }

            $bankReconciliation->load('items');
            $bankReconciliation->recalculate();
            $bankReconciliation->save();
        });

        activity('bank_reconciliations')
            ->performedOn($bankReconciliation)
            ->causedBy($request->user())
            ->withProperties([
                'difference' => $bankReconciliation->difference,
            ])
            ->log('Mengupdate rekonsiliasi bank');

        return redirect()->route('bank-reconciliations.show', $bankReconciliation)
            ->with('success', 'Rekonsiliasi bank berhasil diupdate.');
    }

    public function confirm(Request $request, BankReconciliation $bankReconciliation): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);
        abort_unless($bankReconciliation->status === 'draft', 422, 'Rekonsiliasi sudah dikonfirmasi.');

        $bankReconciliation->update([
            'status' => 'confirmed',
            'confirmed_by' => $request->user()->id,
            'confirmed_at' => now(),
        ]);

        activity('bank_reconciliations')
            ->performedOn($bankReconciliation)
            ->causedBy($request->user())
            ->withProperties([
                'account' => $bankReconciliation->account->code,
                'period' => $bankReconciliation->periodLabel(),
                'difference' => $bankReconciliation->difference,
            ])
            ->log('Mengkonfirmasi rekonsiliasi bank');

        return back()->with('success', 'Rekonsiliasi bank dikonfirmasi.');
    }

    public function destroy(Request $request, BankReconciliation $bankReconciliation): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);
        abort_unless($bankReconciliation->status === 'draft', 422, 'Hanya rekonsiliasi draft yang bisa dihapus.');

        $code = $bankReconciliation->account->code ?? '';
        $period = $bankReconciliation->periodLabel();

        $bankReconciliation->delete();

        activity('bank_reconciliations')
            ->causedBy($request->user())
            ->withProperties(['account' => $code, 'period' => $period])
            ->log('Menghapus rekonsiliasi bank');

        return redirect()->route('bank-reconciliations.index')
            ->with('success', 'Rekonsiliasi bank dihapus.');
    }

    /** Fetch book balance for a bank account up to end of given month. */
    public function bookBalance(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'year' => ['required', 'integer'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $balance = $this->calculateBookBalance(
            (int) $request->account_id,
            (int) $request->year,
            (int) $request->month
        );

        return response()->json(['book_balance' => $balance]);
    }

    private function calculateBookBalance(int $accountId, int $year, int $month): float
    {
        $nextMonth = \Carbon\Carbon::create($year, $month, 1)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $query = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journal_lines.account_id', $accountId)
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '<', $nextMonth);

        Journal::applyBookBoundary($query, $period);

        // Bank accounts are debit-normal (aset)
        return (float) $query->sum(DB::raw('journal_lines.debit - journal_lines.credit'));
    }
}
