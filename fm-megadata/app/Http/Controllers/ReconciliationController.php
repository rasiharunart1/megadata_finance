<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalLine;
use App\Models\Reconciliation;
use App\Services\JournalService;
use Illuminate\Http\Request;

class ReconciliationController extends Controller
{
    /** Kode akun dana "Belum Konfirmasi" (2-20601) — sumber Excel. */
    private const SUSPENSE_CODE = '2-20601';

    public function index(Request $request)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $suspense = Account::where('code', self::SUSPENSE_CODE)->first();
        $reconciledIds = Reconciliation::whereIn('status', ['pending', 'confirmed'])
            ->pluck('journal_line_id');

        $lines = collect();
        if ($suspense) {
            $lines = JournalLine::with(['journal' => fn ($q) => $q->select('id', 'journal_no', 'transaction_date', 'status', 'description'), 'journal.period'])
                ->where('account_id', $suspense->id)
                ->whereHas('journal', fn ($q) => $q->where('status', 'approved'))
                ->whereNotIn('id', $reconciledIds)
                ->orderByDesc('id')
                ->limit(200)
                ->get();
        }

        $reconciliations = Reconciliation::with(['journalLine.journal', 'targetAccount', 'journalEntry', 'confirmer'])
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $revenueAccounts = Account::whereIn('category', ['pendapatan', 'pendapatan_lain'])
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        return view('reconciliations.index', [
            'suspense' => $suspense,
            'lines' => $lines,
            'reconciliations' => $reconciliations,
            'revenueAccounts' => $revenueAccounts,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'journal_line_id' => ['required', 'integer', 'exists:journal_lines,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $line = JournalLine::with('journal')->findOrFail($validated['journal_line_id']);
        abort_unless($line->journal->status === 'approved', 422, 'Jurnal belum approved.');

        $exists = Reconciliation::where('journal_line_id', $line->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();
        abort_if($exists, 422, 'Baris ini sudah direkonsiliasi.');

        $reconciliation = Reconciliation::create([
            'journal_line_id' => $line->id,
            'target_account_id' => null,
            'status' => 'pending',
            'note' => $validated['note'] ?? null,
        ]);

        activity('reconciliations')
            ->performedOn($reconciliation)
            ->causedBy($request->user())
            ->withProperties(['journal_line_id' => $line->id, 'journal_no' => $line->journal->journal_no])
            ->log('Menandai baris jurnal untuk direkonsiliasi');

        return back()->with('success', 'Baris ditandai untuk rekonsiliasi.');
    }

    public function confirm(Request $request, Reconciliation $reconciliation)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'target_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $target = Account::findOrFail($validated['target_account_id']);
        abort_unless(in_array($target->category, ['pendapatan', 'pendapatan_lain']), 422, 'Akun target harus akun pendapatan.');

        abort_unless($reconciliation->status === 'pending', 422, 'Rekonsiliasi sudah diproses.');

        $line = $reconciliation->journalLine()->with('journal')->firstOrFail();
        $journal = $line->journal;
        $amount = (float) $line->credit - (float) $line->debit; // kredit = dana masuk belum konfirmasi

        abort_if($amount <= 0, 422, 'Baris ini bukan dana masuk (kredit).');

        $suspense = Account::where('code', self::SUSPENSE_CODE)->firstOrFail();

        // Jurnal pemindahan: D pendapatan target, K 2-20601 (menghapus dana dari suspense).
        $journalService = app(JournalService::class);
        $entry = $journalService->create([
            'year' => $journal->period->year,
            'month' => $journal->period->month,
            'transaction_date' => now()->toDateString(),
            'type' => 'adjustment',
            'description' => 'Rekonsiliasi dana belum konfirmasi ' . $journal->journal_no . (isset($validated['note']) && $validated['note'] ? ' - ' . $validated['note'] : ''),
            'lines' => [
                ['account_id' => $target->id, 'debit' => $amount, 'credit' => 0],
                ['account_id' => $suspense->id, 'debit' => 0, 'credit' => $amount],
            ],
        ], $request->user()->id);

        $reconciliation->update([
            'target_account_id' => $target->id,
            'journal_entry_id' => $entry->id,
            'status' => 'confirmed',
            'confirmed_by' => $request->user()->id,
            'confirmed_at' => now(),
            'note' => $validated['note'] ?? $reconciliation->note,
        ]);
        activity('reconciliations')
            ->performedOn($reconciliation)
            ->causedBy($request->user())
            ->withProperties(['target_account' => $target->code, 'amount' => $amount, 'journal_no' => $entry->journal_no])
            ->log('Konfirmasi rekonsiliasi dana belum konfirmasi');

        return back()->with('success', 'Rekonsiliasi dikonfirmasi. Jurnal draft ' . $entry->journal_no . ' dibuat — ajukan untuk approval.');
    }

    public function cancel(Request $request, Reconciliation $reconciliation)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isSuperAdmin(), 403);

        abort_unless($reconciliation->status === 'pending', 422, 'Hanya rekonsiliasi pending yang bisa dibatalkan.');

        $reconciliation->update(['status' => 'cancelled']);

        activity('reconciliations')
            ->performedOn($reconciliation)
            ->causedBy($request->user())
            ->withProperties(['journal_line_id' => $reconciliation->journal_line_id])
            ->log('Membatalkan rekonsiliasi');

        return back()->with('success', 'Rekonsiliasi dibatalkan.');
    }
}
