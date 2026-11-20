<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>@yield('report-title') - {{ $data['companyName'] }}</title>
    <style>
@include('reports.pdf._styles')
@unless (View::hasSection('repeat-header'))
        @page { margin: 40px 38px 58px 38px; }
@endunless
    </style>
</head>
<body class="@yield('body-class')">
    {{-- Header berulang di tiap halaman hanya untuk laporan yang meminta (@section repeat-header); lainnya sekali di awal. --}}
    <div class="{{ View::hasSection('repeat-header') ? 'page-header' : 'report-header' }}">
        <p class="company">{{ $data['companyName'] }}</p>
        <p class="title">@yield('report-title')</p>
        <p class="subtitle">@yield('report-subtitle')</p>
    </div>
    <div class="page-footer">
        <span class="page-number"></span>
        @if (View::hasSection('repeat-header'))
            <div style="text-align: center; font-weight: bold;">{{ $data['companyName'] }}</div>
            <div>Tercetak pada {{ now()->format('d/m/Y - H:i') }}</div>
        @else
            <span>{{ $data['companyName'] }} &middot; Dicetak {{ now()->format('d/m/Y H:i') }} &middot; Sumber: jurnal berstatus approved</span>
        @endif
    </div>

    @yield('content')
</body>
</html>
