<x-guest-layout>
    <div class="card !p-6">
        <h1 class="text-base font-heading font-semibold text-slate-900">Lupa password</h1>
        <p class="mt-1 text-sm text-slate-500">
            Ajukan permintaan reset ke administrator platform. Mereka akan menghubungi Anda untuk memastikan identitas,
            lalu memberikan password sementara yang wajib Anda ganti saat masuk.
        </p>

        <form method="POST" action="{{ route('password.request.store') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="email" class="label">Email akun</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="input {{ $errors->has('email') ? 'border-[#BE123C]' : '' }}" placeholder="nama@perusahaan.co.id">
                @error('email') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="contact" class="label">Nomor WhatsApp / telepon <span class="text-slate-400 font-normal normal-case">(opsional, agar mudah dihubungi)</span></label>
                <input id="contact" type="text" name="contact" value="{{ old('contact') }}" maxlength="60" inputmode="tel" class="input {{ $errors->has('contact') ? 'border-[#BE123C]' : '' }}" placeholder="0812xxxxxxx">
                @error('contact') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="note" class="label">Catatan <span class="text-slate-400 font-normal normal-case">(opsional)</span></label>
                <textarea id="note" name="note" rows="2" maxlength="300" class="input {{ $errors->has('note') ? 'border-[#BE123C]' : '' }}" placeholder="Mis. nama perusahaan dan jabatan Anda">{{ old('note') }}</textarea>
                @error('note') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn-primary w-full justify-center">Kirim permintaan</button>
        </form>

        <p class="mt-4 text-center text-sm"><a href="{{ route('login') }}" class="text-brand-600 hover:text-brand-700 font-medium">Kembali ke login</a></p>
    </div>
</x-guest-layout>
