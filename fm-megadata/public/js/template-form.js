(function () {
    'use strict';

    var tbody = document.getElementById('lines-body');
    if (!tbody) return;

    var addBtn = document.getElementById('add-line');
    var accounts = window.templateAccounts || {};
    var existingLines = window.templateExistingLines || [];

    function addLine(line) {
        line = line || {};
        var idx = tbody.children.length;
        var row = document.createElement('tr');

        var tdNo = document.createElement('td');
        tdNo.className = 'text-slate-400';
        tdNo.textContent = idx + 1;

        var tdAccount = document.createElement('td');
        var sel = document.createElement('select');
        sel.className = 'input';
        sel.name = 'lines[' + idx + '][account_id]';
        sel.required = true;
        var ph = document.createElement('option');
        ph.value = '';
        ph.textContent = '-- Pilih akun --';
        sel.appendChild(ph);
        Object.keys(accounts).forEach(function (id) {
            var opt = document.createElement('option');
            opt.value = id;
            opt.textContent = accounts[id];
            if (parseInt(id, 10) === parseInt(line.account_id, 10)) opt.selected = true;
            sel.appendChild(opt);
        });
        tdAccount.appendChild(sel);

        var tdSide = document.createElement('td');
        var sideSel = document.createElement('select');
        sideSel.className = 'input';
        sideSel.name = 'lines[' + idx + '][side]';
        ['debit', 'credit'].forEach(function (s) {
            var opt = document.createElement('option');
            opt.value = s;
            opt.textContent = s === 'debit' ? 'Debit' : 'Kredit';
            if (s === (line.side || 'debit')) opt.selected = true;
            sideSel.appendChild(opt);
        });
        tdSide.appendChild(sideSel);

        var tdType = document.createElement('td');
        var typeSel = document.createElement('select');
        typeSel.className = 'input';
        typeSel.name = 'lines[' + idx + '][amount_type]';
        [['fixed', 'Fixed (Rp)'], ['ratio', 'Ratio (%)']].forEach(function (t) {
            var opt = document.createElement('option');
            opt.value = t[0];
            opt.textContent = t[1];
            if (t[0] === (line.amount_type || 'fixed')) opt.selected = true;
            typeSel.appendChild(opt);
        });
        tdType.appendChild(typeSel);

        var tdAmount = document.createElement('td');
        var amountInput = document.createElement('input');
        amountInput.setAttribute('data-money', '');
        if (window.MoneyInput) { window.MoneyInput.enhance(amountInput); }
        amountInput.name = 'lines[' + idx + '][amount]';
        amountInput.className = 'input text-right font-mono';
        amountInput.required = true;
        amountInput.value = line.amount || '';
        tdAmount.appendChild(amountInput);

        var tdDel = document.createElement('td');
        tdDel.className = 'text-center';
        var delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'inline-flex items-center justify-center w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors';
        delBtn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
        delBtn.title = 'Hapus baris';
        delBtn.setAttribute('aria-label', 'Hapus baris');
        delBtn.addEventListener('click', function () {
            row.remove();
            renumber();
        });
        tdDel.appendChild(delBtn);

        row.appendChild(tdNo);
        row.appendChild(tdAccount);
        row.appendChild(tdSide);
        row.appendChild(tdType);
        row.appendChild(tdAmount);
        row.appendChild(tdDel);
        tbody.appendChild(row);
    }

    function renumber() {
        Array.prototype.forEach.call(tbody.children, function (row, i) {
            row.children[0].textContent = i + 1;
            // Re-index field names agar PHP mem-parse baris dengan benar
            var sel = row.querySelector('select[name^="lines["][name$="[account_id]"]');
            if (sel) sel.name = 'lines[' + i + '][account_id]';
            var side = row.querySelector('select[name^="lines["][name$="[side]"]');
            if (side) side.name = 'lines[' + i + '][side]';
            var type = row.querySelector('select[name^="lines["][name$="[amount_type]"]');
            if (type) type.name = 'lines[' + i + '][amount_type]';
            var amount = row.querySelector('input[name$="[amount]"]');
            if (amount) amount.name = 'lines[' + i + '][amount]';
        });
    }

    addBtn.addEventListener('click', function () { addLine(); });

    if (existingLines.length > 0) {
        existingLines.forEach(function (l) { addLine(l); });
    } else {
        addLine();
        addLine();
    }
})();
