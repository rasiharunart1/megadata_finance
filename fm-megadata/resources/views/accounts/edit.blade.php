<x-app-layout title="Edit Akun">
    <div class="max-w-xl mx-auto">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-[#1E293B]">Edit Akun: <span class="font-mono">{{ $account->code }}</span></h2>
            <a href="{{ route('accounts.index') }}" class="btn-secondary">Kembali</a>
        </div>

        <div class="card">
            <form method="POST" action="{{ route('accounts.update', $account) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="code" class="label">Kode Akun</label>
                    <input id="code" type="text" name="code" value="{{ old('code', $account->code) }}" required class="input font-mono {{ $errors->has('code') ? 'border-[#BE123C]' : '' }}">
                    @error('code') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="name" class="label">Nama Akun</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $account->name) }}" required class="input {{ $errors->has('name') ? 'border-[#BE123C]' : '' }}">
                    @error('name') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="category" class="label">Kategori</label>
                    <select id="category" name="category" required class="input">
                        @foreach (\App\Http\Controllers\AccountController::CATEGORY_LABEL as $value => $label)
                            <option value="{{ $value }}" @selected(old('category', $account->category) === $value)>{{ $label }} (awalan {{ \App\Http\Controllers\AccountController::CATEGORY_PREFIX[$value] }})</option>
                        @endforeach
                    </select>
                    @error('category') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="normal_balance" class="label">Saldo Normal</label>
                    <select id="normal_balance" name="normal_balance" required class="input">
                        <option value="D" @selected(old('normal_balance', $account->normal_balance) === 'D')>D ? Debit</option>
                        <option value="K" @selected(old('normal_balance', $account->normal_balance) === 'K')>K ? Kredit</option>
                    </select>
                    @error('normal_balance') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="parent_id" class="label">Parent Akun</label>
                    <select id="parent_id" name="parent_id" class="input">
                        <option value="">-- Tanpa Parent (akun induk) --</option>
                        @foreach ($parents as $parent)
                            <option value="{{ $parent->id }}" @selected(old('parent_id', $account->parent_id) == $parent->id)>{{ $parent->code }} ? {{ $parent->name }}</option>
                        @endforeach
                    </select>
                    @error('parent_id') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="report_note" class="label">Catatan Laporan <span class="text-[#64748B] font-normal">(tampil di Neraca/Laba Rugi)</span></label>
                    <input id="report_note" type="text" name="report_note" value="{{ old('report_note', $account->report_note) }}" class="input" placeholder="mis. Termasuk saldo belum dikonfirmasi">
                    @error('report_note') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->is_active)) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                        Akun aktif
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="{{ route('accounts.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
