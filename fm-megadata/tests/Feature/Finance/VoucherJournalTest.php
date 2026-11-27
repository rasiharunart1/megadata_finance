<?php

/**
 * Fase 2 penyelarasan template Excel: Kode Arus Kas per baris, jenis voucher (JU/BKM/BKK/AJP),
 * nomor PREFIX-YYYY-MM-NNN, blokir akun Laba Periode Berjalan, indikator BALANCE global. Data fiktif.
 */

use App\Models\CashFlowCode;
use App\Models\Journal;
use App\Models\User;
use App\Models\VoucherSequence;
use App\Services\JournalService;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Finance\TemplateFixtures as T;

beforeEach(function () {
    [$this->tenant, $this->admin] = T::company('voucher-co');
    T::openPeriods($this->tenant, 2026, [8, 9]);
    $this->acc = T::accountIds($this->tenant);
    $this->code = T::codeIds($this->tenant);
    $this->payload = fn (array $lines, string $date = '2026-08-22', array $extra = []) => [
        'transaction_date' => $date, 'type' => 'transaction', 'description' => 'Uji voucher',
        'year' => (int) substr($date, 0, 4), 'month' => (int) substr($date, 5, 2),
        'lines' => $lines,
    ] + $extra;
    $this->create = fn (array $data) => T::within($this->tenant, fn () => app(JournalService::class)->create($data, $this->admin->id));
});

test('baris Kas/Bank tanpa Kode Arus Kas ditolak', function () {
    $data = ($this->payload)([
        ['account_id' => $this->acc['111001'], 'debit' => '2000000', 'credit' => '0'],
        ['account_id' => $this->acc['300002'], 'debit' => '0', 'credit' => '2000000'],
    ]);

    expect(fn () => ($this->create)($data))->toThrow(ValidationException::class, 'wajib diisi Kode Arus Kas');
    T::within($this->tenant, fn () => expect(Journal::count())->toBe(0));
});

test('Kode Arus Kas di baris non-kas ditolak, kode nonaktif ditolak', function () {
    $nonCash = ($this->payload)([
        ['account_id' => $this->acc['113001'], 'debit' => '100', 'credit' => '0', 'cash_flow_code_id' => $this->code['OPR-001']],
        ['account_id' => $this->acc['400001'], 'debit' => '0', 'credit' => '100'],
    ]);
    expect(fn () => ($this->create)($nonCash))->toThrow(ValidationException::class, 'hanya untuk baris akun Kas/Bank');

    T::within($this->tenant, fn () => CashFlowCode::where('code', 'OPR-002')->update(['is_active' => false]));
    $inactive = ($this->payload)([
        ['account_id' => $this->acc['111001'], 'debit' => '0', 'credit' => '100', 'cash_flow_code_id' => $this->code['OPR-002']],
        ['account_id' => $this->acc['210001'], 'debit' => '100', 'credit' => '0'],
    ]);
    expect(fn () => ($this->create)($inactive))->toThrow(ValidationException::class, 'tidak valid atau tidak aktif');
});

test('akun Laba Periode Berjalan (300005) tidak bisa diisi lewat jurnal', function () {
    $data = ($this->payload)([
        ['account_id' => $this->acc['300005'], 'debit' => '100', 'credit' => '0'],
        ['account_id' => $this->acc['300001'], 'debit' => '0', 'credit' => '100'],
    ]);

    expect(fn () => ($this->create)($data))->toThrow(ValidationException::class, 'dihitung otomatis');
});

test('JU: nomor JU-2026-08-001, kode arus kas tersimpan per baris', function () {
    $journal = ($this->create)(($this->payload)([
        ['account_id' => $this->acc['111001'], 'debit' => '2000000', 'credit' => '0', 'cash_flow_code_id' => $this->code['FIN-001']],
        ['account_id' => $this->acc['300002'], 'debit' => '0', 'credit' => '2000000'],
    ], '2026-08-01'));

    expect($journal->journal_no)->toBe('JU-2026-08-001')
        ->and($journal->voucher_type)->toBe('JU')
        ->and($journal->lines[0]->cash_flow_code_id)->toBe($this->code['FIN-001'])
        ->and($journal->lines[1]->cash_flow_code_id)->toBeNull();
});

