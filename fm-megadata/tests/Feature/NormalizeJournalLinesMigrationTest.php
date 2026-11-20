<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/**
 * DATA-01: migration merapikan baris jurnal negatif / dua sisi tanpa mengubah saldo akun.
 */
test('dirty journal lines are netted, zero lines removed, totals recomputed and logged', function () {
    $admin = User::factory()->admin()->create();
    $period = Period::create(['year' => 2025, 'month' => 12, 'status' => 'open']);
    $a = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $b = Account::create(['code' => '4100', 'name' => 'Pendapatan', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $c = Account::create(['code' => '6100', 'name' => 'Beban', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);

    $journal = Journal::create([
        'journal_no' => 'J-2025-0002-ADJ', 'period_id' => $period->id, 'transaction_date' => '2025-12-31',
        'type' => 'adjustment', 'status' => 'approved', 'total_debit' => 0, 'total_credit' => 0, 'created_by' => $admin->id,
    ]);
    // Neto tiap baris: Kas D 2.125.600, Pendapatan K 2.125.600, Beban 0 (jurnal tetap seimbang).
    $rows = [
        [$a, 1375600, -750000],   // negatif -> debit 2.125.600
        [$b, 500, 2126100],       // dua sisi -> kredit 2.125.600
        [$c, 300, 300],           // neto nol -> dihapus
    ];
    foreach ($rows as $i => [$account, $debit, $credit]) {
        $journal->lines()->create(['account_id' => $account->id, 'debit' => $debit, 'credit' => $credit, 'line_order' => $i + 1]);
    }
    $netBefore = $journal->lines()->get()->mapWithKeys(fn ($l) => [$l->account_id => (float) $l->debit - (float) $l->credit]);

    (require database_path('migrations/2026_11_24_000001_normalize_journal_line_amounts.php'))->up();

    $lines = $journal->lines()->orderBy('line_order')->get();
    expect($lines)->toHaveCount(2)
        ->and((float) $lines[0]->debit)->toBe(2125600.0)
        ->and((float) $lines[0]->credit)->toBe(0.0)
        ->and((float) $lines[1]->debit)->toBe(0.0)
        ->and((float) $lines[1]->credit)->toBe(2125600.0);

    foreach ($lines as $line) {
        expect((float) $line->debit - (float) $line->credit)->toBe($netBefore[$line->account_id]);
    }

    $journal->refresh();
    expect((float) $journal->total_debit)->toBe(2125600.0)
        ->and((float) $journal->total_credit)->toBe(2125600.0);

    $log = Activity::where('subject_type', Journal::class)->where('subject_id', $journal->id)->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->properties['baris'])->toHaveCount(3);
});
