@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'p-3 rounded-md bg-[#D1FAE5] text-[#047857] text-sm font-medium']) }}>
        {{ $status === 'profile-updated' ? 'Profil berhasil diperbarui.' : $status }}
    </div>
@endif
