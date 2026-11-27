<?php

/**
 * Golden test rumus murni (tanpa database). Setiap angka dihitung manual dan dijelaskan di komentar.
 * Aturan pajak di sini hanya contoh hitungan; tarif sebenarnya wajib diverifikasi konsultan pajak.
 */

use App\Models\Account;
use App\Models\Asset;
use App\Services\TaxCalculationService;
use Tests\TestCase;

uses(TestCase::class);

function financeMoney(float $value): string
{
    return number_format($value, 2, '.', '');
}

test('PPN inklusif: Rp 111.000 pada 11% = DPP 100.000 + PPN 11.000', function () {
    // 111.000 / 1,11 = 100.000 ; PPN = 111.000 - 100.000 = 11.000
    $r = (new TaxCalculationService)->splitInclusive(111000, 0.11);

    expect($r)->toBe(['dpp' => 100000.0, 'tax' => 11000.0, 'total' => 111000.0]);
});

test('PPN inklusif tidak bulat: Rp 100.000 pada 11% = DPP 90.090,09 + PPN 9.909,91', function () {
    // 100.000 / 1,11 = 90.090,0900... dibulatkan 90.090,09 ; PPN = 100.000 - 90.090,09 = 9.909,91
    $r = (new TaxCalculationService)->splitInclusive(100000, 0.11);

    expect(financeMoney($r['dpp']))->toBe('90090.09')
        ->and(financeMoney($r['tax']))->toBe('9909.91')
        ->and(financeMoney($r['dpp'] + $r['tax']))->toBe('100000.00');
});

test('PPN eksklusif: DPP Rp 250.000 pada 11% = PPN 27.500, total 277.500', function () {
    $r = (new TaxCalculationService)->addExclusive(250000, 0.11);

    expect($r)->toBe(['dpp' => 250000.0, 'tax' => 27500.0, 'total' => 277500.0]);
});

test('PPN eksklusif: DPP Rp 333.333,33 pada 11% = PPN 36.666,67, total 370.000,00', function () {
    // 333.333,33 x 0,11 = 36.666,6663 dibulatkan 36.666,67 ; total 333.333,33 + 36.666,67 = 370.000,00
    $r = (new TaxCalculationService)->addExclusive(333333.33, 0.11);

    expect(financeMoney($r['tax']))->toBe('36666.67')->and(financeMoney($r['total']))->toBe('370000.00');
});

test('invariant: DPP + PPN selalu sama dengan total (inklusif) untuk ribuan nominal', function (float $rate) {
    $service = new TaxCalculationService;

    foreach (range(1, 5000) as $i) {
        $amount = $i * 37.31; // nominal tidak bulat sengaja
        $r = $service->splitInclusive($amount, $rate);

        expect(financeMoney($r['dpp'] + $r['tax']))->toBe(financeMoney($r['total']));
    }
})->with([0.11, 0.12]);

test('pembulatan: per baris dan per total bisa berbeda Rp 0,01; aturan project: bulatkan per dokumen', function () {
    // Tiga barang @ Rp 0,05 inklusif. Per baris: DPP 0,05 + PPN 0,00 (x3 = 0,15 + 0,00).
    // Per dokumen (total 0,15): DPP 0,14 + PPN 0,01. Sistem menghitung per dokumen (satu nominal).
    $service = new TaxCalculationService;

    $perLine = $service->splitInclusive(0.05, 0.11);
    $perDocument = $service->splitInclusive(0.15, 0.11);

    expect(financeMoney($perLine['tax'] * 3))->toBe('0.00')
        ->and(financeMoney($perDocument['tax']))->toBe('0.01');
});

test('penyusutan garis lurus: (12.000.000 - 1.200.000) / 36 = 300.000 per bulan', function () {
    $asset = (new Asset)->forceFill(['acquisition_cost' => '12000000.00', 'salvage_value' => '1200000.00', 'useful_life_months' => 36]);

    expect($asset->straightLineMonthly())->toBe(300000.0);
});

test('penyusutan garis lurus tidak bulat: 10.000.000 / 3 = 3.333.333,33 (dibulatkan)', function () {
    $asset = (new Asset)->forceFill(['acquisition_cost' => '10000000.00', 'salvage_value' => '0.00', 'useful_life_months' => 3]);

    expect(financeMoney($asset->straightLineMonthly()))->toBe('3333333.33');
});

test('saldo normal per kategori: aset & biaya = Debit, sisanya = Kredit', function () {
    foreach (['aset_lancar', 'aset_tidak_lancar', 'biaya_produksi', 'biaya_operasional', 'beban_lain'] as $category) {
        expect(Account::normalBalanceFor($category))->toBe('D');
    }
    foreach (['hutang', 'ekuitas', 'pendapatan', 'pendapatan_lain'] as $category) {
        expect(Account::normalBalanceFor($category))->toBe('K');
    }
});

test('saldo tidak wajar: akun normal Debit bersaldo kredit lebih dari Rp 1 ditandai', function () {
    $cash = (new Account)->forceFill(['normal_balance' => 'D']);
    $payable = (new Account)->forceFill(['normal_balance' => 'K']);

    expect($cash->hasAbnormalBalance(-1.5))->toBeTrue()
        ->and($cash->hasAbnormalBalance(-0.5))->toBeFalse()
        ->and($payable->hasAbnormalBalance(1.5))->toBeTrue()
        ->and($payable->hasAbnormalBalance(-1000.0))->toBeFalse();
});

test('awalan kode akun konsisten dengan kategori', function () {
    foreach (Account::CATEGORY_PREFIX as $category => $prefix) {
        expect(Account::categoryForCode($prefix.'-10000'))->not->toBeNull();
    }
    expect(Account::categoryForCode('4-40100'))->toBe('pendapatan')
        ->and(Account::categoryForCode('2-20100'))->toBe('hutang');
});
