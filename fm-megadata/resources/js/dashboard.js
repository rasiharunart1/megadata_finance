import Chart from 'chart.js/auto';

// ===== Data awal di-embed server-side (hindari flash kosong) =====
const data = window.dashboardData;
if (!data) {
    throw new Error('window.dashboardData tidak ditemukan');
}

// Format Rupiah aplikasi: negatif dalam kurung, sama dengan App\Support\Money::format.
const fmtRp = (v) => {
    const n = Number(v);
    const text = 'Rp ' + Math.abs(n).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    return n < 0 ? '(' + text + ')' : text;
};
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const fmtShort = (v) => {
    const n = Number(v);
    if (Math.abs(n) >= 1e9) return (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
    if (Math.abs(n) >= 1e6) return (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
    if (Math.abs(n) >= 1e3) return (n / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
    return n.toLocaleString('id-ID');
};

// ===== Chart.js: font antarmuka, warna dari token CSS (ikut aksen & tema) =====
Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.font.size = 12;
Chart.defaults.animation = false; // data-driven update, tanpa animasi slop

// ===== Theme-aware: warna chart mengikuti dark/light mode =====
const isDark = () => document.documentElement.classList.contains('dark');

const token = (name, alpha = 1) => {
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    return value ? `hsl(${value} / ${alpha})` : 'gray';
};

const chartPalette = () => ({
    text: token('--muted-foreground'),
    grid: token('--border', isDark() ? 0.9 : 0.8),
    border: token('--border'),
    doughnutBorder: token('--card'),
    revenue: token('--primary'),
    expense: isDark() ? '#FF8FA3' : '#C2264B',
    top: token('--primary', 0.85),
    status: {
        draft: isDark() ? '#F5C04A' : '#C07A00',
        approved: token('--success'),
        rejected: token('--destructive'),
    },
});

const gridOnlyY = () => ({
    x: { display: false },
    y: { color: chartPalette().grid, tickBorderDash: [2, 2] },
});

// --- Chart 1: Tren Pendapatan vs Beban (bar grouped) ---
const trendCanvas = document.getElementById('chart-trend');
let trendChart = null;
if (trendCanvas) {
    trendChart = new Chart(trendCanvas, {
        type: 'bar',
        data: {
            labels: data.monthly.map((m) => m.label),
            datasets: [
                {
                    label: 'Pendapatan',
                    data: data.monthly.map((m) => m.revenue),
                    backgroundColor: chartPalette().revenue,
                    borderWidth: 0,
                    barPercentage: 0.75,
                    categoryPercentage: 0.7,
                    borderRadius: 6,
                },
                {
                    label: 'Beban',
                    data: data.monthly.map((m) => m.expense),
                    backgroundColor: chartPalette().expense,
                    borderWidth: 0,
                    barPercentage: 0.75,
                    categoryPercentage: 0.7,
                    borderRadius: 4,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: { boxWidth: 10, boxHeight: 10, usePointStyle: false },
                },
                tooltip: {
                    callbacks: { label: (ctx) => ctx.dataset.label + ': ' + fmtRp(ctx.parsed.y) },
                },
            },
            scales: {
                ...gridOnlyY(),
                y: { ...gridOnlyY().y, ticks: { callback: fmtShort } },
            },
        },
    });
}

// --- Chart 2: Status jurnal periode berjalan (doughnut) ---
const statusCanvas = document.getElementById('chart-status');
let statusChart = null;
const statusLabels = { draft: 'Draft', approved: 'Disetujui', rejected: 'Ditolak' };
if (statusCanvas) {
    statusChart = new Chart(statusCanvas, {
        type: 'doughnut',
        data: {
            labels: Object.keys(statusLabels).map((k) => statusLabels[k]),
            datasets: [
                {
                    data: Object.keys(statusLabels).map((k) => data.statusBreakdown[k] ?? 0),
                    backgroundColor: Object.keys(statusLabels).map((k) => chartPalette().status[k]),
                    borderWidth: 3,
                    borderColor: chartPalette().doughnutBorder,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 10, boxHeight: 10, padding: 14, usePointStyle: true },
                },
                tooltip: {
                    callbacks: { label: (ctx) => ctx.label + ': ' + ctx.parsed + ' jurnal' },
                },
            },
        },
    });
}

// --- Chart 3: Top 5 beban (horizontal bar) ---
const topCanvas = document.getElementById('chart-top-expenses');
let topChart = null;
if (topCanvas) {
    topChart = new Chart(topCanvas, {
        type: 'bar',
        data: {
            labels: data.topExpenses.map((e) => e.code + ' — ' + e.name),
            datasets: [
                {
                    label: 'Beban',
                    data: data.topExpenses.map((e) => e.total),
                    backgroundColor: chartPalette().top,
                    borderWidth: 0,
                    borderRadius: 4,
                },
            ],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: { label: (ctx) => fmtRp(ctx.parsed.x) },
                },
            },
            scales: {
                x: { grid: { color: chartPalette().grid, tickBorderDash: [2, 2] }, ticks: { callback: fmtShort } },
                y: {
                    grid: { display: false },
                    ticks: {
                        callback(value) {
                            const label = String(this.getLabelForValue(value));
                            return label.length > 34 ? label.slice(0, 33) + '…' : label;
                        },
                    },
                },
            },
        },
    });
}

// ===== Live update: KPI, tabel, indikator =====
const el = (id) => document.getElementById(id);

