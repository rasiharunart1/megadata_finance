{{-- Shared bulk-input UI. Include di create view dengan @include('partials.bulk-panel', [...]) --}}
@php
    $bulkUrl = $bulkUrl ?? '';
    $bulkColumns = $bulkColumns ?? [];
    $bulkExample = $bulkExample ?? '';
    $bulkHint = $bulkHint ?? '';
    $bulkTenantSelectId = $bulkTenantSelectId ?? 'bulk_tenant_id';
    $bulkTenants = $bulkTenants ?? null;
    $bulkSelectedTenantId = $bulkSelectedTenantId ?? null;
@endphp
<div id="bulk-panel" class="rounded-xl border border-card-border bg-surface-light/40 p-4 sm:p-5 hidden">
    <div class="space-y-4">
        <div>
            <h3 class="font-heading font-semibold text-brand-950 text-base">Bulk Input (Paste dari Excel)</h3>
            <p class="mt-1 text-xs text-slate-500">{{ $bulkHint }}</p>
        </div>

        @if($bulkTenants !== null && $bulkTenants->isNotEmpty())
            <div class="max-w-xs">
                <label for="{{ $bulkTenantSelectId }}" class="label">Perusahaan</label>
                <select id="{{ $bulkTenantSelectId }}" class="input">
                    @foreach($bulkTenants as $tenant)
                        <option value="{{ $tenant->id }}" @selected((string) ($bulkSelectedTenantId ?? null) === (string) $tenant->id)>{{ $tenant->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label for="bulk-data" class="label">Data (satu baris = satu entri)</label>
            <textarea id="bulk-data" rows="7" class="input font-mono text-xs sm:text-sm" placeholder="{{ $bulkExample }}" spellcheck="false"></textarea>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" id="bulk-copy-example" class="btn-secondary text-xs sm:text-sm">Salin Contoh Format</button>
            <button type="button" id="bulk-clear" class="btn-secondary text-xs sm:text-sm">Kosongkan</button>
        </div>

        <div id="bulk-preview-wrap" class="hidden space-y-2">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-semibold text-brand-950 font-heading">Preview <span id="bulk-count" class="font-normal font-mono text-xs text-slate-500"></span></h4>
            </div>
            <div class="overflow-x-auto max-h-72 border border-card-border rounded-xl">
                <table class="table-fin min-w-[720px] whitespace-nowrap" id="bulk-preview-table">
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

        <div id="bulk-errors" class="hidden rounded-lg border-l-4 border-rose-500 bg-rose-50 dark:bg-rose-950/30 text-sm text-rose-700 dark:text-rose-300 px-4 py-2 space-y-1 font-medium"></div>

        <div class="flex justify-end gap-2 pt-2 border-t border-card-border">
            <button type="button" id="bulk-submit" class="btn-primary">Simpan Semua (Bulk)</button>
        </div>
    </div>
</div>
