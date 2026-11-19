/**
 * Tabel gaya spreadsheet: geser horizontal saja.
 * - Sentuh (mobile): ditangani browser lewat overflow-x + touch-action: pan-x pan-y.
 * - Mouse (desktop): tekan dan seret untuk menggeser kiri/kanan, seperti menyeret lembar kerja.
 * Seret tidak aktif di atas input, tombol, atau tautan agar tidak mengganggu klik.
 */
(function () {
    'use strict';

    var DRAG_THRESHOLD = 4;

    function enhance(wrap) {
        if (wrap.__sheetSwipe) {
            return;
        }
        wrap.__sheetSwipe = true;

        var startX = 0;
        var startLeft = 0;
        var dragging = false;
        var moved = false;

        wrap.addEventListener('mousedown', function (e) {
            if (e.button !== 0 || e.target.closest('a, button, input, select, textarea, label')) {
                return;
            }
            if (wrap.scrollWidth <= wrap.clientWidth) {
                return;
            }
            dragging = true;
            moved = false;
            startX = e.pageX;
            startLeft = wrap.scrollLeft;
        });

        window.addEventListener('mousemove', function (e) {
            if (!dragging) {
                return;
            }
            var dx = e.pageX - startX;
            if (!moved && Math.abs(dx) < DRAG_THRESHOLD) {
                return;
            }
            moved = true;
            wrap.classList.add('is-dragging');
            wrap.scrollLeft = startLeft - dx;
            e.preventDefault();
        });

        window.addEventListener('mouseup', function () {
            if (!dragging) {
                return;
            }
            dragging = false;
            wrap.classList.remove('is-dragging');
        });
    }

    function init() {
        document.querySelectorAll('.sheet-scroll').forEach(enhance);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
