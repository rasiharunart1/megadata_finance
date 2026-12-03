<?php

namespace App\Services;

use App\Models\Account;
use App\Models\CashFlowCode;
use App\Models\Invoice;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class JournalService
{
    public function __construct(private readonly VoucherNumberGenerator $numbers) {}

    /**
     * Nomor jurnal berikutnya: PREFIX-YYYY-MM-NNN sesuai jenis voucher (keputusan pemilik Q3).
     * Menggantikan format lama J-YYYY-NNNN; nomor lama tidak diubah. Wajib di dalam DB::transaction.
     */
    public function nextJournalNumber(string $voucherType, string $date): string
    {
        return $this->numbers->next($voucherType, $date);
    }

    /**
     * Validasi + simpan jurnal multi-baris dalam satu transaction.
     *
     * $data: transaction_date, year, month, type, description, voucher_type (JU/BKM/BKK/AJP/INV, opsional),
     * counterparty, lines [['account_id', 'debit', 'credit', 'ref', 'cash_flow_code_id'], ...].
     * Untuk BKM/BKK: cash_account_id + cash_flow_code_id di header dan `lines` berisi akun lawan saja;
     * baris kas dibentuk otomatis sebesar total (lihat expandCashVoucher).
     * `journal_no` hanya untuk pemanggil internal (Invoice memakai nomornya sendiri).
     */
    public function create(array $data, int $userId): Journal
    {
        return \DB::transaction(function () use ($data, $userId) {
            if (! app(PlanLimitService::class)->canCreateJournal(type: $data['type'] ?? 'transaction')) {
                throw ValidationException::withMessages([
                    'month' => 'Limit jurnal bulan ini sudah tercapai sesuai paket langganan. Upgrade paket untuk melanjutkan.',
                ]);
            }

            $period = Period::where('year', (int) $data['year'])
                ->where('month', (int) $data['month'])
                ->first();

            if (! $period) {
                throw ValidationException::withMessages([
                    'month' => 'Periode belum dibuat. Buat periode dulu di menu Periode Akuntansi.',
                ]);
            }

            if (! in_array($period->status, ['open', 'adjustment'])) {
                throw ValidationException::withMessages([
                    'month' => 'Periode sudah '.$period->status.'. Jurnal tidak bisa diinput.',
                ]);
            }

            $this->validateDateInPeriod($data['transaction_date'], $period);

            [$type, $voucherType] = $this->resolveTypes($data['type'] ?? 'transaction', $data['voucher_type'] ?? null);
            $lines = $this->normalizeLines($this->expandCashVoucher($voucherType, $data), $type);

            $this->validateBalanced($lines);

            $journal = Journal::create([
                'journal_no' => $data['journal_no'] ?? $this->nextJournalNumber($voucherType, $data['transaction_date']),
                'period_id' => $period->id,
                'transaction_date' => $data['transaction_date'],
                'type' => $type,
                'voucher_type' => $voucherType,
                'asset_id' => $data['asset_id'] ?? null,
                'description' => $data['description'] ?? null,
                'counterparty' => $this->counterparty($data),
                'invoice_id' => $this->invoiceReference($data),
                'status' => 'draft',
                'total_debit' => $this->sumSide($lines, 'debit'),
                'total_credit' => $this->sumSide($lines, 'credit'),
                'created_by' => $userId,
            ]);

            $this->storeLines($journal, $lines);

            return $journal;
        });
    }

    /**
     * Pasangan (tipe, jenis voucher) yang konsisten. AJP selalu bertipe adjustment dan tipe adjustment
     * selalu ber-voucher AJP; BKM/BKK/INV selalu transaksi. Tanpa voucher: JU (atau AJP untuk adjustment).
     *
     * @return array{0: string, 1: string}
     */
    public function resolveTypes(string $type, ?string $voucherType): array
    {
        $voucherType = $voucherType !== null && $voucherType !== '' ? strtoupper($voucherType) : null;

        if ($voucherType !== null && ! array_key_exists($voucherType, Journal::VOUCHER_TYPES)) {
            throw ValidationException::withMessages(['voucher_type' => 'Jenis voucher tidak dikenal.']);
        }

        return match (true) {
            $voucherType === 'AJP', $voucherType === null && $type === 'adjustment' => ['adjustment', 'AJP'],
            in_array($voucherType, ['BKM', 'BKK', 'INV'], true) => [in_array($type, Journal::SYSTEM_TYPES, true) ? $type : 'transaction', $voucherType],
            default => [$type === 'adjustment' ? 'transaction' : $type, 'JU'],
        };
    }

    /**
     * BKM/BKK: header berisi akun Kas/Bank + Kode Arus Kas, rincian berisi akun lawan (BKM: kredit,
     * BKK: debit). Baris kas dibentuk di sini sebesar total rincian, sehingga voucher pasti seimbang.
     * Contoh BKM: Bank ICBC 2.650.000 (OPR-001) / Piutang Usaha 2.650.000.
     * Tanpa cash_account_id (mis. lewat API dengan baris lengkap), baris dipakai apa adanya.
     *
     * @return list<array<string, mixed>>
     */
    private function expandCashVoucher(string $voucherType, array $data): array
    {
        $lines = $data['lines'] ?? [];
        if (! in_array($voucherType, ['BKM', 'BKK'], true) || empty($data['cash_account_id'])) {
            return $lines;
        }

        $cashAccount = Account::where('id', (int) $data['cash_account_id'])->where('is_active', true)->first();
        if ($cashAccount === null || ! $cashAccount->is_cash) {
            throw ValidationException::withMessages(['cash_account_id' => 'Pilih akun Kas/Bank yang aktif.']);
        }

        $counterSide = $voucherType === 'BKM' ? 'credit' : 'debit';
        $otherSide = $counterSide === 'credit' ? 'debit' : 'credit';
        $total = '0.00';
        $counterLines = [];
        foreach ($lines as $row) {
            $amount = $this->toMoneyString($row[$counterSide] ?? null);
            if ((int) ($row['account_id'] ?? 0) === 0 && bccomp($amount, '0', 2) === 0) {
                continue;
            }
            if (bccomp($this->toMoneyString($row[$otherSide] ?? null), '0', 2) !== 0) {
                throw ValidationException::withMessages([
                    'lines' => $voucherType === 'BKM'
                        ? 'Rincian Bukti Kas Masuk hanya diisi jumlah di sisi kredit; sisi debit adalah akun kas di atas.'
                        : 'Rincian Bukti Kas Keluar hanya diisi jumlah di sisi debit; sisi kredit adalah akun kas di atas.',
                ]);
            }
            $counterLines[] = [
                'account_id' => $row['account_id'] ?? null,
                $counterSide => $amount,
                $otherSide => '0',
                'ref' => $row['ref'] ?? null,
                'description' => $row['description'] ?? null,
                'cash_flow_code_id' => $row['cash_flow_code_id'] ?? null,
            ];
            $total = bcadd($total, $amount, 2);
        }

        $cashLine = [
            'account_id' => $cashAccount->id,
            $otherSide => $total,
            $counterSide => '0',
            'cash_flow_code_id' => $data['cash_flow_code_id'] ?? null,
            'description' => null, // laporan memakai keterangan voucher; pihak tersimpan di header
        ];

        return [$cashLine, ...$counterLines];
    }

    /** Nomor invoice yang dirujuk (opsional, untuk BKM pelunasan piutang). Harus milik perusahaan ini. */
    private function invoiceReference(array $data): ?int
    {
        $invoiceId = (int) ($data['invoice_id'] ?? 0);
        if ($invoiceId === 0) {
            return null;
        }

        if (! Invoice::whereKey($invoiceId)->where('status', 'active')->exists()) {
            throw ValidationException::withMessages(['invoice_id' => 'Invoice yang dirujuk tidak ditemukan atau sudah dibatalkan.']);
        }

        return $invoiceId;
    }

    private function counterparty(array $data): ?string
    {
        $value = trim((string) ($data['counterparty'] ?? ''));

        return $value === '' ? null : mb_substr($value, 0, 150);
    }

    /**
     * @param  list<array{account_id: int, debit: string, credit: string, ref?: ?string, description?: ?string, cash_flow_code_id?: ?int}>  $lines
     */
    private function storeLines(Journal $journal, array $lines): void
    {
        foreach ($lines as $i => $line) {
            $journal->lines()->create([
                'account_id' => $line['account_id'],
                'cash_flow_code_id' => $line['cash_flow_code_id'] ?? null,
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'ref' => $line['ref'] ?? null,
                'description' => $line['description'] ?? null,
                'line_order' => $i + 1,
            ]);
        }
    }

    /**
     * Tanggal transaksi harus jatuh di bulan periode jurnal. Laporan berbasis tanggal (buku besar,
     * laba rugi, neraca) dan berbasis periode (dashboard, tutup buku) akan berbeda bila tidak.
     */
    private function validateDateInPeriod(string $date, Period $period): void
    {
        $transactionDate = Carbon::parse($date);

        if ($transactionDate->year !== (int) $period->year || $transactionDate->month !== (int) $period->month) {
            $label = Carbon::create($period->year, $period->month, 1)->locale('id')->translatedFormat('F Y');

            throw ValidationException::withMessages([
                'transaction_date' => "Tanggal transaksi harus berada di periode {$label}.",
            ]);
        }
    }

    /**
     * Update jurnal (lines di-replace). Jenis voucher boleh diganti antara JU/BKM/BKK/AJP; nomor jurnal
     * tetap (nomor tidak pernah dipakai ulang atau diubah setelah terbit).
     */
    public function updateDraft(Journal $journal, array $data): Journal
    {
        return \DB::transaction(function () use ($journal, $data) {
            $this->validateDateInPeriod($data['transaction_date'], $journal->period);

            [$type, $voucherType] = in_array($journal->type, Journal::SYSTEM_TYPES, true)
                ? [$journal->type, $journal->voucherType()]
                : $this->resolveTypes($data['type'] ?? $journal->type, $data['voucher_type'] ?? $journal->voucher_type);
            $lines = $this->normalizeLines($this->expandCashVoucher($voucherType, $data), $type);
            $this->validateBalanced($lines);

            $journal->update([
                'transaction_date' => $data['transaction_date'],
                'type' => $type,
                'voucher_type' => $voucherType,
                'description' => $data['description'] ?? null,
                'counterparty' => $this->counterparty($data),
                'invoice_id' => $this->invoiceReference($data),
                'total_debit' => $this->sumSide($lines, 'debit'),
                'total_credit' => $this->sumSide($lines, 'credit'),
            ]);

            $journal->lines()->delete();
            $this->storeLines($journal, $lines);

            return $journal->fresh();
        });
    }

    /**
     * Setujui jurnal draft (dipakai halaman web, bulk, dan API). FIN-021: atomik dengan kunci baris,
     * status dan periode diperiksa ulang di dalam transaksi. Hak akses & maker-checker diperiksa pemanggil.
     */
    public function approve(Journal $journal, User $user, string $via = 'web'): Journal
    {
        return \DB::transaction(function () use ($journal, $user, $via) {
            $journal = $this->lockDraftInOpenPeriod($journal, 'disetujui');

            if (! $journal->isBalanced()
                || bccomp($this->linesTotal($journal, 'debit'), (string) $journal->total_debit, 2) !== 0
                || bccomp($this->linesTotal($journal, 'credit'), (string) $journal->total_credit, 2) !== 0) {
                throw ValidationException::withMessages(['journal' => 'Jurnal tidak balance, tidak bisa disetujui.']);
            }

            $journal->update(['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()]);

            activity('jurnal')
                ->performedOn($journal)
                ->causedBy($user)
                ->withProperties(['journal_no' => $journal->journal_no, 'status' => 'approved'] + ($via === 'web' ? [] : ['via' => $via]))
                ->log("Menyetujui jurnal {$journal->journal_no}".($via === 'api' ? ' (API)' : ''));

            return $journal;
        });
    }

    /**
     * Tolak jurnal draft. FIN-016: penolak TIDAK dicatat di approved_by/approved_at (kolom itu khusus
     * persetujuan); siapa yang menolak dan kapan tercatat di log aktivitas beserta alasannya.
     */
    public function reject(Journal $journal, User $user, string $reason, string $via = 'web'): Journal
    {
        return \DB::transaction(function () use ($journal, $user, $reason, $via) {
            $journal = $this->lockDraftInOpenPeriod($journal, 'ditolak');

            $journal->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'approved_by' => null,
                'approved_at' => null,
            ]);

            activity('jurnal')
                ->performedOn($journal)
                ->causedBy($user)
                ->withProperties(['journal_no' => $journal->journal_no, 'status' => 'rejected', 'alasan' => $reason] + ($via === 'web' ? [] : ['via' => $via]))
                ->log("Menolak jurnal {$journal->journal_no}".($via === 'api' ? ' (API)' : ''));

            return $journal;
        });
    }

    /**
     * Hapus jurnal draft beserta barisnya dalam satu transaksi (FIN-021). Jurnal di periode tertutup tidak boleh diubah.
     */
    public function deleteDraft(Journal $journal, User $user): void
    {
        \DB::transaction(function () use ($journal, $user) {
            $journal = $this->lockDraftInOpenPeriod($journal, 'dihapus');

            activity('jurnal')
                ->performedOn($journal)
                ->causedBy($user)
                ->withProperties(['journal_no' => $journal->journal_no, 'total' => $journal->total_debit])
                ->log("Menghapus jurnal draft {$journal->journal_no}");

            $journal->lines()->delete();
            $journal->delete();
        });
    }

    /** Kunci baris jurnal, pastikan masih draft dan periodenya masih menerima perubahan. */
    private function lockDraftInOpenPeriod(Journal $journal, string $action): Journal
    {
        $locked = Journal::whereKey($journal->id)->lockForUpdate()->firstOrFail();

        if ($locked->status !== 'draft') {
            throw ValidationException::withMessages(['journal' => "Hanya jurnal draft yang bisa {$action}."]);
        }

        $period = $locked->period()->first();
        if (! in_array($period?->status, ['open', 'adjustment'], true)) {
            throw ValidationException::withMessages([
                'journal' => "Periode jurnal sudah {$period?->status}. Jurnal tidak bisa {$action}; buka kembali periodenya dulu.",
            ]);
        }

        return $locked;
    }

    private function linesTotal(Journal $journal, string $side): string
    {
        return bcadd((string) ($journal->lines()->sum($side) ?: '0'), '0', 2);
    }

    /**
     * Buat jurnal pembalik (reversal) untuk jurnal approved.
     * Baris dibalik: debit <-> kredit. Tipe = adjustment.
     */
    public function reverse(Journal $journal, int $userId, ?string $reason = null): Journal
    {
        return \DB::transaction(function () use ($journal, $userId, $reason) {
            if ($journal->status !== 'approved') {
                throw ValidationException::withMessages([
                    'reversal' => 'Hanya jurnal approved yang bisa dibalik.',
                ]);
            }

            if ($journal->reversed_journal_id !== null) {
                throw ValidationException::withMessages([
                    'reversal' => 'Jurnal ini adalah reversal, tidak bisa dibalik lagi.',
                ]);
            }

            if (Journal::where('reversed_journal_id', $journal->id)->whereIn('status', ['draft', 'approved'])->exists()) {
                throw ValidationException::withMessages([
                    'reversal' => 'Jurnal ini sudah memiliki reversal yang masih berlaku.',
                ]);
            }

            $period = $journal->period;
            if (! in_array($period->status, ['open', 'adjustment'])) {
                throw ValidationException::withMessages([
                    'reversal' => 'Periode jurnal asli sudah '.$period->status.'. Reversal tidak bisa dibuat.',
                ]);
            }

            // Kode arus kas ikut disalin agar pembalik meniadakan arus kas aslinya di kode yang sama.
            $lines = $journal->lines->map(fn ($l) => [
                'account_id' => $l->account_id,
                'cash_flow_code_id' => $l->cash_flow_code_id,
                'debit' => (string) $l->credit,
                'credit' => (string) $l->debit,
                'ref' => $l->ref,
                'description' => $l->description,
            ])->values()->all();

            $reversalDate = $this->reversalDate($period);
            $reversal = Journal::create([
                'journal_no' => $this->nextJournalNumber('AJP', $reversalDate),
                'period_id' => $period->id,
                'transaction_date' => $reversalDate,
                'type' => 'adjustment',
                'voucher_type' => 'AJP',
                'status' => 'draft',
                'description' => 'Reversal '.$journal->journal_no.($reason ? ' - '.$reason : ''),
                'total_debit' => $journal->total_credit,
                'total_credit' => $journal->total_debit,
                'created_by' => $userId,
                'reversed_journal_id' => $journal->id,
            ]);

            $this->storeLines($reversal, $lines);

            // Jurnal asli TETAP approved dan tetap dihitung. Pengaruhnya baru hilang ketika
            // reversal ini di-approve (keduanya saling meniadakan). Bila reversal ditolak,
            // jurnal asli tidak terpengaruh sama sekali.

            return $reversal;
        });
    }

    /**
     * Tanggal reversal selalu di dalam bulan periode jurnal asli: hari ini bila masih di bulan itu,
     * selain itu tanggal akhir bulan periode. Laporan per tanggal dan per periode jadi konsisten.
     */
    private function reversalDate(Period $period): string
    {
        $start = Carbon::create($period->year, $period->month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        return now()->between($start, $end) ? now()->toDateString() : $end->toDateString();
    }

    /**
     * Bersihkan baris: buang baris kosong, pastikan account valid. Nominal diproses sebagai string desimal
     * (BCMath), bukan float, dan maksimal 2 angka di belakang koma sesuai kolom DECIMAL(18,2) (FIN-003).
     *
     * Aturan template Excel (diperketat):
     * - Baris akun Kas/Bank wajib punya Kode Arus Kas yang aktif; baris akun lain tidak boleh punya kode.
     *   Jurnal saldo awal dan penutup dikecualikan (bukan arus kas).
     * - Akun Laba Periode Berjalan (is_current_earnings) dihitung sistem, tidak boleh diisi lewat jurnal.
     *
     * @return list<array{account_id: int, debit: string, credit: string, ref: ?string, description: ?string, cash_flow_code_id: ?int}>
     */
    private function normalizeLines(array $raw, string $type = 'transaction'): array
    {
        $requiresCashFlowCode = ! in_array($type, Journal::SYSTEM_TYPES, true);
        $accountIds = array_values(array_filter(array_map(fn ($row) => (int) ($row['account_id'] ?? 0), $raw)));
        $accounts = Account::whereIn('id', $accountIds ?: [0])->where('is_active', true)->get()->keyBy('id');
        $activeCodes = CashFlowCode::active()->pluck('id')->flip();

        $lines = [];
        foreach ($raw as $row) {
            $accountId = (int) ($row['account_id'] ?? 0);
            $debit = $this->toMoneyString($row['debit'] ?? null);
            $credit = $this->toMoneyString($row['credit'] ?? null);

            if ($accountId === 0 && bccomp($debit, '0', 2) === 0 && bccomp($credit, '0', 2) === 0) {
                continue;
            }

            $account = $accounts->get($accountId);
            if ($account === null) {
                throw ValidationException::withMessages([
                    'lines' => 'Akun tidak valid atau tidak aktif.',
                ]);
            }

            if ($account->is_current_earnings) {
                throw ValidationException::withMessages([
                    'lines' => "Akun {$account->code} {$account->name} dihitung otomatis dari pendapatan dan beban, tidak boleh diisi lewat jurnal.",
                ]);
            }

            if (bccomp($debit, '0', 2) < 0 || bccomp($credit, '0', 2) < 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Nominal debit/kredit tidak boleh negatif. Untuk membalik, pindahkan nilainya ke sisi seberang.',
                ]);
            }

            if (bccomp($debit, '0', 2) > 0 && bccomp($credit, '0', 2) > 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Satu baris hanya boleh debit ATAU kredit, tidak keduanya.',
                ]);
            }

            if (bccomp($debit, '0', 2) === 0 && bccomp($credit, '0', 2) === 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Baris jurnal harus punya nilai debit atau kredit.',
                ]);
            }

            $codeId = (int) ($row['cash_flow_code_id'] ?? 0) ?: null;
            if (! $requiresCashFlowCode) {
                $codeId = null;
            } elseif ($account->is_cash) {
                if ($codeId === null) {
                    throw ValidationException::withMessages([
                        'lines' => "Baris akun {$account->code} {$account->name} (Kas/Bank) wajib diisi Kode Arus Kas.",
                    ]);
                }
                if (! $activeCodes->has($codeId)) {
                    throw ValidationException::withMessages([
                        'lines' => 'Kode Arus Kas tidak valid atau tidak aktif.',
                    ]);
                }
            } elseif ($codeId !== null) {
                throw ValidationException::withMessages([
                    'lines' => "Kode Arus Kas hanya untuk baris akun Kas/Bank; hapus kode di baris {$account->code} {$account->name}.",
                ]);
            }

            $lines[] = [
                'account_id' => $accountId,
                'debit' => $debit,
                'credit' => $credit,
                'ref' => trim((string) ($row['ref'] ?? '')) ?: null,
                'description' => trim((string) ($row['description'] ?? '')) ?: null,
                'cash_flow_code_id' => $codeId,
            ];
        }

        if (count($lines) < 2) {
            throw ValidationException::withMessages([
                'lines' => 'Jurnal minimal 2 baris (double entry).',
            ]);
        }

        return $lines;
    }

    /**
     * Ubah input nominal menjadi string desimal 2 angka. Lebih dari 2 angka di belakang koma ditolak
     * (tidak dibulatkan diam-diam). Float dari kode internal dinormalkan dulu agar noise biner
     * (mis. 0.30000000000000004) tidak dianggap angka ke-3.
     */
    private function toMoneyString(mixed $value): string
    {
        if ($value === null || $value === '' || $value === false) {
            return '0.00';
        }

        $string = is_string($value) ? trim($value) : (string) $value;

        if (! preg_match('/^-?\d+(\.\d+)?$/', $string)) {
            if (! is_numeric($value)) {
                throw ValidationException::withMessages(['lines' => 'Nominal debit/kredit harus berupa angka.']);
            }
            $string = rtrim(rtrim(sprintf('%.8F', (float) $value), '0'), '.');
        } elseif (is_float($value)) {
            $string = rtrim(rtrim(sprintf('%.8F', $value), '0'), '.');
        }

        if (str_contains($string, '.') && strlen(explode('.', $string)[1]) > 2) {
            throw ValidationException::withMessages([
                'lines' => 'Nominal maksimal 2 angka di belakang koma (contoh 1500000.50).',
            ]);
        }

        return bcadd($string, '0', 2);
    }

    private function validateBalanced(array $lines): void
    {
        $debit = $credit = '0.00';
        foreach ($lines as $line) {
            $debit = bcadd($debit, $line['debit'], 2);
            $credit = bcadd($credit, $line['credit'], 2);
        }

        if (bccomp($debit, $credit, 2) !== 0) {
            throw ValidationException::withMessages([
                'lines' => sprintf('Jurnal tidak balance: debit %s vs kredit %s.', Money::format($debit), Money::format($credit)),
            ]);
        }
    }

    /**
     * @param  list<array{debit: string, credit: string}>  $lines
     */
    private function sumSide(array $lines, string $side): string
    {
        $total = '0.00';
        foreach ($lines as $line) {
            $total = bcadd($total, $line[$side], 2);
        }

        return $total;
    }
}
