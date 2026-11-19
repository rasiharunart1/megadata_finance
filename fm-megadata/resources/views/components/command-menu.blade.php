@props(['items' => []])
{{-- Command menu (Ctrl/Cmd + K): cari halaman, Enter untuk membuka. Daftar berasal dari App\Support\Navigation. --}}
<div x-data="{
        open: false, query: '', index: 0,
        items: @js($items),
        get results() {
            const q = this.query.trim().toLowerCase();
            return q ? this.items.filter(i => (i.label + ' ' + i.group).toLowerCase().includes(q)) : this.items;
        },
        show() { this.open = true; this.query = ''; this.index = 0; this.$nextTick(() => this.$refs.q.focus()); },
        go() { const r = this.results[this.index]; if (r) { window.location.href = r.href; } },
        move(d) { const n = this.results.length; if (n) { this.index = (this.index + d + n) % n; this.$nextTick(() => this.$refs.list.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' })); } }
     }"
     @keydown.window.ctrl.k.prevent="show()" @keydown.window.meta.k.prevent="show()"
     @open-command.window="show()"
     @keydown.escape.window="open = false">
    <div x-cloak x-show="open" class="fixed inset-0 z-[70] flex items-start justify-center px-3 pt-[12vh]" role="dialog" aria-modal="true" aria-label="Cari halaman">
        <div class="backdrop absolute inset-0" @click="open = false" x-transition.opacity></div>
        <div class="modal-panel relative w-full max-w-lg" x-transition.opacity.duration.150ms>
            <div class="flex items-center gap-2 border-b px-3">
                <x-icon name="search" class="text-muted-foreground" />
                <input x-ref="q" x-model="query" @input="index = 0" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="go()"
                       type="text" placeholder="Cari halaman…" autocomplete="off"
                       class="h-12 w-full border-0 bg-transparent px-0 text-sm focus:outline-none focus:ring-0 placeholder:text-muted-foreground">
                <span class="kbd">Esc</span>
            </div>
            <ul x-ref="list" class="max-h-80 overflow-y-auto p-1.5" role="listbox">
                <template x-for="(item, i) in results" :key="item.href">
                    <li role="option" :aria-selected="i === index" :data-active="i === index">
                        <a :href="item.href" @mousemove="index = i"
                           class="flex items-center justify-between gap-3 rounded-md px-2.5 py-2 text-sm"
                           :class="i === index ? 'bg-accent text-accent-foreground' : ''">
                            <span x-text="item.label"></span>
                            <span class="text-xs text-muted-foreground" x-text="item.group"></span>
                        </a>
                    </li>
                </template>
                <li x-show="results.length === 0" class="px-3 py-8 text-center text-sm text-muted-foreground">Tidak ada halaman yang cocok.</li>
            </ul>
        </div>
    </div>
</div>
