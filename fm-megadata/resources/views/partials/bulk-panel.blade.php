{{-- Shared bulk-input UI. Include di create view dengan @include('partials.bulk-panel', [...]) --}}
@php
    $bulkUrl = $bulkUrl ?? '';
    $bulkColumns = $bulkColumns ?? [];
    $bulkExample = $bulkExample ?? '';
    $bulkHint = $bulkHint ?? '';
@endphp
<div id="bulk-panel" class="card hidden">
    <div class="space-y-4">
        <div>
            <h3 class="font-semibold text-brand-950">Bulk Input (Paste dari Excel)</h3>
            <p class="mt-1 text-xs text-[#64748B]">{{ $bulkHint }}</p>
        </div>

        <div>
            <label for="bulk-data" class="label">Data (satu baris = satu entri)</label>
            <textarea id="bulk-data" rows="8" class="input font-mono text-sm" placeholder="{{ $bulkExample }}" spellcheck="false"></textarea>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" id="bulk-copy-example" class="btn-secondary text-sm">Salin Contoh Format</button>
            <button type="button" id="bulk-clear" class="btn-secondary text-sm">Kosongkan</button>
        </div>

        <div id="bulk-preview-wrap" class="hidden">
            <div class="flex items-center justify-between mb-2">
                <h4 class="text-sm font-semibold text-[#1E293B]">Preview <span id="bulk-count" class="font-normal text-[#64748B]"></span></h4>
            </div>
            <div class="overflow-x-auto max-h-72">
                <table class="table-fin" id="bulk-preview-table">
                    <thead>
                        <tr>
                            <th class="w-8">#</th>
                            @foreach ($bulkColumns as $col)
                                <th>{{ $col }}</th>
                            @endforeach
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="bulk-preview-body"></tbody>
                </table>
            </div>
        </div>

        <div id="bulk-errors" class="hidden border-l-4 border-rose-500 bg-rose-50 text-sm text-rose-700 px-4 py-2 space-y-1"></div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" id="bulk-submit" class="btn-primary">Simpan Semua (Bulk)</button>
        </div>
    </div>
</div>
