<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\Account;
use App\Models\JournalTemplate;
use App\Rules\TenantAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JournalTemplateController extends Controller
{
    use HandlesBulkActions;

    public function index(): View
    {
        $templates = JournalTemplate::with('lines.account')
            ->withCount('lines')
            ->orderBy('name')
            ->paginate(20);

        $accounts = Account::where('is_active', true)->orderBy('code')->get();

        return view('journal-templates.index', compact('templates', 'accounts'));
    }

    public function create(): View
    {
        $accounts = Account::where('is_active', true)->orderBy('code')->get();

        return view('journal-templates.create', compact('accounts'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $this->validateTemplate($request);

        $template = \DB::transaction(function () use ($validated, $request) {
            $template = JournalTemplate::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            foreach ($validated['lines'] as $i => $line) {
                $template->lines()->create([
                    'account_id' => $line['account_id'],
                    'side' => $line['side'],
                    'amount_type' => $line['amount_type'],
                    'amount' => $line['amount'],
                    'line_order' => $i + 1,
                ]);
            }

            activity('template')
                ->performedOn($template)
                ->causedBy($request->user())
                ->withProperties(['name' => $template->name, 'jumlah_baris' => count($validated['lines'])])
                ->log("Membuat template {$template->name}");

            return $template;
        });

        $redirect = redirect()->route('journal-templates.index')
            ->with('success', "Template {$template->name} berhasil dibuat.");

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => "Template {$template->name} berhasil dibuat.", 'redirect' => route('journal-templates.index')]);
        }

        return $redirect;
    }

    public function edit(JournalTemplate $journalTemplate): View
    {
        $journalTemplate->load('lines.account');
        $accounts = Account::where('is_active', true)->orderBy('code')->get();

        return view('journal-templates.edit', compact('journalTemplate', 'accounts'));
    }

    public function update(Request $request, JournalTemplate $journalTemplate): RedirectResponse
    {
        $validated = $this->validateTemplate($request);

        \DB::transaction(function () use ($validated, $journalTemplate, $request) {
            $journalTemplate->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);

            $journalTemplate->lines()->delete();
            foreach ($validated['lines'] as $i => $line) {
                $journalTemplate->lines()->create([
                    'account_id' => $line['account_id'],
                    'side' => $line['side'],
                    'amount_type' => $line['amount_type'],
                    'amount' => $line['amount'],
                    'line_order' => $i + 1,
                ]);
            }

            activity('template')
                ->performedOn($journalTemplate)
                ->causedBy($request->user())
                ->withProperties(['name' => $journalTemplate->name, 'jumlah_baris' => count($validated['lines'])])
                ->log("Memperbarui template {$journalTemplate->name}");
        });

        return redirect()->route('journal-templates.index')
            ->with('success', "Template {$journalTemplate->name} berhasil diperbarui.");
    }

    /**
     * Hapus permanen template (baris template ikut terhapus via cascade).
     */
    public function destroy(JournalTemplate $journalTemplate): RedirectResponse
    {
        $name = $journalTemplate->name;

        DB::transaction(function () use ($journalTemplate, $name) {
            activity('template')
                ->performedOn($journalTemplate)
                ->causedBy(auth()->user())
                ->withProperties(['name' => $name, 'jumlah_baris' => $journalTemplate->lines()->count()])
                ->log("Menghapus template {$name} (permanen)");

            $journalTemplate->delete();
        });

        return redirect()->route('journal-templates.index')
            ->with('success', "Template {$name} berhasil dihapus permanen.");
    }

    // ===== BULK ACTIONS (select / select-all di halaman index) =====

    /**
     * Bulk activate/deactivate template jurnal (semantics sama dengan destroy tunggal).
     */
    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer'],
            'action' => ['required', 'in:activate,deactivate'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $activate = $validated['action'] === 'activate';

        [$updated, $skipped] = DB::transaction(function () use ($ids, $activate, $request) {
            $updated = 0;
            $skipped = 0;
            $templates = JournalTemplate::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($templates as $template) {
                if ($template->is_active === $activate) {
                    $skipped++;

                    continue;
                }

                $template->update(['is_active' => $activate]);

                activity('template')
                    ->performedOn($template)
                    ->causedBy($request->user())
                    ->withProperties(['name' => $template->name, 'is_active' => $activate])
                    ->log($activate ? "Mengaktifkan template {$template->name}" : "Menonaktifkan template {$template->name}");

                $updated++;
            }

            return [$updated, $skipped];
        });

        $verb = $activate ? 'diaktifkan' : 'dinonaktifkan';
        $message = "Bulk update: {$updated} template {$verb}.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (status sudah sesuai).";
        }

        return redirect()->route('journal-templates.index')->with('success', $message);
    }

    /**
     * Bulk hapus permanen template (baris template ikut terhapus via cascade).
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $this->validateBulkIds($request);

        $deleted = DB::transaction(function () use ($ids, $request) {
            $deleted = 0;
            $templates = JournalTemplate::whereIn('id', $ids)->with('lines')->get();

            foreach ($templates as $template) {
                activity('template')
                    ->performedOn($template)
                    ->causedBy($request->user())
                    ->withProperties(['name' => $template->name, 'jumlah_baris' => $template->lines->count()])
                    ->log("Menghapus template {$template->name} (permanen)");

                $template->delete();
                $deleted++;
            }

            return $deleted;
        });

        return redirect()->route('journal-templates.index')
            ->with('success', "Bulk hapus: {$deleted} template dihapus permanen.");
    }

    private function validateTemplate(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'integer', new TenantAccount],
            'lines.*.side' => ['required', 'in:debit,credit'],
            'lines.*.amount_type' => ['required', 'in:fixed,ratio'],
            'lines.*.amount' => ['required', 'numeric', 'min:0'],
        ]);

        // Validasi: minimal 1 debit + 1 kredit
        $sides = collect($validated['lines'])->pluck('side')->unique()->values()->all();
        if (count($sides) < 2) {
            throw ValidationException::withMessages([
                'lines' => 'Template harus punya minimal satu baris debit dan satu baris kredit.',
            ]);
        }

        // Validasi: jika semua baris ratio, total rasio debit harus = kredit (balance)
        $allRatio = collect($validated['lines'])->every(fn ($l) => $l['amount_type'] === 'ratio');
        if ($allRatio) {
            $debitRatio = collect($validated['lines'])->where('side', 'debit')->sum('amount');
            $creditRatio = collect($validated['lines'])->where('side', 'credit')->sum('amount');
            if (abs($debitRatio - $creditRatio) > 0.0001) {
                throw ValidationException::withMessages([
                    'lines' => sprintf('Total rasio tidak balance: debit %s%% vs kredit %s%%.', $debitRatio, $creditRatio),
                ]);
            }
        }

        return $validated;
    }
}
