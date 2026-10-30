<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('periods.index', compact('periods'));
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
        if (! $request->user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat membuka kembali periode tertutup.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($period->status === 'archived') {
            return redirect()->route('periods.index')->with('error', 'Periode terarsip tidak dapat dibuka kembali.');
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
    public function closeBook(Request $request, Period $period, \App\Services\ClosingService $closingService): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengeksekusi tutup buku.');
        }

        try {
            $journal = $closingService->closePeriod($period, $request->user()->id, $request->input('retained_account_id'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->route('periods.index')->withErrors($e->errors());
        }

        if ($journal === null) {
            activity('periode')
                ->performedOn($period)
                ->causedBy($request->user())
                ->withProperties(['year' => $period->year, 'month' => $period->month])
                ->log("Tutup buku periode {$period->year}-{$period->month} tanpa jurnal penutup (tidak ada akun nominal bersaldo)");

            return redirect()->route('periods.index')
                ->with('success', 'Tutup buku selesai. Tidak ada akun pendapatan/beban bersaldo, periode ditutup tanpa jurnal penutup.');
        }

        activity('periode')
            ->performedOn($period)
            ->causedBy($request->user())
            ->withProperties(['year' => $period->year, 'month' => $period->month, 'closing_journal' => $journal->journal_no])
            ->log("Tutup buku periode {$period->year}-{$period->month} dengan jurnal penutup {$journal->journal_no}");

        return redirect()->route('periods.index')
            ->with('success', "Tutup buku selesai. Jurnal penutup {$journal->journal_no} dibuat dan periode ditutup.");
    }

    public function close(Request $request, Period $period): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat menutup periode.');
        }

        $blocking = Journal::where('period_id', $period->id)
            ->whereIn('status', ['draft', 'rejected'])
            ->count();

        if ($blocking > 0) {
            return redirect()->route('periods.index')
                ->with('error', "Tidak dapat menutup periode: masih ada {$blocking} jurnal draft/rejected. Selesaikan dulu.");
        }

        $period->update(['status' => 'closed']);

        activity('periode')
            ->performedOn($period)
            ->causedBy($request->user())
            ->withProperties(['year' => $period->year, 'month' => $period->month, 'status' => 'closed'])
            ->log("Menutup periode {$period->year}-{$period->month}");

        return redirect()->route('periods.index')->with('success', 'Periode ditutup.');
    }

    public function archive(Request $request, Period $period): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengarsipkan periode.');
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
