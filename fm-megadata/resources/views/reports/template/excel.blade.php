@php
    // Excel: angka mentah (string desimal) agar bisa dihitung di spreadsheet; negatif tetap bertanda minus.
    $money = fn ($v) => \App\Support\Money::normalize($v);
    $excel = true;
@endphp
<table>
    <tr><td><strong>{{ $companyName }}</strong></td></tr>
    <tr><td><strong>{{ $reportTitle }}</strong></td></tr>
    <tr><td>{{ $subtitle }}</td></tr>
    <tr><td></td></tr>
</table>
@include('reports.template._'.$reportView)
