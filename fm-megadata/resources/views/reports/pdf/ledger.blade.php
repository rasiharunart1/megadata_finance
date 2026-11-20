@extends('reports.pdf.layout')
@php($months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'])
@php($fmtDate = fn ($d) => \Carbon\Carbon::parse($d)->format('d').' '.$months[(int) \Carbon\Carbon::parse($d)->format('n')].' '.\Carbon\Carbon::parse($d)->format('Y'))

@section('body-class', 'mono')
@section('repeat-header', '1')
@section('report-title', 'Rincian Buku Besar')
@section('report-subtitle')Dari {{ $fmtDate($data['from']) }} s/d {{ $fmtDate($data['to']) }}@endsection

@section('content')
    @forelse ($data['sections'] as $section)
        <table class="fx"><colgroup><col style="width: 11%"><col style="width: 13%"><col style="width: 28%"><col style="width: 16%"><col style="width: 16%"><col style="width: 16%"></colgroup>
            <tr class="group-title"><td colspan="6" style="font-size: 10.5px;">{{ $section->account->code }} - {{ $section->account->name }}</td></tr>
            <tr>
                <th class="fit">Tanggal</th>
                <th class="fit">Tipe Transaksi</th>
                <th>Keterangan</th>
                <th class="amount">Debit</th>
                <th class="amount">Kredit</th>
                <th class="amount">Saldo Akhir</th>
            </tr>
            <tr>
                <td class="fit">{{ $fmtDate(\Carbon\Carbon::parse($data['from'])->subDay()) }}</td>
                <td></td>
                <td>Saldo awal</td>
                <td class="amount"></td>
                <td class="amount"></td>
                <td class="amount">{{ number_format($section->opening, 2, ',', '.') }}</td>
            </tr>
            @foreach ($section->rows as $row)
                <tr>
                    <td class="fit">{{ $fmtDate($row->date) }}</td>
                    <td class="fit">{{ $row->type_label }}</td>
                    <td>{{ $row->description }}</td>
                    <td class="amount">{{ $row->debit > 0 ? number_format($row->debit, 2, ',', '.') : '' }}</td>
                    <td class="amount">{{ $row->credit > 0 ? number_format($row->credit, 2, ',', '.') : '' }}</td>
                    <td class="amount">{{ number_format($row->balance, 2, ',', '.') }}</td>
                </tr>
            @endforeach
            @if ($section->rows->isNotEmpty())
                <tr class="total-row">
                    <td colspan="3" style="text-align: right">Total Mutasi</td>
                    <td class="amount">{{ number_format($section->total_debit, 2, ',', '.') }}</td>
                    <td class="amount">{{ number_format($section->total_credit, 2, ',', '.') }}</td>
                    <td class="amount">{{ number_format($section->closing, 2, ',', '.') }}</td>
                </tr>
            @endif
        </table>
    @empty
        <p>Tidak ada mutasi atau saldo pada rentang tanggal ini.</p>
    @endforelse
@endsection
