@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'p-3 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium']) }}>
        {{ $status === 'profile-updated' ? 'Profil berhasil diperbarui.' : $status }}
    </div>
@endif
