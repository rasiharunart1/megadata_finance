<?php

namespace App\Services;

use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * COA template 39 akun (template Excel "Suhajji Suryo", sheet Chart of Account) untuk UMKM jasa.
 *
 * Kategori = grup laporan (111-113 aset lancar, 12x aktiva tetap, 2 hutang, 3 ekuitas, 4 pendapatan,
 * 6 beban operasional, 8 biaya lain). Akun kontra memakai saldo normal kebalikan kategorinya:
 * Retur/Potongan Pendapatan (normal Debit) dan Prive (normal Debit, mengurangi ekuitas). Di Excel
 * Prive tertulis "Kredit" lalu saldo awalnya dikali -1; hasil angkanya sama.
 *
 * Hanya dipasang untuk perusahaan yang COA-nya masih kosong; COA perusahaan lama tidak diubah.
 */
class ChartOfAccountsTemplateService
{
    /** @var list<array{0: string, 1: string, 2: string, 3: string, 4?: array<string, bool>}> kode, nama, kategori, saldo normal, penanda */
    public const ACCOUNTS = [
        ['111001', 'Kas', 'aset_lancar', 'D', ['is_cash' => true]],
        ['112001', 'Bank ICBC', 'aset_lancar', 'D', ['is_cash' => true]],
        ['113001', 'Piutang Usaha', 'aset_lancar', 'D'],
        ['113002', 'Piutang Karyawan', 'aset_lancar', 'D'],
        ['113003', 'Piutang Lainnya', 'aset_lancar', 'D'],
        ['121001', 'Tanah', 'aset_tidak_lancar', 'D'],
        ['121002', 'Bangunan', 'aset_tidak_lancar', 'D'],
        ['121003', 'Kendaraan', 'aset_tidak_lancar', 'D'],
        ['121004', 'Peralatan', 'aset_tidak_lancar', 'D'],
        ['210001', 'Hutang Usaha', 'hutang', 'K'],
        ['220001', 'Deposit Pelanggan', 'hutang', 'K'],
        ['230001', 'Hutang Gaji Karyawan', 'hutang', 'K'],
        ['240001', 'Hutang Pajak', 'hutang', 'K'],
        ['300001', 'Modal Awal', 'ekuitas', 'K'],
        ['300002', 'Tambahan Modal disetor', 'ekuitas', 'K'],
        ['300003', 'Prive', 'ekuitas', 'D', ['is_contra' => true]],
        ['300004', 'Laba Ditahan', 'ekuitas', 'K', ['is_retained_earnings' => true]],
        ['300005', 'Laba Periode Berjalan', 'ekuitas', 'K', ['is_current_earnings' => true]],
        ['400001', 'Pendapatan Jasa', 'pendapatan', 'K'],
        ['400002', 'Pendapatan Bunga', 'pendapatan', 'K'],
        ['400003', 'Retur Pendapatan Jasa', 'pendapatan', 'D', ['is_contra' => true]],
        ['400004', 'Potongan Pendapatan', 'pendapatan', 'D', ['is_contra' => true]],
        ['400005', 'Pendapatan Lainnya', 'pendapatan', 'K'],
        ['600001', 'Gaji Karyawan', 'biaya_operasional', 'D'],
        ['600002', 'Bonus Karyawan', 'biaya_operasional', 'D'],
        ['600003', 'Biaya Lembur Karyawan', 'biaya_operasional', 'D'],
        ['600004', 'Biaya Transportasi', 'biaya_operasional', 'D'],
        ['600005', 'BPJS Ketenagakerjaan', 'biaya_operasional', 'D'],
        ['600006', 'BPJS Kesehatan', 'biaya_operasional', 'D'],
        ['600007', 'Biaya Listrik', 'biaya_operasional', 'D'],
        ['600008', 'Biaya Internet', 'biaya_operasional', 'D'],
        ['600009', 'Biaya Sewa Kantor', 'biaya_operasional', 'D'],
        ['600010', 'Biaya Admin Bank', 'biaya_operasional', 'D'],
        ['600011', 'Biaya Perlengkapan Kantor', 'biaya_operasional', 'D'],
        ['600012', 'Biaya Marketing', 'biaya_operasional', 'D'],
        ['600013', 'Biaya Air', 'biaya_operasional', 'D'],
        ['600014', 'Biaya Keagenan', 'biaya_operasional', 'D'],
        ['800001', 'Beban Pajak Penghasilan', 'beban_lain', 'D'],
        ['800002', 'Beban Pajak Bunga Bank', 'beban_lain', 'D'],
    ];

    /** Apakah COA perusahaan aktif masih kosong (boleh dipasangi template)? */
    public function canInstall(): bool
    {
        return ! Account::query()->exists();
    }

    /**
     * Pasang template untuk perusahaan aktif. Ditolak bila COA sudah berisi akun.
     *
     * @return int jumlah akun yang dibuat
     */
    public function install(): int
    {
        if (! $this->canInstall()) {
            throw ValidationException::withMessages([
                'coa' => 'COA template hanya bisa dipasang bila Chart of Accounts masih kosong.',
            ]);
        }

        return $this->apply();
    }

    /**
     * Terapkan template secara idempotent (updateOrCreate per kode). Saldo awal akun yang sudah
     * ada tidak disentuh. Dipakai oleh install() dan seeder pengembangan.
     *
     * @return int jumlah akun yang baru dibuat
     */
    public function apply(): int
    {
        return DB::transaction(function () {
            $created = 0;
            foreach (self::ACCOUNTS as $row) {
                [$code, $name, $category, $normal] = $row;
                $flags = $row[4] ?? [];

                $account = Account::updateOrCreate(['code' => $code], [
                    'name' => $name,
                    'category' => $category,
                    'normal_balance' => $normal,
                    'is_contra' => $flags['is_contra'] ?? false,
                    'is_cash' => $flags['is_cash'] ?? false,
                    'is_retained_earnings' => $flags['is_retained_earnings'] ?? false,
                    'is_current_earnings' => $flags['is_current_earnings'] ?? false,
                    'is_active' => true,
                ]);
                $created += $account->wasRecentlyCreated ? 1 : 0;
            }

            return $created;
        });
    }
}
