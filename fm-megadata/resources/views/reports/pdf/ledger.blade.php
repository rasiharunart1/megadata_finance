@extends('reports.pdf.layout')
@php($months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'])
@php($fmtDate = fn ($d) => \Carbon\Carbon::parse($d)->format('d').' '.$months[(int) \Carbon\Carbon::parse($d)->format('n')].' '.\Carbon\Carbon::parse($d)->format('Y'))

@section('body-class', 'mono')
@section('repeat-header', '1')
@section('report-title', 'Rincian Buku Besar')
@section('report-subtitle')Dari {{ $fmtDate($data['from']) }} s/d {{ $fmtDate($data['to']) }}@endsection

@section('content')
    @if ($data['sections']->isEmpty())
        <p>Tidak ada mutasi atau saldo pada rentang tanggal ini.</p>
    @else
        {{-- Satu tabel berlanjut: judul kolom (thead) hanya sekali dan diulang otomatis di tiap halaman; tiap akun menjadi baris judul tebal. --}}
        <table class="fx flow ledger">
            <colgroup><col style="width: 11%"><col style="width: 15%"><col style="width: 31%"><col style="width: 14%"><col style="width: 13%"><col style="width: 16%"></colgroup>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Tipe Transaksi</th>
                    <th>Keterangan</th>
                    <th class="amount">Debit</th>
                    <th class="amount">Kredit</th>
                    <th class="amount">Saldo Akhir</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['sections'] as $section)
                    <tr class="acct-title"><td colspan="6">{{ $section->account->code }} - {{ $section->account->name }}</td></tr>
                    <tr>
                        <td>{{ $fmtDate(\Carbon\Carbon::parse($data['from'])->subDay()) }}</td>
                        <td></td>
                        <td>Saldo per {{ $fmtDate(\Carbon\Carbon::parse($data['from'])->subDay()) }}</td>
                        <td class="amount"></td>
                        <td class="amount"></td>
                        <td class="amount">{{ number_format($section->opening, 2, ',', '.') }}</td>
                    </tr>
                    @foreach ($section->rows as $row)
                        <tr>
                            <td>{{ $fmtDate($row->date) }}</td>
                            <td>{{ $row->type_label }}</td>
                            <td>{{ $row->description }}</td>
                            <td class="amount">{{ number_format($row->debit, 2, ',', '.') }}</td>
                            <td class="amount">{{ number_format($row->credit, 2, ',', '.') }}</td>
                            <td class="amount">{{ number_format($row->balance, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    @if ($section->rows->isNotEmpty())
                        <tr class="ledger-total">
                            <td colspan="3" style="text-align: right">Total Mutasi</td>
                            <td class="amount">{{ number_format($section->total_debit, 2, ',', '.') }}</td>
                            <td class="amount">{{ number_format($section->total_credit, 2, ',', '.') }}</td>
                            <td class="amount">{{ number_format($section->closing, 2, ',', '.') }}</td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
