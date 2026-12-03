<x-app-layout :title="$reportTitle">
    @php
        $money = fn ($v) => \App\Support\Money::format($v);
        $excel = false;
        $links = true;
        $query = request()->except('format');
        $months = \App\Support\IndoDate::MONTHS;
        $yearOptions = collect($years ?? [])->push(now()->year)->when(isset($filter), fn ($c) => $c->push($filter->year))->unique()->sortDesc()->values();
    @endphp
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="page-title">{{ $reportTitle }}</h1>
                <p class="text-sm text-muted-foreground mt-0.5">{{ $subtitle }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('reports.export', ['report' => $reportKey, 'format' => 'pdf'] + $query) }}" class="btn-secondary text-xs">Cetak PDF</a>
                <a href="{{ route('reports.export', ['report' => $reportKey, 'format' => 'xlsx'] + $query) }}" class="btn-secondary text-xs">Export Excel</a>
            </div>
        </div>

        <div class="card p-4">
            <form method="GET" action="{{ route('reports.'.$reportKey) }}" class="flex flex-wrap items-end gap-3">
                @if ($reportKey === 'general-ledger')
                    <div>
                        <label class="label" for="account_id">Akun</label>
                        <select id="account_id" name="account_id" class="input !w-72" onchange="this.form.requestSubmit()">
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}" @selected($report && $report['account']->id === $acc->id)>{{ $acc->code }} - {{ $acc->name }}{{ $acc->is_active ? '' : ' (nonaktif)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="from">Dari bulan</label>
                        <input id="from" type="month" name="from" value="{{ $fromMonth }}" class="input">
                    </div>
                    <div>
                        <label class="label" for="to">Sampai bulan</label>
                        <input id="to" type="month" name="to" value="{{ $toMonth }}" class="input">
                    </div>
                @else
                    <div>
                        <label class="label" for="year">Tahun Buku</label>
                        <select id="year" name="year" class="input !w-28">
                            @foreach ($yearOptions as $y)
                                <option value="{{ $y }}" @selected($filter->year === (int) $y)>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="mode">Mode</label>
                        <select id="mode" name="mode" class="input !w-36">
                            <option value="monthly" @selected(! $filter->isYearly())>Bulanan</option>
                            <option value="yearly" @selected($filter->isYearly())>Tahunan</option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="month">Bulan</label>
                        <select id="month" name="month" class="input !w-40">
                            @foreach ($months as $number => $name)
                                <option value="{{ $number }}" @selected($filter->month === $number)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="btn-primary">Tampilkan</button>
            </form>
            @if (isset($filter) && $filter->isYearly())
                <p class="text-xs text-muted-foreground mt-2">Mode Tahunan: 1 Januari s.d. 31 Desember {{ $filter->year }}. Pilihan bulan diabaikan.</p>
            @endif
        </div>

        @if ($reportKey === 'general-ledger' && $report)
            <x-unclosed-year-warning :carry="$report['carryForward']" />
        @endif

        <div class="card p-5 sm:p-6 overflow-x-auto">
            <div class="text-center mb-4">
                <p class="font-semibold text-foreground uppercase">{{ $companyName }}</p>
                <p class="font-semibold text-foreground">{{ $reportTitle }}</p>
                <p class="text-sm text-muted-foreground">{{ $subtitle }}</p>
            </div>
            @include('reports.template._'.$reportView)

            @if ($reportKey !== 'general-ledger')
                @php($approver = $signatories['approvers']->first())
                @php($maker = $signatories['makers']->first())
                @if ($approver || $maker)
                    <div class="grid grid-cols-2 gap-6 text-center text-sm mt-10" data-testid="signatures">
                        <div>Menyetujui,<div class="h-14"></div><span class="font-semibold underline">{{ $approver?->name ?? '________________' }}</span><br><span class="text-muted-foreground">{{ $approver?->position }}</span></div>
                        <div>Dibuat oleh,<div class="h-14"></div><span class="font-semibold underline">{{ $maker?->name ?? '________________' }}</span><br><span class="text-muted-foreground">{{ $maker?->position }}</span></div>
                    </div>
                @endif
            @endif
        </div>

        @if ($reportKey === 'cash-flow' && isset($projection))
            @include('reports.template._cash-projection')
        @endif
    </div>
</x-app-layout>