test('BKM lewat form: header kas + rincian kredit menjadi jurnal D Bank / K Piutang dengan kode OPR-001', function () {
    $this->actingAs($this->admin)->post('/journals', ($this->payload)([
        ['account_id' => $this->acc['113001'], 'credit' => '2650000', 'description' => 'Pelunasan INV-2026-08-009'],
    ], '2026-08-25', [
        'voucher_type' => 'BKM',
        'counterparty' => 'Rieska Dwi Rifayanti',
        'cash_account_id' => $this->acc['112001'],
        'cash_flow_code_id' => $this->code['OPR-001'],
    ]))->assertRedirect()->assertSessionHasNoErrors();

    T::within($this->tenant, function () {
        $journal = Journal::with('lines')->sole();
        expect($journal->journal_no)->toBe('BKM-2026-08-001')
            ->and($journal->voucher_type)->toBe('BKM')
            ->and($journal->type)->toBe('transaction')
            ->and($journal->counterparty)->toBe('Rieska Dwi Rifayanti')
            ->and((string) $journal->total_debit)->toBe('2650000.00');

        [$cash, $receivable] = $journal->lines->all();
        expect($cash->account_id)->toBe($this->acc['112001'])
            ->and((string) $cash->debit)->toBe('2650000.00')
            ->and($cash->cash_flow_code_id)->toBe($this->code['OPR-001'])
            ->and($receivable->account_id)->toBe($this->acc['113001'])
            ->and((string) $receivable->credit)->toBe('2650000.00')
            ->and($receivable->description)->toBe('Pelunasan INV-2026-08-009');
    });
});

test('BKK: rincian debit menjadi D Hutang Gaji / K Bank; isian di sisi yang salah ditolak', function () {
    $journal = ($this->create)(($this->payload)([
        ['account_id' => $this->acc['230001'], 'debit' => '950000'],
    ], '2026-09-04', ['voucher_type' => 'BKK', 'counterparty' => 'Karyawan',
        'cash_account_id' => $this->acc['112001'], 'cash_flow_code_id' => $this->code['OPR-003']]));

    expect($journal->journal_no)->toBe('BKK-2026-09-001')
        ->and($journal->lines->firstWhere('account_id', $this->acc['112001'])->credit)->toBe('950000.00')
        ->and($journal->lines->firstWhere('account_id', $this->acc['230001'])->debit)->toBe('950000.00');

    $wrongSide = ($this->payload)([['account_id' => $this->acc['230001'], 'credit' => '10']], '2026-09-04',
        ['voucher_type' => 'BKK', 'cash_account_id' => $this->acc['112001'], 'cash_flow_code_id' => $this->code['OPR-003']]);
    expect(fn () => ($this->create)($wrongSide))->toThrow(ValidationException::class, 'sisi debit');

    $notCash = ($this->payload)([['account_id' => $this->acc['230001'], 'debit' => '10']], '2026-09-04',
        ['voucher_type' => 'BKK', 'cash_account_id' => $this->acc['113001'], 'cash_flow_code_id' => $this->code['OPR-003']]);
    expect(fn () => ($this->create)($notCash))->toThrow(ValidationException::class, 'Kas/Bank');
});

test('AJP: bertipe penyesuaian, bernomor AJP-, multi-baris, hanya admin', function () {
    $journal = ($this->create)(($this->payload)([
        ['account_id' => $this->acc['600001'], 'debit' => '1000000'],
        ['account_id' => $this->acc['240001'], 'credit' => '50000'],
        ['account_id' => $this->acc['230001'], 'credit' => '950000'],
    ], '2026-08-31', ['voucher_type' => 'AJP']));

    expect($journal->journal_no)->toBe('AJP-2026-08-001')
        ->and($journal->type)->toBe('adjustment')
        ->and($journal->lines)->toHaveCount(3);

    $owner = User::factory()->forTenant($this->tenant->id)->owner()->create();
    $this->actingAs($owner)->post('/journals', ($this->payload)([
        ['account_id' => $this->acc['600001'], 'debit' => '1'], ['account_id' => $this->acc['240001'], 'credit' => '1'],
    ], '2026-08-31', ['voucher_type' => 'AJP']))->assertForbidden();
});

