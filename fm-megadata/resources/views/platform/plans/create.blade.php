<x-platform-layout>
    <div class="max-w-xl mx-auto space-y-4">
        <div>
            <h2 class="text-lg font-semibold text-foreground">Paket Baru</h2>
            <p class="text-[13px] text-muted-foreground">Batas paket langsung berlaku untuk perusahaan yang memakainya.</p>
        </div>

        <form method="POST" action="{{ route('platform.plans.store') }}" class="card p-5 space-y-4">
            @csrf
            @include('platform.plans._form')

            <div class="flex items-center justify-end gap-2 pt-2">
                <a href="{{ route('platform.plans.index') }}" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</a>
                <button type="submit" class="btn-primary !py-2 !px-4 text-[13px]">Buat Paket</button>
            </div>
        </form>
    </div>
</x-platform-layout>
