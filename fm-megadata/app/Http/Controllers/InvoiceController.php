<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Period;
use App\Services\InvoiceService;
use App\Support\IdempotencyGuard;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Invoice (tagihan). Melihat & mencetak: semua peran. Membuat, mengubah, membatalkan: admin (dijaga route).
 * Logika & jurnal di InvoiceService.
 */
class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoices) {}

    public function index(Request $request): View
    {
        $search = mb_strtolower(trim((string) $request->input('search', '')));

        $invoices = Invoice::with('journal')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw('LOWER(invoice_no) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(customer_name) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(order_no) LIKE ?', ["%{$search}%"])))
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('invoices.index', compact('invoices'));
    }

    public function create(): View
    {
        return view('invoices.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            // FIN-012: token form sekali pakai; klik ganda tidak membuat invoice (dan jurnal INV) kedua.
            [$outcome, $invoice] = app(IdempotencyGuard::class)->run('invoice.store', $request->input('submission_token'),
                fn () => $this->invoices->create($data, $request->user()->id));
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        if ($outcome === 'replayed' && ($existing = Invoice::find($invoice))) {
            return redirect()->route('invoices.show', $existing)->with('success', "Invoice {$existing->invoice_no} sudah tersimpan sebelumnya; kiriman ganda diabaikan.");
        }
        if ($outcome === 'pending') {
            return redirect()->route('invoices.index')->with('error', 'Permintaan yang sama sedang diproses. Tunggu sebentar lalu periksa daftar invoice.');
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_no} dibuat. Jurnalnya ({$invoice->journal->journal_no}) berstatus draft dan perlu disetujui.");
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['items.account', 'journal.period', 'receivableAccount', 'creator', 'payments']);

        return view('invoices.show', [
            'invoice' => $invoice,
            'editBlockedReason' => $this->invoices->editableReason($invoice),
        ]);
    }

    public function edit(Invoice $invoice): View|RedirectResponse
    {
        if ($reason = $this->invoices->editableReason($invoice)) {
            return redirect()->route('invoices.show', $invoice)->with('error', $reason);
        }

        return view('invoices.edit', $this->formData() + ['invoice' => $invoice->load('items')]);
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            $this->invoices->update($invoice, $data, $request->user()->id);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_no} diperbarui beserta jurnalnya.");
    }

    public function cancel(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        try {
            $reversal = $this->invoices->cancel($invoice, $request->user()->id, $validated['reason'] ?? null);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors());
        }

        $message = $reversal
            ? "Invoice {$invoice->invoice_no} dibatalkan. Jurnal pembalik {$reversal->journal_no} dibuat sebagai draft dan perlu disetujui."
            : "Invoice {$invoice->invoice_no} dibatalkan dan jurnal draftnya dihapus.";

        return redirect()->route('invoices.show', $invoice)->with('success', $message);
    }

    public function pdf(Invoice $invoice): Response
    {
        $invoice->load(['items', 'journal']);
        $tenant = TenantContext::tenant() ?? auth()->user()?->tenant;

        activity('export')
            ->performedOn($invoice)
            ->causedBy(auth()->user())
            ->withProperties(['jenis' => 'invoice', 'invoice_no' => $invoice->invoice_no])
            ->log("Mencetak invoice {$invoice->invoice_no}");

        return Pdf::loadView('invoices.pdf', ['invoice' => $invoice, 'tenant' => $tenant])
            ->setPaper('a4')
            ->download($invoice->invoice_no.'.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'invoice_date' => ['required', 'date'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_address' => ['nullable', 'string', 'max:1000'],
            'order_no' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'receivable_account_id' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'numeric'],
            'items.*.unit_price' => ['nullable', 'numeric'],
            'items.*.account_id' => ['nullable', 'integer'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        $receivables = Account::where('is_active', true)->where('category', 'aset_lancar')->where('is_cash', false)->orderBy('code')->get();
        $defaultReceivable = $receivables->first(fn ($a) => str_contains(mb_strtolower($a->name), 'piutang usaha'))
            ?? $receivables->first(fn ($a) => str_starts_with(mb_strtolower($a->name), 'piutang'))
            ?? $receivables->first();

        return [
            'receivableAccounts' => $receivables,
            'defaultReceivableId' => $defaultReceivable?->id,
            'itemAccounts' => Account::where('is_active', true)->where('is_cash', false)->where('is_current_earnings', false)
                ->whereIn('category', ['pendapatan', 'pendapatan_lain', 'hutang'])->orderBy('code')->get(),
            'openPeriods' => Period::whereIn('status', ['open', 'adjustment'])->orderByDesc('year')->orderByDesc('month')->get(),
        ];
    }
}
