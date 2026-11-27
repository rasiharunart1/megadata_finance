<?php

/**
 * Fase 5: migrasi data lama — mengisi Kode Arus Kas di baris Kas/Bank jurnal lama. Data fiktif.
 */

use App\Models\CashFlowCode;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Services\Reports\CashFlowReport;
use App\Services\Reports\PeriodFilter;
use Tests\Feature\Finance\TemplateFixtures as T;

beforeEach(function () {
    [$this->tenant, $this->admin] = T::company('backfill-co');
    $this->acc = T::accountIds($this->tenant);

    // Jurnal lama: dibuat langsung lewat model (sebelum kode arus kas wajib), semua approved.
    $this->legacy = function (string $no, array $lines, string $type = 'transaction') {
        return T::within($this->tenant, function () use ($no, $lines, $type) {
            $period = Period::firstOrCreate(['year' => 2026, 'month' => 3], ['status' => 'open']);
            $journal = Journal::create([
                'journal_no' => $no, 'period_id' => $period->id, 'transaction_date' => '2026-03-10', 'type' => $type,
                'status' => 'approved', 'total_debit' => collect($lines)->sum(1), 'total_credit' => collect($lines)->sum(2),
            ]);
            foreach ($lines as $i => [$code, $debit, $credit]) {
                $journal->lines()->create(['account_id' => $this->acc[$code], 'debit' => $debit, 'credit' => $credit, 'line_order' => $i + 1]);
            }

            return $journal;
        });
    };

    ($this->legacy)('J-2026-0001', [['111001', 500, 0], ['400001', 0, 500]]);                 // operasi
    ($this->legacy)('J-2026-0002', [['121004', 300, 0], ['112001', 0, 300]]);                 // investasi
    ($this->legacy)('J-2026-0003', [['111001', 1000, 0], ['300002', 0, 1000]]);               // pendanaan
    ($this->legacy)('J-2026-0004', [['112001', 200, 0], ['111001', 0, 200]]);                 // mutasi internal
    ($this->legacy)('J-2026-0005', [['111001', 300, 0], ['400001', 0, 100], ['300002', 0, 200]]); // campuran
    ($this->legacy)('J-2026-0006', [['111001', 50, 0], ['300001', 0, 50]], 'opening');        // saldo awal
});

test('--dry-run hanya menampilkan rencana tanpa mengubah data', function () {
    $this->artisan('finance:backfill-cash-flow-codes', ['--dry-run' => true, '--tenant' => $this->tenant->id])
        ->expectsOutputToContain('Mode uji')
        ->expectsOutputToContain('J-2026-0005')
        ->assertSuccessful();

    T::within($this->tenant, fn () => expect(JournalLine::whereNotNull('cash_flow_code_id')->count())->toBe(0)
        ->and(CashFlowCode::where('code', 'OPR-LAIN')->exists())->toBeFalse());
});

test('backfill mengisi kode per aktivitas akun lawan, melewati campuran dan saldo awal, dan idempoten', function () {
    $this->artisan('finance:backfill-cash-flow-codes', ['--tenant' => $this->tenant->id])->assertSuccessful();

    T::within($this->tenant, function () {
        $codeOf = fn (string $journalNo, string $account) => JournalLine::whereHas('journal', fn ($q) => $q->where('journal_no', $journalNo))
            ->where('account_id', $this->acc[$account])->first()?->cashFlowCode?->code;

        expect($codeOf('J-2026-0001', '111001'))->toBe('OPR-LAIN')
            ->and($codeOf('J-2026-0002', '112001'))->toBe('INV-LAIN')
            ->and($codeOf('J-2026-0003', '111001'))->toBe('FIN-LAIN')
            ->and($codeOf('J-2026-0004', '112001'))->toBe('TRF-001')
            ->and($codeOf('J-2026-0004', '111001'))->toBe('TRF-001')
            ->and($codeOf('J-2026-0005', '111001'))->toBeNull()
            ->and($codeOf('J-2026-0006', '111001'))->toBeNull()
            ->and(CashFlowCode::where('code', 'INV-LAIN')->value('activity'))->toBe('investasi');

        // Arus kas Maret: semua kecuali jurnal campuran (300) sudah terklasifikasi.
        $r = app(CashFlowReport::class)->generate(PeriodFilter::monthly(2026, 3));
        expect($r['sections']['operasi']['total'])->toBe('500.00')
            ->and($r['sections']['investasi']['total'])->toBe('-300.00')
            ->and($r['sections']['pendanaan']['total'])->toBe('1000.00')
            ->and($r['internal']['total'])->toBe('0.00')
            ->and($r['reconciliationDifference'])->toBe('300.00')
            ->and($r['uncodedLines'])->toHaveCount(1);
    });

    $this->artisan('finance:backfill-cash-flow-codes', ['--tenant' => $this->tenant->id])->assertSuccessful();
    T::within($this->tenant, fn () => expect(CashFlowCode::where('code', 'OPR-LAIN')->count())->toBe(1));
});
