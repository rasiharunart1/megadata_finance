<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Services\ClosingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function index(): View
    {
        $periods = Period::withCount(['journals as draft_count' => fn ($q) => $q->where('status', 'draft')])
            ->withCount(['journals as approved_count' => fn ($q) => $q->where('status', 'approved')])
            ->withCount(['journals as rejected_count' => fn ($q) => $q->where('status', 'rejected')])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->paginate(24);

        $closing = app(ClosingService::class);
        $years = Period::query()->select('year')->distinct()->orderByDesc('year')->pluck('year')
            ->map(fn ($year) => [
                'year' => (int) $year,
                'journal' => $closing->yearClosingJournal((int) $year),
                'open_count' => Period::where('year', $year)->whereIn('status', ['open', 'adjustment'])->count(),
            ]);

        return view('periods.index', compact('periods', 'years'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        if (Period::where('year', $validated['year'])->where('month', $validated['month'])->exists()) {
            return redirect()->route('periods.index')->with('error', 'Periode tersebut sudah ada.');
        }

        $period = Period::create($validated + ['status' => 'open']);

        activity('periode')
            ->performedOn($period)
            ->causedBy($request->user())
            ->withProperties(['year' => $period->year, 'month' => $period->month])
            ->log("Membuat periode {$period->year}-{$period->month}");

        return redirect()->route('periods.index')->with('success', 'Periode berhasil dibuat.');
    }

    /**
     * Buka periode dari status closed (hanya super admin, wajib alasan untuk audit trail).
     */
    public function reopen(Request $request, Period $period): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat membuka kembali periode tertutup.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($period->status === 'archived') {
            return redirect()->route('periods.index')->with('error', 'Periode terarsip tidak dapat dibuka kembali.');
        }

        if (app(ClosingService::class)->yearClosingJournal((int) $period->year) !== null) {
            return redirect()->route('periods.index')->with('error', "Tahun {$period->year} sudah tutup buku. Batalkan tutup buku tahun {$period->year} dulu.");
        }

        // FIN-011 (Q3): buka kembali berurutan dari periode terbaru. Laporan periode yang lebih baru dihitung
        // kumulatif, jadi angkanya akan berubah diam-diam bila periode sebelumnya diubah sementara periode
        // itu tetap berstatus ditutup.
        $laterClosed = Period::where('status', 'closed')
            ->where(fn ($q) => $q->where('year', '>', $period->year)
                ->orWhere(fn ($w) => $w->where('year', $period->year)->where('month', '>', $period->month)))
            ->orderByDesc('year')->orderByDesc('month')
            ->get();
        if ($laterClosed->isNotEmpty()) {
            return redirect()->route('periods.index')->with('error',
                "Buka kembali dulu periode yang lebih baru: {$laterClosed->map->label()->implode(', ')}. Periode dibuka berurutan dari yang terbaru.");
        }

        $period->update(['status' => 'open']);

        activity('periode')
            ->performedOn($period)
            ->causedBy($request->user())
            ->withProperties(['year' => $period->year, 'month' => $period->month, 'status' => 'open', 'alasan' => $validated['reason']])
            ->log("Membuka kembali periode {$period->year}-{$period->month}: {$validated['reason']}");

        return redirect()->route('periods.index')->with('success', 'Periode dibuka kembali.');
    }

    /**
     * Set periode ke mode adjustment (jurnal adjustment masih bisa masuk).
     */
    public function setAdjustment(Period $period): RedirectResponse
    {
        if ($period->status !== 'open') {
            return redirect()->route('periods.index')->with('error', 'Hanya periode open yang bisa masuk mode adjustment.');
        }

        $period->update(['status' => 'adjustment']);

        activity('periode')
            ->performedOn($period)
            ->causedBy(auth()->user())
            ->withProperties(['year' => $period->year, 'month' => $period->month, 'status' => 'adjustment'])
            ->log("Set periode {$period->year}-{$period->month} ke mode adjustment");

        return redirect()->route('periods.index')->with('success', 'Periode masuk mode adjustment.');
    }

    /**
     * Tutup buku: buat jurnal penutup otomatis lalu closed.
     * Hanya super admin (keputusan workflow 9.1).
     */
    /**
     * Tutup bulan: pemeriksaan integritas lalu periode dikunci. Sejak keputusan Q2 (2026-11-28) tidak ada
     * jurnal penutup bulanan; laba dipindah ke Laba Ditahan lewat Tutup Buku Tahunan.
     */
    public function closeBook(Request $request, Period $period, ClosingService $closingService): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengeksekusi tutup buku.');
        }

        try {
            $closingService->closePeriod($period, $request->user()->id);
        } catch (ValidationException $e) {
            return redirect()->route('periods.index')->withErrors($e->errors());
        }

        activity('periode')
            ->performedOn($period)
            ->causedBy($request->user())
            ->withProperties(['year' => $period->year, 'month' => $period->month, 'status' => 'closed'])
            ->log("Tutup periode {$period->year}-{$period->month} (dikunci, tanpa jurnal penutup)");

        return redirect()->route('periods.index')
            ->with('success', "Periode {$period->label()} ditutup. Laba tetap tercatat sebagai Laba Periode Berjalan sampai Tutup Buku Tahun {$period->year}.");
    }

    /**
     * Tutup Buku Tahun X: jurnal penutup 31 Desember (pendapatan & beban → Laba Ditahan) + tutup semua periode tahun itu.
     */
    public function closeYear(Request $request, ClosingService $closingService): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengeksekusi tutup buku tahunan.');
        }
        $validated = $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:2100']]);
        $year = (int) $validated['year'];

        try {
            $journal = $closingService->closeYear($year, $request->user()->id);
        } catch (ValidationException $e) {
            return redirect()->route('periods.index')->withErrors($e->errors());
        }

        activity('periode')
            ->causedBy($request->user())
            ->withProperties(['tahun' => $year, 'jurnal_penutup' => $journal?->journal_no, 'total' => $journal?->total_debit])
            ->log("Tutup buku tahun {$year}".($journal ? " dengan jurnal penutup {$journal->journal_no}" : ' (tidak ada akun pendapatan/beban bersaldo)'));

        return redirect()->route('periods.index')->with('success', $journal
            ? "Tutup buku tahun {$year} selesai. Jurnal penutup {$journal->journal_no} memindahkan laba/rugi ke Laba Ditahan; saldo akhir menjadi saldo awal {$year}+1."
            : "Tutup buku tahun {$year} selesai tanpa jurnal penutup (tidak ada akun pendapatan/beban bersaldo).");
    }

    /**
     * Batalkan tutup buku tahun X (hapus jurnal penutup tahunan, buka kembali Desember). Alasan wajib.
     */
    public function reopenYear(Request $request, ClosingService $closingService): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat membatalkan tutup buku tahunan.');
        }
        $validated = $request->validate([
            'year' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $journal = $closingService->reopenYear((int) $validated['year']);
        } catch (ValidationException $e) {
            return redirect()->route('periods.index')->withErrors($e->errors());
        }

        activity('periode')
            ->causedBy($request->user())
            ->withProperties(['tahun' => (int) $validated['year'], 'jurnal_penutup' => $journal->journal_no, 'baris_dihapus' => $journal->getAttribute('deleted_lines'), 'alasan' => $validated['reason']])
            ->log("Membatalkan tutup buku tahun {$validated['year']}: {$validated['reason']}");

        return redirect()->route('periods.index')->with('success', "Tutup buku tahun {$validated['year']} dibatalkan. Jurnal penutup {$journal->journal_no} dihapus dan Desember dibuka kembali.");
    }

    /**
     * Rute lama "tutup periode" (tanpa tombol di UI). FIN-010: tidak boleh lagi melewati gerbang integritas,
     * jadi disamakan dengan Tutup Periode (ClosingService::closePeriod).
     */
    public function close(Request $request, Period $period, ClosingService $closingService): RedirectResponse
    {
        return $this->closeBook($request, $period, $closingService);
    }

    public function archive(Request $request, Period $period): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengarsipkan periode.');
        }

        if ($period->status !== 'closed') {
            return redirect()->route('periods.index')->with('error', 'Periode harus closed sebelum diarsipkan.');
        }

        $period->update(['status' => 'archived']);

        activity('periode')
            ->performedOn($period)
            ->causedBy(auth()->user())
            ->withProperties(['year' => $period->year, 'month' => $period->month, 'status' => 'archived'])
            ->log("Mengarsipkan periode {$period->year}-{$period->month}");

        return redirect()->route('periods.index')->with('success', 'Periode diarsipkan.');
    }
}
