<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\Account;
use App\Models\CashFlowCode;
use App\Models\Invoice;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Services\JournalService;
use App\Services\TaxCalculationService;
use App\Support\IdempotencyGuard;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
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

        // Indikator BALANCE global (template: Jurnal Transaksi K1 = IF(SUM(Debet)=SUM(Kredit))) atas semua jurnal approved.
        $globalTotals = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'approved')
            ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as debit, COALESCE(SUM(journal_lines.credit), 0) as credit')
            ->first();
        $globalBalance = [
            'debit' => bcadd((string) $globalTotals->debit, '0', 2),
            'credit' => bcadd((string) $globalTotals->credit, '0', 2),
        ];
        $globalBalance['balanced'] = bccomp($globalBalance['debit'], $globalBalance['credit'], 2) === 0;

        return view('journals.index', $this->formData() + compact('journals', 'globalBalance'));
    }

    public function create(Request $request): View
    {
        // ?correct={id}: form diisi salinan jurnal yang dibalik agar koreksi tinggal diubah.
        $copyFrom = $request->filled('correct')
            ? Journal::with(['lines', 'period'])->find($request->integer('correct'))
            : null;

        return view('journals.create', $this->formData() + [
            'copyFrom' => $copyFrom,
            'defaultVoucherType' => in_array($request->input('voucher'), Journal::MANUAL_VOUCHER_TYPES, true) ? $request->input('voucher') : null,
        ]);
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
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.cash_flow_code_id' => ['nullable', 'integer'],
            'voucher_type' => ['nullable', Rule::in(Journal::MANUAL_VOUCHER_TYPES)],
            'counterparty' => ['nullable', 'string', 'max:150'],
            'cash_account_id' => ['nullable', 'integer'],
            'cash_flow_code_id' => ['nullable', 'integer'],
            'invoice_id' => ['nullable', 'integer'],
        ]);

        if (! $request->user()->isAdmin() && (in_array($validated['type'], ['adjustment', 'closing', 'depreciation'], true) || ($validated['voucher_type'] ?? null) === 'AJP')) {
            abort(403, 'Jurnal penyesuaian/penutup/penyusutan hanya dapat dibuat oleh Admin atau Super Admin.');
        }

        try {
            // FIN-012: token form sekali pakai; klik ganda / kirim ulang tidak membuat jurnal kedua.
            [$outcome, $journal] = app(IdempotencyGuard::class)->run('journal.store', $request->input('submission_token'),
                fn () => $service->create($validated, $request->user()->id));
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        if ($outcome !== 'created') {
            return $this->duplicateSubmissionResponse($request, $outcome, $journal);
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

    /**
     * Respons untuk kiriman ulang form yang sama (FIN-012): arahkan ke jurnal yang sudah dibuat,
     * atau beri tahu bahwa kiriman pertama masih diproses.
     */
    private function duplicateSubmissionResponse(Request $request, string $outcome, ?int $journalId): RedirectResponse|JsonResponse
    {
        if ($outcome === 'replayed' && $journalId !== null && ($existing = Journal::find($journalId))) {
            $message = "Jurnal {$existing->journal_no} sudah tersimpan sebelumnya; kiriman ganda diabaikan.";

            return $request->expectsJson()
                ? response()->json(['ok' => true, 'message' => $message, 'redirect' => route('journals.show', $existing)])
                : redirect()->route('journals.show', $existing)->with('success', $message);
        }

        $message = 'Permintaan yang sama sedang diproses. Tunggu sebentar lalu periksa daftar jurnal.';

        return $request->expectsJson()
            ? response()->json(['ok' => false, 'message' => $message], 409)
            : redirect()->route('journals.index')->with('error', $message);
    }

    /**
     * Cetak voucher PDF (layout sheet Bukti Kas Masuk / Bukti Kas Keluar / Ayat Jurnal Penyesuaian di template):
     * nomor, tanggal, pihak, nomor invoice, rincian, total, terbilang, tanda tangan.
     */
    public function voucherPdf(Journal $journal): Response
    {
        $journal->load(['lines.account', 'lines.cashFlowCode', 'invoice', 'creator', 'approver']);
        $voucher = $journal->voucherType();
        $cashSide = $voucher === 'BKM' ? 'debit' : 'credit';
        $cashLine = in_array($voucher, ['BKM', 'BKK'], true)
            ? $journal->lines->first(fn ($l) => $l->account->is_cash && (float) $l->{$cashSide} > 0)
            : null;

        activity('export')
            ->performedOn($journal)
            ->causedBy(auth()->user())
            ->withProperties(['jenis' => 'voucher', 'journal_no' => $journal->journal_no])
            ->log("Mencetak voucher {$journal->journal_no}");

        return Pdf::loadView('journals.voucher-pdf', [
            'journal' => $journal,
            'cashLine' => $cashLine,
            'tenant' => TenantContext::tenant() ?? auth()->user()?->tenant,
        ])->setPaper('a4')->download($journal->journal_no.'.pdf');
    }

    public function show(Journal $journal): View
    {
        $journal->load(['lines.account', 'lines.cashFlowCode', 'period', 'creator', 'editor', 'approver', 'reversedJournal', 'reversals']);

        return view('journals.show', compact('journal'));
    }

    public function edit(Journal $journal): View
    {
        $this->abortUnlessEditable($journal);

        $journal->load('lines.account');

        return view('journals.edit', $this->formData() + ['journal' => $journal]);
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
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.cash_flow_code_id' => ['nullable', 'integer'],
            'voucher_type' => ['nullable', Rule::in(Journal::MANUAL_VOUCHER_TYPES)],
            'counterparty' => ['nullable', 'string', 'max:150'],
            'cash_account_id' => ['nullable', 'integer'],
            'cash_flow_code_id' => ['nullable', 'integer'],
            'invoice_id' => ['nullable', 'integer'],
        ]);

        if (! $request->user()->isAdmin() && (in_array($validated['type'], ['adjustment', 'closing', 'depreciation'], true) || ($validated['voucher_type'] ?? null) === 'AJP' || in_array($journal->type, ['adjustment', 'closing', 'depreciation'], true))) {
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
        return $journal->lines()->with(['account:id,code,name', 'cashFlowCode:id,code'])->orderBy('line_order')->get()
            ->map(fn ($line) => [
                'akun' => trim(($line->account?->code ?? '').' '.($line->account?->name ?? '')),
                'debit' => (string) $line->debit,
                'kredit' => (string) $line->credit,
                'ref' => $line->ref,
                'kode_arus_kas' => $line->cashFlowCode?->code,
            ])
            ->all();
    }

    /**
     * Data bersama form jurnal: akun aktif, periode terbuka, dan Kode Arus Kas aktif.
     *
     * @return array{accounts: Collection, openPeriods: Collection, cashFlowCodes: Collection}
     */
    private function formData(): array
    {
        return [
            'accounts' => Account::where('is_active', true)->where('is_current_earnings', false)->orderBy('code')->get(),
            'openPeriods' => Period::whereIn('status', ['open', 'adjustment'])->orderByDesc('year')->orderByDesc('month')->get(),
            'cashFlowCodes' => CashFlowCode::active()->ordered()->get(),
            'invoiceOptions' => Invoice::where('status', 'active')->orderByDesc('invoice_date')->limit(300)->get(['id', 'invoice_no', 'customer_name', 'total']),
        ];
    }

    /**
     * Jurnal draft dan jurnal terkonfirmasi (approved) tetap bisa diedit selama
     * periodenya masih open/adjustment. Reversed/rejected tidak bisa diedit.
     */
    /**
     * Jurnal INV dibuat dari Invoice: isi baris harus sama dengan item invoice, jadi ubah, hapus,
     * dan batalkan lewat halaman Invoice (approve/tolak tetap di halaman Jurnal).
     */
    private function abortIfInvoiceJournal(Journal $journal): void
    {
        if ($invoice = $journal->sourceInvoice()->first()) {
            abort(403, "Jurnal ini dibuat dari Invoice {$invoice->invoice_no}. Ubah atau batalkan lewat halaman Invoice.");
        }
    }

    private function abortUnlessEditable(Journal $journal): void
    {
        $this->abortIfInvoiceJournal($journal);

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
        $this->abortIfInvoiceJournal($journal);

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
        $this->abortIfInvoiceJournal($journal);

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
                if ($journal->status !== 'draft' || $journal->sourceInvoice()->exists()) {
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
