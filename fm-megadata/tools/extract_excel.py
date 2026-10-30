"""Ekstraksi data Excel -> JSON untuk seeder fm-megadata.

Sumber : DESEMBER 2025 NERACA LABA RUGI PUSKO ISP.xlsx VERSI BUMDES.xlsx
Output : fm-megadata/database/seeders/json/*.json

Pemetaan sheet:
  CoA                   -> accounts.json + opening_balances_2023.json (saldo Juli 2023)
  Jurnal                -> journals_2023.json (142 transaksi Ags-Sep 2023)
  NERACA DISESUAIKAN    -> opening_balances_2025.json (saldo per 31 Okt 2025, kolom F)
  LABA RUGI DISESUAIKAN -> opening_balances_2025.json (akun leaf 4-x/5-x/6-x/7-x/8-x/9-x)
  JURNAL PUSKO          -> adjustments_2025.json (kolom E/F = jurnal penyesuaian Okt 2025)
                           (kolom C/D = mutasi sistem, informasional, tidak di-seed)

Jalankan: python tools/extract_excel.py
"""
import json
import os
import re
from decimal import Decimal, ROUND_HALF_UP

import openpyxl

BASE = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))  # fm-megadata
XLSX = os.path.join(BASE, os.pardir, 'DESEMBER 2025 NERACA LABA RUGI PUSKO ISP.xlsx VERSI BUMDES.xlsx')
OUT_DIR = os.path.join(BASE, 'database', 'seeders', 'json')

CATEGORY = {
    '1': 'aset', '2': 'hutang', '3': 'ekuitas', '4': 'pendapatan',
    '5': 'biaya_produksi', '6': 'biaya_operasional', '7': 'pendapatan_lain',
    '8': 'beban_lain', '9': 'beban_bhp_uso',
}
# D/K akumulasi penyusutan/amortisasi di CoA salah tertulis 'D';
# NERACA DISESUAIKAN & JURNAL PUSKO membuktikan kontra-aset (K) dan
# dengan koreksi ini saldo Juli 2023 balance sempurna.
AKUMULASI = {'1-10751', '1-10752', '1-10754', '1-10755', '1-10757', '1-10759', '1-10760'}
PLUG = '3-31999'  # akun penyeimbang migrasi

# Akun dipakai di sheet 2025 tapi tidak ada di CoA
NEW_ACCOUNTS = [
    ('1-10008', 'BSI', 'aset', 'D'),
    ('1-10009', 'PERMATA BANK 9857053300', 'aset', 'D'),
    ('1-10010', 'BNI', 'aset', 'D'),
    ('1-10101', 'Piutang Belum Ditagih', 'aset', 'D'),
    ('6-60215', 'Denda', 'biaya_operasional', 'D'),
]

TAX_RATES = [
    {'name': 'PPN', 'rate': 0.11, 'effective_from': '2022-04-01'},
    {'name': 'BHP USO', 'rate': 0.0175, 'effective_from': '2023-01-01'},
    {'name': 'USO', 'rate': 0.005, 'effective_from': '2023-01-01'},
]

VENDORS = [
    {'name': 'Metro', 'type': 'upstream', 'payable_account': '2-20102'},
    {'name': 'Upstream', 'type': 'upstream', 'payable_account': '2-20103'},
    {'name': 'NAP', 'type': 'upstream', 'payable_account': '2-20101'},
    {'name': 'IFORTE', 'type': 'upstream', 'payable_account': None},
    {'name': 'NTT', 'type': 'upstream', 'payable_account': None},
    {'name': 'Barista', 'type': 'lainnya', 'payable_account': None},
]


def r2(v):
    if v is None or v == '':
        return None
    return float(Decimal(str(v)).quantize(Decimal('0.01'), rounding=ROUND_HALF_UP))


def s(v):
    return str(v).strip() if v is not None else None


def dump(name, data):
    path = os.path.join(OUT_DIR, name)
    with open(path, 'w', encoding='utf-8') as fh:
        json.dump(data, fh, ensure_ascii=False, indent=2)
    print(f"  -> {name}: {len(data)} entri")


