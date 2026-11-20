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
        <span>{{ $data['companyName'] }} &middot; Dicetak {{ now()->format('d/m/Y H:i') }} &middot; Sumber: jurnal berstatus approved</span>
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont('Helvetica');
            $pdf->page_text($pdf->get_width() - 110, $pdf->get_height() - 32, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 8, [0, 0, 0]);
        }
    </script>

    @yield('content')
</body>
</html>
