{{--
    Input kode OTP 6 kotak. Nilai gabungan dikirim lewat input tersembunyi name="code".
    - Mengetik pindah ke kotak berikutnya; Backspace di kotak kosong mundur.
    - Menempel (paste) 6 angka langsung mengisi semua kotak.
    - autocomplete="one-time-code" agar keyboard ponsel menawarkan kode dari notifikasi.
    - Kode lengkap 6 digit langsung mengirim form (autoSubmit).
--}}
@php $hasError = $errors->has('code'); @endphp
<fieldset x-data="{
        digits: ['', '', '', '', '', ''],
        get code() { return this.digits.join('') },
        fill(text, start = 0) {
            const nums = (text || '').replace(/\D/g, '').slice(0, 6 - start).split('');
            nums.forEach((n, i) => this.digits[start + i] = n);
            const next = Math.min(start + nums.length, 5);
            this.$nextTick(() => this.$refs['d' + next]?.focus());
            this.maybeSubmit();
        },
        onInput(i, event) {
            const value = event.target.value.replace(/\D/g, '');
            if (value.length > 1) { this.fill(value, i); return; }
            this.digits[i] = value;
            event.target.value = value;
            if (value && i < 5) this.$refs['d' + (i + 1)].focus();
            this.maybeSubmit();
        },
        onKeydown(i, event) {
            if (event.key === 'Backspace' && !this.digits[i] && i > 0) {
                this.digits[i - 1] = '';
                this.$refs['d' + (i - 1)].focus();
                event.preventDefault();
            } else if (event.key === 'ArrowLeft' && i > 0) {
                this.$refs['d' + (i - 1)].focus();
            } else if (event.key === 'ArrowRight' && i < 5) {
                this.$refs['d' + (i + 1)].focus();
            }
        },
        maybeSubmit() {
            if ({{ ($autoSubmit ?? true) ? 'true' : 'false' }} && this.code.length === 6) {
                this.$nextTick(() => this.$root.closest('form').requestSubmit());
            }
        },
    }" x-init="$refs.d0.focus()">
    <legend class="label">Kode verifikasi</legend>
    <div class="mx-auto grid max-w-xs grid-cols-6 gap-2" @paste.prevent="fill($event.clipboardData.getData('text'))">
        @for ($i = 0; $i < 6; $i++)
            <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6"
                   x-ref="d{{ $i }}" :value="digits[{{ $i }}]"
                   @input="onInput({{ $i }}, $event)" @keydown="onKeydown({{ $i }}, $event)" @focus="$event.target.select()"
                   @if ($i === 0) autocomplete="one-time-code" @else autocomplete="off" @endif
                   aria-label="Digit {{ $i + 1 }} dari 6"
                   class="input h-14 w-full min-w-0 !px-0 text-center font-mono text-2xl font-semibold tabular-nums {{ $hasError ? 'input-error' : '' }}">
        @endfor
    </div>
    <input type="hidden" name="code" :value="code">
    @error('code') <p class="form-error mt-2" role="alert">{{ $message }}</p> @enderror
</fieldset>