function renderRecent(rows) {
    const tbody = el('recent-journals-body');
    if (!tbody) return;
    const statusMeta = {
        draft: ['Draft', 'badge-draft'],
        approved: ['Disetujui', 'badge-approved'],
        rejected: ['Ditolak', 'badge-rejected'],
    };
    tbody.innerHTML = rows
        .map(
            (j, i) => `<tr>
                <td class="rownum">${i + 1}</td>
                <td><a href="${esc(j.url)}" class="font-mono text-primary hover:underline">${esc(j.journal_no)}</a></td>
                <td class="whitespace-nowrap">${esc(j.date)}</td>
                <td class="max-w-xs truncate">${esc(j.description)}</td>
                <td class="num">${fmtRp(j.total)}</td>
                <td><span class="${statusMeta[j.status]?.[1] ?? 'badge-reversed'}">${statusMeta[j.status]?.[0] ?? esc(j.status)}</span></td>
                <td>${esc(j.creator)}</td>
            </tr>`
        )
        .join('');
    const count = el('recent-count');
    if (count) count.textContent = rows.length + ' jurnal terakhir';
}

function renderPending(rows) {
    const box = el('pending-queue');
    if (!box) return;
    if (!rows.length) {
        box.closest('[data-pending-card]')?.classList.add('hidden');
        return;
    }
    box.closest('[data-pending-card]')?.classList.remove('hidden');
    box.innerHTML = rows
        .map(
            (j) => `<div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2.5">
                <div class="min-w-0">
                    <a href="${esc(j.url)}" class="font-mono text-primary hover:underline">${esc(j.journal_no)}</a>
                    <span class="text-sm text-muted-foreground ml-2">${esc(j.description)}</span>
                </div>
                <div class="text-sm text-muted-foreground tabular-nums">${esc(j.creator)} &middot; ${fmtRp(j.total)}</div>
            </div>`
        )
        .join('');
}

function applyData(d) {
    // KPI
    const set = (id, text) => { const n = el(id); if (n) n.textContent = text; };
    set('kpi-revenue', fmtRp(d.kpi.revenue));
    set('kpi-expense', fmtRp(d.kpi.expense));
    set('kpi-profit', fmtRp(d.kpi.profit));
    set('kpi-revenue-ytd', fmtRp(d.kpi.revenueYtd));
    set('kpi-expense-ytd', fmtRp(d.kpi.expenseYtd));
    set('kpi-profit-ytd', fmtRp(d.kpi.profitYtd));
    const profit = el('kpi-profit');
    if (profit) {
        profit.classList.toggle('text-destructive', d.kpi.profit < 0);
        profit.classList.toggle('text-primary', d.kpi.profit >= 0);
    }
    const profitYtd = el('kpi-profit-ytd');
    if (profitYtd) {
        profitYtd.classList.toggle('text-destructive', d.kpi.profitYtd < 0);
        profitYtd.classList.toggle('text-foreground', d.kpi.profitYtd >= 0);
    }
    const pending = el('kpi-pending');
    if (pending && pending.firstChild) pending.firstChild.textContent = String(d.kpi.pending) + ' ';

    // Charts
    if (trendChart) {
        trendChart.data.labels = d.monthly.map((m) => m.label);
        trendChart.data.datasets[0].data = d.monthly.map((m) => m.revenue);
        trendChart.data.datasets[1].data = d.monthly.map((m) => m.expense);
        trendChart.update();
    }
    if (statusChart) {
        statusChart.data.datasets[0].data = Object.keys(statusLabels).map((k) => d.statusBreakdown[k] ?? 0);
        statusChart.update();
    }
    if (topChart) {
        topChart.data.labels = d.topExpenses.map((e) => e.code + ' — ' + e.name);
        topChart.data.datasets[0].data = d.topExpenses.map((e) => e.total);
        topChart.update();
    }

    // Tabel + antrian
    renderRecent(d.recent);
    renderPending(d.pending);

    // Indikator live
    set('live-updated-at', d.updatedAt);
}

// ===== Polling 30 detik =====
const POLL_MS = 30000;

async function poll() {
    const dot = el('live-dot');
    try {
        const res = await fetch('/dashboard/data' + window.location.search, { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        applyData(await res.json());
        if (dot) {
            dot.classList.remove('bg-muted-foreground');
            dot.classList.add('bg-success');
        }
    } catch {
        if (dot) {
            dot.classList.remove('bg-success');
            dot.classList.add('bg-muted-foreground');
        }
    }
}

setInterval(poll, POLL_MS);
window.__dashboardPoll = poll;

// ===== Re-theme chart saat dark/light mode berganti =====
function applyChartTheme() {
    const p = chartPalette();
    Chart.defaults.color = p.text;
    Chart.defaults.borderColor = p.border;

    if (trendChart) {
        trendChart.data.datasets[0].backgroundColor = p.revenue;
        trendChart.data.datasets[1].backgroundColor = p.expense;
        trendChart.options.scales.y.color = p.grid;
        trendChart.update();
    }
    if (statusChart) {
        statusChart.data.datasets[0].backgroundColor = Object.keys(statusLabels).map((k) => p.status[k]);
        statusChart.data.datasets[0].borderColor = p.doughnutBorder;
        statusChart.update();
    }
    if (topChart) {
        topChart.data.datasets[0].backgroundColor = p.top;
        topChart.options.scales.x.grid.color = p.grid;
        topChart.update();
    }
}

applyChartTheme();
new MutationObserver(applyChartTheme).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['class'],
});