test('nomor berurutan dan unik: 5 jurnal berturut-turut, penghitung tersimpan per awalan', function () {
    $numbers = [];
    foreach (range(1, 5) as $i) {
        $numbers[] = ($this->create)(($this->payload)([
            ['account_id' => $this->acc['600010'], 'debit' => '10000'],
            ['account_id' => $this->acc['112001'], 'credit' => '10000', 'cash_flow_code_id' => $this->code['OPR-004']],
        ], '2026-08-28'))->journal_no;
    }

    expect($numbers)->toBe(['JU-2026-08-001', 'JU-2026-08-002', 'JU-2026-08-003', 'JU-2026-08-004', 'JU-2026-08-005'])
        ->and(array_unique($numbers))->toHaveCount(5);
    T::within($this->tenant, fn () => expect(VoucherSequence::where('prefix', 'JU')->where('period_key', '2026')->value('last_number'))->toBe(5));
});

test('reset bulanan bisa diaktifkan lewat config finance.voucher_reset', function () {
    config(['finance.voucher_reset' => 'monthly']);
    $line = fn (string $date) => ($this->payload)([
        ['account_id' => $this->acc['600010'], 'debit' => '1'],
        ['account_id' => $this->acc['111001'], 'credit' => '1', 'cash_flow_code_id' => $this->code['OPR-004']],
    ], $date);

    expect(($this->create)($line('2026-08-10'))->journal_no)->toBe('JU-2026-08-001')
        ->and(($this->create)($line('2026-09-10'))->journal_no)->toBe('JU-2026-09-001');
});

test('nomor perusahaan lain tidak saling mengganggu', function () {
    [$other, $otherAdmin] = T::company('voucher-lain');
    T::openPeriods($other, 2026, [8]);
    $otherAcc = T::accountIds($other);
    $otherCode = T::codeIds($other);

    ($this->create)(($this->payload)([
        ['account_id' => $this->acc['600010'], 'debit' => '1'],
        ['account_id' => $this->acc['111001'], 'credit' => '1', 'cash_flow_code_id' => $this->code['OPR-004']],
    ]));
    $theirs = T::within($other, fn () => app(JournalService::class)->create(($this->payload)([
        ['account_id' => $otherAcc['600010'], 'debit' => '1'],
        ['account_id' => $otherAcc['111001'], 'credit' => '1', 'cash_flow_code_id' => $otherCode['OPR-004']],
    ]), $otherAdmin->id));

    expect($theirs->journal_no)->toBe('JU-2026-08-001');
});

test('reversal menyalin Kode Arus Kas sehingga arus kasnya saling meniadakan', function () {
    $journal = ($this->create)(($this->payload)([
        ['account_id' => $this->acc['600010'], 'debit' => '10000'],
        ['account_id' => $this->acc['112001'], 'credit' => '10000', 'cash_flow_code_id' => $this->code['OPR-004']],
    ], '2026-08-28'));
    T::within($this->tenant, fn () => $journal->update(['status' => 'approved']));

    $reversal = T::within($this->tenant, fn () => app(JournalService::class)->reverse($journal->fresh('lines'), $this->admin->id, 'salah'));

    $bankLine = $reversal->lines->firstWhere('account_id', $this->acc['112001']);
    expect($reversal->journal_no)->toStartWith('AJP-2026-08-')
        ->and($bankLine->cash_flow_code_id)->toBe($this->code['OPR-004'])
        ->and((string) $bankLine->debit)->toBe('10000.00');
});

