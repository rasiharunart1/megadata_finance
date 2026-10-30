<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\JournalTemplate;
use App\Models\JournalTemplateLine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder production: template jurnal umum (pola transaksi berulang).
 * Template merujuk akun via code; akun harus sudah ada (dibuat user
 * atau via DevExcelSeeder). Baris ratio memakai persen dari total.
 *
 * Template tidak dibuat jika akun rujukan belum ada (skip + warning),
 * sehingga aman dijalankan pada database kosong.
 */
class JournalTemplatesSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Pembayaran Upstream',
                'description' => 'Pembayaran tagihan bandwidth upstream (hutang usaha -> kas/bank)',
                'lines' => [
                    ['code' => '2-20100', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Hutang usaha upstream'],
                    ['code' => '1-10100', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Kas'],
                ],
            ],
            [
                'name' => 'Pendapatan Internet + PPN Keluaran',
                'description' => 'Penerimaan pelanggan internet (kas/bank + PPN keluaran -> pendapatan)',
                'lines' => [
                    ['code' => '1-10100', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Kas'],
                    ['code' => '2-21000', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 11, 'description' => 'PPN Keluaran'],
                    ['code' => '4-40100', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Pendapatan internet'],
                ],
            ],
            [
                'name' => 'Pembelian + PPN Masukan',
                'description' => 'Pembelian perlengkapan dengan PPN masukan',
                'lines' => [
                    ['code' => '1-10200', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Perlengkapan'],
                    ['code' => '1-10800', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 11, 'description' => 'PPN Masukan'],
                    ['code' => '1-10100', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 111, 'description' => 'Kas'],
                ],
            ],
            [
                'name' => 'Pembayaran Gaji',
                'description' => 'Pembayaran gaji karyawan (beban gaji -> kas)',
                'lines' => [
                    ['code' => '6-60100', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Beban gaji'],
                    ['code' => '1-10100', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Kas'],
                ],
            ],
            [
                'name' => 'Beban Listrik & Operasional',
                'description' => 'Pembayaran listrik dan operasional kantor',
                'lines' => [
                    ['code' => '6-60200', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Beban listrik/operasional'],
                    ['code' => '1-10100', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Kas'],
                ],
            ],
        ];

        $created = 0;
        foreach ($templates as $tpl) {
            // resolve akun; skip template jika ada akun yang belum tersedia
            $resolved = [];
            $missing = [];
            foreach ($tpl['lines'] as $line) {
                $account = Account::where('code', $line['code'])->first();
                if (! $account) {
                    $missing[] = $line['code'];
                    continue;
                }
                $resolved[] = [$account->id, $line];
            }

            if ($missing !== []) {
                $this->command?->warn("JournalTemplatesSeeder: skip [{$tpl['name']}] — akun belum ada: ".implode(', ', $missing));
                continue;
            }

            DB::transaction(function () use ($tpl, $resolved, &$created) {
                $template = JournalTemplate::updateOrCreate(
                    ['name' => $tpl['name']],
                    ['description' => $tpl['description'], 'is_active' => true]
                );
                $template->lines()->delete();

                foreach ($resolved as $index => [$accountId, $line]) {
                    JournalTemplateLine::create([
                        'journal_template_id' => $template->id,
                        'account_id' => $accountId,
                        'side' => $line['side'],
                        'amount_type' => $line['amount_type'],
                        'amount' => $line['amount'],
                        'description' => $line['description'],
                        'line_order' => $index + 1,
                    ]);
                }
                $created++;
            });
        }

        $this->command?->info("JournalTemplatesSeeder: {$created} template.");
    }
}
