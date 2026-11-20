{{-- Gaya bersama dokumen PDF laporan: hitam-putih, huruf Helvetica (setara Arial), garis kotak, tabel tidak terpotong antarhalaman. --}}
@page { margin: 112px 38px 58px 38px; }
body { font-family: Helvetica, Arial, sans-serif; font-size: 10px; color: #000; background: #fff; }
body.mono { font-family: Helvetica, Arial, sans-serif; font-size: 11px; }
body.mono .page-header { border-bottom: 0; }
body.mono .page-header .company { font-family: Courier, monospace; font-size: 12px; font-weight: bold; text-transform: none; }
body.mono .page-header .title { font-size: 20px; margin-top: 4px; text-transform: none; }
body.mono .page-header .subtitle { font-family: Courier, monospace; font-size: 11px; margin-top: 4px; }
body.mono .page-footer { font-family: Courier, monospace; font-size: 9px; border-top: 1px solid #000; }
.ledger { border-collapse: separate; border-spacing: 8px 0; width: 100%; }
.ledger td, .ledger th { border: 0; padding: 4px 2px; }
.ledger th { border-bottom: 1px solid #000; font-size: 11px; }
.ledger .acct-title td { font-weight: bold; font-size: 12px; padding-top: 10px; padding-bottom: 4px; }
.ledger .opening td { font-weight: bold; }
.ledger .ledger-total td { font-weight: bold; padding-top: 6px; }
.ledger .amount { width: auto; }
.page-header { position: fixed; top: -92px; left: 0; right: 0; height: 80px; text-align: center; border-bottom: 1.5px solid #000; }
.page-header .company { font-size: 14px; font-weight: bold; margin: 0; text-transform: uppercase; }
.page-header .title { font-size: 12px; font-weight: bold; margin: 3px 0 0; text-transform: uppercase; }
.page-header .subtitle { font-size: 10px; margin: 2px 0 0; }
.page-number { position: absolute; right: 0; top: 4px; }
.page-number:before { content: "Halaman " counter(page); }
.report-header { text-align: center; border-bottom: 1.5px solid #000; padding-bottom: 6px; margin-bottom: 10px; }
.report-header .company { font-size: 14px; font-weight: bold; margin: 0; text-transform: uppercase; }
.report-header .title { font-size: 12px; font-weight: bold; margin: 3px 0 0; text-transform: uppercase; }
.report-header .subtitle { font-size: 10px; margin: 2px 0 0; }
.page-footer { position: fixed; bottom: -40px; left: 0; right: 0; height: 24px; border-top: 0.75px solid #000; font-size: 8px; padding-top: 4px; }
table { width: 100%; border-collapse: collapse; margin-bottom: 8px; page-break-inside: avoid; }
table.fx { table-layout: fixed; }
table.flow { page-break-inside: auto; }
tr { page-break-inside: avoid; }
td, th { border: 1px solid #000; padding: 3px 6px; vertical-align: top; }
th { text-align: left; font-weight: bold; }
.amount { text-align: right; white-space: nowrap; }
.fit { white-space: nowrap; width: 1%; }
.group-title td, .group-title th { font-weight: bold; border-bottom: 1.5px solid #000; }
.total-row td { font-weight: bold; border-top: 1.5px solid #000; }
.grand-total td { font-weight: bold; font-size: 11px; border-top: 2px solid #000; border-bottom: 2px solid #000; }
.code { font-size: 9px; }
.center { text-align: center; }
.middle { vertical-align: middle; }
.muted { font-style: italic; }
.indent1 { padding-left: 16px; }
.indent2 { padding-left: 28px; }
.resume th { text-align: center; font-size: 10px; border-bottom: 1.5px solid #000; }
.resume td { font-weight: bold; }
.equity-box { border: 1px solid #000; font-size: 11px; }
.equity-box td { border: 0; padding: 3px 8px; }
.eq-label { width: 55%; }
.equity-box .eq-sub { padding-left: 36px; }
.eq-inner, .eq-outer { width: 17%; text-align: right; white-space: nowrap; }
.eq-mark { width: 11%; text-align: left; }
.equity-box .eq-line { border-bottom: 1px solid #000; }
.equity-box .eq-gap { height: 12px; padding: 0; }
.note { font-size: 8.5px; margin: 4px 0 8px; }
.sign { margin-top: 20px; width: 100%; page-break-inside: avoid; }
.sign td { border: 0; text-align: center; vertical-align: top; padding-top: 4px; }
.sign .name { font-weight: bold; text-decoration: underline; }
.sign .pos { font-size: 9px; }
