(function () {
    'use strict';

    var panel = document.getElementById('bulk-panel');
    if (!panel || !window.bulkConfig) return;

    var cfg = window.bulkConfig;
    var textarea = document.getElementById('bulk-data');
    var previewWrap = document.getElementById('bulk-preview-wrap');
    var previewBody = document.getElementById('bulk-preview-body');
    var previewCount = document.getElementById('bulk-count');
    var errorsBox = document.getElementById('bulk-errors');
    var submitBtn = document.getElementById('bulk-submit');
    var copyBtn = document.getElementById('bulk-copy-example');
    var clearBtn = document.getElementById('bulk-clear');

    // Toggle single/bulk mode
    var toggleBtn = document.getElementById('bulk-toggle');
    var singleForm = document.getElementById('single-form');
    if (toggleBtn && singleForm) {
        toggleBtn.addEventListener('click', function () {
            var isBulk = !panel.classList.contains('hidden');
            if (isBulk) {
                panel.classList.add('hidden');
                singleForm.classList.remove('hidden');
                toggleBtn.textContent = 'Bulk (Paste dari Excel)';
            } else {
                panel.classList.remove('hidden');
                singleForm.classList.add('hidden');
                toggleBtn.textContent = 'Input Tunggal';
            }
        });
    }

    function detectDelimiter(lines) {
        var sample = lines.slice(0, 5).join('\n');
        if (sample.indexOf('\t') !== -1) return '\t';
        if (sample.indexOf(';') !== -1) return ';';
        if (sample.indexOf(',') !== -1) return ',';
        return '\t';
    }

    function parseText(text) {
        text = text.replace(/\r\n/g, '\n').replace(/\r/g, '\n').trim();
        if (!text) return [];
        var lines = text.split('\n').filter(function (l) { return l.trim() !== ''; });
        if (lines.length === 0) return [];
        var delim = detectDelimiter(lines);
        return lines.map(function (line) {
            return line.split(delim).map(function (c) { return c.trim(); });
        });
    }

    function skipHeader(rows) {
        if (rows.length === 0) return rows;
        var first = rows[0].join(' ').toLowerCase();
        var keywords = ['kode', 'code', 'nama', 'name', 'no', 'email', 'tipe', 'type'];
        for (var i = 0; i < keywords.length; i++) {
            if (first.indexOf(keywords[i]) !== -1) return rows.slice(1);
        }
        return rows;
    }

    function normalizeNumber(value) {
        value = String(value || '').trim();
        if (value === '') return null;
        value = value.replace(/rp/gi, '').replace(/\s/g, '');
        var hasDot = value.indexOf('.') !== -1;
        var hasComma = value.indexOf(',') !== -1;
        if (hasDot && hasComma) {
            if (value.lastIndexOf(',') > value.lastIndexOf('.')) {
                value = value.replace(/\./g, '').replace(',', '.');
            } else {
                value = value.replace(/,/g, '');
            }
        } else if (hasComma) {
            var count = (value.match(/,/g) || []).length;
            var lastPart = value.slice(value.lastIndexOf(',') + 1);
            if (count === 1 && lastPart.length <= 2) {
                value = value.replace(',', '.');
            } else {
                value = value.replace(/,/g, '');
            }
        } else if (hasDot) {
            var parts = value.split('.');
            if (parts.length > 2) {
                // Titik berantai = ribuan: "15.000.000" -> 15000000
                value = value.replace(/\./g, '');
            } else if (!value.startsWith('0.') && parts[1].length === 3) {
                // "500.000" / "1.500" = pemisah ribuan (konvensi ID)
                value = value.replace(/\./g, '');
            }
            // else: titik desimal biasa "0.5" / "1.50"
        }
        var n = parseFloat(value);
        return isNaN(n) ? null : n;
    }

    function normalizeDate(value) {
        value = String(value || '').trim();
        if (value === '') return null;
        if (/^\d{4}-\d{2}-\d{2}$/.test(value)) return value;
        var m = value.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
        if (m) {
            var day = m[1].padStart(2, '0');
            var month = m[2].padStart(2, '0');
            return m[3] + '-' + month + '-' + day;
        }
        m = value.match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/);
        if (m) {
            return m[1] + '-' + m[2].padStart(2, '0') + '-' + m[3].padStart(2, '0');
        }
        return null;
    }

    // Client-side validation per column config
    // cfg.columns: [{label, type: 'text'|'number'|'date'|'select', options: [...], required: bool}]
    function validateRow(cols) {
        var problems = [];
        cfg.columns.forEach(function (col, idx) {
            var val = cols[idx] !== undefined ? cols[idx] : '';
            if (col.required && val === '') {
                problems.push(col.label + ' wajib diisi');
                return;
            }
            if (val === '') return;
            if (col.type === 'number') {
                var n = normalizeNumber(val);
                if (n === null) problems.push(col.label + ' harus angka');
                else if (col.min !== undefined && n < col.min) problems.push(col.label + ' minimal ' + col.min);
                else if (col.max !== undefined && n > col.max) problems.push(col.label + ' maksimal ' + col.max);
            } else if (col.type === 'date') {
                if (normalizeDate(val) === null) problems.push(col.label + ' harus tanggal (YYYY-MM-DD / DD/MM/YYYY)');
            } else if (col.type === 'select') {
                var match = col.options.some(function (opt) {
                    return opt.toLowerCase() === val.toLowerCase();
                });
                if (!match) problems.push(col.label + ': nilai \'' + val + '\' tidak dikenal');
            }
        });
        return problems;
    }

    function render() {
        var rows = skipHeader(parseText(textarea.value));
        previewBody.innerHTML = '';
        errorsBox.classList.add('hidden');
        errorsBox.innerHTML = '';

        if (rows.length === 0) {
            previewWrap.classList.add('hidden');
            return;
        }

        previewWrap.classList.remove('hidden');
        var validCount = 0;

        rows.forEach(function (cols, i) {
            var problems = validateRow(cols);
            var isOk = problems.length === 0;
            if (isOk) validCount++;

            var tr = document.createElement('tr');
            if (!isOk) tr.className = 'bg-rose-50';

            var tdNo = document.createElement('td');
            tdNo.textContent = i + 1;
            tr.appendChild(tdNo);

            cfg.columns.forEach(function (col, idx) {
                var td = document.createElement('td');
                var val = cols[idx] !== undefined ? cols[idx] : '';
                td.textContent = val;
                if (col.type === 'number') td.className = 'text-right font-mono';
                tr.appendChild(td);
            });

            var tdStatus = document.createElement('td');
            if (isOk) {
                tdStatus.innerHTML = '<span class="text-emerald-700 font-medium">OK</span>';
            } else {
                tdStatus.innerHTML = '<span class="text-rose-700 font-medium" title="' + problems.join('; ') + '">Invalid</span>';
                var ul = document.createElement('ul');
                ul.className = 'text-xs text-rose-700 list-disc ml-4';
                problems.forEach(function (p) {
                    var li = document.createElement('li');
                    li.textContent = p;
                    ul.appendChild(li);
                });
                tdStatus.appendChild(ul);
            }
            tr.appendChild(tdStatus);
            previewBody.appendChild(tr);
        });

        previewCount.textContent = '(' + validCount + ' valid / ' + rows.length + ' baris)';
    }

    var debounceTimer = null;
    textarea.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(render, 300);
    });

    copyBtn.addEventListener('click', function () {
        textarea.value = cfg.example;
        render();
        textarea.focus();
    });

    clearBtn.addEventListener('click', function () {
        textarea.value = '';
        render();
    });

    function showServerErrors(errors) {
        errorsBox.classList.remove('hidden');
        errorsBox.innerHTML = '';
        var title = document.createElement('p');
        title.className = 'font-semibold';
        title.textContent = 'Gagal menyimpan (' + errors.length + ' baris bermasalah). Tidak ada data yang disimpan.';
        errorsBox.appendChild(title);
        errors.forEach(function (e) {
            var p = document.createElement('p');
            p.textContent = 'Baris ' + e.row + ': ' + e.message;
            errorsBox.appendChild(p);
        });
        errorsBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    submitBtn.addEventListener('click', function () {
        var rows = skipHeader(parseText(textarea.value));
        if (rows.length === 0) {
            showServerErrors([{ row: 0, message: 'Tidak ada baris data yang terbaca.' }]);
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';

        var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                var tenantSelect = document.getElementById(cfg.tenantSelectId || 'tenant_id');
                var body = { data: textarea.value };
                if (tenantSelect && tenantSelect.value) {
                    body.tenant_id = tenantSelect.value;
                }

                fetch(cfg.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(body)
                })
        .then(function (res) { return res.json().then(function (json) { return { ok: res.ok, json: json }; }); })
        .then(function (result) {
            if (result.ok && result.json.ok) {
                window.location.href = result.json.redirect;
            } else {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Simpan Semua (Bulk)';
                showServerErrors(result.json.errors || [{ row: 0, message: 'Terjadi kesalahan tak terduga.' }]);
            }
        })
        .catch(function () {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Simpan Semua (Bulk)';
            showServerErrors([{ row: 0, message: 'Gagal terhubung ke server.' }]);
        });
    });

    render();
})();
