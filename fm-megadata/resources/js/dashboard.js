import Chart from 'chart.js/auto';

/*
 * Dashboard analitik. Semua angka dihitung backend (DashboardAnalyticsService); file ini hanya menampilkan.
 * Aturan visual (dataviz): garis 2px, grid hairline solid, maks. 2 seri berwarna (--viz-1, --viz-2),
 * laba/rugi memakai pasangan divergen (aksen vs merah), status selalu ikon + teks, tabel angka tersedia.
 */

const initial = window.dashboardData;
if (!initial) {
    throw new Error('window.dashboardData tidak ditemukan');
}
let current = initial;

// ===== Format angka (Indonesia) =====
const fmtRp = (v) => {
    const n = Number(v);
    const text = 'Rp ' + Math.abs(n).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    return n < 0 ? '(' + text + ')' : text;
};
const compact = (v) => {
    const n = Math.abs(Number(v));
    if (n >= 1e12) return (n / 1e12).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' T';
    if (n >= 1e9) return (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' M';
    if (n >= 1e6) return (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
    if (n >= 1e3) return (n / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
    return n.toLocaleString('id-ID', { maximumFractionDigits: 0 });
};
const compactSigned = (v) => (Number(v) < 0 ? '−' : '') + compact(v);
const fmtRpShort = (v) => (Number(v) < 0 ? '−' : '') + 'Rp ' + compact(v);
const fmtPct = (v) => (v === null || v === undefined ? '–' : Number(v).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + '%');
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const el = (id) => document.getElementById(id);

// ===== Warna dari token CSS (ikut tema) =====
const token = (name, alpha = 1) => {
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    return value ? `hsl(${value} / ${alpha})` : 'gray';
};
const palette = () => ({
    text: token('--muted-foreground'),
    grid: token('--border', 0.7),
    s1: token('--viz-1'),
    s1Soft: token('--viz-1', 0.12),
    s2: token('--viz-2'),
    neg: token('--destructive'),
    muted: token('--muted-foreground', 0.55),
    surface: token('--card'),
    fg: token('--foreground'),
});

Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.font.size = 12;
Chart.defaults.animation = false;

// ===== Ikon kecil (status selalu ikon + teks) =====
const ICON = {
    good: '<svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>',
    warning: '<svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>',
    neutral: '<svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 12h8"/></svg>',
};
ICON.critical = ICON.warning;
const STATUS_LABEL = { good: 'Sehat', warning: 'Perhatikan', critical: 'Kritis' };

// ===== Plugin Chart.js =====
// Garis bantu vertikal saat hover (crosshair) untuk grafik garis.
const crosshair = {
    id: 'crosshair',
    afterDatasetsDraw(chart) {
        const active = chart.tooltip?.getActiveElements?.() ?? [];
        if (!active.length) return;
        const { ctx, chartArea } = chart;
        const x = active[0].element.x;
        ctx.save();
        ctx.strokeStyle = palette().muted;
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(x, chartArea.top);
        ctx.lineTo(x, chartArea.bottom);
        ctx.stroke();
        ctx.restore();
    },
};
// Label nama seri di ujung kanan garis (label langsung, legend tetap ada).
const endLabels = {
    id: 'endLabels',
    afterDatasetsDraw(chart) {
        const { ctx } = chart;
        ctx.save();
        ctx.font = '600 11px Inter, ui-sans-serif, system-ui, sans-serif';
        ctx.textBaseline = 'middle';
        const placed = [];
        chart.data.datasets.forEach((ds, i) => {
            const meta = chart.getDatasetMeta(i);
            if (meta.hidden || !meta.data.length) return;
            const point = meta.data[meta.data.length - 1];
            let y = point.y;
            placed.forEach((py) => { if (Math.abs(py - y) < 13) y = py + (y >= py ? 13 : -13); });
            placed.push(y);
            ctx.fillStyle = palette().fg;
            ctx.fillText(ds.label, point.x + 8, y);
        });
        ctx.restore();
    },
};

const axisY = () => ({
    border: { display: false },
    grid: { color: palette().grid, drawTicks: false },
    ticks: { color: palette().text, padding: 8, maxTicksLimit: 6, callback: (v) => compactSigned(v) },
});
const axisX = () => ({
    border: { color: palette().grid },
    grid: { display: false },
    ticks: { color: palette().text, maxRotation: 0, autoSkipPadding: 12 },
});

// ===== Grafik =====
const charts = {};
// Data jarang (< 8 titik): tampilkan penanda agar tiap bulan terbaca; data padat cukup garis.
const markerSize = (d) => (d.trend.length < 8 ? 3.5 : 0);

function buildTrend(d) {
    const canvas = el('chart-trend');
    if (!canvas) return;
    const p = palette();
    charts.trend = new Chart(canvas, {
        type: 'line',
        data: {
            labels: d.trend.map((m) => m.label),
            datasets: [
                { label: 'Pendapatan', data: d.trend.map((m) => m.revenue), borderColor: p.s1, backgroundColor: p.s1, borderWidth: 2, pointRadius: markerSize(d), pointHoverRadius: 5, pointHitRadius: 14, tension: 0 },
                { label: 'Beban', data: d.trend.map((m) => m.expense), borderColor: p.s2, backgroundColor: p.s2, borderWidth: 2, pointRadius: markerSize(d), pointHoverRadius: 5, pointHitRadius: 14, tension: 0 },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { right: 78, top: 6 } },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top', align: 'end', labels: { boxWidth: 10, boxHeight: 2, color: p.text } },
                tooltip: {
                    callbacks: {
                        label: (ctx) => ` ${ctx.dataset.label}: ${fmtRp(ctx.parsed.y)}`,
                        footer: (items) => {
                            const m = current.analytics.trend[items[0].dataIndex];
                            return `Laba bersih: ${fmtRp(m.profit)} · margin ${fmtPct(m.margin)}`;
                        },
                    },
                },
            },
            scales: { x: axisX(), y: { ...axisY(), beginAtZero: true } },
        },
        plugins: [crosshair, endLabels],
    });
}

function buildProfit(d) {
    const canvas = el('chart-profit');
    if (!canvas) return;
    charts.profit = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: d.trend.map((m) => m.label),
            datasets: [{
                label: 'Laba bersih',
                data: d.trend.map((m) => m.profit),
                backgroundColor: profitColors(d),
                borderRadius: 4,
                borderSkipped: 'start',
                maxBarThickness: 22,
                categoryPercentage: 0.7,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => {
                            const m = current.analytics.trend[ctx.dataIndex];
                            return [` ${m.profit < 0 ? 'Rugi' : 'Laba'}: ${fmtRp(m.profit)}`, ` Margin: ${fmtPct(m.margin)}`];
                        },
                    },
                },
            },
            scales: { x: axisX(), y: axisY() },
        },
    });
}
const profitColors = (d) => d.trend.map((m) => (m.profit < 0 ? palette().neg : palette().s1));

