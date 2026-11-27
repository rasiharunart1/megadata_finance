<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Journal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Invoice → jurnal INV (template Excel, sheet Invoice).
 *
 * Jurnal: Debit Piutang (akun piutang invoice) sebesar total; Kredit akun setiap item. Item jasa ke
 * Pendapatan Jasa, item "Deposit" ke Deposit Pelanggan (kewajiban), bukan pendapatan.
 * Contoh INV-2026-08-009: D Piutang Usaha 2.650.000 / K Pendapatan Jasa 900.000 / K Deposit Pelanggan 1.750.000.
 *
 * Dokumen dan jurnal selalu berubah bersama dalam satu DB::transaction, jadi tidak ada jurnal yatim:
 * - ubah invoice → baris jurnal ikut diganti (jurnal approved hanya selama periode terbuka, dicatat sebelum/sesudah);
 * - batalkan invoice → jurnal draft/ditolak dihapus, jurnal approved dibalik (reversal AJP menunggu approval).
 */
class InvoiceService
{
    public function __construct(
        private readonly JournalService $journals,
        private readonly VoucherNumberGenerator $numbers,
    ) {}

    /**
     * @param  array{invoice_date: string, customer_name: string, customer_address?: ?string, order_no?: ?string, notes?: ?string, receivable_account_id: int, items: list<array{description: string, quantity: mixed, unit_price: mixed, account_id: int}>}  $data
     */
    public function create(array $data, int $userId): Invoice
    {
        return DB::transaction(function () use ($data, $userId) {
            [$items, $total] = $this->prepareItems($data['items'] ?? []);
            $receivable = $this->receivableAccount((int) ($data['receivable_account_id'] ?? 0));
            $number = $this->numbers->next('INV', $data['invoice_date']);

            $journal = $this->journals->create($this->journalPayload($data, $items, $total, $receivable) + [
                'journal_no' => $number,
            ], $userId);

            $invoice = Invoice::create([
                'invoice_no' => $number,
                'order_no' => $this->clean($data['order_no'] ?? null),
                'invoice_date' => $data['invoice_date'],
                'customer_name' => trim($data['customer_name']),
                'customer_address' => $this->clean($data['customer_address'] ?? null),
                'receivable_account_id' => $receivable->id,
                'total' => $total,
                'notes' => $this->clean($data['notes'] ?? null),
                'status' => 'active',
                'journal_id' => $journal->id,
                'created_by' => $userId,
            ]);
            $this->storeItems($invoice, $items);

            activity('invoice')
                ->performedOn($invoice)
                ->causedBy(User::find($userId))
                ->withProperties(['invoice_no' => $number, 'total' => $total, 'journal_no' => $journal->journal_no])
                ->log("Membuat invoice {$number}");

            return $invoice->load('items', 'journal');
        });
    }

