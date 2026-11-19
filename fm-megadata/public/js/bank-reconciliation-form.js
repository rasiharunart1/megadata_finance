(function () {
    'use strict';

    var tbody = document.getElementById('items-body');
    if (!tbody) return;

    var addBtn = document.getElementById('add-item');
    var types = window.recItemTypes || {};
        var sides = window.recItemSides || {};
    var existingItems = window.recExistingItems || [];
    var bookBalanceUrl = window.recBookBalanceUrl || '';
    var isEdit = window.recEditMode === true;

    function addItem(item) {
        item = item || {};
        var row = document.createElement('tr');

        var tdNo = document.createElement('td');
        tdNo.className = 'text-slate-400';
        tdNo.textContent = tbody.children.length + 1;

        var tdType = document.createElement('td');
        var typeSel = document.createElement('select');
        typeSel.className = 'input';
        typeSel.name = 'items[][type]';
        typeSel.required = true;
        Object.keys(types).forEach(function (key) {
            var opt = document.createElement('option');
            opt.value = key;
            opt.textContent = types[key];
            if (key === (item.type || 'outstanding_check')) opt.selected = true;
            typeSel.appendChild(opt);
        });
        tdType.appendChild(typeSel);

        var tdDesc = document.createElement('td');
        var descInput = document.createElement('input');
        descInput.type = 'text';
        descInput.name = 'items[][description]';
        descInput.className = 'input';
        descInput.required = true;
        descInput.placeholder = 'Deskripsi';
        descInput.value = item.description || '';
        tdDesc.appendChild(descInput);

        var tdAmount = document.createElement('td');
        var amountInput = document.createElement('input');
        amountInput.setAttribute('data-money', '');
        if (window.MoneyInput) { window.MoneyInput.enhance(amountInput); }
        amountInput.name = 'items[][amount]';
        amountInput.className = 'input text-right font-mono';
        amountInput.required = true;
        amountInput.value = item.amount || '';
        tdAmount.appendChild(amountInput);

        var tdSide = document.createElement('td');
        var sideSel = document.createElement('select');
        sideSel.className = 'input';
        sideSel.name = 'items[][side]';
        sideSel.required = true;
        Object.keys(sides).forEach(function (key) {
            var opt = document.createElement('option');
            opt.value = key;
            opt.textContent = sides[key];
            if (key === (item.side || 'add_to_book')) opt.selected = true;
            sideSel.appendChild(opt);
        });
        tdSide.appendChild(sideSel);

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
        row.appendChild(tdType);
        row.appendChild(tdDesc);
        row.appendChild(tdAmount);
        row.appendChild(tdSide);
        row.appendChild(tdDel);
        tbody.appendChild(row);
    }

    function renumber() {
        Array.prototype.forEach.call(tbody.children, function (row, i) {
            row.children[0].textContent = i + 1;
        });
    }

    function fetchBookBalance() {
        var accountEl = document.getElementById('account_id');
        var monthEl = document.getElementById('month');
        var yearEl = document.getElementById('year');
        var displayEl = document.getElementById('book_balance_view');
        var hintEl = document.getElementById('book-balance-hint');

        if (!accountEl || !monthEl || !yearEl || !displayEl) return;
        var accountId = accountEl.value;
        if (!accountId) { displayEl.value = '—'; return; }

        var params = new URLSearchParams({
            account_id: accountId,
            month: monthEl.value,
            year: yearEl.value
        });

        fetch(bookBalanceUrl + '?' + params.toString(), {
            headers: { 'Accept': 'application/json' }
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                displayEl.value = Number(data.book_balance).toLocaleString('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                if (hintEl) hintEl.textContent = 'Saldo buku aktif per akhir periode.';
            })
            .catch(function () {
                displayEl.value = '—';
                if (hintEl) hintEl.textContent = 'Gagal memuat saldo buku.';
            });
    }

    addBtn.addEventListener('click', function () { addItem(); });

    var accountEl = document.getElementById('account_id');
    var monthEl = document.getElementById('month');
    var yearEl = document.getElementById('year');
    if (accountEl && !isEdit) accountEl.addEventListener('change', fetchBookBalance);
    if (monthEl && !isEdit) monthEl.addEventListener('change', fetchBookBalance);
    if (yearEl && !isEdit) yearEl.addEventListener('change', fetchBookBalance);

    if (existingItems.length > 0) {
        existingItems.forEach(function (i) { addItem(i); });
    } else {
        addItem();
    }
})();