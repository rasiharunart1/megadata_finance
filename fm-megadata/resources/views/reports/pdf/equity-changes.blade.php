@extends('reports.pdf.layout')
@php($months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
@php($fmt = fn ($v) => number_format($v, 2, ',', '.'))

@section('report-title', 'Laporan Perubahan Modal')
@section('report-subtitle')Per {{ \Carbon\Carbon::create($data['year'], $data['month'], 1)->endOfMonth()->format('d') }} {{ $months[$data['month']] }} {{ $data['year'] }}@endsection

@section('content')
    {{-- Susunan mengikuti format baku: kolom dalam untuk komponen, kolom luar untuk total. --}}
    <table class="equity-box">
        <tr>
            <td class="eq-label"><strong>MODAL AWAL</strong></td>
            <td class="eq-inner"></td>
            <td class="eq-outer"><strong>{{ $fmt($data['openingEquity']) }}</strong></td>
            <td class="eq-mark"></td>
        </tr>
        <tr><td colspan="4" class="eq-gap"></td></tr>
        <tr>
            <td class="eq-label"><strong>PENAMBAHAN</strong></td>
            <td class="eq-inner"></td><td class="eq-outer"></td><td class="eq-mark"></td>
        </tr>
        <tr>
            <td class="eq-label eq-sub">LABA / (RUGI) NETTO</td>
            <td class="eq-inner">{{ $fmt($data['netProfit']) }}</td>
            <td class="eq-outer"></td><td class="eq-mark"></td>
        </tr>
        @if (abs($data['otherAdditions']) > 0.005)
            <tr>
                <td class="eq-label eq-sub">PENAMBAHAN / (PENGURANGAN) MODAL LAINNYA</td>
                <td class="eq-inner">{{ $fmt($data['otherAdditions']) }}</td>
                <td class="eq-outer"></td><td class="eq-mark"></td>
            </tr>
        @endif
        <tr>
            <td class="eq-label"><strong>PRIVE</strong></td>
            <td class="eq-inner eq-line">{{ $fmt($data['drawings']) }}</td>
            <td class="eq-outer"></td>
            <td class="eq-mark">(-)</td>
        </tr>
        <tr>
            <td class="eq-label eq-sub">TOTAL PENAMBAHAN</td>
            <td class="eq-inner"></td>
            <td class="eq-outer eq-line">{{ $fmt($data['totalAddition']) }}</td>
            <td class="eq-mark">(+)</td>
        </tr>
        <tr><td colspan="4" class="eq-gap"></td></tr>
        <tr>
            <td class="eq-label"><strong>MODAL AKHIR</strong></td>
            <td class="eq-inner"></td>
            <td class="eq-outer"><strong>{{ $fmt($data['closingEquity']) }}</strong></td>
            <td class="eq-mark"></td>
        </tr>
    </table>

@include('reports.pdf._signature')
@endsection
