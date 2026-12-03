<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use App\Services\ClosingService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    enterCompanyAsSuperAdmin(); // FIN-014: super admin harus masuk ke satu perusahaan
    $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->cash = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $this->expense = Account::create(['code' => '5010', 'name' => 'Biaya Upstream', 'category' => 'biaya_produksi', 'normal_balance' => 'D', 'is_active' => true]);
    $this->retained = Account::create(['code' => '3020', 'name' => 'Laba Ditahan', 'category' => 'ekuitas', 'normal_balance' => 'K', 'is_active' => true]);
});

function createClosingJournal($period, $lines, $status = 'approved')
{
    $journal = Journal::create([
        'journal_no' => 'J-2026-'.sprintf('%04d', Journal::count() + 1),
        'period_id' => $period->id,
        'transaction_date' => sprintf('%04d-%02d-15', $period->year, $period->month),
        'type' => 'transaction',
        'status' => $status,
        'description' => 'Test',
        'total_debit' => collect($lines)->sum('debit'),
        'total_credit' => collect($lines)->sum('credit'),
        'created_by' => 1,
    ]);
    foreach ($lines as $i => $line) {
        $journal->lines()->create([
            'account_id' => $line['account_id'],
            'debit' => $line['debit'],
            'credit' => $line['credit'],
            'line_order' => $i + 1,
        ]);
    }

    return $journal;
}

test('close book is blocked when a journal is unbalanced or dated outside its period', function () {
    createClosingJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 1000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 900],
    ]);
    createClosingJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 500, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 500],
    ])->update(['transaction_date' => '2025-12-31']);

    $problems = app(ClosingService::class)->integrityProblems($this->period);

    expect($problems)->toHaveCount(3)
        ->and(implode(' ', $problems))->toContain('Neraca saldo tidak seimbang')
        ->and(implode(' ', $problems))->toContain('Tanggal jurnal di luar periode');
    expect(fn () => app(ClosingService::class)->closePeriod($this->period, $this->superAdmin->id))
        ->toThrow(ValidationException::class);
    expect($this->period->fresh()->status)->toBe('open');
});

test('close book is blocked while an inactive account still has a balance', function () {
    createClosingJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 1000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000],
    ]);
    $this->cash->update(['is_active' => false]);

    expect(app(ClosingService::class)->integrityProblems($this->period))
        ->toHaveCount(1)
        ->and(app(ClosingService::class)->integrityProblems($this->period)[0])->toContain('1010 Kas');
});

test('tutup bulan hanya mengunci periode; Tutup Buku Tahun membuat jurnal penutup 31 Desember (keputusan Q2)', function () {
    createClosingJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 2000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 2000000],
    ]);
    createClosingJournal($this->period, [
        ['account_id' => $this->expense->id, 'debit' => 500000, 'credit' => 0],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 500000],
    ]);

    $service = app(ClosingService::class);

    // Tutup bulan: periode terkunci, tanpa jurnal penutup.
    expect($service->closePeriod($this->period, $this->superAdmin->id))->toBeNull()
        ->and($this->period->fresh()->status)->toBe('closed')
        ->and(Journal::where('type', 'closing')->exists())->toBeFalse();

    // Tutup buku tahunan.
    $journal = $service->closeYear(2026, $this->superAdmin->id);

    expect($journal->type)->toBe('closing')
        ->and($journal->status)->toBe('approved')
        ->and($journal->transaction_date->toDateString())->toBe('2026-12-31')
        ->and($journal->description)->toBe('Tutup Buku Tahun 2026')
        ->and($journal->journal_no)->toStartWith('JU-2026-12-');

    // Jurnal penutup: pendapatan didebit 2jt, beban dikredit 500rb, laba ditahan dikredit 1.5jt
    expect((string) $journal->lines()->where('account_id', $this->revenue->id)->value('debit'))->toBe('2000000.00')
        ->and((string) $journal->lines()->where('account_id', $this->expense->id)->value('credit'))->toBe('500000.00')
        ->and((string) $journal->lines()->where('account_id', $this->retained->id)->value('credit'))->toBe('1500000.00');

    // Setelah penutup, akun nominal bersaldo nol; semua periode 2026 tertutup.
    $revenueBalance = $this->revenue->journalLines()
        ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
        ->where('journals.status', 'approved')
        ->sum(DB::raw('journal_lines.credit - journal_lines.debit'));
    expect((float) $revenueBalance)->toBe(0.0)
        ->and(Period::where('year', 2026)->where('status', '!=', 'closed')->exists())->toBeFalse();
});

test('close book blocks when draft journals exist', function () {
    createClosingJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 100, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 100],
    ], 'draft');

    $service = app(ClosingService::class);

    expect(fn () => $service->closePeriod($this->period, $this->superAdmin->id))
        ->toThrow(ValidationException::class);
    expect($this->period->fresh()->status)->toBe('open');
});

test('admin can close book via http', function () {
    createClosingJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000],
    ]);

    $this->actingAs($this->admin)
        ->post("/periods/{$this->period->id}/close-book")
        ->assertRedirect(route('periods.index'));

    expect($this->period->fresh()->status)->toBe('closed');
});

test('super admin can close book via http', function () {
    $period = Period::create(['year' => 2026, 'month' => 2, 'status' => 'open']);
    createClosingJournal($period, [
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000],
    ]);

    $this->actingAs($this->superAdmin)
        ->post("/periods/{$period->id}/close-book")
        ->assertRedirect(route('periods.index'));

    expect($period->fresh()->status)->toBe('closed');
});

test('close book refuses already closed period', function () {
    $this->period->update(['status' => 'closed']);

    $service = app(ClosingService::class);

    expect(fn () => $service->closePeriod($this->period, $this->superAdmin->id))
        ->toThrow(ValidationException::class);
});

test('tutup buku tahun dua kali ditolak; dibatalkan lalu ditutup ulang menghasilkan satu jurnal penutup', function () {
    createClosingJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000],
    ]);

    $service = app(ClosingService::class);
    $service->closeYear(2026, $this->superAdmin->id);

    expect(fn () => $service->closeYear(2026, $this->superAdmin->id))->toThrow(ValidationException::class);

    // Bulan di tahun yang sudah tutup buku tidak bisa dibuka sendiri-sendiri.
    $this->actingAs($this->admin)->post("/periods/{$this->period->id}/reopen", ['reason' => 'koreksi'])
        ->assertSessionHas('error');
    expect($this->period->fresh()->status)->toBe('closed');

    $service->reopenYear(2026);
    expect(Journal::where('type', 'closing')->count())->toBe(0)
        ->and(Period::where('year', 2026)->where('month', 12)->value('status'))->toBe('open');

    $this->actingAs($this->admin)->post('/periods/close-year', ['year' => 2026])->assertRedirect(route('periods.index'));
    expect(Journal::where('type', 'closing')->count())->toBe(1);

    $this->actingAs($this->admin)->get('/periods')->assertOk()->assertSee('Sudah tutup buku');
});
