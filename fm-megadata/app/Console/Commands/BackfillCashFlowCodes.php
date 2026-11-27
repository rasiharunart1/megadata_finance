<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\CashFlowCode;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Tenant;
use App\Services\CashFlowService;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi Kode Arus Kas pada baris jurnal Kas/Bank lama (dibuat sebelum kode wajib, 2026-11-28).
 *
 * Aktivitas ditentukan dari akun lawan di jurnal yang sama, memakai aturan laporan arus kas lama
 * (CashFlowService::activityFor: aset tidak lancar = investasi, ekuitas = pendanaan, selainnya operasi,
 * kecuali accounts.cash_flow_activity diisi):
 * - semua akun lawan satu aktivitas → kode cadangan aktivitas itu (OPR-LAIN / INV-LAIN / FIN-LAIN);
 * - lawannya hanya akun Kas/Bank (pindah dana) → TRF-001 Mutasi antar Kas/Bank;
 * - campuran beberapa aktivitas → TIDAK diisi, dilaporkan untuk diperbaiki manual lewat Edit Jurnal.
 * Kode cadangan dibuat bila belum ada dan bisa diganti namanya/kodenya nanti.
 * Jurnal saldo awal dan penutup dilewati (bukan arus kas).
 */
class BackfillCashFlowCodes extends Command
{
    protected $signature = 'finance:backfill-cash-flow-codes
                            {--tenant= : ID perusahaan (default: semua perusahaan)}
                            {--dry-run : Hanya tampilkan rencana, tidak mengubah data}';

    protected $description = 'Isi Kode Arus Kas pada baris jurnal Kas/Bank lama berdasarkan akun lawannya';

    /** @var array<string, array{0: string, 1: string}> aktivitas => [kode, nama] */
    public const FALLBACK = [
        'operasi' => ['OPR-LAIN', 'Arus kas operasi lainnya (data lama)'],
        'investasi' => ['INV-LAIN', 'Arus kas investasi lainnya (data lama)'],
        'pendanaan' => ['FIN-LAIN', 'Arus kas pendanaan lainnya (data lama)'],
        'internal' => ['TRF-001', 'Mutasi antar Kas/Bank'],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $tenants = Tenant::query()
            ->when($this->option('tenant'), fn ($q, $id) => $q->whereKey((int) $id))
            ->orderBy('id')
            ->get();

        if ($tenants->isEmpty()) {
            $this->warn('Perusahaan tidak ditemukan.');

            return self::FAILURE;
        }

        $this->info($dryRun ? 'Mode uji (--dry-run): tidak ada data yang diubah.' : 'Mengisi Kode Arus Kas…');
        $summary = [];
        $ambiguous = [];

        foreach ($tenants as $tenant) {
            TenantContext::set($tenant->id);
            try {
                [$counts, $unresolved] = $this->backfillTenant($tenant, $dryRun);
            } finally {
                TenantContext::forget();
            }

            $summary[] = [$tenant->id, $tenant->name, $counts['operasi'], $counts['investasi'], $counts['pendanaan'], $counts['internal'], count($unresolved)];
            foreach ($unresolved as $row) {
                $ambiguous[] = [$tenant->name, ...$row];
            }
        }

        $this->table(['ID', 'Perusahaan', 'Operasi', 'Investasi', 'Pendanaan', 'Mutasi internal', 'Perlu manual'], $summary);

        if ($ambiguous !== []) {
            $this->warn('Baris berikut punya akun lawan campuran beberapa aktivitas. Isi kodenya lewat Edit Jurnal:');
            $this->table(['Perusahaan', 'No. Jurnal', 'Tanggal', 'Akun Kas/Bank', 'Aktivitas lawan'], array_slice($ambiguous, 0, 200));
        }

        return self::SUCCESS;
    }

    /**
     * @return array{0: array<string, int>, 1: list<array{0: string, 1: string, 2: string, 3: string}>}
     */
    private function backfillTenant(Tenant $tenant, bool $dryRun): array
    {
        $counts = array_fill_keys(array_keys(self::FALLBACK), 0);
        $unresolved = [];
        $cashIds = Account::where('is_cash', true)->pluck('id')->all();
        if ($cashIds === []) {
            return [$counts, $unresolved];
        }

        $accounts = Account::get(['id', 'code', 'name', 'category', 'is_cash', 'cash_flow_activity'])->keyBy('id');
        $lines = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->whereIn('journal_lines.account_id', $cashIds)
            ->whereNull('journal_lines.cash_flow_code_id')
            ->whereNotIn('journals.type', Journal::SYSTEM_TYPES)
            ->select('journal_lines.*')
            ->with('journal:id,journal_no,transaction_date')
            ->get();

        $plan = [];
        foreach ($lines->groupBy('journal_id') as $journalId => $cashLines) {
            $counter = JournalLine::where('journal_id', $journalId)->whereNotIn('account_id', $cashIds)->pluck('account_id');
            $activities = $counter->map(fn ($id) => CashFlowService::activityFor($accounts[$id]->category, $accounts[$id]->cash_flow_activity))->unique()->values();

            $activity = match (true) {
                $activities->isEmpty() => 'internal',
                $activities->count() === 1 => $activities->first(),
                default => null,
            };

            foreach ($cashLines as $line) {
                if ($activity === null) {
                    $unresolved[] = [$line->journal->journal_no, $line->journal->transaction_date->toDateString(), $accounts[$line->account_id]->code.' '.$accounts[$line->account_id]->name, $activities->implode(', ')];

                    continue;
                }
                $plan[$activity][] = $line->id;
                $counts[$activity]++;
            }
        }

        if (! $dryRun && $plan !== []) {
            DB::transaction(function () use ($plan, $tenant) {
                foreach ($plan as $activity => $lineIds) {
                    [$code, $name] = self::FALLBACK[$activity];
                    $codeModel = CashFlowCode::firstOrCreate(['code' => $code], ['name' => $name, 'activity' => $activity, 'is_active' => true, 'sort_order' => 900]);
                    JournalLine::whereIn('id', $lineIds)->update(['cash_flow_code_id' => $codeModel->id]);
                }

                activity('jurnal')
                    ->withProperties(['tenant_id' => $tenant->id, 'jumlah' => array_map('count', $plan)])
                    ->log('Backfill Kode Arus Kas pada baris Kas/Bank lama');
            });
        }

        return [$counts, $unresolved];
    }
}
