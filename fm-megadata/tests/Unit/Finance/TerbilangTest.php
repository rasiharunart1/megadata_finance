<?php

/**
 * Terbilang Rupiah (pengganti fungsi TERBILANG Google Sheets di voucher BKM/BKK).
 */

use App\Support\Terbilang;

test('terbilang rupiah', function (string|int $amount, string $expected) {
    expect(Terbilang::rupiah($amount))->toBe($expected);
})->with([
    [0, 'Nol Rupiah'],
    [1, 'Satu Rupiah'],
    [10, 'Sepuluh Rupiah'],
    [11, 'Sebelas Rupiah'],
    [12, 'Dua Belas Rupiah'],
    [19, 'Sembilan Belas Rupiah'],
    [20, 'Dua Puluh Rupiah'],
    [21, 'Dua Puluh Satu Rupiah'],
    [100, 'Seratus Rupiah'],
    [101, 'Seratus Satu Rupiah'],
    [111, 'Seratus Sebelas Rupiah'],
    [250, 'Dua Ratus Lima Puluh Rupiah'],
    [1000, 'Seribu Rupiah'],
    [1001, 'Seribu Satu Rupiah'],
    [1100, 'Seribu Seratus Rupiah'],
    [2000, 'Dua Ribu Rupiah'],
    [11000, 'Sebelas Ribu Rupiah'],
    [100000, 'Seratus Ribu Rupiah'],
    [1000000, 'Satu Juta Rupiah'],
    [1001000, 'Satu Juta Seribu Rupiah'],
    [2650000, 'Dua Juta Enam Ratus Lima Puluh Ribu Rupiah'],
    [59471969, 'Lima Puluh Sembilan Juta Empat Ratus Tujuh Puluh Satu Ribu Sembilan Ratus Enam Puluh Sembilan Rupiah'],
    [1000000000, 'Satu Miliar Rupiah'],
    ['2500000000', 'Dua Miliar Lima Ratus Juta Rupiah'],
    ['1000000000000', 'Satu Triliun Rupiah'],
    ['1500.50', 'Seribu Lima Ratus Rupiah Lima Puluh Sen'],
    ['0.05', 'Nol Rupiah Lima Sen'],
    ['-110000', 'Minus Seratus Sepuluh Ribu Rupiah'],
]);
