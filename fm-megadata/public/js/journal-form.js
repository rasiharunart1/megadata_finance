(function () {
    'use strict';

    var form = document.getElementById('journal-form');
    if (!form) return;

    var tbody = document.getElementById('lines-body');
    var addBtn = document.getElementById('add-line');
    var totalDebitEl = document.getElementById('total-debit');
    var totalCreditEl = document.getElementById('total-credit');
    var balanceRow = document.getElementById('balance-row');
    var balanceMsg = document.getElementById('balance-msg');

    var accountOptions = window.accountOptions || {};
    var existingLines = window.existingLines || [];
    var cashAccountIds = (window.cashAccountIds || []).map(function (id) { return String(id); });
    var cashFlowCodeOptions = window.cashFlowCodeOptions || [];

    function isCashAccount(id) {
        return cashAccountIds.indexOf(String(id)) !== -1;
    }

    /** Jenis voucher terpilih: JU, BKM, BKK, atau AJP. */
    function currentVoucher() {
        var checked = form.querySelector('input[name="voucher_type"]:checked');
        if (checked) return checked.value;
        var hidden = form.querySelector('input[type="hidden"][name="voucher_type"]');
        return hidden ? hidden.value : 'JU';
    }

    function buildCodeSelect(selectedId, idx) {
        var sel = document.createElement('select');
        sel.className = 'input';
        sel.name = 'lines[' + idx + '][cash_flow_code_id]';
        sel.setAttribute('aria-label', 'Kode Arus Kas');
        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '-- Kode --';
        sel.appendChild(placeholder);
        cashFlowCodeOptions.forEach(function (c) {
            var opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = c.label;
            if (parseInt(c.id, 10) === parseInt(selectedId, 10)) opt.selected = true;
            sel.appendChild(opt);
        });
        return sel;
    }

    /** Kode Arus Kas hanya aktif (dan wajib) untuk baris akun Kas/Bank; baris lain dikosongkan. */
    function syncCodeSelect(row) {
        var account = row.querySelector('select[name$="[account_id]"]');
        var code = row.querySelector('select[name$="[cash_flow_code_id]"]');
        if (!account || !code) return;
        var cash = isCashAccount(account.value);
        code.disabled = !cash;
        code.required = cash;
        if (!cash) code.value = '';
        code.title = cash ? 'Wajib: baris akun Kas/Bank' : 'Hanya untuk akun Kas/Bank';
    }

    function fmt(n) {
        return n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function buildAccountSelect(selectedId, idx) {
        var sel = document.createElement('select');
        sel.className = 'input';
        sel.name = 'lines[' + idx + '][account_id]';
        sel.required = true;

        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '-- Pilih akun --';
        sel.appendChild(placeholder);

        Object.keys(accountOptions).forEach(function (group) {
            var optgroup = document.createElement('optgroup');
            optgroup.label = group;
            var opts = accountOptions[group];
            Object.keys(opts).forEach(function (id) {
                var opt = document.createElement('option');
                opt.value = id;
                opt.innerHTML = opts[id];
                if (parseInt(id, 10) === parseInt(selectedId, 10)) opt.selected = true;
                optgroup.appendChild(opt);
            });
            sel.appendChild(optgroup);
        });
        return sel;
    }

    function addLine(line) {
        line = line || {};
        var idx = tbody.children.length;
        var row = document.createElement('tr');

        var tdNo = document.createElement('td');
        tdNo.className = 'stack-title text-slate-400';
        tdNo.textContent = idx + 1;

        var tdAccount = document.createElement('td');
        tdAccount.setAttribute('data-label', 'Akun');
        var accountSelect = buildAccountSelect(line.account_id, idx);
        accountSelect.addEventListener('change', function () { syncCodeSelect(row); });
        tdAccount.appendChild(accountSelect);

        var tdDesc = document.createElement('td');
        tdDesc.setAttribute('data-label', 'Keterangan');
        var descInput = document.createElement('input');
        descInput.type = 'text';
        descInput.maxLength = 255;
        descInput.name = 'lines[' + idx + '][description]';
        descInput.className = 'input';
        descInput.placeholder = '-';
        descInput.value = line.description || '';
        tdDesc.appendChild(descInput);

        var tdCode = document.createElement('td');
        tdCode.setAttribute('data-label', 'Kode Arus Kas');
        tdCode.className = 'stack-half pair-b';
        tdCode.appendChild(buildCodeSelect(line.cash_flow_code_id, idx));

        var tdRef = document.createElement('td');
        tdRef.setAttribute('data-label', 'Ref');
        tdRef.className = 'stack-half pair-a';
        var refInput = document.createElement('input');
        refInput.type = 'text';
        refInput.maxLength = 30;
        refInput.name = 'lines[' + idx + '][ref]';
        refInput.className = 'input';
        refInput.placeholder = '-';
        refInput.value = line.ref || '';
        tdRef.appendChild(refInput);

        var tdDebit = document.createElement('td');
        tdDebit.setAttribute('data-col', 'debit');
        tdDebit.setAttribute('data-label', 'Debit (Rp)');
        tdDebit.className = 'stack-half pair-a';
        var debitInput = document.createElement('input');
        debitInput.setAttribute('data-money', '');
        if (window.MoneyInput) { window.MoneyInput.enhance(debitInput); }
        debitInput.name = 'lines[' + idx + '][debit]';
        debitInput.className = 'input text-right font-mono';
        debitInput.value = line.debit || '';
        debitInput.addEventListener('input', function () {
            if (this.value && parseFloat(this.value) > 0) {
                row.querySelector('[name$="[credit]"]').value = '';
            }
            recalc();
        });
        tdDebit.appendChild(debitInput);

        var tdCredit = document.createElement('td');
        tdCredit.setAttribute('data-col', 'credit');
        tdCredit.setAttribute('data-label', 'Kredit (Rp)');
        tdCredit.className = 'stack-half pair-b';
        var creditInput = document.createElement('input');
        creditInput.setAttribute('data-money', '');
        if (window.MoneyInput) { window.MoneyInput.enhance(creditInput); }
        creditInput.name = 'lines[' + idx + '][credit]';
        creditInput.className = 'input text-right font-mono';
        creditInput.value = line.credit || '';
        creditInput.addEventListener('input', function () {
            if (this.value && parseFloat(this.value) > 0) {
                row.querySelector('[name$="[debit]"]').value = '';
            }
            recalc();
        });
        tdCredit.appendChild(creditInput);

        var tdDel = document.createElement('td');
        tdDel.className = 'stack-corner text-center';
        var delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'inline-flex items-center justify-center w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors';
        delBtn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
        delBtn.title = 'Hapus baris';
        delBtn.setAttribute('aria-label', 'Hapus baris');
        delBtn.addEventListener('click', function () {
            row.remove();
            renumber();
            recalc();
        });
        tdDel.appendChild(delBtn);

        row.appendChild(tdNo);
        row.appendChild(tdAccount);
        row.appendChild(tdDesc);
        row.appendChild(tdRef);
        row.appendChild(tdCode);
        row.appendChild(tdDebit);
        row.appendChild(tdCredit);
        row.appendChild(tdDel);
        tbody.appendChild(row);
        syncCodeSelect(row);
        applyColumnMode(row);
    }

    function renumber() {
        Array.prototype.forEach.call(tbody.children, function (row, i) {
            row.children[0].textContent = i + 1;
            // Re-index field names agar PHP mem-parse baris dengan benar
            var sel = row.querySelector('select[name^="lines["]');
            if (sel) sel.name = 'lines[' + i + '][account_id]';
            var ref = row.querySelector('input[name$="[ref]"]');
            if (ref) ref.name = 'lines[' + i + '][ref]';
            var desc = row.querySelector('input[name$="[description]"]');
            if (desc) desc.name = 'lines[' + i + '][description]';
            var code = row.querySelector('select[name$="[cash_flow_code_id]"]');
            if (code) code.name = 'lines[' + i + '][cash_flow_code_id]';
            var debit = row.querySelector('input[name$="[debit]"]');
            if (debit) debit.name = 'lines[' + i + '][debit]';
            var credit = row.querySelector('input[name$="[credit]"]');
            if (credit) credit.name = 'lines[' + i + '][credit]';
        });
    }

    function recalc() {
        var totalDebit = 0, totalCredit = 0;
        Array.prototype.forEach.call(tbody.children, function (row) {
            var d = parseFloat(row.querySelector('input[name$="[debit]"]').value) || 0;
            var c = parseFloat(row.querySelector('input[name$="[credit]"]').value) || 0;
            totalDebit += d;
            totalCredit += c;
        });
        totalDebitEl.textContent = fmt(totalDebit);
        totalCreditEl.textContent = fmt(totalCredit);

        if (totalDebit === 0 && totalCredit === 0) {
            balanceRow.classList.add('hidden');
            return;
        }

        balanceRow.classList.remove('hidden');
        var voucher = currentVoucher();
        if (voucher === 'BKM' || voucher === 'BKK') {
            var cashTotal = voucher === 'BKM' ? totalCredit : totalDebit;
            balanceMsg.textContent = 'BALANCE - akun kas otomatis ' + (voucher === 'BKM' ? 'didebit' : 'dikredit') + ' sebesar ' + fmt(cashTotal);
            balanceMsg.className = 'text-center text-sm font-medium py-2 text-emerald-700';
            return;
        }
        if (Math.abs(totalDebit - totalCredit) < 0.005) {
            balanceMsg.textContent = 'BALANCED - Debit = Kredit';
            balanceMsg.className = 'text-center text-sm font-medium py-2 text-emerald-700';
        } else {
            balanceMsg.textContent = 'TIDAK BALANCE - Selisih: ' + fmt(Math.abs(totalDebit - totalCredit));
            balanceMsg.className = 'text-center text-sm font-medium py-2 text-rose-700';
        }
    }

    // Period select -> hidden year/month inputs
    var periodSelect = document.getElementById('period_select');
    if (periodSelect) {
        function syncPeriod() {
            var opt = periodSelect.options[periodSelect.selectedIndex];
            if (opt && opt.dataset.year) {
                document.getElementById('period_year').value = opt.dataset.year;
                document.getElementById('period_month').value = opt.dataset.month;
            }
        }
        periodSelect.addEventListener('change', syncPeriod);
        syncPeriod();

        // Tanggal transaksi menentukan periode: pilih otomatis periode terbuka yang cocok.
        var periodDateInput = document.getElementById('transaction_date');
        if (periodDateInput) {
            var selectPeriodForDate = function () {
                var parts = (periodDateInput.value || '').split('-');
                if (parts.length !== 3) return;
                var year = String(parseInt(parts[0], 10));
                var month = String(parseInt(parts[1], 10));
                for (var i = 0; i < periodSelect.options.length; i++) {
                    var o = periodSelect.options[i];
                    if (o.dataset.year === year && String(parseInt(o.dataset.month, 10)) === month) {
                        periodSelect.selectedIndex = i;
                        syncPeriod();
                        return;
                    }
                }
            };
            periodDateInput.addEventListener('change', selectPeriodForDate);
            selectPeriodForDate();
        }
    }

    /**
     * BKM: rincian hanya kolom Kredit (akun lawan), kas didebit otomatis dari header.
     * BKK: rincian hanya kolom Debit, kas dikredit otomatis. JU/AJP: debit & kredit bebas.
     */
    function hiddenColumn() {
        var voucher = currentVoucher();
        if (voucher === 'BKM') return 'debit';
        if (voucher === 'BKK') return 'credit';
        return null;
    }

    function applyColumnMode(row) {
        var hide = hiddenColumn();
        ['debit', 'credit'].forEach(function (col) {
            var cell = row.querySelector('[data-col="' + col + '"]');
            if (!cell) return;
            var hidden = col === hide;
            cell.classList.toggle('hidden', hidden);
            var input = cell.querySelector('input');
            if (input && hidden) input.value = '';
        });
    }

    var voucherHints = {
        JU: 'Jurnal umum: isi debit dan kredit bebas. Baris akun Kas/Bank wajib diberi Kode Arus Kas.',
        BKM: 'Bukti Kas Masuk: pilih akun Kas/Bank penerima di atas, lalu isi rincian sumber dana (sisi kredit).',
        BKK: 'Bukti Kas Keluar: pilih akun Kas/Bank pembayar di atas, lalu isi rincian pengeluaran (sisi debit).',
        AJP: 'Ayat Jurnal Penyesuaian: jurnal multi-baris bebas, total debit harus sama dengan total kredit.'
    };

    function applyVoucherMode() {
        var voucher = currentVoucher();
        var cashHeader = document.getElementById('cash-header');
        var isCashVoucher = voucher === 'BKM' || voucher === 'BKK';
        // AJP (template sheet Ayat Jurnal Penyesuaian) juga punya "Dibayarkan Kepada" dan "Nomor Invoice".
        var hasHeader = isCashVoucher || voucher === 'AJP';
        if (cashHeader) {
            cashHeader.classList.toggle('hidden', !hasHeader);
            ['cash-account-wrap', 'cash-code-wrap'].forEach(function (id) {
                var wrap = document.getElementById(id);
                if (wrap) wrap.classList.toggle('hidden', !isCashVoucher);
            });
            var cashSelect = document.getElementById('cash_account_id');
            var codeSelect = document.getElementById('cash_flow_code_id');
            [cashSelect, codeSelect].forEach(function (el) {
                if (!el) return;
                el.disabled = !isCashVoucher;
                el.required = isCashVoucher;
            });
            var counterparty = document.getElementById('counterparty');
            if (counterparty) counterparty.disabled = !hasHeader;
            var invoiceSelect = document.getElementById('invoice_id');
            if (invoiceSelect) invoiceSelect.disabled = !hasHeader;
        }
        var cpLabel = document.getElementById('counterparty-label');
        if (cpLabel) cpLabel.textContent = voucher === 'BKM' ? 'Pembayaran dari' : 'Dibayarkan kepada';
        var cashLabel = document.getElementById('cash-account-label');
        if (cashLabel) cashLabel.textContent = voucher === 'BKK' ? 'Dibayar dari (Kas/Bank)' : 'Diterima di (Kas/Bank)';

        var typeWrap = document.getElementById('type-wrap');
        var typeSelect = document.getElementById('type');
        if (typeWrap && typeSelect) {
            if (voucher === 'AJP') {
                typeSelect.value = 'adjustment';
                typeWrap.classList.add('hidden');
            } else if (voucher === 'JU') {
                if (typeSelect.value === 'adjustment') typeSelect.value = 'transaction';
                typeWrap.classList.remove('hidden');
            } else {
                typeSelect.value = 'transaction';
                typeWrap.classList.add('hidden');
            }
        }

        var hint = document.getElementById('voucher-hint');
        if (hint) hint.textContent = voucherHints[voucher] || '';
        var title = document.getElementById('lines-title');
        if (title) title.textContent = isCashVoucher ? 'Rincian' : 'Baris Jurnal (Double Entry)';

        // BKM/BKK cukup satu baris rincian; buang baris kosong berlebih agar validasi browser tidak memblokir simpan.
        if (isCashVoucher) {
            Array.prototype.slice.call(tbody.children).reverse().forEach(function (row) {
                if (tbody.children.length <= 1) return;
                var account = row.querySelector('select[name$="[account_id]"]');
                var amounts = row.querySelectorAll('input[name$="[debit]"], input[name$="[credit]"]');
                var blank = (!account || !account.value) && Array.prototype.every.call(amounts, function (i) { return !i.value || parseFloat(i.value) === 0; });
                if (blank) row.remove();
            });
            renumber();
        }

        var hide = hiddenColumn();
        document.querySelectorAll('#lines-table thead [data-col], #lines-table tfoot [data-col]').forEach(function (cell) {
            cell.classList.toggle('hidden', cell.getAttribute('data-col') === hide);
        });
        Array.prototype.forEach.call(tbody.children, applyColumnMode);
        recalc();
    }

    form.querySelectorAll('input[name="voucher_type"]').forEach(function (radio) {
        radio.addEventListener('change', applyVoucherMode);
    });

    addBtn.addEventListener('click', function () { addLine(); });

    // Paste lines from Excel: kode_akun \t debit \t kredit
    var pasteInput = document.getElementById('paste-lines-input');
    var pasteAddBtn = document.getElementById('paste-lines-add');
    var pasteClearBtn = document.getElementById('paste-lines-clear');
    var pasteMsg = document.getElementById('paste-lines-msg');

    function parsePastedNumber(raw) {
        raw = String(raw || '').trim();
        if (raw === '') return 0;
        raw = raw.replace(/rp/gi, '').replace(/\s/g, '');
        var hasDot = raw.indexOf('.') !== -1;
        var hasComma = raw.indexOf(',') !== -1;
        if (hasDot && hasComma) {
            if (raw.lastIndexOf(',') > raw.lastIndexOf('.')) {
                raw = raw.replace(/\./g, '').replace(',', '.');
            } else {
                raw = raw.replace(/,/g, '');
            }
        } else if (hasComma) {
            var count = (raw.match(/,/g) || []).length;
            var lastPart = raw.slice(raw.lastIndexOf(',') + 1);
            if (count === 1 && lastPart.length <= 2) {
                raw = raw.replace(',', '.');
            } else {
                raw = raw.replace(/,/g, '');
            }
        } else if (hasDot) {
            var parts = raw.split('.');
            if (parts.length > 2) {
                // Titik berantai = ribuan: "15.000.000" -> 15000000
                raw = raw.replace(/\./g, '');
            } else if (!raw.startsWith('0.') && parts[1].length === 3) {
                // "500.000" / "1.500" = pemisah ribuan (konvensi ID)
                raw = raw.replace(/\./g, '');
            }
            // else: titik desimal biasa "0.5" / "1.50"
        }
        var n = parseFloat(raw);
        return isNaN(n) ? null : n;
    }

    if (pasteInput && pasteAddBtn) {
        pasteAddBtn.addEventListener('click', function () {
            var text = pasteInput.value.replace(/\r\n/g, '\n').replace(/\r/g, '\n').trim();
            pasteMsg.classList.remove('hidden');
            pasteMsg.className = 'text-sm';

            if (!text) {
                pasteMsg.className = 'text-sm text-rose-700';
                pasteMsg.textContent = 'Tidak ada baris yang di-paste.';
                return;
            }

            var accountByCode = window.accountByCode || {};
            var lines = text.split('\n').filter(function (l) { return l.trim() !== ''; });
            var added = 0;
            var problems = [];

            lines.forEach(function (line, idx) {
                var cols = line.split('\t').map(function (c) { return c.trim(); });
                var code = cols[0] || '';
                var debit = parsePastedNumber(cols[1] || '');
                var credit = parsePastedNumber(cols[2] || '');

                if (code === '') {
                    problems.push('Baris ' + (idx + 1) + ': kode akun kosong.');
                    return;
                }

                var accountId = accountByCode[code];
                if (!accountId) {
                    problems.push('Baris ' + (idx + 1) + ": kode akun '" + code + "' tidak ditemukan.");
                    return;
                }

                if (debit === null || credit === null) {
                    problems.push('Baris ' + (idx + 1) + ': angka debit/kredit tidak valid.');
                    return;
                }

                if (debit === 0 && credit === 0) {
                    problems.push('Baris ' + (idx + 1) + ': debit dan kredit keduanya nol/kosong.');
                    return;
                }

                addLine({
                    account_id: accountId,
                    debit: debit > 0 ? debit : '',
                    credit: credit > 0 ? credit : ''
                });
                added++;
            });

            recalc();

            if (problems.length > 0) {
                pasteMsg.className = 'text-sm text-rose-700';
                pasteMsg.textContent = added + ' baris ditambahkan. Masalah: ' + problems.join(' ');
            } else {
                pasteMsg.className = 'text-sm text-emerald-700';
                pasteMsg.textContent = added + ' baris ditambahkan ke tabel jurnal.';
            }
        });

        pasteClearBtn.addEventListener('click', function () {
            pasteInput.value = '';
            pasteMsg.classList.add('hidden');
            pasteMsg.textContent = '';
        });
    }

    // ===== Kalkulator Otomatis (Nota PPN / BHP USO) =====
    var calcSection = document.getElementById('tax-calc-section');
    if (calcSection) {
        var calcMode = document.getElementById('calc-mode');
        var calcDirection = document.getElementById('calc-direction');
        var calcDirectionWrap = document.getElementById('calc-direction-wrap');
        var calcAmount = document.getElementById('calc-amount');
        var calcMainAccount = document.getElementById('calc-main-account');
        var calcPaymentAccount = document.getElementById('calc-payment-account');
        var calcPaymentWrap = document.getElementById('calc-payment-wrap');
        var calcPreview = document.getElementById('calc-preview');
        var calcAddBtn = document.getElementById('calc-add');
        var calcMsg = document.getElementById('calc-msg');
        var taxRates = null;
        var previewTimer = null;

        var dateInput = document.getElementById('transaction_date');

        function calcRate(name) {
            if (!taxRates) return null;
            var r = taxRates[name];
            return (r === null || r === undefined) ? null : parseFloat(r);
        }

        function updateCalcVisibility() {
            var isBhp = calcMode.value === 'bhp_uso';
            calcDirectionWrap.style.display = isBhp ? 'none' : '';
            calcPaymentWrap.style.display = isBhp ? 'none' : '';
        }

        function renderPreview() {
            calcMsg.textContent = '';
            var amount = parseFloat(calcAmount.value);
            if (!isFinite(amount) || amount <= 0) {
                calcPreview.classList.add('hidden');
                return;
            }

            var mode = calcMode.value;
            var lines = [];

            if (mode === 'bhp_uso') {
                // FIN-013: tanpa nilai cadangan; tarif harus terdaftar di menu Tarif Pajak.
                var bhpRate = calcRate('bhp_uso');
                var usoRate = calcRate('uso');
                if (bhpRate === null || usoRate === null) {
                    calcPreview.classList.remove('hidden');
                    calcPreview.innerHTML = '<div class="text-rose-700">Tarif BHP USO / USO belum terdaftar di menu Tarif Pajak.</div>';
                    return;
                }
                var bhp = Math.round(amount * bhpRate * 100) / 100;
                var uso = Math.round(amount * usoRate * 100) / 100;
                var total = Math.round((bhp + uso) * 100) / 100;
                lines = [
                    ['BHP (' + (bhpRate * 100).toFixed(2) + '%)', bhp],
                    ['USO (' + (usoRate * 100).toFixed(2) + '%)', uso],
                    ['Total beban', total]
                ];
            } else {
                var ppnRate = calcRate('ppn');
                if (ppnRate === null) {
                    calcPreview.classList.remove('hidden');
                    calcPreview.innerHTML = '<div class="text-rose-700">Rate PPN belum tersedia — kalkulasi final tetap diproses server.</div>';
                    return;
                }
                var dpp, tax, totalAmt;
                if (mode === 'ppn_inclusive') {
                    dpp = Math.round(amount / (1 + ppnRate) * 100) / 100;
                    tax = Math.round((amount - dpp) * 100) / 100;
                    totalAmt = Math.round(amount * 100) / 100;
                } else {
                    dpp = Math.round(amount * 100) / 100;
                    tax = Math.round(amount * ppnRate * 100) / 100;
                    totalAmt = Math.round((amount + tax) * 100) / 100;
                }
                lines = [
                    ['DPP (nilai dasar)', dpp],
                    ['PPN ' + (ppnRate * 100).toFixed(2) + '%', tax],
                    ['Total nota', totalAmt]
                ];
            }

            var html = lines.map(function (l) {
                return '<div class="flex justify-between gap-4"><span>' + l[0] + '</span><span>Rp ' + fmt(l[1]) + '</span></div>';
            }).join('');
            calcPreview.classList.remove('hidden');
            calcPreview.innerHTML = html;
        }

        function schedulePreview() {
            if (previewTimer) clearTimeout(previewTimer);
            previewTimer = setTimeout(renderPreview, 250);
        }

        calcMode.addEventListener('change', function () {
            updateCalcVisibility();
            schedulePreview();
        });
        calcAmount.addEventListener('input', schedulePreview);

        calcAddBtn.addEventListener('click', function () {
            calcMsg.textContent = '';
            var amount = parseFloat(calcAmount.value);
            if (!isFinite(amount) || amount <= 0) {
                calcMsg.className = 'text-sm text-rose-700';
                calcMsg.textContent = 'Isi nilai nota terlebih dahulu.';
                return;
            }

            var mode = calcMode.value;
            var payload = {
                mode: mode,
                amount: amount,
                date: dateInput ? dateInput.value : null,
                direction: mode === 'bhp_uso' ? 'masukan' : calcDirection.value,
                main_account_id: calcMainAccount.value ? parseInt(calcMainAccount.value, 10) : null,
                payment_account_id: (mode !== 'bhp_uso' && calcPaymentAccount.value) ? parseInt(calcPaymentAccount.value, 10) : null,
            };

            if (!payload.main_account_id) {
                calcMsg.className = 'text-sm text-rose-700';
                calcMsg.textContent = 'Pilih akun utama terlebih dahulu.';
                return;
            }
            if (mode !== 'bhp_uso' && !payload.payment_account_id) {
                calcMsg.className = 'text-sm text-rose-700';
                calcMsg.textContent = 'Pilih akun pembayaran terlebih dahulu.';
                return;
            }

            calcAddBtn.disabled = true;
            calcAddBtn.textContent = 'Menghitung...';

            fetch(window.taxCalcConfig.urls.calculate, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.taxCalcConfig.csrf,
                },
                body: JSON.stringify(payload),
            }).then(function (res) {
                return res.json().then(function (data) { return { ok: res.ok, data: data }; });
            }).then(function (r) {
                if (!r.ok || !r.data.ok) {
                    var errs = r.data.errors ? Object.values(r.data.errors).flat().join(' ') : (r.data.message || 'Kalkulasi gagal.');
                    calcMsg.className = 'text-sm text-rose-700';
                    calcMsg.textContent = errs;
                    return;
                }

                r.data.lines.forEach(function (l) {
                    addLine({
                        account_id: l.account_id,
                        debit: l.debit > 0 ? l.debit : '',
                        credit: l.credit > 0 ? l.credit : ''
                    });
                });
                recalc();

                calcMsg.className = 'text-sm text-emerald-700';
                calcMsg.textContent = r.data.lines.length + ' baris jurnal ditambahkan (seimbang otomatis).';
                calcAmount.value = '';
                renderPreview();
            }).catch(function () {
                calcMsg.className = 'text-sm text-rose-700';
                calcMsg.textContent = 'Gagal menghubungi server.';
            }).finally(function () {
                calcAddBtn.disabled = false;
                calcAddBtn.textContent = 'Tambahkan ke Jurnal';
            });
        });

        updateCalcVisibility();

        // Muat rate aktif untuk preview live (kalkulasi final tetap otoritatif di server)
        fetch(window.taxCalcConfig.urls.taxConfig, {
            headers: { 'Accept': 'application/json' },
        }).then(function (res) { return res.json(); }).then(function (data) {
            if (data && data.rates) {
                taxRates = data.rates;
                renderPreview();
            }
        }).catch(function () { /* preview fallback ke default */ });
    }

    // Init: 2 empty lines or existing lines
    if (existingLines.length > 0) {
        existingLines.forEach(function (l) { addLine(l); });
    } else {
        addLine();
        addLine();
    }
    applyVoucherMode();
})();
