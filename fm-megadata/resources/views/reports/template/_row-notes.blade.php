{{-- Catatan laporan per akun (accounts.report_note) dan penanda saldo tidak wajar. --}}
@if (! empty($row['report_note']))
    <span class="block text-xs text-muted-foreground italic">{{ $row['report_note'] }}</span>
@endif
@if (! empty($row['abnormal']) && ! $excel)
    <span class="badge-rejected text-[10px]" title="Saldo berlawanan dengan saldo normal akun">Saldo tidak wajar</span>
@endif
