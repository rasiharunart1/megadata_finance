(function () {
    'use strict';

    // Intercept submit form bertanda data-ajax: kirim via fetch, render error inline, redirect via JS.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.matches('form[data-ajax]')) return;
        e.preventDefault();
        submitAjax(form);
    }, true);

    function submitAjax(form) {
        var submitBtn = form.querySelector('[type="submit"]');
        var btnLabel = submitBtn ? submitBtn.textContent : null;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';
        }

        var csrf = document.querySelector('meta[name="csrf-token"]');
        var headers = {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        };
        if (csrf) headers['X-CSRF-TOKEN'] = csrf.getAttribute('content');

        var method = form.getAttribute('method') || 'POST';
        var methodInput = form.querySelector('input[name="_method"]');
        if (methodInput) method = methodInput.value;

        fetch(form.action, {
            method: method,
            headers: headers,
            body: new FormData(form)
        })
        .then(function (res) {
            var contentType = res.headers.get('content-type') || '';
            if (contentType.indexOf('application/json') === -1) {
                // Controller tanpa JSON branch: fetch mengikuti redirect 302 ke HTML.
                window.location.href = res.url || window.location.href;
                return { skip: true };
            }
            return res.json().then(function (json) { return { ok: res.ok, json: json }; });
        })
        .then(function (result) {
            if (result.skip) return;
            if (result.ok && result.json.ok) {
                window.location.href = result.json.redirect || window.location.href;
                return;
            }
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = btnLabel;
            }
            renderErrors(form, result.json.errors || { _: [result.json.message || 'Terjadi kesalahan tak terduga.'] });
        })
        .catch(function () {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = btnLabel;
            }
            renderErrors(form, { _: ['Gagal terhubung ke server.'] });
        });
    }

    // Laravel key "lines.0.account_id" -> input name "lines[0][account_id]"
    function keyToName(key) {
        var parts = key.split('.');
        var name = parts[0];
        for (var i = 1; i < parts.length; i++) name += '[' + parts[i] + ']';
        return name;
    }

    function renderErrors(form, errors) {
        clearErrors(form);

        Object.keys(errors).forEach(function (key) {
            var messages = Array.isArray(errors[key]) ? errors[key] : [errors[key]];

            if (key === '_' || !key) {
                form.prepend(generalBox(messages));
                return;
            }

            var input = form.querySelector('[name="' + keyToName(key) + '"]') || form.querySelector('[name="' + key + '"]');
            if (!input) {
                form.prepend(generalBox(messages));
                return;
            }

            var p = document.createElement('p');
            p.className = 'mt-1 text-sm text-[#BE123C]';
            p.setAttribute('data-ajax-error', key);
            p.textContent = messages.join(' ');
            input.insertAdjacentElement('afterend', p);
            input.classList.add('border-[#BE123C]');
            (form.__ajaxMarked = form.__ajaxMarked || []).push(input);
        });
    }

    function generalBox(messages) {
        var box = document.createElement('div');
        box.className = 'border-l-4 border-rose-500 bg-rose-50 text-sm text-rose-700 px-4 py-2';
        box.setAttribute('data-ajax-error', 'general');
        box.textContent = messages.join(' ');
        return box;
    }

    function clearErrors(form) {
        form.querySelectorAll('[data-ajax-error]').forEach(function (el) { el.remove(); });
        (form.__ajaxMarked || []).forEach(function (el) { el.classList.remove('border-[#BE123C]'); });
        form.__ajaxMarked = [];
    }
})();
