/**
 * Input nominal berformat akuntansi (Indonesia): 1.234.567,89
 *
 * Aktifkan dengan atribut data-money pada <input>. Opsi:
 *   data-money-negative  izinkan angka negatif
 *   data-money-decimals  jumlah digit desimal (default 2, 0 = bilangan bulat)
 *
 * Properti `.value` dibuat mengembalikan angka mentah ("1234567.89") sehingga
 * kode lain (hitung total, FormData, validasi) tetap bekerja dengan angka biasa,
 * sementara yang tampil di layar adalah angka berformat. Saat form dikirim,
 * event `formdata` mengganti nilai terkirim dengan angka mentah.
 */
(function () {
    'use strict';

    var nativeValue = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');

    function decimalsOf(el) {
        var d = parseInt(el.getAttribute('data-money-decimals'), 10);
        return isNaN(d) ? 2 : d;
    }

    function allowNegative(el) {
        return el.hasAttribute('data-money-negative');
    }

    /** Teks tampilan -> angka mentah berformat "-123.45" (titik desimal). */
    function parseDisplay(text, el) {
        var negative = allowNegative(el) && /^\s*-/.test(text);
        var decimals = decimalsOf(el);
        var cleaned = String(text).replace(/[^0-9,]/g, '');
        var parts = cleaned.split(',');
        var intPart = parts[0].replace(/^0+(?=\d)/, '');
        var fracPart = decimals > 0 && parts.length > 1 ? parts.slice(1).join('').slice(0, decimals) : '';
        var raw = intPart;
        if (decimals > 0 && parts.length > 1) {
            raw += '.' + fracPart;
        }
        if (raw === '' || raw === '.') {
            return negative ? '-' : '';
        }
        return (negative ? '-' : '') + raw;
    }

    /** Angka mentah -> teks tampilan berformat ID. */
    function formatRaw(raw, el) {
        if (raw === '' || raw === null || raw === undefined) {
            return '';
        }
        var str = String(raw);
        var negative = str.charAt(0) === '-';
        if (negative) {
            str = str.slice(1);
        }
        if (str === '') {
            return negative ? '-' : '';
        }
        var parts = str.split('.');
        var intPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        var out = intPart;
        if (parts.length > 1) {
            out += ',' + parts[1];
        }
        return (negative ? '-' : '') + out;
    }

    /** Normalisasi nilai yang di-set lewat kode (angka JS atau string "1234.5"). */
    function normalizeAssigned(v, el) {
        if (v === null || v === undefined || v === '') {
            return '';
        }
        var n = typeof v === 'number' ? v : parseFloat(String(v));
        if (isNaN(n)) {
            return '';
        }
        var decimals = decimalsOf(el);
        var fixed = n.toFixed(decimals);
        if (decimals > 0) {
            fixed = fixed.replace(/\.?0+$/, '');
        }
        if (!allowNegative(el) && fixed.charAt(0) === '-') {
            fixed = fixed.slice(1);
        }
        return fixed;
    }

    function enhance(el) {
        if (!el || el.__moneyEnhanced) {
            return;
        }
        el.__moneyEnhanced = true;

        var initial = nativeValue.get.call(el);
        el.type = 'text';
        el.setAttribute('inputmode', 'decimal');
        el.setAttribute('autocomplete', 'off');
        el.classList.add('text-right');

        var raw = '';

        function render() {
            nativeValue.set.call(el, formatRaw(raw, el));
        }

        Object.defineProperty(el, 'value', {
            configurable: true,
            get: function () {
                return raw;
            },
            set: function (v) {
                raw = normalizeAssigned(v, el);
                render();
            },
        });

        if (initial !== '') {
            raw = normalizeAssigned(initial, el);
            render();
        }

        el.addEventListener('input', function () {
            var caret = el.selectionStart;
            var before = nativeValue.get.call(el);
            var digitsBeforeCaret = before.slice(0, caret === null ? before.length : caret).replace(/[^0-9]/g, '').length;
            var commaTyped = before.indexOf(',') !== -1;

            raw = parseDisplay(before, el);
            var shown = formatRaw(raw, el);
            // Pertahankan koma yang baru diketik sebelum ada digit desimal
            if (commaTyped && decimalsOf(el) > 0 && shown.indexOf(',') === -1 && raw !== '' && raw !== '-') {
                shown += ',';
            }
            nativeValue.set.call(el, shown);

            // Pulihkan posisi kursor berdasarkan jumlah digit sebelum kursor
            var pos = 0;
            var seen = 0;
            while (pos < shown.length && seen < digitsBeforeCaret) {
                if (/[0-9]/.test(shown.charAt(pos))) {
                    seen++;
                }
                pos++;
            }
            try {
                el.setSelectionRange(pos, pos);
            } catch (e) { /* tipe input tidak mendukung seleksi */ }
        });

        el.addEventListener('blur', function () {
            if (raw === '-' || raw === '.') {
                raw = '';
            }
            var decimals = decimalsOf(el);
            if (raw !== '' && el.hasAttribute('data-money-pad') && decimals > 0) {
                raw = parseFloat(raw).toFixed(decimals);
            }
            render();
        });

        el.addEventListener('focus', function () {
            if (el.select && raw === '0') {
                el.select();
            }
        });

        if (el.form && !el.form.__moneyFormdata) {
            el.form.__moneyFormdata = true;
            el.form.addEventListener('formdata', function (e) {
                el.form.querySelectorAll('input[data-money]').forEach(function (input) {
                    if (input.name) {
                        e.formData.set(input.name, input.value);
                    }
                });
            });
        }
    }

    function enhanceAll(root) {
        (root || document).querySelectorAll('input[data-money]').forEach(enhance);
    }

    window.MoneyInput = {
        enhance: enhance,
        enhanceAll: enhanceAll,
        format: function (n, decimals) {
            var fixed = Number(n || 0).toFixed(decimals === undefined ? 2 : decimals);
            return formatRaw(fixed, document.createElement('input'));
        },
    };

    function init() {
        enhanceAll(document);
        new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                m.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) {
                        return;
                    }
                    if (node.matches && node.matches('input[data-money]')) {
                        enhance(node);
                    }
                    if (node.querySelectorAll) {
                        enhanceAll(node);
                    }
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
