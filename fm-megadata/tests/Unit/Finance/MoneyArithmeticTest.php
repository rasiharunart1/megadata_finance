<?php

/**
 * FIN-007: aritmetika uang BCMath (App\Support\Money). Angka dihitung manual.
 */

use App\Support\Money;

test('penjumlahan berulang tidak bergeser seperti float (contoh audit)', function () {
    $total = '0.00';
    for ($i = 0; $i < 100000; $i++) {
        $total = Money::add($total, '0.1');
    }

    expect($total)->toBe('10000.00')
        // Float pada operasi yang sama tidak tepat; inilah yang dihindari.
        ->and(array_sum(array_fill(0, 100000, 0.1)) === 10000.0)->toBeFalse();
});

test('nilai sangat besar tetap tepat sampai sen', function () {
    expect(Money::add('1234567890123456.78', '0.01'))->toBe('1234567890123456.79')
        ->and(Money::sub('1234567890123456.78', '1234567890123456.77'))->toBe('0.01');
});

test('pembulatan setengah menjauhi nol, sama dengan round() PHP', function (string $value, string $expected) {
    expect(Money::round($value))->toBe($expected);
})->with([
    ['1.005', '1.01'],
    ['1.004', '1.00'],
    ['-1.005', '-1.01'],
    ['-0.004', '0.00'],
    ['2.675', '2.68'],
    ['0', '0.00'],
]);

test('perkalian dan pembagian dibulatkan ke sen', function () {
    expect(Money::mul('1000000', 0.11))->toBe('110000.00')       // PPN 11%
        ->and(Money::div('1110000', '1.11'))->toBe('1000000.00')  // DPP harga termasuk PPN
        ->and(Money::div('10000000', '3'))->toBe('3333333.33')    // penyusutan 3 bulan
        ->and(Money::mul('10000000', 0.0175))->toBe('175000.00')  // BHP 1,75%
        ->and(Money::div('100', '3'))->toBe('33.33');

    expect(fn () => Money::div('1', '0'))->toThrow(DivisionByZeroError::class);
});

test('perbandingan, min, max, abs, dan batas float', function () {
    expect(Money::cmp('100.00', '100'))->toBe(0)
        ->and(Money::cmp('0.01', '0'))->toBe(1)
        ->and(Money::isZero('-0.00'))->toBeTrue()
        ->and(Money::min('5.00', '3.10'))->toBe('3.10')
        ->and(Money::max('-5', '3.1'))->toBe('3.10')
        ->and(Money::abs('-110000'))->toBe('110000.00')
        ->and(Money::toFloat('1750000.00'))->toBe(1750000.0)
        ->and(Money::add(0.1, 0.2))->toBe('0.30');
});