function cashEmptyState(d) {
    const box = el('cash-empty');
    const canvas = el('chart-cash');
    const empty = d.trend.every((m) => m.cashClosing === 0 && m.cashIn === 0 && m.cashOut === 0);
    box?.classList.toggle('hidden', !empty);
    canvas?.classList.toggle('invisible', empty);
}

function buildCash(d) {
    const canvas = el('chart-cash');
    if (!canvas) return;
    cashEmptyState(d);
    const p = palette();
    charts.cash = new Chart(canvas, {
        type: 'line',
        data: {
            labels: d.trend.map((m) => m.label),
            datasets: [{
                label: 'Saldo kas',
                data: d.trend.map((m) => m.cashClosing),
                borderColor: p.s1,
                backgroundColor: p.s1Soft,
                fill: 'origin',
                borderWidth: 2,
                pointRadius: markerSize(d),
                pointHoverRadius: 5,
                pointHitRadius: 14,
                tension: 0,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => {
                            const m = current.analytics.trend[ctx.dataIndex];
                            return [` Saldo akhir: ${fmtRp(m.cashClosing)}`, ` Kas masuk: ${fmtRp(m.cashIn)}`, ` Kas keluar: ${fmtRp(m.cashOut)}`, ` Arus bersih: ${fmtRp(m.cashNet)}`];
                        },
                    },
                },
            },
            scales: { x: axisX(), y: { ...axisY(), beginAtZero: true } },
        },
        plugins: [crosshair],
    });
}

