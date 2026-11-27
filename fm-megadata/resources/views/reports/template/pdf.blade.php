@php
    $money = fn ($v) => \App\Support\Money::format($v);
    $excel = false;
    $data = ['signatories' => $signatories, 'companyCity' => $companyCity];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle }} - {{ $companyName }}</title>
    <style>
@include('reports.pdf._styles')
        @page { margin: 40px 38px 58px 38px; }
        .table-fin { width: 100%; border-collapse: collapse; }
        .table-fin td, .table-fin th { border: 0; border-bottom: 0.5px solid #999; padding: 3px 6px; }
        .num { text-align: right; white-space: nowrap; }
        .group-head td { font-weight: bold; padding-top: 8px; border-bottom: 1px solid #000; }
        .subtotal td { font-weight: bold; border-top: 1px solid #000; }
        .grand td { font-weight: bold; border-top: 1.5px solid #000; border-bottom: 1.5px solid #000; }
        .status-ok { font-weight: bold; }
        .status-bad { font-weight: bold; text-decoration: underline; }
        .indent { padding-left: 14px; }
        .sign { margin-top: 24px; }
        .sign td { border: 0; text-align: center; }
    </style>
</head>
<body>
    <div class="report-header">
        <p class="company">{{ $companyName }}</p>
        <p class="title">{{ $reportTitle }}</p>
        <p class="subtitle">{{ $subtitle }}</p>
    </div>
    <div class="page-footer">
        <span class="page-number"></span>
        <span>{{ $companyName }} &middot; Dicetak {{ now()->format('d/m/Y H:i') }} &middot; Sumber: jurnal berstatus approved</span>
    </div>

    @include('reports.template._'.$reportView)

    @if ($reportKey !== 'general-ledger')
        @include('reports.pdf._signature')
    @endif
</body>
</html>
