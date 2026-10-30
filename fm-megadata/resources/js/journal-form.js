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

    function fmt(n) {
        return n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function buildAccountSelect(selectedId) {
        var sel = document.createElement('select');
        sel.className = 'input';
        sel.name = 'lines[][account_id]';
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
        var row = document.createElement('tr');

        var tdNo = document.createElement('td');
        tdNo.className = 'text-slate-400';
        tdNo.textContent = tbody.children.length + 1;

        var tdAccount = document.createElement('td');
        tdAccount.appendChild(buildAccountSelect(line.account_id));

        var tdDebit = document.createElement('td');
        var debitInput = document.createElement('input');
        debitInput.type = 'number';
        debitInput.step = '0.01';
        debitInput.min = '0';
        debitInput.name = 'lines[][debit]';
        debitInput.className = 'input text-right font-mono';
        debitInput.value = line.debit || '';
        debitInput.addEventListener('input', function () {
            if (this.value && parseFloat(this.value) > 0) {
                row.querySelector('[name="lines[][credit]"]').value = '';
            }
            recalc();
        });
        tdDebit.appendChild(debitInput);

        var tdCredit = document.createElement('td');
        var creditInput = document.createElement('input');
        creditInput.type = 'number';
        creditInput.step = '0.01';
        creditInput.min = '0';
        creditInput.name = 'lines[][credit]';
        creditInput.className = 'input text-right font-mono';
        creditInput.value = line.credit || '';
        creditInput.addEventListener('input', function () {
            if (this.value && parseFloat(this.value) > 0) {
                row.querySelector('[name="lines[][debit]"]').value = '';
            }
            recalc();
        });
        tdCredit.appendChild(creditInput);

        var tdDel = document.createElement('td');
        var delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'text-rose-500 hover:text-rose-700 text-sm font-bold';
        delBtn.textContent = 'x';
        delBtn.title = 'Hapus baris';
        delBtn.addEventListener('click', function () {
            row.remove();
            renumber();
            recalc();
        });
        tdDel.appendChild(delBtn);

        row.appendChild(tdNo);
        row.appendChild(tdAccount);
        row.appendChild(tdDebit);
        row.appendChild(tdCredit);
        row.appendChild(tdDel);
        tbody.appendChild(row);
    }

    function renumber() {
        Array.prototype.forEach.call(tbody.children, function (row, i) {
            row.children[0].textContent = i + 1;
        });
    }

    function recalc() {
        var totalDebit = 0, totalCredit = 0;
        Array.prototype.forEach.call(tbody.children, function (row) {
            var d = parseFloat(row.querySelector('[name="lines[][debit]"]').value) || 0;
            var c = parseFloat(row.querySelector('[name="lines[][credit]"]').value) || 0;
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
    }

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

    // Init: 2 empty lines or existing lines
    if (existingLines.length > 0) {
        existingLines.forEach(function (l) { addLine(l); });
    } else {
        addLine();
        addLine();
    }
    recalc();
})();
