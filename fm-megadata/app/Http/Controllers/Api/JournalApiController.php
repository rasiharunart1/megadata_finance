<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\CashFlowCode;
use App\Models\Journal;
use App\Models\Period;
use App\Services\JournalService;
use App\Support\IdempotencyGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JournalApiController extends Controller
{
    public function __construct(private JournalService $journalService) {}

    /**
     * GET /api/v1/journals — list dengan filter (status, type, period, search) + paginasi.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Journal::with(['period', 'creator', 'approver'])
            ->withCount('lines');

        if ($request->filled('search')) {
            $s = $request->string('search');
            $query->where(fn ($q) => $q
                ->where('journal_no', 'like', "%{$s}%")
                ->orWhere('description', 'like', "%{$s}%"));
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
            ->paginate(min((int) $request->input('per_page', 20), 100))
            ->withQueryString();

        return response()->json($journals);
    }

    /**
     * GET /api/v1/journals/{journal} — detail + lines.
     */
    public function show(Journal $journal): JsonResponse
    {
        $journal->load(['lines.account', 'lines.cashFlowCode', 'period', 'creator', 'approver', 'reversedJournal', 'reversals']);

        return response()->json($journal);
    }

    /**
     * GET /api/v1/journals/meta — data pendukung form mobile:
     * akun aktif (flat) + periode open/adjustment.
     */
    public function meta(): JsonResponse
    {
        $accounts = Account::where('is_active', true)
            ->orderBy('code')
            ->where('is_current_earnings', false)
            ->get(['id', 'code', 'name', 'category', 'normal_balance', 'is_cash']);

        $openPeriods = Period::whereIn('status', ['open', 'adjustment'])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get(['id', 'year', 'month', 'status']);

        return response()->json([
            'accounts' => $accounts,
            'open_periods' => $openPeriods,
            'types' => [
                'transaction' => 'Transaksi',
                'adjustment' => 'Penyesuaian',
                'depreciation' => 'Penyusutan',
            ],
            'voucher_types' => collect(Journal::VOUCHER_TYPES)->only(Journal::MANUAL_VOUCHER_TYPES),
            // Baris akun is_cash wajib membawa cash_flow_code_id; baris lain tidak boleh.
            'cash_flow_codes' => CashFlowCode::active()->ordered()->get(['id', 'code', 'name', 'activity']),
        ]);
    }

    /**
     * POST /api/v1/journals — buat jurnal draft (admin/super_admin).
     */
    public function store(Request $request): JsonResponse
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
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.cash_flow_code_id' => ['nullable', 'integer'],
            'voucher_type' => ['nullable', Rule::in(Journal::MANUAL_VOUCHER_TYPES)],
            'counterparty' => ['nullable', 'string', 'max:150'],
            'cash_account_id' => ['nullable', 'integer'],
            'cash_flow_code_id' => ['nullable', 'integer'],
            'invoice_id' => ['nullable', 'integer'],
        ]);

        if (! $request->user()->isAdmin() && (in_array($validated['type'], ['adjustment', 'closing', 'depreciation'], true) || ($validated['voucher_type'] ?? null) === 'AJP')) {
            return response()->json(['message' => 'Jurnal penyesuaian/penutup/penyusutan hanya dapat dibuat oleh Admin atau Super Admin.'], 403);
        }

        try {
            // FIN-012: header Idempotency-Key mencegah jurnal ganda saat klien mengulang permintaan.
            [$outcome, $journal] = app(IdempotencyGuard::class)->run('api.journal.store', $request->header('Idempotency-Key'),
                fn () => $this->journalService->create($validated, $request->user()->id));
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Validasi gagal.', 'errors' => $e->errors()], 422);
        }

        if ($outcome === 'pending') {
            return response()->json(['message' => 'Permintaan dengan Idempotency-Key yang sama sedang diproses.'], 409);
        }
        if ($outcome === 'replayed') {
            return response()->json(Journal::with(['lines.account', 'period'])->findOrFail($journal), 200)
                ->header('Idempotent-Replayed', 'true');
        }

        activity('jurnal')
            ->performedOn($journal)
            ->causedBy($request->user())
            ->withProperties(['journal_no' => $journal->journal_no, 'type' => $journal->type, 'total' => $journal->total_debit, 'status' => 'draft', 'via' => 'api'])
            ->log('Membuat jurnal draft (API)');

        return response()->json($journal->load(['lines.account', 'period']), 201);
    }

    /**
     * POST /api/v1/journals/{journal}/approve — hanya admin/super_admin.
     */
    public function approve(Request $request, Journal $journal): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Hanya Admin atau Super Admin yang dapat menyetujui jurnal.'], 403);
        }

        if ($journal->created_by === $request->user()->id && ! $request->user()->canSelfApprove()) {
            return response()->json(['message' => 'Maker-checker: Anda tidak bisa menyetujui jurnal yang Anda buat sendiri.'], 403);
        }

        if ($journal->status !== 'draft') {
            return response()->json(['message' => 'Hanya jurnal draft yang bisa disetujui.'], 422);
        }

        if (! $journal->isBalanced()) {
            return response()->json(['message' => 'Jurnal tidak balance, tidak bisa disetujui.'], 422);
        }

        $journal->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        activity('jurnal')
            ->performedOn($journal)
            ->causedBy($request->user())
            ->withProperties(['journal_no' => $journal->journal_no, 'status' => 'approved', 'via' => 'api'])
            ->log("Menyetujui jurnal {$journal->journal_no} (API)");

        return response()->json($journal->fresh()->load(['lines.account', 'period']));
    }

    /**
     * POST /api/v1/journals/{journal}/reject — hanya admin/super_admin.
     */
    public function reject(Request $request, Journal $journal): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Hanya Admin atau Super Admin yang dapat menolak jurnal.'], 403);
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($journal->status !== 'draft') {
            return response()->json(['message' => 'Hanya jurnal draft yang bisa ditolak.'], 422);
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
            ->withProperties(['journal_no' => $journal->journal_no, 'status' => 'rejected', 'alasan' => $validated['rejection_reason'], 'via' => 'api'])
            ->log("Menolak jurnal {$journal->journal_no} (API)");

        return response()->json($journal->fresh()->load(['lines.account', 'period']));
    }

    /**
     * POST /api/v1/journals/{journal}/reverse — hanya admin/super_admin.
     */
    public function reverse(Request $request, Journal $journal): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Hanya Admin atau Super Admin yang dapat membuat reversal.'], 403);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $reversal = $this->journalService->reverse($journal, $request->user()->id, $validated['reason'] ?? null);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Validasi gagal.', 'errors' => $e->errors()], 422);
        }

        activity('jurnal')
            ->performedOn($journal)
            ->causedBy($request->user())
            ->withProperties(['journal_no' => $journal->journal_no, 'reversal_no' => $reversal->journal_no, 'via' => 'api'])
            ->log("Membuat reversal {$reversal->journal_no} untuk jurnal {$journal->journal_no} (API)");

        return response()->json($reversal->load(['lines.account', 'period']), 201);
    }
}
