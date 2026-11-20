// Mengisi kode akun otomatis saat kategori dipilih (form Akun Baru).
// Kode yang sudah diketik atau diubah pengguna tidak ditimpa.
(function () {
    document.addEventListener('input', function (e) {
        var el = e.target;
        if (el && el.matches && el.matches('input[name="code"]') && el.form && el.form.querySelector('select[data-suggest-url]')) {
            el.dataset.userEdited = el.value ? '1' : '0';
        }
    });

    document.addEventListener('change', function (e) {
        var select = e.target;
        if (!select || !select.matches || !select.matches('select[data-suggest-url]') || !select.value || !select.form) {
            return;
        }
        var input = select.form.querySelector('input[name="code"]');
        if (!input || (input.dataset.userEdited === '1' && input.value)) {
            return;
        }
        var url = select.dataset.suggestUrl + '?category=' + encodeURIComponent(select.value);
        fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (data && data.code && !(input.dataset.userEdited === '1' && input.value)) {
                    input.value = data.code;
                    input.dataset.userEdited = '0';
                }
            })
            .catch(function () { /* usulan kode bersifat opsional */ });
    });
})();

// Saldo normal mengikuti kategori (Aset/Biaya = D, lainnya = K) kecuali "akun pengurang" dicentang.
(function () {
    var debitCategories = ['aset_lancar', 'aset_tidak_lancar', 'biaya_produksi', 'biaya_operasional', 'beban_lain'];
    document.addEventListener('change', function (e) {
        var select = e.target;
        if (!select || !select.matches || !select.matches('select[data-suggest-url]') || !select.form) {
            return;
        }
        var normal = select.form.querySelector('select[name="normal_balance"]');
        var contra = select.form.querySelector('input[name="is_contra"]');
        if (normal && select.value && !(contra && contra.checked)) {
            normal.value = debitCategories.indexOf(select.value) !== -1 ? 'D' : 'K';
        }
    });
})();
