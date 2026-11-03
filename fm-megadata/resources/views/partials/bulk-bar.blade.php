{{-- Form + floating action bar untuk bulk CRUD (select / select-all).
    Checkbox per baris memakai attribute form="bulk-form" agar ikut tersubmit.
    Slot: tombol aksi (masing-masing memanggil bulkSubmit(url, pesanKonfirmasi)). --}}
<form id="bulk-form" method="POST" action="" class="hidden">
    @csrf
    <input type="hidden" name="rejection_reason" value="">
</form>

<div id="bulk-bar" class="hidden fixed bottom-4 left-1/2 -translate-x-1/2 z-40 max-w-[95vw]">
    <div class="flex items-center flex-wrap gap-2 sm:gap-3 px-4 py-2 bg-surface-card border border-card-border rounded-xl shadow-xl backdrop-blur-md">
        <span id="bulk-counter" class="chip text-[12px] font-semibold">0 dipilih</span>
        {{ $slot }}
        <button type="button" onclick="bulkClear()" class="btn-secondary !px-3 !py-1.5 text-[12px]">Batal</button>
    </div>
</div>