test('kode arus kas yang sudah dipakai hanya dinonaktifkan saat dihapus', function () {
    ($this->create)(($this->payload)([
        ['account_id' => $this->acc['600010'], 'debit' => '1'],
        ['account_id' => $this->acc['111001'], 'credit' => '1', 'cash_flow_code_id' => $this->code['OPR-004']],
    ]));

    $this->actingAs($this->admin)->delete('/cash-flow-codes/'.$this->code['OPR-004'])->assertRedirect();

    T::within($this->tenant, fn () => expect(CashFlowCode::find($this->code['OPR-004'])->is_active)->toBeFalse());
});

test('halaman jurnal menampilkan BALANCE global, form punya pilihan voucher dan kode arus kas', function () {
    $journal = ($this->create)(($this->payload)([
        ['account_id' => $this->acc['111001'], 'debit' => '2000000', 'cash_flow_code_id' => $this->code['FIN-001']],
        ['account_id' => $this->acc['300002'], 'credit' => '2000000'],
    ], '2026-08-01'));
    T::within($this->tenant, fn () => $journal->update(['status' => 'approved']));

    $this->actingAs($this->admin)->get('/journals')->assertOk()
        ->assertSee('BALANCE')
        ->assertSee('Rp 2.000.000')
        ->assertSee('Bukti Kas Masuk');

    $this->actingAs($this->admin)->get("/journals/{$journal->id}")->assertOk()
        ->assertSee('FIN-001')
        ->assertSee('Cash/Bank');

    $this->actingAs($this->admin)->get('/journals/create?voucher=BKK')->assertOk()
        ->assertSee('value="BKK" class="peer sr-only" checked', false)
        ->assertSee('cashFlowCodeOptions', false);
});

test('edit BKM: header kas terisi dari baris kas dan perubahan tetap menghasilkan voucher seimbang', function () {
    $journal = ($this->create)(($this->payload)([
        ['account_id' => $this->acc['300002'], 'credit' => '2000000'],
    ], '2026-08-01', ['voucher_type' => 'BKM', 'counterparty' => 'Pemilik',
        'cash_account_id' => $this->acc['111001'], 'cash_flow_code_id' => $this->code['FIN-001']]));

    $this->actingAs($this->admin)->get("/journals/{$journal->id}/edit")->assertOk()
        ->assertSee('value="'.$this->acc['111001'].'" selected', false);

    $this->actingAs($this->admin)->put("/journals/{$journal->id}", ($this->payload)([
        ['account_id' => $this->acc['300002'], 'credit' => '2500000'],
    ], '2026-08-01', ['voucher_type' => 'BKM', 'counterparty' => 'Pemilik',
        'cash_account_id' => $this->acc['111001'], 'cash_flow_code_id' => $this->code['FIN-001']]))->assertRedirect()->assertSessionHasNoErrors();

    T::within($this->tenant, function () use ($journal) {
        $fresh = $journal->fresh('lines');
        expect($fresh->journal_no)->toBe('BKM-2026-08-001')
            ->and((string) $fresh->total_debit)->toBe('2500000.00')
            ->and($fresh->lines)->toHaveCount(2);
    });
});

test('API: meta memuat kode arus kas & penanda kas, store menerima jenis voucher', function () {
    $token = $this->admin->createToken('uji')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/journals/meta')->assertOk()
        ->assertJsonFragment(['code' => 'OPR-001'])
        ->assertJsonPath('voucher_types.BKM', 'Bukti Kas Masuk');

    $this->withToken($token)->postJson('/api/v1/journals', ($this->payload)([
        ['account_id' => $this->acc['113001'], 'credit' => '100'],
    ], '2026-08-25', ['voucher_type' => 'BKM', 'cash_account_id' => $this->acc['112001'], 'cash_flow_code_id' => $this->code['OPR-001']]))
        ->assertCreated()
        ->assertJsonPath('journal_no', 'BKM-2026-08-001');

    $this->withToken($token)->postJson('/api/v1/journals', ($this->payload)([
        ['account_id' => $this->acc['112001'], 'debit' => '100'],
        ['account_id' => $this->acc['113001'], 'credit' => '100'],
    ], '2026-08-25'))->assertStatus(422);
});
