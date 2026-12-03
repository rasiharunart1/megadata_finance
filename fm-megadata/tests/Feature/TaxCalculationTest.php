<?php

use App\Models\Account;
use App\Models\TaxRate;
use App\Services\TaxCalculationService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->service = new TaxCalculationService;

    TaxRate::create(['name' => 'PPN', 'rate' => 0.11, 'effective_from' => '2022-04-01', 'is_active' => true]);
    TaxRate::create(['name' => 'BHP USO', 'rate' => 0.0175, 'effective_from' => '2023-01-01', 'is_active' => true]);
    TaxRate::create(['name' => 'USO', 'rate' => 0.005, 'effective_from' => '2023-01-01', 'is_active' => true]);

    $this->ppnIn = Account::create(['tax_role' => 'ppn_in', 'code' => '1-10500', 'name' => 'PPN Masukan', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->ppnOut = Account::create(['tax_role' => 'ppn_out', 'code' => '2-20500', 'name' => 'PPN Keluaran', 'category' => 'hutang', 'normal_balance' => 'K', 'is_active' => true]);
    $this->bhpPayable = Account::create(['tax_role' => 'bhp_payable', 'code' => '2-20400', 'name' => 'Hutang BHP USO', 'category' => 'hutang', 'normal_balance' => 'K', 'is_active' => true]);
    $this->bhpExpense = Account::create(['tax_role' => 'bhp_expense', 'code' => '9-90000', 'name' => 'Beban BHP USO', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);
    $this->expense = Account::create(['code' => '9-11000', 'name' => 'Beban Operasional', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);
    $this->cash = Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
});

test('rateFor reads active date-aware rate as fraction', function () {
    expect($this->service->rateFor('PPN', Carbon::parse('2026-10-15')))->toBe(0.11);
    expect($this->service->rateFor('BHP USO', Carbon::parse('2026-10-15')))->toBe(0.0175);
});

test('rateFor membaca nilai tersimpan apa adanya sebagai pecahan (tanpa tebakan satuan, FIN-002)', function () {
    TaxRate::create(['name' => 'PPN', 'rate' => 0.12, 'effective_from' => '2027-01-01', 'is_active' => true]);

    expect($this->service->rateFor('PPN', Carbon::parse('2027-06-01')))->toBe(0.12);
    // Tanggal sebelum effective_from tetap pakai rate lama
    expect($this->service->rateFor('PPN', Carbon::parse('2026-10-15')))->toBe(0.11);
});

test('rateFor returns null when no active rate', function () {
    expect($this->service->rateFor('PPh21'))->toBeNull();
});

test('splitInclusive matches Excel formula DPP = amount / 1.11', function () {
    // Excel: L59 = F59 / 1.11
    $result = $this->service->splitInclusive(1110000.0, 0.11);

    expect($result['dpp'])->toBe(1000000.0);
    expect($result['tax'])->toBe(110000.0);
    expect($result['total'])->toBe(1110000.0);
});

test('addExclusive matches Excel formula total = base * 1.11', function () {
    // Excel: M21 = L21 * 1.11
    $result = $this->service->addExclusive(1000000.0, 0.11);

    expect($result['tax'])->toBe(110000.0);
    expect($result['total'])->toBe(1110000.0);
});

test('bhpUso matches Excel formulas K59/K60/K61', function () {
    // Excel: K59 = I58 * 0.0175, K60 = I58 * 0.005, K61 = K59 + K60
    $result = $this->service->bhpUso(100000000.0, Carbon::parse('2026-10-15'));

    expect($result['bhp'])->toBe(1750000.0);
    expect($result['uso'])->toBe(500000.0);
    expect($result['total'])->toBe(2250000.0);
});

test('calculate ppn_inclusive masukan generates balanced purchase journal', function () {
    $result = $this->service->calculate('ppn_inclusive', 1110000.0, Carbon::parse('2026-10-15'), 'masukan', $this->expense->id, $this->cash->id);

    expect($result['breakdown']['dpp'])->toBe(1000000.0);
    expect($result['breakdown']['tax'])->toBe(110000.0);

    expect($result['lines'])->toHaveCount(3);
    expect($result['lines'][0])->toBe(['account_id' => $this->expense->id, 'debit' => 1000000.0, 'credit' => 0]);
    expect($result['lines'][1])->toBe(['account_id' => $this->ppnIn->id, 'debit' => 110000.0, 'credit' => 0]);
    expect($result['lines'][2])->toBe(['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 1110000.0]);

    $debit = array_sum(array_column($result['lines'], 'debit'));
    $credit = array_sum(array_column($result['lines'], 'credit'));
    expect($debit)->toBe($credit);
});

test('calculate ppn_exclusive keluaran generates balanced sales journal', function () {
    $result = $this->service->calculate('ppn_exclusive', 1000000.0, Carbon::parse('2026-10-15'), 'keluaran', $this->expense->id, $this->cash->id);

    expect($result['lines'])->toHaveCount(3);
    expect($result['lines'][0])->toBe(['account_id' => $this->cash->id, 'debit' => 1110000.0, 'credit' => 0]);
    expect($result['lines'][1])->toBe(['account_id' => $this->expense->id, 'debit' => 0, 'credit' => 1000000.0]);
    expect($result['lines'][2])->toBe(['account_id' => $this->ppnOut->id, 'debit' => 0, 'credit' => 110000.0]);

    $debit = array_sum(array_column($result['lines'], 'debit'));
    $credit = array_sum(array_column($result['lines'], 'credit'));
    expect($debit)->toBe($credit);
});

test('calculate bhp_uso generates balanced two-line journal', function () {
    $result = $this->service->calculate('bhp_uso', 100000000.0, Carbon::parse('2026-10-15'), 'masukan', $this->expense->id, null);

    expect($result['breakdown']['total'])->toBe(2250000.0);
    expect($result['lines'])->toHaveCount(2);
    expect($result['lines'][0])->toBe(['account_id' => $this->bhpExpense->id, 'debit' => 2250000.0, 'credit' => 0]);
    expect($result['lines'][1])->toBe(['account_id' => $this->bhpPayable->id, 'debit' => 0, 'credit' => 2250000.0]);
});

test('calculate throws when PPN rate missing', function () {
    TaxRate::query()->where('name', 'PPN')->update(['is_active' => false]);

    $this->service->calculate('ppn_inclusive', 1110000.0, Carbon::parse('2026-10-15'), 'masukan', $this->expense->id, $this->cash->id);
})->throws(ValidationException::class);

test('calculate throws when PPN account missing', function () {
    $this->ppnIn->update(['is_active' => false]);

    $this->service->calculate('ppn_inclusive', 1110000.0, Carbon::parse('2026-10-15'), 'masukan', $this->expense->id, $this->cash->id);
})->throws(ValidationException::class);