    /**
     * Ubah invoice dan sinkronkan jurnalnya. Nomor tidak berubah.
     */
    public function update(Invoice $invoice, array $data, int $userId): Invoice
    {
        return DB::transaction(function () use ($invoice, $data, $userId) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $journal = $invoice->journal;
            $this->guardEditable($invoice, $journal);

            [$items, $total] = $this->prepareItems($data['items'] ?? []);
            $receivable = $this->receivableAccount((int) ($data['receivable_account_id'] ?? 0));
            $before = $this->snapshot($invoice);

            $this->journals->updateDraft($journal, $this->journalPayload($data, $items, $total, $receivable));
            $journal->update(['updated_by' => $userId]);

            $invoice->update([
                'order_no' => $this->clean($data['order_no'] ?? null),
                'invoice_date' => $data['invoice_date'],
                'customer_name' => trim($data['customer_name']),
                'customer_address' => $this->clean($data['customer_address'] ?? null),
                'receivable_account_id' => $receivable->id,
                'total' => $total,
                'notes' => $this->clean($data['notes'] ?? null),
            ]);
            $invoice->items()->delete();
            $this->storeItems($invoice, $items);
            $invoice->load('items');

            activity('invoice')
                ->performedOn($invoice)
                ->causedBy(User::find($userId))
                ->withProperties(['invoice_no' => $invoice->invoice_no, 'status_jurnal' => $journal->status, 'sebelum' => $before, 'sesudah' => $this->snapshot($invoice)])
                ->log("Mengubah invoice {$invoice->invoice_no}");

            return $invoice;
        });
    }

    /**
     * Batalkan invoice. Jurnal draft/ditolak dihapus; jurnal approved dibalik dengan reversal (draft,
     * menunggu approval) sehingga piutang dan pendapatannya nol setelah reversal disetujui.
     *
     * @return Journal|null reversal yang dibuat, atau null bila jurnal dihapus
     */
    public function cancel(Invoice $invoice, int $userId, ?string $reason = null): ?Journal
    {
        return DB::transaction(function () use ($invoice, $userId, $reason) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($invoice->isCancelled()) {
                throw ValidationException::withMessages(['invoice' => "Invoice {$invoice->invoice_no} sudah dibatalkan."]);
            }

            $journal = $invoice->journal;
            $reversal = null;

            if ($journal !== null && $journal->status === 'approved') {
                $reversal = $this->journals->reverse($journal->load('lines'), $userId, 'Pembatalan invoice '.$invoice->invoice_no.($reason ? ' - '.$reason : ''));
            } elseif ($journal !== null) {
                $journal->lines()->delete();
                $journal->delete();
                $invoice->journal_id = null;
            }

            $invoice->status = 'cancelled';
            $invoice->save();

            activity('invoice')
                ->performedOn($invoice)
                ->causedBy(User::find($userId))
                ->withProperties(['invoice_no' => $invoice->invoice_no, 'alasan' => $reason, 'reversal' => $reversal?->journal_no])
                ->log("Membatalkan invoice {$invoice->invoice_no}");

            return $reversal;
        });
    }

    /**
     * Apakah invoice masih bisa diubah (jurnal draft, atau approved di periode terbuka tanpa reversal)?
     */
    public function editableReason(Invoice $invoice): ?string
    {
        if ($invoice->isCancelled()) {
            return 'Invoice sudah dibatalkan.';
        }

        $journal = $invoice->journal;
        if ($journal === null) {
            return 'Invoice tidak punya jurnal.';
        }
        if (! in_array($journal->status, ['draft', 'approved'], true)) {
            return 'Jurnal invoice ditolak. Batalkan invoice lalu buat yang baru.';
        }
        if (! in_array($journal->period?->status, ['open', 'adjustment'], true)) {
            return 'Periode invoice sudah ditutup.';
        }
        if ($journal->status === 'approved' && $journal->load('reversals')->activeReversal() !== null) {
            return 'Jurnal invoice sudah dibalik.';
        }

        return null;
    }

    private function guardEditable(Invoice $invoice, ?Journal $journal): void
    {
        if ($reason = $this->editableReason($invoice)) {
            throw ValidationException::withMessages(['invoice' => $reason]);
        }
    }

    /**
     * Validasi item dan hitung jumlah: qty × harga, dibulatkan 2 desimal (setengah ke atas).
     *
     * @return array{0: list<array{description: string, quantity: string, unit_price: string, amount: string, account_id: int}>, 1: string}
     */
    private function prepareItems(array $rawItems): array
    {
        $items = [];
        $total = '0.00';
        $accounts = Account::whereIn('id', array_map(fn ($i) => (int) ($i['account_id'] ?? 0), $rawItems) ?: [0])
            ->where('is_active', true)->get()->keyBy('id');

        foreach ($rawItems as $raw) {
            $description = trim((string) ($raw['description'] ?? ''));
            if ($description === '' && empty($raw['account_id']) && empty($raw['unit_price'])) {
                continue;
            }

            $quantity = $this->decimal($raw['quantity'] ?? null, 'Jumlah (Qty)');
            $unitPrice = $this->decimal($raw['unit_price'] ?? null, 'Harga Satuan');
            if ($description === '') {
                throw ValidationException::withMessages(['items' => 'Deskripsi item wajib diisi.']);
            }
            if (bccomp($quantity, '0', 2) <= 0 || bccomp($unitPrice, '0', 2) < 0) {
                throw ValidationException::withMessages(['items' => "Item \"{$description}\": qty harus lebih dari 0 dan harga tidak boleh negatif."]);
            }

            $account = $accounts->get((int) ($raw['account_id'] ?? 0));
            if ($account === null || $account->is_cash || $account->is_current_earnings) {
                throw ValidationException::withMessages(['items' => "Item \"{$description}\": pilih akun pendapatan atau kewajiban yang aktif (bukan Kas/Bank)."]);
            }

            $amount = $this->roundMoney(bcmul($quantity, $unitPrice, 6));
            $items[] = ['description' => mb_substr($description, 0, 255), 'quantity' => $quantity, 'unit_price' => $unitPrice, 'amount' => $amount, 'account_id' => $account->id];
            $total = bcadd($total, $amount, 2);
        }

        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Invoice minimal berisi satu item.']);
        }
        if (bccomp($total, '0', 2) <= 0) {
            throw ValidationException::withMessages(['items' => 'Total invoice harus lebih dari 0.']);
        }

        return [$items, $total];
    }

    private function receivableAccount(int $id): Account
    {
        $account = Account::whereKey($id)->where('is_active', true)->first();
        if ($account === null || $account->is_cash || $account->category !== 'aset_lancar') {
            throw ValidationException::withMessages(['receivable_account_id' => 'Pilih akun piutang (aset lancar, bukan Kas/Bank).']);
        }

        return $account;
    }

    /**
     * @param  list<array{description: string, amount: string, account_id: int}>  $items
     */
    private function journalPayload(array $data, array $items, string $total, Account $receivable): array
    {
        $date = Carbon::parse($data['invoice_date']);
        $customer = trim($data['customer_name']);

        $lines = [['account_id' => $receivable->id, 'debit' => $total, 'credit' => '0', 'description' => 'Tagihan '.$customer]];
        foreach ($items as $item) {
            $lines[] = ['account_id' => $item['account_id'], 'debit' => '0', 'credit' => $item['amount'], 'description' => $item['description']];
        }

        return [
            'transaction_date' => $date->toDateString(),
            'year' => $date->year,
            'month' => $date->month,
            'type' => 'transaction',
            'voucher_type' => 'INV',
            'counterparty' => $customer,
            'description' => 'Invoice '.$customer.($this->clean($data['order_no'] ?? null) ? ' (pesanan '.trim($data['order_no']).')' : ''),
            'lines' => $lines,
        ];
    }

    private function storeItems(Invoice $invoice, array $items): void
    {
        foreach ($items as $i => $item) {
            $invoice->items()->create($item + ['line_order' => $i + 1]);
        }
    }

    /** @return array<string, mixed> */
    private function snapshot(Invoice $invoice): array
    {
        return [
            'tanggal' => $invoice->invoice_date?->toDateString(),
            'pelanggan' => $invoice->customer_name,
            'total' => (string) $invoice->total,
            'item' => $invoice->items->map(fn ($i) => [$i->description, (string) $i->quantity, (string) $i->unit_price, (string) $i->amount, $i->account_id])->all(),
        ];
    }

    private function decimal(mixed $value, string $label): string
    {
        $string = trim((string) ($value ?? ''));
        if ($string === '' || ! preg_match('/^\d+(\.\d{1,2})?$/', $string)) {
            throw ValidationException::withMessages(['items' => "{$label} harus angka positif dengan maksimal 2 desimal."]);
        }

        return bcadd($string, '0', 2);
    }

    /** Pembulatan setengah ke atas ke 2 desimal untuk bilangan non-negatif. */
    private function roundMoney(string $value): string
    {
        return bcadd($value, '0.005', 2);
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
