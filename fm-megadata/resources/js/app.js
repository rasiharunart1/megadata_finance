

import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Dark / light mode toggle — class .dark di <html>, preferensi disimpan di localStorage.
// Script anti-FOUC di layout blade sudah memasang class sebelum paint.
window.toggleTheme = function () {
    const root = document.documentElement;
    const isDark = root.classList.toggle('dark');
    try {
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    } catch (e) { /* storage penuh/blocked — abaikan */ }
};

// ===== Bulk actions: select / select-all + floating action bar =====
// Checkbox per baris memakai attribute form="bulk-form" sehingga ikut tersubmit
// meskipun berada di luar elemen <form id="bulk-form">.

window.bulkToggleAll = function (source) {
    document.querySelectorAll('input[name="ids[]"]').forEach(function (cb) {
        cb.checked = source.checked;
    });
    window.updateBulkBar();
};

window.updateBulkBar = function () {
    const bar = document.getElementById('bulk-bar');
    if (!bar) return;
    const checked = document.querySelectorAll('input[name="ids[]"]:checked');
    const counter = document.getElementById('bulk-counter');
    if (counter) counter.textContent = checked.length + ' dipilih';
    bar.classList.toggle('hidden', checked.length === 0);
};

window.bulkSubmit = function (url, confirmMsg, method) {
    const form = document.getElementById('bulk-form');
    if (!form) return;
    if (confirmMsg && !window.confirm(confirmMsg)) return;
    // Form HTML hanya bisa POST/GET — route DELETE/PUT butuh method spoofing.
    let spoof = form.querySelector('input[name="_method"]');
    if (!spoof) {
        spoof = document.createElement('input');
        spoof.type = 'hidden';
        spoof.name = '_method';
        form.appendChild(spoof);
    }
    spoof.value = (method || 'POST').toUpperCase();
    form.action = url;
    form.submit();
};

window.bulkClear = function () {
    document.querySelectorAll('input[name="ids[]"]').forEach(function (cb) {
        cb.checked = false;
    });
    const selectAll = document.getElementById('bulk-select-all');
    if (selectAll) selectAll.checked = false;
    window.updateBulkBar();
};

// Bulk reject jurnal: butuh alasan dari modal sebelum submit.
window.bulkRejectSubmit = function (url) {
    const form = document.getElementById('bulk-form');
    if (!form) return;
    const reason = (document.getElementById('bulk-reject-reason') || {}).value || '';
    if (!reason.trim()) {
        window.alert('Alasan penolakan wajib diisi.');
        return;
    }
    form.querySelector('input[name="rejection_reason"]')?.remove();
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'rejection_reason';
    input.value = reason.trim();
    form.appendChild(input);
    form.action = url;
    form.submit();
};

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[name="ids[]"]').forEach(function (cb) {
        cb.addEventListener('change', window.updateBulkBar);
    });
    window.updateBulkBar();
});

Alpine.start();
