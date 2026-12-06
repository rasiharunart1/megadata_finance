{{-- Tombol kirim ulang kode dengan hitung mundur. Variabel: $action (URL POST), $resendIn (detik). --}}
<form method="POST" action="{{ $action }}"
      x-data="{ wait: {{ (int) $resendIn }}, timer: null,
                get label() { const m = Math.floor(this.wait / 60), s = String(this.wait % 60).padStart(2, '0'); return m + ':' + s; } }"
      x-init="timer = setInterval(() => { if (wait > 0) wait--; else clearInterval(timer) }, 1000)">
    @csrf
    <button type="submit" class="font-medium text-primary underline-offset-4 hover:underline disabled:cursor-not-allowed disabled:text-muted-foreground disabled:no-underline"
            :disabled="wait > 0">
        <span x-show="wait === 0">Kirim ulang kode</span>
        <span x-show="wait > 0" x-cloak>Kirim ulang dalam <span class="tabular-nums" x-text="label"></span></span>
    </button>
</form>
