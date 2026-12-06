<x-platform-layout>
    <div class="max-w-xl mx-auto space-y-4">
        <div>
            <h2 class="text-lg font-semibold text-foreground">Edit Paket: {{ $plan->name }}</h2>
            <p class="text-[13px] text-muted-foreground">
                Dipakai {{ $plan->tenants_count }} perusahaan. Perubahan batas langsung berlaku untuk semuanya.
            </p>
        </div>

        <form method="POST" action="{{ route('platform.plans.update', $plan) }}" class="card p-5 space-y-4">
            @csrf
            @method('PUT')
            @include('platform.plans._form', ['plan' => $plan])

            <div class="flex items-center justify-end gap-2 pt-2">
                <a href="{{ route('platform.plans.index') }}" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</a>
                <button type="submit" class="btn-primary !py-2 !px-4 text-[13px]">Simpan</button>
            </div>
        </form>
    </div>
</x-platform-layout>
