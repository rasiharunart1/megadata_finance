<?php

/**
 * Fase 3 penyelarasan template Excel: Invoice → jurnal INV, sinkron saat diubah/dibatalkan,
 * BKM merujuk invoice, cetak PDF invoice & voucher dengan Terbilang. Data fiktif.
 */

use App\Models\Invoice;
use App\Models\Journal;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\JournalService;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Finance\TemplateFixtures as T;

beforeEach(function () {
    [$this->tenant, $this->admin] = T::company('invoice-co');
    T::openPeriods($this->tenant, 2026, [8, 9]);
    $this->acc = T::accountIds($this->tenant);
    $this->code = T::codeIds($this->tenant);
    $this->invoiceData = fn (array $overrides = []) => array_replace([
        'invoice_date' => '2026-08-22',
        'customer_name' => 'Rieska Dwi Rifayanti',
        'order_no' => 'OI216867316280016896',
        'receivable_account_id' => $this->acc['113001'],
        'items' => [
            ['description' => 'Jasa Sewa Iphone 13 128GB - 12 Bulan', 'quantity' => '1', 'unit_price' => '900000', 'account_id' => $this->acc['400001']],
            ['description' => 'Deposit', 'quantity' => '1', 'unit_price' => '1750000', 'account_id' => $this->acc['220001']],
        ],
    ], $overrides);
    $this->service = fn () => app(InvoiceService::class);
    $this->approve = fn (Journal $j) => T::within($this->tenant, fn () => $j->update(['status' => 'approved', 'approved_by' => $this->admin->id, 'approved_at' => now()]));
});

test('invoice membuat jurnal INV: D Piutang 2.650.000 / K Pendapatan Jasa 900.000 / K Deposit Pelanggan 1.750.000', function () {
    $this->actingAs($this->admin)->get('/invoices/create')->assertOk()->assertSee('113001 - Piutang Usaha')->assertSee('220001 - Deposit Pelanggan');
    $this->actingAs($this->admin)->post('/invoices', ($this->invoiceData)())->assertRedirect()->assertSessionHasNoErrors();
    $invoiceId = T::within($this->tenant, fn () => Invoice::value('id'));
    $this->actingAs($this->admin)->get("/invoices/{$invoiceId}/edit")->assertOk()->assertSee('Jasa Sewa Iphone 13 128GB - 12 Bulan');
    $this->actingAs($this->admin)->get('/invoices')->assertOk()->assertSee('Rp 2.650.000');

    T::within($this->tenant, function () {
        $invoice = Invoice::with('items', 'journal.lines')->sole();
        $journal = $invoice->journal;

        expect($invoice->invoice_no)->toBe('INV-2026-08-001')
            ->and((string) $invoice->total)->toBe('2650000.00')
            ->and($invoice->items)->toHaveCount(2)
            ->and($journal->journal_no)->toBe($invoice->invoice_no)
            ->and($journal->voucher_type)->toBe('INV')
            ->and($journal->status)->toBe('draft')
            ->and($journal->counterparty)->toBe('Rieska Dwi Rifayanti');

        $byAccount = $journal->lines->mapWithKeys(fn ($l) => [$l->account_id => [(string) $l->debit, (string) $l->credit]]);
        expect($byAccount[$this->acc['113001']])->toBe(['2650000.00', '0.00'])
            ->and($byAccount[$this->acc['400001']])->toBe(['0.00', '900000.00'])
            ->and($byAccount[$this->acc['220001']])->toBe(['0.00', '1750000.00']);
    });
});

test('jumlah item = qty × harga dibulatkan 2 desimal; item ke akun Kas/Bank dan invoice kosong ditolak', function () {
    $invoice = T::within($this->tenant, fn () => ($this->service)()->create(($this->invoiceData)(['items' => [
        ['description' => 'Jasa per jam', 'quantity' => '1.5', 'unit_price' => '10000.25', 'account_id' => $this->acc['400001']],
    ]]), $this->admin->id));
    expect((string) $invoice->total)->toBe('15000.38');

    expect(fn () => T::within($this->tenant, fn () => ($this->service)()->create(($this->invoiceData)(['items' => [
        ['description' => 'Salah', 'quantity' => '1', 'unit_price' => '100', 'account_id' => $this->acc['111001']],
    ]]), $this->admin->id)))->toThrow(ValidationException::class, 'bukan Kas/Bank');

    expect(fn () => T::within($this->tenant, fn () => ($this->service)()->create(($this->invoiceData)(['items' => []]), $this->admin->id)))
        ->toThrow(ValidationException::class, 'minimal berisi satu item');
});