def main():
    os.makedirs(OUT_DIR, exist_ok=True)
    wb = openpyxl.load_workbook(os.path.abspath(XLSX), data_only=True)
    report = []

    # ================= 1. CoA -> master akun =================
    coa = wb['CoA']
    accounts = {}
    for row in range(4, 149):
        code = s(coa.cell(row=row, column=2).value)
        name = s(coa.cell(row=row, column=3).value)
        if not code and not name:
            continue
        assert code, f"CoA r{row}: baris bernama tanpa kode: {name!r}"
        dk = s(coa.cell(row=row, column=5).value)
        if code in AKUMULASI and dk == 'D':
            dk = 'K'
            report.append(f"KOREKSI D/K {code} {name}: D -> K (kontra-aset)")
        accounts[code] = {
            'code': code,
            'name': name,
            'category': CATEGORY[code[0]],
            'normal_balance': dk,
            'parent_code': code.rsplit('.', 1)[0] if '.' in code else None,
            'saldo_2023': r2(coa.cell(row=row, column=6).value),
        }
    for code, name, cat, dk in NEW_ACCOUNTS:
        accounts[code] = {'code': code, 'name': name, 'category': cat,
                          'normal_balance': dk, 'parent_code': None, 'saldo_2023': None}
        report.append(f"Akun baru (dipakai 2025, tidak ada di CoA): {code} {name}")
    accounts[PLUG] = {'code': PLUG, 'name': 'Selisih Migrasi Data Excel',
                      'category': 'ekuitas', 'normal_balance': 'K',
                      'parent_code': None, 'saldo_2023': None}

    # ================= 2. NERACA DISESUAIKAN -> opening 2025 (NR) =================
    nr = wb['NERACA DISESUAIKAN']
    ob25 = {}
    nr_names = {}
    for row in range(6, 59):
        code = s(nr.cell(row=row, column=2).value)
        name = s(nr.cell(row=row, column=3).value)
        if not code:
            if name:
                f = r2(nr.cell(row=row, column=6).value)
                report.append(f"NR r{row} '{name}': baris informasional, TIDAK di-seed (F={f})")
            continue
        dk = s(nr.cell(row=row, column=5).value)
        f = r2(nr.cell(row=row, column=6).value)
        nr_names[code] = name
        if f is None or f == 0:
            continue
        ob25[code] = f if dk == 'D' else -f

    # ================= 3. LABA RUGI DISESUAIKAN -> opening 2025 (LR leaf) =================
    lr = wb['LABA RUGI DISESUAIKAN']
    lr_names = {}
    current = None  # [code, dk, f, children]

    def flush():
        nonlocal current
        if current is None:
            return
        code, dk, f, children = current
        if children:
            coa_children = {}
            for a in accounts.values():
                if a['parent_code'] == code:
                    coa_children.setdefault(a['name'].lower(), a['code'])
            idx = 1
            for ch in children:
                key = ch['name'].lower()
                if key in coa_children:
                    target = coa_children[key]
                else:
                    while f"{code}.{idx}" in accounts:
                        idx += 1
                    target = f"{code}.{idx}"
                    accounts[target] = {
                        'code': target, 'name': ch['name'],
                        'category': CATEGORY[code[0]],
                        'normal_balance': ch['dk'] or dk,
                        'parent_code': code, 'saldo_2023': None,
                    }
                    report.append(f"Akun baru (sub-baris LR DISESUAIKAN): {target} {ch['name']}")
                    idx += 1
                bal = ch['f'] or 0
                if bal == 0:
                    continue
                signed = bal if (ch['dk'] or dk) == 'D' else -bal
                ob25[target] = ob25.get(target, 0) + signed
        elif f is not None and f != 0:
            ob25[code] = f if dk == 'D' else -f
        current = None

    for row in range(6, 150):
        b = s(lr.cell(row=row, column=2).value)
        c = s(lr.cell(row=row, column=3).value)
        e = s(lr.cell(row=row, column=5).value)
        f = r2(lr.cell(row=row, column=6).value)
        if b is None and c is None:
            continue  # kosong / subtotal
        if b is not None and b.lower() == 'total':
            continue
        if c and c.strip().lower() == 'laba/rugi':
            continue  # baris total (= -Pendapatan Periode ini), bukan akun
        if b is not None:
            flush()
            current = [b, e, f, []]
            lr_names[b] = c
        else:
            current[3].append({'name': c, 'dk': e, 'f': f})
    flush()

    # ================= 4. JURNAL PUSKO -> penyesuaian + mutasi sistem =================
    jp = wb['JURNAL PUSKO']
    adjustments = []
    puso_names = {}
    last_parent = None

    def jp_child_code(parent, name):
        """Kode untuk sub-baris JURNAL PUSKO tanpa kode (mis. 'Biaya Putus Kontrak')."""
        existing = {}
        for a in accounts.values():
            if a['parent_code'] == parent:
                existing.setdefault(a['name'].lower(), a['code'])
        key = (name or '').lower()
        if key in existing:
            return existing[key]
        idx = 1
        while f"{parent}.{idx}" in accounts:
            idx += 1
        code = f"{parent}.{idx}"
        accounts[code] = {'code': code, 'name': name, 'category': CATEGORY[parent[0]],
                          'normal_balance': 'D', 'parent_code': parent, 'saldo_2023': None}
        report.append(f"Akun baru (sub-baris JURNAL PUSKO): {code} {name}")
        return code

    for row in range(8, 162):
        code = s(jp.cell(row=row, column=1).value)
        name = s(jp.cell(row=row, column=2).value)
        c = r2(jp.cell(row=row, column=3).value) or 0
        d = r2(jp.cell(row=row, column=4).value) or 0
        e = r2(jp.cell(row=row, column=5).value)
        f = r2(jp.cell(row=row, column=6).value)
        if not code:
            # Sub-baris tanpa kode: hanya relevan bila ada mutasi sistem (C/D).
            # E/F selalu 0 pada baris ini, jadi tidak memengaruhi jurnal penyesuaian.
            if c == 0 and d == 0 and not e and not f:
                continue
            if last_parent is None:
                report.append(f"JURNAL PUSKO r{row} '{name}': tanpa kode & tanpa induk, dilewati")
                continue
            code = jp_child_code(last_parent, name)
        else:
            last_parent = code.rsplit('.', 1)[0] if '.' in code else code
        puso_names[code] = name
        adjustments.append({
            'code': code, 'name': name,
            'debit': e or 0, 'credit': f or 0,
            'system_debit': c, 'system_credit': d,
        })

    # ================= 5. Resolusi nama terbaru (NR > LR > PUSKO > CoA) =================
    for code, acc in accounts.items():
        new_name = nr_names.get(code) or lr_names.get(code) or puso_names.get(code)
        if new_name and new_name != acc['name']:
            report.append(f"Nama akun {code}: {acc['name']!r} -> {new_name!r} (nama terbaru)")
            acc['name'] = new_name

    # ================= 6. Jurnal 2023 (142 transaksi) =================
    j = wb['Jurnal']
    date_re = re.compile(r'TGL\s*(\d{1,2})\s*/\s*(\d{1,2})\s*/\s*(\d{4})', re.IGNORECASE)
    journals = []
    buf, date_buf, last_date = [], None, None
    no_date, zero_lines, mismatches = 0, 0, []
    for row in range(5, 1325):
        cs = s(j.cell(row=row, column=3).value)
        if cs == 'Total':
            tg = r2(j.cell(row=row, column=7).value) or 0
            th = r2(j.cell(row=row, column=8).value) or 0
            if buf:
                sd = round(sum(l['debit'] for l in buf), 2)
                sc = round(sum(l['credit'] for l in buf), 2)
                if abs(sd - tg) > 0.01 or abs(sc - th) > 0.01:
                    mismatches.append(f"r{row}: Total Excel {tg}/{th} != jumlah baris {sd}/{sc}")
                if abs(sd - sc) > 0.01:
                    mismatches.append(f"r{row}: transaksi tidak balance {sd}/{sc}")
                date = date_buf or last_date or '2023-08-01'
                if date_buf is None:
                    no_date += 1
                journals.append({
                    'journal_no': f"J-2023-{len(journals) + 1:04d}",
                    'date': date,
                    'description': (buf[0]['description'] or '')[:255],
                    'lines': buf,
                })
                last_date = date
            buf, date_buf = [], None
            continue
        if not cs:
            continue
        e = s(j.cell(row=row, column=5).value)
        g = r2(j.cell(row=row, column=7).value) or 0
        h = r2(j.cell(row=row, column=8).value) or 0
        if g == 0 and h == 0:
            zero_lines += 1
        if date_buf is None and e:
            m = date_re.search(e)
            if m:
                dd, mm, yy = int(m.group(1)), int(m.group(2)), int(m.group(3))
                date_buf = f"{yy:04d}-{mm:02d}-{dd:02d}"
        buf.append({'code': cs, 'description': e, 'debit': g, 'credit': h})

    # ================= 7. Opening 2023 (CoA Juli 2023) =================
    ob23 = {}
    for code, acc in accounts.items():
        saldo = acc['saldo_2023']
        if saldo is None or saldo == 0:
            continue
        ob23[code] = saldo if acc['normal_balance'] == 'D' else -saldo

    # ================= 8. Plug penyeimbang =================
    for label, ob in (('2023 (Juli)', ob23), ('2025-10 (Okt)', ob25)):
        diff = round(sum(ob.values()), 2)
        if abs(diff) > 0.01:
            ob[PLUG] = ob.get(PLUG, 0) - diff
            report.append(f"OPENING {label}: TIDAK BALANCE, selisih {diff:,.2f} "
                          f"-> plug ke {PLUG} ({-diff:,.2f})")
        else:
            report.append(f"OPENING {label}: BALANCE")

    # ================= 9. Validasi =================
    problems = []
    for code in [l['code'] for t in journals for l in t['lines']]:
        if code not in accounts:
            problems.append(f"Jurnal 2023: kode tidak dikenal {code}")
    for a in adjustments:
        if a['code'] not in accounts:
            problems.append(f"JURNAL PUSKO: kode tidak dikenal {a['code']}")
    for code in list(ob23) + list(ob25):
        if code not in accounts:
            problems.append(f"Opening: kode tidak dikenal {code}")
    for code, acc in accounts.items():
        if acc['parent_code'] and acc['parent_code'] not in accounts:
            problems.append(f"Parent tidak dikenal: {code} -> {acc['parent_code']}")

    adj_d = round(sum(a['debit'] for a in adjustments), 2)
    adj_k = round(sum(a['credit'] for a in adjustments), 2)
    sys_d = round(sum(a['system_debit'] for a in adjustments), 2)
    sys_k = round(sum(a['system_credit'] for a in adjustments), 2)
    tot_d = round(sum(l['debit'] for t in journals for l in t['lines']), 2)
    tot_k = round(sum(l['credit'] for t in journals for l in t['lines']), 2)

    # ================= 10. Tulis JSON =================
    print("Menulis file JSON...")
    dump('accounts.json', [dict(code=a['code'], name=a['name'], category=a['category'],
                                normal_balance=a['normal_balance'], parent_code=a['parent_code'])
                          for a in accounts.values()])
    dump('opening_balances_2023.json', [{'code': c, 'balance': b} for c, b in ob23.items()])
    dump('opening_balances_2025.json', [{'code': c, 'balance': b} for c, b in ob25.items()])
    dump('journals_2023.json', journals)
    dump('adjustments_2025.json', adjustments)
    dump('tax_rates.json', TAX_RATES)
    dump('vendors.json', VENDORS)

    # ================= 11. Laporan =================
    print("\n===== RINGKASAN =====")
    print(f"Akun: {len(accounts)}")
    print(f"Opening 2023: {len(ob23)} akun, total {sum(ob23.values()):,.2f}")
    print(f"Opening 2025: {len(ob25)} akun, total {sum(ob25.values()):,.2f}")
    print(f"Jurnal 2023: {len(journals)} transaksi, {sum(len(t['lines']) for t in journals)} baris")
    print(f"  Total D/K: {tot_d:,.2f} / {tot_k:,.2f} (Excel: 3,904,278,080)")
    print(f"  Baris nol: {zero_lines}, transaksi tanpa tanggal: {no_date}")
    print(f"Penyesuaian 2025: {sum(1 for a in adjustments if a['debit'] or a['credit'])} baris berisi")
    print(f"  Adj D/K: {adj_d:,.2f} / {adj_k:,.2f} (Excel: 2,544,208,065.82)")
    print(f"  Sistem D/K (info): {sys_d:,.2f} / {sys_k:,.2f} (Excel: 1,813,243,499)")
    if mismatches:
        print("\n--- Ketidakcocokan Jurnal vs Total Excel ---")
        for m in mismatches:
            print(" ", m)
    if problems:
        print("\n--- MASALAH ---")
        for p in problems:
            print(" ", p)
    print("\n--- Catatan migrasi ---")
    for r in report:
        print(" ", r)


if __name__ == '__main__':
    main()
