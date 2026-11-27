<x-app-layout title="Saldo Awal">
    @php($canEdit = $editable && auth()->user()->isAdmin())
    @php($money = fn ($v) => \App\Support\Money::format($v))
    <div class="space-y-4">
        <div>
            <h2 class="text-xl font-semibold text-foreground tracking-tight">Saldo Awal</h2>
            <p class="text-sm text-muted-foreground">Saldo setiap akun pada awal pembukuan. Total sisi Debit harus sama dengan total sisi Kredit.</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="card p-4">
                <p class="text-xs text-muted-foreground">Total Debit</p>
                <p class="text-lg font-semibold font-mono">{{ $money($summary['debit']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs text-muted-foreground">Total Kredit</p>
                <p class="text-lg font-semibold font-mono">{{ $money($summary['credit']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs text-muted-foreground">Status</p>
                @if ($summary['balanced'])
                    <p class="mt-1"><span class="badge-approved">BALANCE</span></p>
                @else
                    <p class="mt-1"><span class="badge-rejected">CEK ULANG</span> <span class="font-mono text-sm">selisih {{ $money(ltrim($summary['difference'], '-')) }}</span></p>
                @endif
            </div>
        </div>

        @unless ($summary['balanced'])
            @php($absorbedSide = bccomp($summary['difference'], '0', 2) > 0 ? 'kredit' : 'debit')
            <div class="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200" role="alert">
                <strong>Saldo awal tidak seimbang.</strong>
                Selisih {{ $money(ltrim($summary['difference'], '-')) }} sementara dicatat sebagai saldo awal
                <strong>{{ $retained?->name ?? 'Laba Ditahan' }}</strong> (sisi {{ $absorbedSide }}) supaya Neraca tetap seimbang.
                Bila perusahaan memang punya laba ditahan sebesar itu, angka ini benar. Bila tidak, periksa lagi saldo awal akun di bawah,
                misalnya Kas 1.000.000 tetapi Modal Awal belum diisi.
            </div>
        @endunless

        @unless ($editable)
            <div class="rounded-md border border-border bg-muted p-4 text-sm text-muted-foreground">
                Saldo awal terkunci karena sudah ada periode yang ditutup. Koreksi lewat jurnal penyesuaian atau buka kembali periode terkait.
            </div>
        @endunless

        <form method="POST" action="{{ route('opening-balances.update') }}" class="card p-0 overflow-hidden">
            @csrf
            @method('PUT')
            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="text-left">Kode</th>
                            <th class="text-left">Nama Akun</th>
                            <th class="text-left">Tipe Akun</th>
                            <th class="text-center">Saldo Normal</th>
                            <th class="text-right">Saldo Awal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($accounts as $account)
                            <tr>
                                <td class="font-mono font-medium text-primary">{{ $account->code }}</td>
                                <td class="text-foreground">{{ $account->name }}</td>
                                <td class="text-muted-foreground">{{ $account->typeLabel() }}</td>
                                <td class="text-center">{{ $account->normal_balance === 'D' ? 'Debit' : 'Kredit' }}{{ $account->is_contra ? ' (kontra)' : '' }}</td>
                                <td class="text-right">
                                    @if ($canEdit && ! $account->is_retained_earnings)
                                        <input type="text" name="balances[{{ $account->id }}]" value="{{ old('balances.'.$account->id, (string) $account->opening_balance) }}"
                                               data-money data-money-negative class="input font-mono text-right !w-48 ml-auto" aria-label="Saldo awal {{ $account->name }}">
                                        @error('balances.'.$account->id) <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                                    @else
                                        <span class="font-mono">{{ $money($account->opening_balance) }}</span>
                                        @if ($account->is_retained_earnings)
                                            <p class="text-xs text-muted-foreground">dihitung otomatis (penyeimbang)</p>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted-foreground py-10">
                                    Belum ada akun. Buat dulu di <a href="{{ route('accounts.index') }}" class="text-primary underline">Chart of Accounts</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($canEdit && $accounts->isNotEmpty())
                <div class="flex items-center justify-between gap-3 border-t border-border p-4">
                    <p class="text-xs text-muted-foreground">Angka negatif berarti saldo di sisi kebalikan saldo normal.</p>
                    <button type="submit" class="btn-primary">Simpan Saldo Awal</button>
                </div>
            @endif
        </form>
    </div>
</x-app-layout>