test('mengubah invoice menyinkronkan jurnal (draft maupun approved di periode terbuka), nomor tetap', function () {
    $invoice = T::within($this->tenant, fn () => ($this->service)()->create(($this->invoiceData)(), $this->admin->id));

    $this->actingAs($this->admin)->put("/invoices/{$invoice->id}", ($this->invoiceData)(['items' => [
        ['description' => 'Jasa Sewa', 'quantity' => '2', 'unit_price' => '900000', 'account_id' => $this->acc['400001']],
    ]]))->assertRedirect("/invoices/{$invoice->id}")->assertSessionHasNoErrors();

    T::within($this->tenant, function () use ($invoice) {
        $fresh = $invoice->fresh(['journal.lines', 'items']);
        expect($fresh->invoice_no)->toBe('INV-2026-08-001')
            ->and((string) $fresh->total)->toBe('1800000.00')
            ->and($fresh->items)->toHaveCount(1)
            ->and((string) $fresh->journal->total_debit)->toBe('1800000.00')
            ->and($fresh->journal->lines)->toHaveCount(2)
            ->and($fresh->journal->journal_no)->toBe('INV-2026-08-001');
    });

    ($this->approve)($invoice->journal);
    T::within($this->tenant, fn () => ($this->service)()->update($invoice->fresh(), ($this->invoiceData)(), $this->admin->id));
    T::within($this->tenant, fn () => expect((string) $invoice->journal->fresh()->total_debit)->toBe('2650000.00')
        ->and($invoice->journal->fresh()->status)->toBe('approved'));
});

test('membatalkan invoice: jurnal draft dihapus; jurnal approved dibalik; tidak ada jurnal yatim', function () {
    $draft = T::within($this->tenant, fn () => ($this->service)()->create(($this->invoiceData)(), $this->admin->id));
    $draftJournalId = $draft->journal_id;

    $this->actingAs($this->admin)->post("/invoices/{$draft->id}/cancel")->assertRedirect();
    T::within($this->tenant, function () use ($draft, $draftJournalId) {
        expect($draft->fresh()->status)->toBe('cancelled')
            ->and($draft->fresh()->journal_id)->toBeNull()
            ->and(Journal::find($draftJournalId))->toBeNull();
    });

    $approved = T::within($this->tenant, fn () => ($this->service)()->create(($this->invoiceData)(['invoice_date' => '2026-08-23']), $this->admin->id));
    ($this->approve)($approved->journal);
    $this->actingAs($this->admin)->post("/invoices/{$approved->id}/cancel", ['reason' => 'Pesanan batal'])->assertRedirect();

    T::within($this->tenant, function () use ($approved) {
        $reversal = Journal::where('reversed_journal_id', $approved->journal_id)->sole();
        expect($approved->fresh()->status)->toBe('cancelled')
            ->and($reversal->journal_no)->toStartWith('AJP-2026-08-')
            ->and((string) $reversal->total_debit)->toBe('2650000.00')
            ->and($reversal->status)->toBe('draft');
    });

    // Nomor invoice tidak dipakai ulang setelah pembatalan.
    $next = T::within($this->tenant, fn () => ($this->service)()->create(($this->invoiceData)(), $this->admin->id));
    expect($next->invoice_no)->toBe('INV-2026-08-003');

    $this->actingAs($this->admin)->get("/invoices/{$approved->id}/edit")->assertRedirect("/invoices/{$approved->id}");
    $this->actingAs($this->admin)->post("/invoices/{$approved->id}/cancel")->assertSessionHasErrors('invoice');
});

test('jurnal INV tidak bisa diubah, dihapus, atau dibalik dari halaman Jurnal', function () {
    $invoice = T::within($this->tenant, fn () => ($this->service)()->create(($this->invoiceData)(), $this->admin->id));
    $journalId = $invoice->journal_id;

    $this->actingAs($this->admin)->get("/journals/{$journalId}/edit")->assertForbidden();
    $this->actingAs($this->admin)->delete("/journals/{$journalId}")->assertForbidden();
    ($this->approve)($invoice->journal);
    $this->actingAs($this->admin)->post("/journals/{$journalId}/reverse")->assertForbidden();

    $this->actingAs($this->admin)->get("/journals/{$journalId}")->assertOk()->assertSee('Invoice INV-2026-08-001');
});

