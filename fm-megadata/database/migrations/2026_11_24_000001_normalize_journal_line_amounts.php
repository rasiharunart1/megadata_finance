<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * DATA-01: setiap baris jurnal hanya boleh berisi satu sisi bernilai positif.
     *
     * Baris lama yang bernominal negatif atau berisi debit sekaligus kredit diringkas ke nilai netonya
     * (debit - kredit), sehingga saldo akun dan keseimbangan jurnal tidak berubah. Baris bernilai neto nol
     * dihapus selama jurnal masih punya minimal dua baris. Nilai lama dicatat di log aktivitas jurnal.
     * Setelah data bersih, PostgreSQL diberi constraint CHECK agar data seperti ini tidak bisa masuk lagi.
     */
    public function up(): void
    {
        DB::transaction(function () {
            $dirty = DB::table('journal_lines')
                ->where(fn ($q) => $q
                    ->where('debit', '<', 0)
                    ->orWhere('credit', '<', 0)
                    ->orWhere(fn ($w) => $w->where('debit', '>', 0)->where('credit', '>', 0)))
                ->orderBy('id')
                ->get()
                ->groupBy('journal_id');

            foreach ($dirty as $journalId => $lines) {
                $journal = DB::table('journals')->where('id', $journalId)->first();
                $remaining = DB::table('journal_lines')->where('journal_id', $journalId)->count();
                $changes = [];

                foreach ($lines as $line) {
                    $net = bcsub((string) $line->debit, (string) $line->credit, 2);
                    $isZero = bccomp($net, '0', 2) === 0;
                    $after = [
                        'debit' => bccomp($net, '0', 2) > 0 ? $net : '0.00',
                        'credit' => bccomp($net, '0', 2) < 0 ? ltrim($net, '-') : '0.00',
                    ];

                    if ($isZero && $remaining > 2) {
                        DB::table('journal_lines')->where('id', $line->id)->delete();
                        $remaining--;
                        $after = null;
                    } else {
                        DB::table('journal_lines')->where('id', $line->id)->update($after + ['updated_at' => now()]);
                    }

                    $changes[] = [
                        'line_id' => $line->id,
                        'account_id' => $line->account_id,
                        'sebelum' => ['debit' => (string) $line->debit, 'credit' => (string) $line->credit],
                        'sesudah' => $after ?? 'dihapus (neto nol)',
                    ];
                }

                $totals = DB::table('journal_lines')->where('journal_id', $journalId)
                    ->selectRaw('COALESCE(SUM(debit), 0) as debit, COALESCE(SUM(credit), 0) as credit')
                    ->first();

                DB::table('journals')->where('id', $journalId)->update([
                    'total_debit' => $totals->debit,
                    'total_credit' => $totals->credit,
                    'updated_at' => now(),
                ]);

                DB::table('activity_log')->insert([
                    'tenant_id' => $journal->tenant_id ?? null,
                    'log_name' => 'jurnal',
                    'is_platform' => false,
                    'description' => "Merapikan baris jurnal {$journal->journal_no}: nominal negatif / dua sisi diringkas ke nilai neto (saldo tidak berubah)",
                    'subject_type' => 'App\\Models\\Journal',
                    'subject_id' => $journalId,
                    'event' => 'updated',
                    'properties' => json_encode([
                        'journal_no' => $journal->journal_no,
                        'total_sebelum' => ['debit' => (string) $journal->total_debit, 'credit' => (string) $journal->total_credit],
                        'total_sesudah' => ['debit' => (string) $totals->debit, 'credit' => (string) $totals->credit],
                        'baris' => $changes,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE journal_lines ADD CONSTRAINT journal_lines_debit_nonnegative CHECK (debit >= 0)');
            DB::statement('ALTER TABLE journal_lines ADD CONSTRAINT journal_lines_credit_nonnegative CHECK (credit >= 0)');
            DB::statement('ALTER TABLE journal_lines ADD CONSTRAINT journal_lines_single_side CHECK (debit = 0 OR credit = 0)');
        }
    }

    /**
     * Hanya constraint yang dilepas; nilai lama baris tersimpan di log aktivitas jurnal.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE journal_lines DROP CONSTRAINT IF EXISTS journal_lines_single_side');
            DB::statement('ALTER TABLE journal_lines DROP CONSTRAINT IF EXISTS journal_lines_credit_nonnegative');
            DB::statement('ALTER TABLE journal_lines DROP CONSTRAINT IF EXISTS journal_lines_debit_nonnegative');
        }
    }
};
