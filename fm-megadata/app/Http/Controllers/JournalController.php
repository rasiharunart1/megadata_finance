<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Services\JournalService;
use App\Services\TaxCalculationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JournalController extends Controller
{
    use HandlesBulkActions;

    public function __construct(private JournalService $journalService) {}

    public function index(Request $request): View
    {
        $query = Journal::with(['period', 'creator', 'approver'])
            ->withCount('lines')
            ->withExists(['reversals as is_reversed' => fn ($q) => $q->where('status', 'approved')]);

        // Setiap filter berdiri sendiri; pencarian tidak peka huruf besar/kecil.
        $search = mb_strtolower(trim((string) $request->input('search', '')));
        if ($search !== '') {
            $query->where(fn ($q) => $q
                ->whereRaw('LOWER(journal_no) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(description) LIKE ?', ["%{$search}%"]));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('period')) {
            [$year, $month] = explode('-', $request->period);
            $query->whereHas('period', fn ($q) => $q->where('year', $year)->where('month', $month));
        }

        $journals = $query->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $accounts = Account::where('is_active', true)
            ->orderBy('code')
            ->get();

        $openPeriods = Period::whereIn('status', ['open', 'adjustment'])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        return view('journals.index', compact('journals', 'accounts', 'openPeriods'));
    }

    public function create(Request $request): View
    {
        // ?correct={id}: form diisi salinan jurnal yang dibalik agar koreksi tinggal diubah.
        $copyFrom = $request->filled('correct')
            ? Journal::with(['lines', 'period'])->find($request->integer('correct'))
            : null;

        $accounts = Account::where('is_active', true)
            ->orderBy('code')
            ->get();

        $openPeriods = Period::whereIn('status', ['open', 'adjustment'])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        return view('journals.create', compact('accounts', 'openPeriods', 'copyFrom'));
    }

    /**
     * Rate pajak aktif untuk preview live kalkulator di form jurnal.
     */
    public function taxConfig(TaxCalculationService $service): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'rates' => $service->activeRates(),
        ]);
    }

    /**
     * Kalkulasi otomatis by system (PPN / BHP USO) + baris jurnal yang disarankan.
     */
    public function calculate(Request $request, TaxCalculationService $service): JsonResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:ppn_inclusive,ppn_exclusive,bhp_uso'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'date' => ['nullable', 'date'],
            'direction' => ['required', 'in:masukan,keluaran'],
            'main_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'payment_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
        ]);

        try {
            $result = $service->calculate(
                $validated['mode'],
                (float) $validated['amount'],
                isset($validated['date']) ? Carbon::parse($validated['date']) : null,
                $validated['direction'],
                (int) $validated['main_account_id'],
                isset($validated['payment_account_id']) ? (int) $validated['payment_account_id'] : null,
            );
        } catch (ValidationException $e) {
            return response()->json(['ok' => false, 'errors' => $e->errors()], 422);
        }

        return response()->json(['ok' => true] + $result);
    }

    public function store(Request $request, JournalService $service): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'transaction_date' => ['required', 'date'],
            'type' => ['required', Rule::in(Journal::MANUAL_TYPES)],
            'description' => ['nullable', 'string', 'max:1000'],
            'year' => ['required', 'integer'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'lines' => ['required', 'array'],
            'lines.*.account_id' => ['required', 'integer'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.ref' => ['nullable', 'string', 'max:30'],
        ]);

        if (! $request->user()->isAdmin() && in_array($validated['type'], ['adjustment', 'closing', 'depreciation'], true)) {
            abort(403, 'Jurnal penyesuaian/penutup/penyusutan hanya dapat dibuat oleh Admin atau Super Admin.');
        }

        try {
            $journal = $service->create($validated, $request->user()->id);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        activity('jurnal')
            ->performedOn($journal)
            ->causedBy($request->user())
            ->withProperties(['journal_no' => $journal->journal_no, 'type' => $journal->type, 'total' => $journal->total_debit, 'status' => 'draft'])
            ->log('Membuat jurnal draft');

        $redirect = redirect()->route('journals.show', $journal)
            ->with('success', "Jurnal {$journal->journal_no} berhasil dibuat sebagai draft.");

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => "Jurnal {$journal->journal_no} berhasil dibuat sebagai draft.", 'redirect' => route('journals.show', $journal)]);
        }

        return $redirect;
    }

    public function show(Journal $journal): View
    {
        $journal->load(['lines.account', 'period', 'creator', 'editor', 'approver', 'reversedJournal', 'reversals']);

        return view('journals.show', compact('journal'));
    }

    public function edit(Journal $journal): View
    {
        $this->abortUnlessEditable($journal);

        $journal->load('lines.account');

        $accounts = Account::where('is_active', true)
            ->orderBy('code')
            ->get();

        $openPeriods = Period::whereIn('status', ['open', 'adjustment'])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        return view('journals.edit', compact('journal', 'accounts', 'openPeriods'));
    }

    public function update(Request $request, Journal $journal, JournalService $service): RedirectResponse
    {
        $this->abortUnlessEditable($journal);
        $wasApproved = $journal->status === 'approved';
        $before = [
            'tanggal' => $journal->transaction_date?->toDateString(),
            'tipe' => $journal->type,
            'keterangan' => $journal->description,
            'total' => $journal->total_debit,
            'jumlah_baris' => $journal->lines()->count(),
            'baris' => $this->lineSnapshot($journal),
        ];

        $validated = $request->validate([
            'transaction_date' => ['required', 'date'],
            // FIN-001: tipe jurnal sistem (opening/closing) tidak bisa diubah; tipe lain tidak bisa diubah menjadi tipe sistem.
            'type' => ['required', Rule::in(in_array($journal->type, Journal::SYSTEM_TYPES, true) ? [$journal->type] : Journal::MANUAL_TYPES)],
            'description' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array'],
            'lines.*.account_id' => ['required', 'integer'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.ref' => ['nullable', 'string', 'max:30'],
        ]);

        if (! $request->user()->isAdmin() && (in_array($validated['type'], ['adjustment', 'closing', 'depreciation'], true) || in_array($journal->type, ['adjustment', 'closing', 'depreciation'], true))) {
            abort(403, 'Jurnal penyesuaian/penutup/penyusutan hanya dapat dikelola oleh Admin atau Super Admin.');
        }

        try {
            $service->updateDraft($journal, $validated);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        $journal->update(['updated_by' => $request->user()->id]);
        $journal->refresh();
        $properties = ['journal_no' => $journal->journal_no, 'total' => $journal->total_debit, 'jumlah_baris' => $journal->lines()->count()];
        if ($wasApproved) {
            // CTL-02: jurnal terkonfirmasi yang diubah menyimpan isi lengkap sebelum dan sesudah.
            $properties['sebelum'] = $before;
            $properties['sesudah'] = [
                'tanggal' => $journal->transaction_date?->toDateString(),
                'tipe' => $journal->type,
                'keterangan' => $journal->description,
                'baris' => $this->lineSnapshot($journal),
            ];
        }

        activity('jurnal')
            ->performedOn($journal)
            ->causedBy($request->user())
            ->withProperties($properties)
            ->log($wasApproved
                ? "Mengubah jurnal terkonfirmasi {$journal->journal_no}"
                : "Memperbarui jurnal draft {$journal->journal_no}");

        return redirect()->route('journals.show', $journal)
            ->with('success', "Jurnal {$journal->journal_no} berhasil diperbarui.");
    }

    /**
     * Isi baris jurnal untuk log audit.
     *
     * @return list<array{akun: string, debit: string, kredit: string, ref: ?string}>
     */
    private function lineSnapshot(Journal $journal): array
    {
        return $journal->lines()->with('account:id,code,name')->orderBy('line_order')->get()
            ->map(fn ($line) => [
                'akun' => trim(($line->account?->code ?? '').' '.($line->account?->name ?? '')),
                'debit' => (string) $line->debit,
                'kredit' => (string) $line->credit,
                'ref' => $line->ref,
            ])
            ->all();
    }

    /**
     * Jurnal draft dan jurnal terkonfirmasi (approved) tetap bisa diedit selama
     * periodenya masih open/adjustment. Reversed/rejected tidak bisa diedit.
     */
    private function abortUnlessEditable(Journal $journal): void
    {
        if (! in_array($journal->status, ['draft', 'approved'], true)) {
            abort(403, 'Hanya jurnal draft atau terkonfirmasi yang bisa diedit.');
        }

        if ($journal->status === 'approved' && ! in_array($journal->period?->status, ['open', 'adjustment'], true)) {
            abort(403, 'Periode jurnal sudah ditutup. Buka kembali periode untuk mengedit jurnal.');
        }

        if ($journal->status === 'approved' && ($reversal = $journal->load('reversals')->activeReversal())) {
            abort(403, "Jurnal ini sudah dibalik oleh {$reversal->journal_no}. Buat jurnal baru untuk koreksi.");
        }
    }

    public function destroy(Journal $journal): RedirectResponse
    {
        if ($journal->status !== 'draft') {
            abort(403, 'Hanya jurnal draft yang bisa dihapus.');
        }

        activity('jurnal')
            ->performedOn($journal)
            ->causedBy(auth()->user())
            ->withProperties(['journal_no' => $journal->journal_no, 'total' => $journal->total_debit])
            ->log("Menghapus jurnal draft {$journal->journal_no}");

        $journal->lines()->delete();
        $journal->delete();

        return redirect()->route('journals.index')
            ->with('success', "Jurnal {$journal->journal_no} dihapus.");
    }

    public function approve(Request $request, Journal $journal): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin atau Super Admin yang dapat menyetujui jurnal.');
        }

        if ($journal->created_by === $request->user()->id && ! $request->user()->canSelfApprove()) {
            abort(403, 'Maker-checker: Anda tidak bisa menyetujui jurnal yang Anda buat sendiri.');
        }

        if ($journal->status !== 'draft') {
            return redirect()->route('journals.show', $journal)
                ->with('error', 'Hanya jurnal draft yang bisa disetujui.');
        }

        if (! $journal->isBalanced()) {
            return redirect()->route('journals.show', $journal)
                ->with('error', 'Jurnal tidak balance, tidak bisa disetujui.');
        }

        $journal->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        activity('jurnal')
            ->performedOn($journal)
            ->causedBy($request->user())
            ->withProperties(['journal_no' => $journal->journal_no, 'status' => 'approved'])
            ->log("Menyetujui jurnal {$journal->journal_no}");

        return redirect()->route('journals.show', $journal)
            ->with('success', "Jurnal {$journal->journal_no} disetujui.");
    }

    public function reject(Request $request, Journal $journal): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin atau Super Admin yang dapat menolak jurnal.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($journal->status !== 'draft') {
            return redirect()->route('journals.show', $journal)
                ->with('error', 'Hanya jurnal draft yang bisa ditolak.');
        }

        $journal->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        activity('jurnal')
            ->performedOn($journal)
            ->causedBy($request->user())
            ->withProperties(['journal_no' => $journal->journal_no, 'status' => 'rejected', 'alasan' => $validated['rejection_reason']])
            ->log("Menolak jurnal {$journal->journal_no}");

        return redirect()->route('journals.show', $journal)
            ->with('success', "Jurnal {$journal->journal_no} ditolak.");
    }

    public function reverse(Request $request, Journal $journal, JournalService $service): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin atau Super Admin yang dapat membuat reversal.');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $reversal = $service->reverse($journal, $request->user()->id, $validated['reason'] ?? null);
        } catch (ValidationException $e) {
            return redirect()->route('journals.show', $journal)->withErrors($e->errors());
        }

        activity('jurnal')
            ->performedOn($journal)
            ->causedBy($request->user())
            ->withProperties(['journal_no' => $journal->journal_no, 'reversal_no' => $reversal->journal_no])
            ->log("Membuat reversal {$reversal->journal_no} untuk jurnal {$journal->journal_no}");

        return redirect()->route('journals.show', $reversal)
            ->with('success', "Reversal {$reversal->journal_no} dibuat sebagai draft. Setelah di-approve, pengaruh jurnal {$journal->journal_no} ke saldo menjadi nol.");
    }

    /**
     * Jurnal rejected kembali ke draft untuk direvisi (keputusan 9.3).
     */
    public function revise(Journal $journal): RedirectResponse
    {
        if ($journal->status !== 'rejected') {
            return redirect()->route('journals.show', $journal)
                ->with('error', 'Hanya jurnal rejected yang bisa direvisi.');
        }

        $journal->update([
            'status' => 'draft',
            'rejection_reason' => null,
        ]);

        activity('jurnal')
            ->performedOn($journal)
            ->causedBy(auth()->user())
            ->withProperties(['journal_no' => $journal->journal_no, 'status' => 'draft'])
            ->log("Revisi jurnal {$journal->journal_no} kembali ke draft");

        return redirect()->route('journals.edit', $journal)
            ->with('success', "Jurnal {$journal->journal_no} kembali ke draft. Silakan revisi.");
    }

    // ===== BULK ACTIONS (select / select-all di halaman index) =====

    public function bulkApprove(Request $request): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin atau Super Admin yang dapat menyetujui jurnal.');
        }

        $ids = $this->validateBulkIds($request);

        [$approved, $skipped] = DB::transaction(function () use ($ids, $request) {
            $approved = 0;
            $skipped = 0;
            $journals = Journal::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($journals as $journal) {
                if ($journal->status !== 'draft' || ! $journal->isBalanced()) {
                    $skipped++;

                    continue;
                }

                if ($journal->created_by === $request->user()->id && ! $request->user()->canSelfApprove()) {
                    $skipped++;

                    continue;
                }

                $journal->update([
                    'status' => 'approved',
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                ]);

                activity('jurnal')
                    ->performedOn($journal)
                    ->causedBy($request->user())
                    ->withProperties(['journal_no' => $journal->journal_no, 'status' => 'approved'])
                    ->log("Menyetujui jurnal {$journal->journal_no}");

                $approved++;
            }

            return [$approved, $skipped];
        });

        $message = "Bulk approve: {$approved} jurnal disetujui.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (bukan draft / tidak balance / jurnal sendiri).";
        }

        return redirect()->route('journals.index')->with('success', $message);
    }

    public function bulkReject(Request $request): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin atau Super Admin yang dapat menolak jurnal.');
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer'],
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));

        [$rejected, $skipped] = DB::transaction(function () use ($ids, $request, $validated) {
            $rejected = 0;
            $skipped = 0;
            $journals = Journal::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($journals as $journal) {
                if ($journal->status !== 'draft') {
                    $skipped++;

                    continue;
                }

                $journal->update([
                    'status' => 'rejected',
                    'rejection_reason' => $validated['rejection_reason'],
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                ]);

                activity('jurnal')
                    ->performedOn($journal)
                    ->causedBy($request->user())
                    ->withProperties(['journal_no' => $journal->journal_no, 'status' => 'rejected', 'alasan' => $validated['rejection_reason']])
                    ->log("Menolak jurnal {$journal->journal_no}");

                $rejected++;
            }

            return [$rejected, $skipped];
        });

        $message = "Bulk reject: {$rejected} jurnal ditolak.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (bukan draft).";
        }

        return redirect()->route('journals.index')->with('success', $message);
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $this->validateBulkIds($request);

        [$deleted, $skipped] = DB::transaction(function () use ($ids, $request) {
            $deleted = 0;
            $skipped = 0;
            $journals = Journal::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($journals as $journal) {
                if ($journal->status !== 'draft') {
                    $skipped++;

                    continue;
                }

                activity('jurnal')
                    ->performedOn($journal)
                    ->causedBy($request->user())
                    ->withProperties(['journal_no' => $journal->journal_no, 'total' => $journal->total_debit])
                    ->log("Menghapus jurnal draft {$journal->journal_no}");

                $journal->lines()->delete();
                $journal->delete();
                $deleted++;
            }

            return [$deleted, $skipped];
        });

        $message = "Bulk hapus: {$deleted} jurnal draft dihapus.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (hanya draft yang bisa dihapus).";
        }

        return redirect()->route('journals.index')->with('success', $message);
    }
}
