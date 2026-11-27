<?php

/**
 * Format Rupiah, tanggal, label periode, dan tebakan kategori dari kode akun (tanpa database).
 */

use App\Models\Account;
use App\Support\IndoDate;
use App\Support\Money;

test('format Rupiah: titik ribuan, negatif dalam kurung, sen hanya bila ada', function () {
    expect(Money::format('1234567'))->toBe('Rp 1.234.567')
        ->and(Money::format('1234567.50'))->toBe('Rp 1.234.567,50')
        ->and(Money::format('-110000'))->toBe('(Rp 110.000)')
        ->and(Money::format('0'))->toBe('Rp 0')
        ->and(Money::format(null))->toBe('Rp 0')
        ->and(Money::format('-0.00'))->toBe('Rp 0')
        ->and(Money::format('999999999999999.99'))->toBe('Rp 999.999.999.999.999,99')
        ->and(Money::format('2650000', withSymbol: false))->toBe('2.650.000')
        ->and(Money::format(1500))->toBe('Rp 1.500');
});

test('tanggal dan label periode berbahasa Indonesia', function () {
    expect(IndoDate::format('2026-08-22'))->toBe('22 Agustus 2026')
        ->and(IndoDate::periodLabel(2026, 8))->toBe('Periode : 01 Agustus 2026 - 31 Agustus 2026')
        ->and(IndoDate::periodLabel(2028, 2))->toBe('Periode : 01 Februari 2028 - 29 Februari 2028')
        ->and(IndoDate::periodLabel(2026))->toBe('Periode : 01 Januari 2026 - 31 Desember 2026')
        ->and(IndoDate::asOfLabel(2026, 9))->toBe('Per 30 September 2026');
});

test('kategori dari kode akun 6 digit dan format bertanda hubung', function (string $code, ?string $category) {
    expect(Account::categoryForCode($code))->toBe($category);
})->with([
    ['111001', 'aset_lancar'],
    ['113003', 'aset_lancar'],
    ['121004', 'aset_tidak_lancar'],
    ['210001', 'hutang'],
    ['300005', 'ekuitas'],
    ['400003', 'pendapatan'],
    ['600014', 'biaya_operasional'],
    ['800002', 'beban_lain'],
    ['1-10100', 'aset_lancar'],
    ['1-20001', 'aset_tidak_lancar'],
    ['9-90000', null],
    ['abc', null],
]);