// Sparkline di kartu KPI: garis abu-abu, titik bulan terpilih memakai warna aksen.
function buildSparks(d) {
    document.querySelectorAll('[data-tile]').forEach((tile) => {
        const key = tile.dataset.tile;
        const canvas = tile.querySelector('[data-spark]');
        const values = d.tiles[key]?.spark ?? [];
        if (!canvas) return;
        const p = palette();
        charts['spark-' + key] = new Chart(canvas, {
            type: 'line',
            data: {
                labels: values.map((_, i) => i),
                datasets: [{
                    data: values,
                    borderColor: p.muted,
                    borderWidth: 1.5,
                    tension: 0.3,
                    pointRadius: values.map((_, i) => (i === values.length - 1 ? 3 : 0)),
                    pointBackgroundColor: p.s1,
                    pointBorderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                events: [],
                layout: { padding: { top: 4, bottom: 4, right: 4 } },
                plugins: { legend: { display: false }, tooltip: { enabled: false } },
                scales: { x: { display: false }, y: { display: false } },
            },
        });
    });
}

// ===== Panel HTML =====
function renderTiles(d) {
    const a = d.analytics;
    document.querySelectorAll('[data-tile]').forEach((tile) => {
        const key = tile.dataset.tile;
        const t = a.tiles[key];
        if (!t) return;
        const value = tile.querySelector('[data-value]');
        value.textContent = fmtRpShort(t.value);
        value.title = fmtRp(t.value);
        value.classList.toggle('text-destructive', t.value < 0);

        const chip = tile.querySelector('[data-delta]');
        if (t.deltaPct === null || t.deltaPct === undefined) {
            chip.hidden = true;
        } else {
            const up = t.deltaPct > 0;
            const flat = Math.abs(t.deltaPct) < 0.05;
            const goodWhenUp = tile.dataset.goodWhen === 'up';
            chip.hidden = false;
            chip.dataset.tone = flat ? 'flat' : up === goodWhenUp ? 'good' : 'bad';
            chip.textContent = (flat ? '■ ' : up ? '▲ ' : '▼ ') + fmtPct(Math.abs(t.deltaPct));
            const ref = key === 'cash' ? 'awal bulan' : a.previousLabel;
            chip.title = `${flat ? 'Tetap' : up ? 'Naik' : 'Turun'} ${fmtPct(Math.abs(t.deltaPct))} dibanding ${ref}`;
            chip.setAttribute('aria-label', chip.title);
        }

        const sub = tile.querySelector('[data-sub]');
        if (key === 'cash') {
            sub.textContent = `Arus bersih bulan ini ${t.net >= 0 ? '+' : '−'}Rp ${compact(t.net)}`;
        } else if (key === 'profit') {
            sub.textContent = `Margin ${fmtPct(t.margin)} · tahun berjalan ${fmtRpShort(a.ytd.profit)}`;
        } else {
            sub.textContent = `Tahun berjalan ${fmtRpShort(a.ytd[key])}`;
        }
    });
}

function renderInsights(d) {
    const list = el('insights');
    if (!list) return;
    const items = d.analytics.insights;
    if (!items.length) {
        list.innerHTML = '<li class="text-muted-foreground">Belum cukup data untuk dirangkum. Insight muncul setelah ada jurnal approved.</li>';
        return;
    }
    list.innerHTML = items.map((i) => `
        <li class="flex items-start gap-2">
            <span class="status-text mt-0.5" data-status="${i.tone === 'neutral' ? '' : i.tone}">${ICON[i.tone] ?? ICON.neutral}</span>
            <span class="text-foreground">${esc(i.text)}</span>
        </li>`).join('');
}

function renderRatios(d) {
    const list = el('ratios');
    if (!list) return;
    list.innerHTML = d.analytics.ratios.map((r) => `
        <li>
            <div class="flex items-baseline justify-between gap-2 text-[13px]">
                <span class="font-medium text-foreground">${esc(r.label)}</span>
                <span class="flex items-center gap-1.5">
                    <span class="font-semibold tabular-nums text-foreground">${esc(r.display)}</span>
                    ${r.status ? `<span class="status-text inline-flex items-center gap-0.5 text-[11px] font-medium" data-status="${r.status}">${ICON[r.status]}${STATUS_LABEL[r.status]}</span>` : '<span class="text-[11px] text-muted-foreground">belum ada data</span>'}
                </span>
            </div>
            <div class="meter mt-1.5" data-status="${r.status ?? ''}" role="meter" aria-label="${esc(r.label)}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${Math.round(r.fill * 100)}" aria-valuetext="${esc(r.display)}"><span style="width:${(r.fill * 100).toFixed(1)}%"></span></div>
            <p class="mt-1 text-[11px] leading-snug text-muted-foreground">${esc(r.hint)}</p>
        </li>`).join('');
}

function renderMix(d) {
    document.querySelectorAll('[data-mix]').forEach((list) => {
        const key = list.dataset.mix;
        const mix = d.analytics[key];
        const total = document.querySelector(`[data-mix-total="${key}"]`);
        if (total) total.textContent = 'Total ' + fmtRpShort(mix.total);
        if (!mix.items.length) {
            list.innerHTML = '<li class="py-6 text-center text-sm text-muted-foreground">Belum ada transaksi di periode ini.</li>';
            return;
        }
        const max = Math.max(...mix.items.map((i) => i.share ?? 0), 1);
        list.innerHTML = mix.items.map((i) => `
            <li title="${esc(i.name)}: ${fmtRp(i.total)} (${fmtPct(i.share)})">
                <div class="flex items-baseline justify-between gap-3 text-[13px]">
                    <span class="min-w-0 truncate ${i.code ? 'text-foreground' : 'text-muted-foreground'}">${i.code ? `<span class="mr-1.5 font-mono text-[11px] text-muted-foreground">${esc(i.code)}</span>` : ''}${esc(i.name)}</span>
                    <span class="shrink-0 tabular-nums"><span class="font-medium text-foreground">${fmtRpShort(i.total)}</span> <span class="ml-1 inline-block w-12 text-right text-muted-foreground">${fmtPct(i.share)}</span></span>
                </div>
                <div class="rank-track mt-1"><div class="rank-bar" data-series="${i.code ? list.dataset.series : '0'}" style="width:${((i.share ?? 0) / max * 100).toFixed(1)}%;${i.code ? '' : 'background:hsl(var(--muted-foreground) / .45)'}"></div></div>
            </li>`).join('');
    });
}

function renderCashActivities(d) {
    const list = el('cash-activities');
    if (!list) return;
    const rows = d.analytics.cashActivities;
    const max = Math.max(...rows.map((r) => Math.abs(r.net)), 1);
    const allZero = rows.every((r) => r.net === 0);
    list.innerHTML = rows.map((r) => {
        const w = (Math.abs(r.net) / max * 50).toFixed(1);
        const bar = r.net === 0 ? '' : r.net > 0
            ? `<span class="absolute inset-y-0 left-1/2 rounded-r" style="width:${w}%;background:hsl(var(--viz-1))"></span>`
            : `<span class="absolute inset-y-0 right-1/2 rounded-l" style="width:${w}%;background:hsl(var(--destructive))"></span>`;
        return `
        <li>
            <div class="flex items-baseline justify-between gap-2 text-[13px]">
                <span class="text-foreground">${esc(r.label.replace('Aktivitas ', ''))}</span>
                <span class="font-medium tabular-nums ${r.net < 0 ? 'text-destructive' : 'text-foreground'}">${r.net > 0 ? '+' : ''}${fmtRp(r.net)}</span>
            </div>
            <div class="relative mt-1 h-2 rounded-full bg-muted" aria-hidden="true">${bar}<span class="absolute inset-y-[-3px] left-1/2 w-px bg-border"></span></div>
        </li>`;
    }).join('') + `<li class="pt-1 text-[11px] leading-snug text-muted-foreground">${allZero ? 'Belum ada mutasi akun kas/bank di periode ini. Pastikan akun kas ditandai "akun kas" di Daftar Akun.' : 'Kanan = kas masuk bersih, kiri = kas keluar bersih.'}</li>`;
}

function renderStructure(d) {
    const box = el('structure');
    if (!box) return;
    const s = d.analytics.structure;
    if (s.liabilitiesShare === null) {
        box.innerHTML = '<p class="py-6 text-center text-sm text-muted-foreground">Belum ada saldo hutang atau ekuitas.</p>';
        return;
    }
    const seg = (share, color, label) => (share > 0
        ? `<span style="width:${share}%;background:${color}" title="${label} ${fmtPct(share)}">${share >= 14 ? fmtPct(share) : ''}</span>` : '');
    box.innerHTML = `
        <p class="text-xs text-muted-foreground">Total aset</p>
        <p class="text-xl font-semibold tracking-tight text-foreground" title="${fmtRp(s.assets)}">${fmtRpShort(s.assets)}</p>
        <div class="seg-bar mt-3" role="img" aria-label="Hutang ${fmtPct(s.liabilitiesShare)}, ekuitas ${fmtPct(s.equityShare)}">
            ${seg(s.liabilitiesShare, 'hsl(var(--viz-2))', 'Hutang')}${seg(s.equityShare, 'hsl(var(--viz-1))', 'Ekuitas')}
        </div>
        <dl class="mt-3 space-y-1.5 text-[13px]">
            <div class="flex items-center justify-between gap-2"><dt class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm" style="background:hsl(var(--viz-2))"></span>Hutang</dt><dd class="tabular-nums text-foreground">${fmtRpShort(s.liabilities)} <span class="ml-1 text-muted-foreground">${fmtPct(s.liabilitiesShare)}</span></dd></div>
            <div class="flex items-center justify-between gap-2"><dt class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm" style="background:hsl(var(--viz-1))"></span>Ekuitas</dt><dd class="tabular-nums text-foreground">${fmtRpShort(s.equity)} <span class="ml-1 text-muted-foreground">${fmtPct(s.equityShare)}</span></dd></div>
        </dl>
        ${s.equity < 0 ? `<p class="status-text mt-2 flex items-start gap-1 text-[11px]" data-status="critical">${ICON.critical} Ekuitas negatif: akumulasi rugi melebihi modal. Seluruh aset dibiayai hutang.</p>` : ''}
        ${s.balanced ? '' : `<p class="status-text mt-2 flex items-center gap-1 text-[11px]" data-status="warning">${ICON.warning} Neraca belum seimbang. Cek laporan Neraca.</p>`}`;
}

function renderBookkeeping(d) {
    const box = el('bookkeeping');
    if (!box) return;
    const b = d.analytics.bookkeeping;
    const stat = (label, value, status) => `
        <div class="rounded-xl bg-muted/60 px-3 py-2">
            <dt class="text-[11px] text-muted-foreground">${label}</dt>
            <dd class="text-lg font-semibold ${status ? 'status-text' : 'text-foreground'}" ${status ? `data-status="${status}"` : ''}>${b[value].toLocaleString('id-ID')}</dd>
        </div>`;
    let quota = '';
    if (b.quota) {
        if (b.quota.max === null) {
            quota = `<p class="mt-3 text-[12px] text-muted-foreground">Kuota jurnal paket: <span class="text-foreground">${b.quota.current.toLocaleString('id-ID')} bulan ini · tanpa batas</span></p>`;
        } else {
            const ratio = Math.min(1, b.quota.current / Math.max(1, b.quota.max));
            const status = ratio >= 1 ? 'critical' : ratio >= 0.8 ? 'warning' : '';
            quota = `
                <div class="mt-3">
                    <div class="flex items-baseline justify-between text-[12px]"><span class="text-muted-foreground">Kuota jurnal paket (bulan kalender ini)</span><span class="tabular-nums text-foreground">${b.quota.current.toLocaleString('id-ID')} / ${b.quota.max.toLocaleString('id-ID')}</span></div>
                    <div class="meter mt-1" data-status="${status}" role="meter" aria-label="Kuota jurnal" aria-valuemin="0" aria-valuemax="${b.quota.max}" aria-valuenow="${b.quota.current}"><span style="width:${(ratio * 100).toFixed(1)}%"></span></div>
                </div>`;
        }
    }
    box.innerHTML = `
        <dl class="grid grid-cols-2 gap-2">
            ${stat('Jurnal periode ini', 'total')}
            ${stat('Disetujui', 'approved')}
            ${stat('Draft (menunggu)', 'draft', b.draft > 0 ? 'warning' : '')}
            ${stat('Ditolak', 'rejected', b.rejected > 0 ? 'critical' : '')}
        </dl>${quota}`;
}

function renderTrendTable(d) {
    const body = el('trend-table');
    if (!body) return;
    body.innerHTML = [...d.analytics.trend].reverse().map((m) => `
        <tr>
            <td class="whitespace-nowrap">${esc(m.label)}</td>
            <td class="num">${fmtRp(m.revenue)}</td>
            <td class="num">${fmtRp(m.expense)}</td>
            <td class="num ${m.profit < 0 ? 'text-destructive' : ''}">${fmtRp(m.profit)}</td>
            <td class="num">${fmtPct(m.margin)}</td>
            <td class="num">${fmtRp(m.cashIn)}</td>
            <td class="num">${fmtRp(m.cashOut)}</td>
            <td class="num">${fmtRp(m.cashClosing)}</td>
        </tr>`).join('');
}

// ===== Tabel jurnal terbaru & antrean (tetap seperti sebelumnya) =====
function renderRecent(rows) {
    const tbody = el('recent-journals-body');
    if (!tbody) return;
    const statusMeta = { draft: ['Draft', 'badge-draft'], approved: ['Disetujui', 'badge-approved'], rejected: ['Ditolak', 'badge-rejected'] };
    tbody.innerHTML = rows.map((j, i) => `<tr>
            <td class="rownum">${i + 1}</td>
            <td><a href="${esc(j.url)}" class="font-mono text-primary hover:underline">${esc(j.journal_no)}</a></td>
            <td class="whitespace-nowrap">${esc(j.date)}</td>
            <td class="max-w-xs truncate">${esc(j.description)}</td>
            <td class="num">${fmtRp(j.total)}</td>
            <td><span class="${statusMeta[j.status]?.[1] ?? 'badge-reversed'}">${statusMeta[j.status]?.[0] ?? esc(j.status)}</span></td>
            <td>${esc(j.creator)}</td>
        </tr>`).join('');
    const count = el('recent-count');
    if (count) count.textContent = rows.length + ' jurnal terakhir';
}

function renderPending(rows) {
    const box = el('pending-queue');
    if (!box) return;
    box.closest('[data-pending-card]')?.classList.toggle('hidden', !rows.length);
    box.innerHTML = rows.map((j) => `<div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2.5">
            <div class="min-w-0">
                <a href="${esc(j.url)}" class="font-mono text-primary hover:underline">${esc(j.journal_no)}</a>
                <span class="ml-2 text-sm text-muted-foreground">${esc(j.description)}</span>
            </div>
            <div class="text-sm tabular-nums text-muted-foreground">${esc(j.creator)} &middot; ${fmtRp(j.total)}</div>
        </div>`).join('');
}

// ===== Render & update =====
function renderPanels(d) {
    if (!d.analytics) return;
    renderTiles(d);
    renderInsights(d);
    renderRatios(d);
    renderMix(d);
    renderCashActivities(d);
    renderStructure(d);
    renderBookkeeping(d);
    renderTrendTable(d);
}

function updateCharts(d) {
    const a = d.analytics;
    if (!a) return;
    const labels = a.trend.map((m) => m.label);
    if (charts.trend) {
        charts.trend.data.labels = labels;
        charts.trend.data.datasets[0].data = a.trend.map((m) => m.revenue);
        charts.trend.data.datasets[1].data = a.trend.map((m) => m.expense);
    }
    if (charts.profit) {
        charts.profit.data.labels = labels;
        charts.profit.data.datasets[0].data = a.trend.map((m) => m.profit);
        charts.profit.data.datasets[0].backgroundColor = profitColors(a);
    }
    cashEmptyState(a);
    if (charts.cash) {
        charts.cash.data.labels = labels;
        charts.cash.data.datasets[0].data = a.trend.map((m) => m.cashClosing);
    }
    Object.keys(a.tiles).forEach((key) => {
        const c = charts['spark-' + key];
        if (!c) return;
        const values = a.tiles[key].spark;
        c.data.labels = values.map((_, i) => i);
        c.data.datasets[0].data = values;
        c.data.datasets[0].pointRadius = values.map((_, i) => (i === values.length - 1 ? 3 : 0));
    });
    Object.values(charts).forEach((c) => c.update());
}

function applyData(d) {
    current = d;
    const pending = el('kpi-pending');
    if (pending && pending.firstChild) pending.firstChild.textContent = String(d.kpi.pending) + ' ';
    renderPanels(d);
    updateCharts(d);
    renderRecent(d.recent);
    renderPending(d.pending);
    const updated = el('live-updated-at');
    if (updated) updated.textContent = d.updatedAt;
}

// Warna ulang saat tema terang/gelap berganti.
function repaint() {
    const p = palette();
    Chart.defaults.color = p.text;
    Object.values(charts).forEach((c) => {
        if (c.options.scales?.x?.ticks) {
            c.options.scales.x = { ...c.options.scales.x, ...(c.options.scales.x.display === false ? {} : axisX()) };
            c.options.scales.y = { ...c.options.scales.y, ...(c.options.scales.y.display === false ? {} : axisY()) };
        }
        if (c.options.plugins?.legend?.labels) c.options.plugins.legend.labels.color = p.text;
    });
    if (charts.trend) {
        charts.trend.data.datasets[0].borderColor = charts.trend.data.datasets[0].backgroundColor = p.s1;
        charts.trend.data.datasets[1].borderColor = charts.trend.data.datasets[1].backgroundColor = p.s2;
    }
    if (charts.profit && current.analytics) charts.profit.data.datasets[0].backgroundColor = profitColors(current.analytics);
    if (charts.cash) {
        charts.cash.data.datasets[0].borderColor = p.s1;
        charts.cash.data.datasets[0].backgroundColor = p.s1Soft;
    }
    Object.keys(charts).filter((k) => k.startsWith('spark-')).forEach((k) => {
        charts[k].data.datasets[0].borderColor = p.muted;
        charts[k].data.datasets[0].pointBackgroundColor = p.s1;
    });
    Object.values(charts).forEach((c) => c.update());
}

if (initial.analytics) {
    renderPanels(initial);
    buildTrend(initial.analytics);
    buildProfit(initial.analytics);
    buildCash(initial.analytics);
    buildSparks(initial.analytics);
}
repaint();
new MutationObserver(repaint).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

// ===== Polling 30 detik (angka tidak dikosongkan saat memuat ulang) =====
async function poll() {
    const dot = el('live-dot');
    try {
        const res = await fetch('/dashboard/data' + window.location.search, { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        applyData(await res.json());
        dot?.classList.replace('bg-muted-foreground', 'bg-success');
    } catch {
        dot?.classList.replace('bg-success', 'bg-muted-foreground');
    }
}
setInterval(poll, 30000);
window.__dashboardPoll = poll;