test('BKM pelunasan merujuk invoice dan tampil di halaman invoice', function () {
    $invoice = T::within($this->tenant, fn () => ($this->service)()->create(($this->invoiceData)(), $this->admin->id));

    $payment = T::within($this->tenant, fn () => app(JournalService::class)->create([
        'transaction_date' => '2026-08-25', 'year' => 2026, 'month' => 8, 'type' => 'transaction', 'description' => 'Pelunasan',
        'voucher_type' => 'BKM', 'counterparty' => 'Rieska Dwi Rifayanti', 'invoice_id' => $invoice->id,
        'cash_account_id' => $this->acc['112001'], 'cash_flow_code_id' => $this->code['OPR-001'],
        'lines' => [['account_id' => $this->acc['113001'], 'credit' => '2650000']],
    ], $this->admin->id));

    expect($payment->invoice_id)->toBe($invoice->id);
    $this->actingAs($this->admin)->get("/invoices/{$invoice->id}")->assertOk()->assertSee($payment->journal_no);

    T::within($this->tenant, fn () => ($this->service)()->cancel($invoice, $this->admin->id));
    expect(fn () => T::within($this->tenant, fn () => app(JournalService::class)->create([
        'transaction_date' => '2026-08-26', 'year' => 2026, 'month' => 8, 'voucher_type' => 'BKM', 'invoice_id' => $invoice->id,
        'cash_account_id' => $this->acc['112001'], 'cash_flow_code_id' => $this->code['OPR-001'],
        'lines' => [['account_id' => $this->acc['113001'], 'credit' => '1']],
    ], $this->admin->id)))->toThrow(ValidationException::class, 'sudah dibatalkan');
});

test('cetak PDF invoice dan voucher BKK; isi voucher memuat rincian, total, dan Terbilang', function () {
    $invoice = T::within($this->tenant, fn () => ($this->service)()->create(($this->invoiceData)(), $this->admin->id));
    $bkk = T::within($this->tenant, fn () => app(JournalService::class)->create([
        'transaction_date' => '2026-09-04', 'year' => 2026, 'month' => 9, 'type' => 'transaction', 'description' => 'Gaji Agustus',
        'voucher_type' => 'BKK', 'counterparty' => 'Karyawan',
        'cash_account_id' => $this->acc['112001'], 'cash_flow_code_id' => $this->code['OPR-003'],
        'lines' => [['account_id' => $this->acc['230001'], 'debit' => '59471969', 'description' => 'Gaji karyawan bulan Agustus 26']],
    ], $this->admin->id));

    $this->actingAs($this->admin)->get("/invoices/{$invoice->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($this->admin)->get("/journals/{$bkk->id}/voucher.pdf")->assertOk()->assertHeader('content-type', 'application/pdf');

    $html = T::within($this->tenant, function () use ($bkk) {
        $journal = $bkk->fresh(['lines.account', 'lines.cashFlowCode', 'invoice', 'creator', 'approver']);

        return view('journals.voucher-pdf', [
            'journal' => $journal,
            'cashLine' => $journal->lines->first(fn ($l) => $l->account->is_cash),
            'tenant' => $this->tenant->fresh(),
        ])->render();
    });

    expect($html)->toContain('BUKTI KAS KELUAR')
        ->toContain('BKK-2026-09-001')
        ->toContain('Dibayarkan Kepada')
        ->toContain('Karyawan')
        ->toContain('Gaji karyawan bulan Agustus 26')
        ->toContain('59.471.969')
        ->toContain('Lima Puluh Sembilan Juta Empat Ratus Tujuh Puluh Satu Ribu Sembilan Ratus Enam Puluh Sembilan Rupiah')
        ->toContain('PT. Maju Mundur')
        ->toContain('4 September 2026');
});

test('owner hanya bisa melihat dan mencetak invoice', function () {
    $invoice = T::within($this->tenant, fn () => ($this->service)()->create(($this->invoiceData)(), $this->admin->id));
    $owner = User::factory()->forTenant($this->tenant->id)->owner()->create();

    $this->actingAs($owner)->get('/invoices')->assertOk()->assertSee('INV-2026-08-001')->assertDontSee('+ Invoice Baru');
    $this->actingAs($owner)->get("/invoices/{$invoice->id}")->assertOk();
    $this->actingAs($owner)->get('/invoices/create')->assertForbidden();
    $this->actingAs($owner)->post("/invoices/{$invoice->id}/cancel")->assertForbidden();
});
