{{-- Aset Vite (font Inter + JetBrains Mono dihosting lokal lewat CSS), dan pemasangan tema sebelum paint (anti-FOUC) --}}

@vite(['resources/css/app.css', 'resources/js/app.js'])

<script>
    (function () {
        try {
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        } catch (e) { /* noop */ }
    })();
</script>
