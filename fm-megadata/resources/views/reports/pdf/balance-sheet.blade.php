@extends('reports.pdf.layout')
@php($months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
@php($money = fn ($v) => number_format(abs($v), 2, ',', '.'))
{{-- Nilai bersih diletakkan di kolom sisi normalnya; nilai berlawanan (mis. akumulasi penyusutan) pindah ke kolom seberang. --}}
@php($side = fn (float $v, string $natural) => ($v >= 0) === ($natural === 'D') ? 'D' : 'K')
@php($totalPasiva = $data['totalLiabilities'] + $data['totalEquity'])
@php($sections = [
    ['ASET LANCAR', $data['assets']->where('category', 'aset_lancar'), 'D', 'Total Aset Lancar', null],
    ['ASET TIDAK LANCAR', $data['assets']->where('category', 'aset_tidak_lancar'), 'D', 'Total Aset Tidak Lancar', 'TOTAL AKTIVA'],
    ['HUTANG', $data['liabilities'], 'K', 'Total Hutang', null],
    ['EKUITAS', $data['equityAccounts'], 'K', 'Total Ekuitas', 'TOTAL PASIVA'],
])

@section('report-title', 'Laporan Posisi Keuangan (Neraca)')
@section('report-subtitle')Posisi per {{ \Carbon\Carbon::create($data['year'], $data['month'], 1)->endOfMonth()->format('d') }} {{ $months[$data['month']] }} {{ $data['year'] }}@endsection

@section('content')
    @foreach ($sections as [$title, $rows, $natural, $totalLabel, $grandLabel])
        @php($sum = $title === 'EKUITAS' ? (float) $data['totalEquity'] : (float) $rows->sum('balance'))
        <table class="fx"><colgroup><col style="width: 60%"><col style="width: 20%"><col style="width: 20%"></colgroup>
            <tr class="group-title"><td>{{ $title }}</td><td class="amount center">Debit</td><td class="amount center">Kredit</td></tr>
            @foreach ($rows as $row)
                <tr>
                    <td class="indent1"><span class="code">{{ $row->code }}</span> {{ $row->name }}</td>
                    <td class="amount">{{ $side($row->balance, $natural) === 'D' ? $money($row->balance) : '' }}</td>
                    <td class="amount">{{ $side($row->balance, $natural) === 'K' ? $money($row->balance) : '' }}</td>
                </tr>
            @endforeach
            @if ($title === 'EKUITAS')
                <tr>
                    <td class="indent1">Laba / Rugi Tahun Berjalan</td>
                    <td class="amount">{{ $side($data['retainedEarnings'], 'K') === 'D' ? $money($data['retainedEarnings']) : '' }}</td>
                    <td class="amount">{{ $side($data['retainedEarnings'], 'K') === 'K' ? $money($data['retainedEarnings']) : '' }}</td>
                </tr>
            @elseif ($rows->isEmpty())
                <tr><td class="indent1 muted">Tidak ada saldo</td><td class="amount"></td><td class="amount"></td></tr>
            @endif
            <tr class="total-row">
                <td class="indent1">{{ $totalLabel }}</td>
                <td class="amount">{{ $side($sum, $natural) === 'D' ? $money($sum) : '' }}</td>
                <td class="amount">{{ $side($sum, $natural) === 'K' ? $money($sum) : '' }}</td>
            </tr>
        </table>

        @if ($grandLabel)
            @php($grand = $grandLabel === 'TOTAL AKTIVA' ? (float) $data['totalAssets'] : (float) $totalPasiva)
            @php($grandNatural = $grandLabel === 'TOTAL AKTIVA' ? 'D' : 'K')
            <table class="fx"><colgroup><col style="width: 60%"><col style="width: 20%"><col style="width: 20%"></colgroup>
                <tr class="grand-total">
                    <td>{{ $grandLabel }}</td>
                    <td class="amount">{{ $side($grand, $grandNatural) === 'D' ? $money($grand) : '' }}</td>
                    <td class="amount">{{ $side($grand, $grandNatural) === 'K' ? $money($grand) : '' }}</td>
                </tr>
            </table>
        @endif
    @endforeach

    <table class="resume">
        <tr><th colspan="2">RESUME AKHIR</th></tr>
        <tr><td>TOTAL AKTIVA</td><td class="amount">{{ number_format($data['totalAssets'], 2, ',', '.') }}</td></tr>
        <tr><td>TOTAL PASIVA</td><td class="amount">{{ number_format($totalPasiva, 2, ',', '.') }}</td></tr>
        <tr class="grand-total"><td>SELISIH</td><td class="amount">{{ number_format($data['totalAssets'] - $totalPasiva, 2, ',', '.') }}</td></tr>
    </table>

@include('reports.pdf._signature')
@endsection
