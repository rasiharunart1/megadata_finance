@php
    $role = auth()->user()->role;

    $roleBadge = function (string $r) {
        $map = [
                    'super_admin' => ['Super Admin SaaS', 'bg-purple-100 text-purple-700 ring-purple-200'],
                    'admin' => ['Admin', 'bg-sky-100 text-sky-700 ring-sky-200'],
                    'operator' => ['Operator', 'bg-amber-100 text-amber-700 ring-amber-200'],
                ];
        [$label, $cls] = $map[$r] ?? [$r, 'bg-slate-100 text-slate-600 ring-slate-200'];
        return "<span class='inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold ring-1 uppercase tracking-wide {$cls}'>{$label}</span>";
    };

    $sections = [
        'mulai' => [
            'title' => 'Mulai Cepat',
            'icon' => 'M13 10V3L4 14h7v7l9-11h-7z',
        ],
        'role' => [
            'title' => 'Peran & Hak Akses',
            'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        ],
        'dashboard' => [
            'title' => 'Dashboard',
            'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        ],
        'jurnal' => [
            'title' => 'Input Jurnal',
            'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
        ],
        'template' => [
            'title' => 'Template Jurnal',
            'icon' => 'M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z',
        ],
        'buku-besar' => [
            'title' => 'Buku Besar',
            'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        ],
        'laporan' => [
            'title' => 'Laporan Keuangan',
            'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        ],
        'kertas-kerja' => [
            'title' => 'Kertas Kerja',
            'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        ],
        'rekonsiliasi' => [
            'title' => 'Rekonsiliasi',
            'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
        ],
        'coa' => [
            'title' => 'Chart of Accounts',
            'icon' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z',
        ],
        'aset' => [
            'title' => 'Aset & Penyusutan',
            'icon' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4',
        ],
        'periode' => [
            'title' => 'Periode Akuntansi',
            'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        ],
        'master-data' => [
            'title' => 'Master Data Lain',
            'icon' => 'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4v0',
        ],
        'user' => [
            'title' => 'Manajemen User',
            'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
        ],
        'ttd' => [
            'title' => 'Pejabat TTD',
            'icon' => 'M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z',
        ],
        'log' => [
            'title' => 'Log Aktivitas',
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        ],
        'platform' => [
            'title' => 'Administrasi Platform',
            'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        ],
        'export' => [
            'title' => 'Ekspor Data',
            'icon' => 'M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        ],
                'arsitektur' => [
                    'title' => 'Arsitektur Sistem',
                    'icon' => 'M8 7v8a5 5 0 005 5h1a5 5 0 003.535-1.464M8 7V3m0 4H3m0 16h6M7 7l6 6',
                ],
                'perhitungan' => [
                    'title' => 'Perhitungan Otomatis',
                    'icon' => 'M9 7h6m-6 4h6m-6 4h6m-9 6h18V3H6v18z',
                ],
                'keamanan' => [
                    'title' => 'Keamanan & Audit',
                    'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                ],
                'api' => [
                    'title' => 'Strategi API & Mobile',
                    'icon' => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z',
                ],
                'alur-jurnal' => [
                    'title' => 'Alur Kerja Jurnal',
                    'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                ],
                'alur-periode' => [
                    'title' => 'Alur Periode & Tutup Buku',
                    'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                ],
            ];
        @endphp

<x-app-layout :title="'Panduan Pengguna'">
    <div class="lg:flex lg:gap-6">
        {{-- Table of contents --}}
        <aside class="hidden lg:block w-64 shrink-0">
            <nav class="sticky top-20 card p-3 text-[13px]">
                <p class="px-2 pb-2 text-[10px] font-semibold uppercase tracking-wider text-[#8B99AC]">Daftar Isi</p>
                <div class="space-y-0.5 max-h-[calc(100vh-160px)] overflow-y-auto">
                    @foreach ($sections as $key => $s)
                        <a href="#{{ $key }}" class="flex items-center gap-2 px-2 py-1.5 rounded-lg text-slate-600 hover:bg-surface hover:text-brand-700 transition-colors">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $s['icon'] }}"/></svg>
                            <span class="truncate">{{ $s['title'] }}</span>
                        </a>
                    @endforeach
                </div>
            </nav>
        </aside>

        {{-- Content --}}
        <div class="flex-1 min-w-0 space-y-8">
            <div class="card p-5 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-600">Dokumentasi</p>
                        <h1 class="text-2xl font-bold text-brand-950 mt-1">Panduan Pengguna MEGADATA</h1>
                        <p class="text-sm text-slate-500 mt-2 max-w-2xl">
                            Panduan lengkap cara menggunakan aplikasi manajemen keuangan ISP. Anda masuk sebagai
                            {!! $roleBadge($role) !!} &mdash; fitur yang tampil pada menu Anda sudah sesuai dengan hak akses Anda.
                        </p>
                                        <p class="text-sm text-slate-500 mt-1 max-w-2xl">
                                            Termasuk visualisasi alur kerja, arsitektur, serta pemetaan perhitungan otomatis dari Excel ke sistem.
                                            Dokumentasi teknis lengkap tersedia pada <code class="font-mono text-[12px]">docs/ARSITEKTUR-SISTEM.md</code>.
                                        </p>
                    </div>
                </div>
            </div>

            {{-- Mulai cepat --}}
            <x-docs-section id="mulai" :title="$sections['mulai']['title']" :icon="$sections['mulai']['icon']">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['1', 'Buat Periode Akuntansi', 'Admin membuat periode (mis. Januari 2026) sebelum mulai mencatat transaksi. Periodelah yang menjadi patokan semua laporan.'],
                        ['2', 'Lengkapi Chart of Accounts', 'Pastikan akun-akun (Kas, Pendapatan, Beban, dll.) sudah tersedia. Admin dapat menambah akun baru sesuai kebutuhan BUMDes.'],
                        ['3', 'Input Jurnal Transaksi', 'Operator atau admin mencatat transaksi harian melalui menu Input Jurnal, lengkap dengan debit dan kredit yang seimbang.'],
                        ['4', 'Approval Jurnal (Maker-Checker)', 'Jurnal yang dibuat wajib disetujui oleh pengguna lain dengan peran admin ke atas sebelum masuk ke laporan.'],
                        ['5', 'Generate Laporan', 'Setelah jurnal di-approve, laporan keuangan (Neraca, Laba Rugi) dapat langsung di-generate dan diekspor.'],
                        ['6', 'Tutup Periode', 'Di akhir periode, admin menutup periode dan membuat jurnal penutup agar siap dilaporkan ke pengurus BUMDes.'],
                    ] as $step)
                        <div class="card p-4">
                            <div class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-lg bg-brand-600 text-white font-mono font-semibold text-sm flex items-center justify-center shrink-0">{{ $step[0] }}</span>
                                <p class="font-semibold text-brand-950 text-sm">{{ $step[1] }}</p>
                            </div>
                            <p class="text-[13px] text-slate-500 mt-2 leading-relaxed">{{ $step[2] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-docs-section>

            {{-- Peran & hak akses --}}
            <x-docs-section id="role" :title="$sections['role']['title']" :icon="$sections['role']['icon']">
                <p class="text-sm text-slate-600 leading-relaxed">
                                    MEGADATA menggunakan tiga tingkatan peran dengan hierarki yang jelas. Peran yang lebih tinggi mewarisi
                                    seluruh kemampuan peran di bawahnya. Perhatikan bahwa prinsip <strong>maker-checker</strong> berlaku:
                                    pembuat jurnal tidak dapat menyetujui jurnalnya sendiri (kecuali Super Admin SaaS).
                                </p>

                                <div class="grid gap-3 sm:grid-cols-2 mt-4">
                                    @foreach ([
                                        ['super_admin', 'Super Admin SaaS', 'Tingkat tertinggi (level platform). Mengelola seluruh tenant/pelanggan, paket langganan, dan dapat berpindah konteks antar tenant. Satu-satunya peran yang boleh self-approve jurnal.', ['Kelola tenant & paket', 'Pindah konteks tenant', 'Self-approve jurnal', 'Semua fitur tenant']],
                                        ['admin', 'Admin', 'Pengelola tertinggi di dalam satu tenant. Mengelola user (admin & operator), pejabat TTD, branding tenant, dan seluruh fitur keuangan.', ['Manajemen user', 'Pejabat TTD', 'Branding tenant', 'Semua fitur keuangan']],
                                        ['operator', 'Operator', 'Pencatatan transaksi harian. Dapat membuat jurnal jenis opening dan transaksi, serta melihat laporan.', ['Input jurnal (opening/transaksi)', 'Lihat semua laporan', 'Lihat akun (read-only)', 'Ekspor data']],
                                    ] as $r)
                        <div class="card p-4">
                            <div class="flex items-center justify-between">
                                {!! $roleBadge($r[0]) !!}
                                <span class="text-[11px] text-slate-400 font-mono">level {{ $loop->iteration - 1 }}</span>
                            </div>
                            <p class="font-semibold text-brand-950 text-[15px] mt-2">{{ $r[1] }}</p>
                            <p class="text-[13px] text-slate-500 mt-1 leading-relaxed">{{ $r[2] }}</p>
                            <ul class="mt-3 space-y-1.5">
                                @foreach ($r[3] as $cap)
                                    <li class="flex items-start gap-2 text-[13px] text-slate-600">
                                        <svg class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        {{ $cap }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </x-docs-section>

            {{-- Dashboard --}}
            <x-docs-section id="dashboard" :title="$sections['dashboard']['title']" :icon="$sections['dashboard']['icon']" :roles="[]">
                <div class="space-y-4 text-sm text-slate-600 leading-relaxed">
                    <p>Dashboard menampilkan ringkasan keuangan periode berjalan secara <strong>live</strong>:</p>
                    <ul class="space-y-2">
                        <li class="flex gap-2"><x-docs-bullet/> <span><strong>Pendapatan, Beban, Laba/Rugi</strong> — angka ter-update otomatis dari jurnal yang sudah di-approve.</span></li>
                        <li class="flex gap-2"><x-docs-bullet/> <span><strong>Menunggu Approval</strong> — jumlah jurnal draft yang menunggu persetujuan. Admin dapat langsung menuju antrian dengan sekali klik.</span></li>
                        <li class="flex gap-2"><x-docs-bullet/> <span><strong>Grafik & ringkasan periode</strong> — visual tren pendapatan dan beban untuk pemantauan cepat.</span></li>
                    </ul>
                    <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-amber-800 text-[13px]">
                        <strong>Perhatian:</strong> Jika belum ada periode aktif, dashboard akan menampilkan peringatan. Admin harus membuat periode terlebih dahulu.
                    </div>
                </div>
            </x-docs-section>

            {{-- Jurnal --}}
            <x-docs-section id="jurnal" :title="$sections['jurnal']['title']" :icon="$sections['jurnal']['icon']">
                <div class="space-y-4 text-sm text-slate-600 leading-relaxed">
                    <p>Jurnal adalah catatan transaksi berpasangan (debit = kredit) sebagai dasar seluruh laporan keuangan. Jenis jurnal:</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ([
                            ['Opening', 'Saldo awal akun saat mulai menggunakan sistem.', 'operator'],
                            ['Transaksi', 'Transaksi operasional harian (penjualan, pembayaran, dll).', 'operator'],
                            ['Penyesuaian', 'Penyesuaian akhir periode (akrual, koreksi).', 'admin'],
                            ['Penutup', 'Menutup akun nominal ke laba ditahan di akhir periode.', 'admin'],
                            ['Penyusutan', 'Dibuat otomatis oleh modul Aset, tidak perlu input manual.', 'admin'],
                        ] as $jt)
                            <div class="flex items-start justify-between gap-3 rounded-lg bg-surface p-3">
                                <div>
                                    <p class="font-semibold text-brand-950 text-[13px]">{{ $jt[0] }}</p>
                                    <p class="text-[12.5px] text-slate-500 mt-0.5">{{ $jt[1] }}</p>
                                </div>
                                <span class="shrink-0">{!! $roleBadge($jt[2]) !!}</span>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <p class="font-semibold text-brand-950">Alur hidup jurnal (Maker-Checker):</p>
                        <ol class="mt-2 space-y-2">
                            <li class="flex gap-2"><x-docs-num :n="1"/> <span><strong>Draft</strong> — jurnal baru disimpan sebagai draft.</span></li>
                            <li class="flex gap-2"><x-docs-num :n="2"/> <span><strong>Approval</strong> — admin/super admin menyetujui jurnal. Setelah disetujui, jurnal masuk ke laporan dan buku besar.</span></li>
                            <li class="flex gap-2"><x-docs-num :n="3"/> <span><strong>Penolakan / Revisi</strong> — jurnal dapat ditolak, lalu dikembalikan ke draft untuk diperbaiki.</span></li>
                            <li class="flex gap-2"><x-docs-num :n="4"/> <span><strong>Pembalikan (Reverse)</strong> — jurnal yang sudah disetujui dapat dibalik, otomatis membuat jurnal lawan.</span></li>
                        </ol>
                    </div>

                    <div>
                        <p class="font-semibold text-brand-950">Fitur pendukung input jurnal:</p>
                        <ul class="mt-2 space-y-2">
                            <li class="flex gap-2"><x-docs-bullet/> <span><strong>Tempel dari Excel</strong> — salin baris dari spreadsheet lalu tempel langsung ke form jurnal.</span></li>
                            <li class="flex gap-2"><x-docs-bullet/> <span><strong>Kalkulator Pajak</strong> — hitung otomatis PPN (termasuk/tidak termasuk) dan BHP/USO.</span></li>
                        </ul>
                    </div>
                </div>
            </x-docs-section>

            {{-- Template --}}
            <x-docs-section id="template" :title="$sections['template']['title']" :icon="$sections['template']['icon']" :roles="['admin']">
                <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                    <p>Template jurnal mempercepat input transaksi yang berulang (misal tagihan bulanan, gaji). Dua mode alokasi nominal:</p>
                    <ul class="space-y-2">
                        <li class="flex gap-2"><x-docs-bullet/> <span><strong>Nominal Tetap</strong> — setiap baris memiliki nilai tetap setiap kali dipakai.</span></li>
                        <li class="flex gap-2"><x-docs-bullet/> <span><strong>Rasio</strong> — nominal dibagi berdasarkan persentase dari total transaksi yang Anda masukkan.</span></li>
                    </ul>
                    <p>Setelah template dibuat, pada form Input Jurnal cukup pilih template dan nominal akan terisi otomatis.</p>
                </div>
            </x-docs-section>

            {{-- Buku besar --}}
            <x-docs-section id="buku-besar" :title="$sections['buku-besar']['title']" :icon="$sections['buku-besar']['icon']">
                <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                    <p>Buku Besar menampilkan riwayat mutasi per akun secara kronologis. Pilih periode dan akun untuk melihat saldo awal, seluruh debit/kredit, dan saldo berjalan.</p>
                    <div class="rounded-lg bg-surface border p-3 text-[13px]">
                        <strong>Tips:</strong> Gunakan Buku Besar untuk menelusuri asal-usul sebuah saldo sebelum melakukan rekonsiliasi.
                    </div>
                </div>
            </x-docs-section>

            {{-- Laporan --}}
            <x-docs-section id="laporan" :title="$sections['laporan']['title']" :icon="$sections['laporan']['icon']">
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        ['Neraca Saldo', 'Daftar saldo seluruh akun (debit/kredit) dalam satu periode untuk memastikan keseimbangan.'],
                        ['Laba Rugi', 'Ringkasan pendapatan dan beban untuk menghitung laba/rugi bersih periode berjalan.'],
                        ['Neraca', 'Posisi keuangan: aset, kewajiban, dan ekuitas pada tanggal tertentu.'],
                        ['Arus Kas', 'Laporan pergerakan kas masuk dan keluar pada periode berjalan.'],
                    ] as $rep)
                        <div class="card p-4">
                            <p class="font-semibold text-brand-950 text-sm">{{ $rep[0] }}</p>
                            <p class="text-[13px] text-slate-500 mt-1 leading-relaxed">{{ $rep[1] }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="text-sm text-slate-600 mt-3">Semua laporan dapat <strong>diekspor ke Excel dan PDF</strong> melalui tombol ekspor pada halaman laporan.</p>
            </x-docs-section>

            {{-- Kertas kerja --}}
            <x-docs-section id="kertas-kerja" :title="$sections['kertas-kerja']['title']" :icon="$sections['kertas-kerja']['icon']">
                <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                    <p>Kertas Kerja (Worksheet) membantu proses penyusunan laporan akhir periode, memadukan neraca saldo, penyesuaian, dan saldo setelah penyesuaian dalam satu tampilan.</p>
                    <div class="rounded-lg bg-surface border p-3 text-[13px]">
                        <strong>Tips:</strong> Gunakan Kertas Kerja sebelum menutup periode untuk memverifikasi seluruh penyesuaian sudah tercatat.
                    </div>
                </div>
            </x-docs-section>

            {{-- Rekonsiliasi --}}
            <x-docs-section id="rekonsiliasi" :title="$sections['rekonsiliasi']['title']" :icon="$sections['rekonsiliasi']['icon']" :roles="['admin']">
                <div class="space-y-4 text-sm text-slate-600 leading-relaxed">
                    <div>
                        <p class="font-semibold text-brand-950">Rekonsiliasi Bank</p>
                        <p class="mt-1">Cocokkan saldo kas di sistem dengan rekening koran bank. Tambahkan item penyesuaian (biaya admin bank, bunga, setoran belum tercatat) hingga selisih menjadi nol.</p>
                    </div>
                    <div>
                        <p class="font-semibold text-brand-950">Rekonsiliasi Dana (antar periode)</p>
                        <p class="mt-1">Memastikan dana yang dialihkan antar periode tercatat konsisten sehingga tidak terjadi selisih saldo.</p>
                    </div>
                </div>
            </x-docs-section>

            {{-- COA --}}
            <x-docs-section id="coa" :title="$sections['coa']['title']" :icon="$sections['coa']['icon']">
                <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                    <p>Chart of Accounts (COA) adalah daftar seluruh akun dengan struktur hierarkis: <strong>induk → anak → cucu</strong>. Kode akun menentukan posisi dalam laporan keuangan.</p>
                    <ul class="space-y-2">
                        <li class="flex gap-2"><x-docs-bullet/> <span><strong>Operator</strong> hanya dapat melihat daftar akun (read-only).</span></li>
                        <li class="flex gap-2"><x-docs-bullet/> <span><strong>Admin ke atas</strong> dapat menambah, mengubah, dan menonaktifkan akun.</span></li>
                    </ul>
                    <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-amber-800 text-[13px]">
                        <strong>Perhatian:</strong> Jangan menonaktifkan akun yang sudah memiliki transaksi. Gunakan status nonaktif hanya untuk akun yang benar-benar tidak dipakai lagi.
                    </div>
                </div>
            </x-docs-section>

            {{-- Aset --}}
            <x-docs-section id="aset" :title="$sections['aset']['title']" :icon="$sections['aset']['icon']" :roles="['admin']">
                <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                    <p>Modul Aset mencatat aset tetap (peralatan, inventaris) beserta penyusutannya.</p>
                    <ul class="space-y-2">
                        <li class="flex gap-2"><x-docs-bullet/> <span>Daftarkan aset dengan <strong>harga perolehan, masa manfaat, dan metode penyusutan</strong>.</span></li>
                        <li class="flex gap-2"><x-docs-bullet/> <span>Sistem menghitung <strong>penyusutan bulanan</strong> dan membuat <strong>jurnal penyusutan otomatis</strong>.</span></li>
                        <li class="flex gap-2"><x-docs-bullet/> <span>Pantau nilai buku aset dari waktu ke waktu.</span></li>
                    </ul>
                </div>
            </x-docs-section>

            {{-- Periode --}}
            <x-docs-section id="periode" :title="$sections['periode']['title']" :icon="$sections['periode']['icon']" :roles="['admin']">
                <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                    <p>Periode akuntansi mengatur siklus pencatatan. Alur status periode:</p>
                    <ol class="mt-2 space-y-2">
                        <li class="flex gap-2"><x-docs-num :n="1"/> <span><strong>Terbuka (Open)</strong> — transaksi dapat dicatat.</span></li>
                        <li class="flex gap-2"><x-docs-num :n="2"/> <span><strong>Penyesuaian</strong> — hanya jurnal penyesuaian yang diizinkan.</span></li>
                        <li class="flex gap-2"><x-docs-num :n="3"/> <span><strong>Tertutup (Closed)</strong> — tidak ada lagi input; periode siap dilaporkan.</span></li>
                        <li class="flex gap-2"><x-docs-num :n="4"/> <span><strong>Diarsipkan (Archived)</strong> — periode lama disimpan untuk arsip.</span></li>
                    </ol>
                    <div class="rounded-lg bg-surface border p-3 text-[13px]">
                        <strong>Tips:</strong> Periode yang tertutup dapat <strong>dibuka kembali</strong> bila diperlukan koreksi, dengan catatan tercatat pada log aktivitas.
                    </div>
                </div>
            </x-docs-section>

            {{-- Master data lain --}}
            <x-docs-section id="master-data" :title="$sections['master-data']['title']" :icon="$sections['master-data']['icon']" :roles="['admin']">
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ([
                        ['Vendor', 'Daftar pemasok/pihak ketiga yang menjadi lawan transaksi.'],
                        ['Tarif Pajak', 'Konfigurasi tarif pajak (PPN, BHP/USO) untuk kalkulator jurnal.'],
                    ] as $md)
                        <div class="rounded-lg bg-surface p-3">
                            <p class="font-semibold text-brand-950 text-[13px]">{{ $md[0] }}</p>
                            <p class="text-[12.5px] text-slate-500 mt-0.5">{{ $md[1] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-docs-section>

            {{-- User --}}
            <x-docs-section id="user" :title="$sections['user']['title']" :icon="$sections['user']['icon']" :roles="['admin']">
                <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                                <p>Admin tenant dapat mengelola pengguna di dalam tenant-nya: membuat akun admin/operator baru, mengubah peran, dan menonaktifkan akun.</p>
                    <div class="rounded-lg bg-surface border p-3 text-[13px]">
                                    <strong>Aturan hierarki:</strong> Anda tidak dapat mengelola pengguna dengan peran lebih tinggi dari Anda. Sebagai Admin tenant, Anda dapat mengelola admin dan operator, tetapi bukan Super Admin SaaS.
                    </div>
                </div>
            </x-docs-section>

            {{-- TTD --}}
            <x-docs-section id="ttd" :title="$sections['ttd']['title']" :icon="$sections['ttd']['icon']" :roles="['admin']">
                <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                    <p>Pejabat TTD (Tanda Tangan) adalah daftar pengurus yang namanya tercantum pada dokumen laporan resmi, seperti direktur, bendahara, dan ketua BUMDes.</p>
                    <ul class="space-y-2">
                        <li class="flex gap-2"><x-docs-bullet/> <span>Tambahkan nama, jabatan, dan tanda tangan (gambar) untuk dicetak pada laporan.</span></li>
                        <li class="flex gap-2"><x-docs-bullet/> <span>Tanda tangan otomatis muncul pada laporan PDF.</span></li>
                    </ul>
                </div>
            </x-docs-section>

            {{-- Log --}}
            <x-docs-section id="log" :title="$sections['log']['title']" :icon="$sections['log']['icon']" :roles="['admin']">
                <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                    <p>Log Aktivitas mencatat seluruh aksi penting di sistem: pembuatan jurnal, approval, perubahan master data, dan login. Gunakan untuk audit dan menelusuri perubahan.</p>
                </div>
            </x-docs-section>

            {{-- Platform --}}
            <x-docs-section id="platform" :title="$sections['platform']['title']" :icon="$sections['platform']['icon']" :roles="['super_admin']">
                <div class="space-y-4 text-sm text-slate-600 leading-relaxed">
                    <p>Menu ini khusus untuk Super Admin SaaS (pengelola platform).</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ([
                            ['Dashboard Platform', 'Statistik seluruh tenant dan kesehatan sistem.'],
                            ['Tenant', 'Kelola tenant/pelanggan: buat, aktifkan, nonaktifkan, dan pindah konteks.'],
                            ['Paket Langganan', 'Kelola paket berlangganan beserta fitur dan batasan tiap paket.'],
                        ] as $pf)
                            <div class="rounded-lg bg-surface p-3">
                                <p class="font-semibold text-brand-950 text-[13px]">{{ $pf[0] }}</p>
                                <p class="text-[12.5px] text-slate-500 mt-0.5">{{ $pf[1] }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-amber-800 text-[13px]">
                        <strong>Konteks tenant:</strong> Saat Anda mengelola tenant tertentu, indikator nama tenant akan muncul di bilah atas. Semua menu keuangan beroperasi pada tenant tersebut.
                    </div>
                </div>
            </x-docs-section>

            {{-- Ekspor --}}
            <x-docs-section id="export" :title="$sections['export']['title']" :icon="$sections['export']['icon']">
                <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                    <p>Ekspor data tersedia pada halaman laporan dan daftar. Format yang didukung:</p>
                    <ul class="space-y-2">
                        <li class="flex gap-2"><x-docs-bullet/> <span><strong>Excel (.xlsx)</strong> — untuk olah data lanjutan di spreadsheet.</span></li>
                        <li class="flex gap-2"><x-docs-bullet/> <span><strong>PDF</strong> — untuk laporan resmi yang siap dicetak dan ditandatangani.</span></li>
                    </ul>
                </div>
            </x-docs-section>

                        {{-- Arsitektur sistem --}}
                        <x-docs-section id="arsitektur" :title="$sections['arsitektur']['title']" :icon="$sections['arsitektur']['icon']">
                            <div class="space-y-4 text-sm text-slate-600 leading-relaxed">
                                <p>
                                    Sistem dibangun sebagai aplikasi web <strong>Laravel multi-tenant</strong> dengan isolasi data per penyewa
                                    (tenant). Diagram berikut memetakan komponen utama dan hubungan antar entitas.
                                </p>

                                <x-mermaid caption="Arsitektur Sistem — Web, Backend & Tenancy">
            flowchart LR
                subgraph Client["Layer Presentasi"]
                    UI["Browser / Mobile App"]
                end

                subgraph App["Laravel Application"]
                    direction TB
                    R["HTTP Routes + API v1"]
                    MW["Middleware: Auth + Tenant + Role"]
                    CTL["Controllers"]
                    SVC["Services: Tax · Closing · Depreciation"]
                    MDL["Eloquent Models + TenantScope"]
                end

                subgraph Data["Persistensi"]
                    DB[("PostgreSQL (per-tenant)")]
                end

                UI -->|"HTTPS (web) / Sanctum token (mobile)"| R
                R --> MW --> CTL --> SVC --> MDL --> DB
                MDL -->|"belongsTo tenant_id"| DB
                                </x-mermaid>

                                <x-mermaid caption="Relasi Entitas Utama (ERD ringkas)">
            erDiagram
                TENANT ||--o{ USER : memiliki
                TENANT ||--o{ PERIOD : memiliki
                PERIOD ||--o{ JOURNAL : mengelompokkan
                JOURNAL ||--o{ JOURNAL_LINE : terdiri-dari
                ACCOUNT ||--o{ JOURNAL_LINE : dikenai
                TENANT ||--o{ ASSET : memiliki
                ASSET ||--o{ DEPRECIATION : disusutkan
                TENANT ||--o{ VENDOR : memiliki
                USER ||--o{ ACTIVITY : mencatat
                                </x-mermaid>

                                <x-mermaid caption="Hierarki Peran (RBAC)">
                                            flowchart TB
                                                SA["super_admin — Super Admin SaaS (platform)"]
                                                AD["admin — Admin (tenant)"]
                                                OP["operator — Operator (tenant)"]

                                                SA --> AD --> OP

                                                SA -.->|"mengelola seluruh tenant + self-approve"| SA
                                                AD -.->|"kelola user, pejabat TTD, branding, master data"| AD
                                                OP -.->|"input jurnal harian"| OP
                                                                </x-mermaid>
                            </div>
                        </x-docs-section>

                        {{-- Alur kerja jurnal --}}
                        <x-docs-section id="alur-jurnal" :title="$sections['alur-jurnal']['title']" :icon="$sections['alur-jurnal']['icon']">
                            <div class="space-y-4 text-sm text-slate-600 leading-relaxed">
                                <p>
                                    Setiap jurnal melewati siklus hidup <strong>maker-checker</strong>. Pembuat jurnal tidak dapat
                                                                        menyetujui jurnalnya sendiri (kecuali <strong>Super Admin SaaS</strong>).
                                </p>
                                <x-mermaid caption="Siklus Hidup Jurnal">
            stateDiagram-v2
                [*] --> draft : input jurnal
                draft --> approved : diajukan & disetujui
                draft --> rejected : ditolak
                rejected --> draft : perbaikan
                approved --> reversed : dibatalkan
                reversed --> [*]
                draft --> [*] : dihapus
                                </x-mermaid>
                            </div>
                        </x-docs-section>

                        {{-- Alur periode --}}
                        <x-docs-section id="alur-periode" :title="$sections['alur-periode']['title']" :icon="$sections['alur-periode']['icon']">
                            <div class="space-y-4 text-sm text-slate-600 leading-relaxed">
                                <p>
                                    Periode akuntansi bergerak dari <em>open</em> hingga <em>archived</em>. Pembukaan-ulang hanya
                                                                        bisa dilakukan oleh <strong>Admin</strong> dari status <em>closed</em>, dan periode yang sudah
                                    <em>archived</em> tidak dapat dibuka kembali.
                                </p>
                                <x-mermaid caption="Siklus Hidup Periode Akuntansi">
            stateDiagram-v2
                [*] --> open : buka periode
                open --> adjustment : periode penyesuaian
                adjustment --> closed : tutup buku
                closed --> open : buka ulang (admin)
                closed --> archived : arsipkan
                archived --> [*]
                                </x-mermaid>
                            </div>
                        </x-docs-section>

                        {{-- Perhitungan otomatis --}}
                        <x-docs-section id="perhitungan" :title="$sections['perhitungan']['title']" :icon="$sections['perhitungan']['icon']">
                            <div class="space-y-4">
                                <p class="text-sm text-slate-600 leading-relaxed">
                                    Pemindahan dari Excel ke sistem menghilangkan kebutuhan rumus manual. Semua perhitungan keuangan
                                    dijalankan otomatis oleh kode. Berikut pemetaannya:
                                </p>

                                <x-mermaid caption="Aliran Perhitungan Keuangan">
            flowchart TD
                SUB["Total per Kategori (debit/kredit)"]
                NET["netNominalBalance() = Σ(kredit − debit)"]
                TB["Trial Balance (neraca saldo)"]
                ADJ["Jurnal Penyesuaian + Penyusutan"]
                NERACA["Neraca: Aset = Kewajiban + Ekuitas"]
                LR["Laba Rugi: Pendapatan − Beban"]
                PPN["PPN: splitInclusive ÷1.11 / addExclusive ×1.11"]
                BHP["BHP =1,75% · USO =0,5% dari pendapatan"]
                DEP["Penyusutan garis lurus per bulan"]

                SUB --> NET
                SUB --> TB
                TB --> ADJ --> NERACA
                NET --> LR
                SUB --> PPN --> BHP
                SUB --> DEP --> ADJ
                                </x-mermaid>

                                <x-mermaid caption="Proses Tutup Buku (Closing)">
            flowchart TD
                S[("Start")]
                C1{"Ada jurnal draft/rejected?"}
                C2{"Sudah ditutup sebelumnya?"}
                A["Debit Pendapatan, Kredit Beban"]
                R["Saldo netto → Laba Ditahan (ekuitas)"]
                E["Periode → closed, jurnal auto-approve"]
                X[("Batal")]

                S --> C1
                C1 -- "ya" --> X
                C1 -- "tidak" --> C2
                C2 -- "ya" --> X
                C2 -- "tidak" --> A --> R --> E
                E --> [*]
                                </x-mermaid>

                                <div class="grid gap-3 sm:grid-cols-2 mt-4">
                                    @foreach ([
                                        ['PPN inklusif (÷1.11)', 'Memecah total menjadi DPP dan PPN otomatis — setara rumus F59/1,11 pada Excel.', 'TaxCalculationService::splitInclusive()'],
                                        ['PPN eksklusif (×1.11)', 'Menambahkan PPN 11% ke nilai DPP — setara rumus L21×1,11.', 'TaxCalculationService::addExclusive()'],
                                        ['BHP & USO', 'BHP 1,75% dan USO 0,5% dihitung otomatis dari pendapatan — setara K59=1,75%·I58 dan K60=0,5%·I58.', 'TaxCalculationService::bhpUso()'],
                                        ['Penyusutan garis lurus', '(Harga − Nilai Sisa) ÷ Umur ÷ 12 dihitung per bulan, termasuk akumulasi & nilai buku.', 'Asset::straightLineMonthly()'],
                                        ['Neraca berimbang', 'Menghitung saldo debit/kredit tiap akun dan memastikan Aset = Kewajiban + Ekuitas.', 'ReportController::balanceSheet()'],
                                        ['Laba rugi', 'Lab Kotor → Laba Operasi → Laba Bersih dihitung otomatis dari saldo kategori.', 'ReportController::incomeStatementData()'],
                                        ['Tutup buku', 'Mengubah seluruh saldo pendapatan & beban menjadi jurnal penutup + laba ditahan.', 'ClosingService::closePeriod()'],
                                        ['Keseimbangan jurnal', 'Memvalidasi debit = kredit menggunakan presisi bccomp(2).', 'Journal::isBalanced()'],
                                    ] as $calc)
                                        <div class="rounded-lg bg-surface p-3">
                                            <p class="font-semibold text-brand-950 text-[13px]">{{ $calc[0] }}</p>
                                            <p class="text-[12.5px] text-slate-500 mt-1 leading-relaxed">{{ $calc[1] }}</p>
                                            <code class="mt-2 inline-block text-[11px] font-mono text-brand-700 bg-brand-50 px-2 py-1 rounded">{{ $calc[2] }}</code>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </x-docs-section>

                        {{-- Keamanan --}}
                        <x-docs-section id="keamanan" :title="$sections['keamanan']['title']" :icon="$sections['keamanan']['icon']">
                            <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                                <p>Strategi keamanan diterapkan berlapis di seluruh lapisan aplikasi:</p>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ([
                                        ['Autentikasi', 'Hanya Super Admin SaaS yang bisa login pertama kali; semua user lain didaftarkan oleh admin tenant (tidak ada register publik).'],
                                        ['Isolasi Tenant', 'Global scope TenantScope otomatis menyaring data berdasarkan tenant_id; middleware SetTenantContext memilih konteks aktif.'],
                                                                                ['Otorisasi Peran', 'EnsureRole menegakkan hierarki super_admin (platform SaaS) dan admin > operator untuk tiap tenant.'],
                                                                                ['Maker-Checker', 'canSelfApprove() hanya terbuka untuk super_admin; jurnal harus disetujui pihak lain sebelum masuk laporan.'],
                                        ['Keseimbangan Jurnal', 'isBalanced() memanfaatkan bccomp(2) untuk presisi desimal tanpa kesalahan floating-point.'],
                                        ['Throttling API', 'Endpoint token dibatasi 10 percobaan/5 menit untuk mencegah brute-force.'],
                                        ['Token API', 'Sanctum personal-access-token dengan scope per role untuk integrasi mobile apps.'],
                                        ['Log Aktivitas', 'Aksi penting dicatat pada model Activity untuk keperluan audit trail.'],
                                    ] as $sec)
                                        <div class="rounded-lg bg-surface p-3">
                                            <p class="font-semibold text-brand-950 text-[13px]">{{ $sec[0] }}</p>
                                            <p class="text-[12.5px] text-slate-500 mt-1 leading-relaxed">{{ $sec[1] }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </x-docs-section>

                        {{-- API --}}
                        <x-docs-section id="api" :title="$sections['api']['title']" :icon="$sections['api']['icon']">
                            <div class="space-y-4">
                                <p class="text-sm text-slate-600 leading-relaxed">
                                    API dirancang dengan prefiks <code class="font-mono text-[12px]">/api/v1</code> agar website dan
                                    mobile apps berbagi logika backend yang sama.
                                </p>
                                <x-mermaid caption="Alur Autentikasi API (Sanctum)">
            sequenceDiagram
                participant M as Mobile App
                participant A as Laravel API
                participant DB as PostgreSQL

                M->>A: POST /api/v1/auth/token (kredensial)
                A->>DB: verifikasi user + tenant aktif
                DB-->>A: user valid
                A-->>M: token (Bearer)
                M->>A: GET /api/v1/reports/summary
                A->>A: auth:sanctum + SetTenantContext
                A->>DB: ambil data tenant aktif
                DB-->>A: data laporan
                A-->>M: JSON
                                </x-mermaid>

                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ([
                                        ['POST /api/v1/auth/token', 'Login, publik (throttle 10x/5 menit)'],
                                        ['GET /api/v1/auth/me', 'Profil user aktif'],
                                        ['DELETE /api/v1/auth/token', 'Logout / cabut token'],
                                        ['GET/POST /api/v1/journals', 'CRUD jurnal'],
                                        ['POST /api/v1/journals/{id}/approve', 'Approval jurnal (admin+)'],
                                        ['GET /api/v1/reports/summary', 'Ringkasan laporan'],
                                        ['GET /api/v1/reports/balance-sheet', 'Neraca'],
                                        ['GET /api/v1/reports/income-statement', 'Laba rugi'],
                                    ] as $ep)
                                        <div class="rounded-lg bg-surface p-3 flex items-center justify-between gap-3">
                                            <code class="text-[11px] font-mono text-brand-700 font-semibold">{{ $ep[0] }}</code>
                                            <span class="text-[12px] text-slate-500 text-right">{{ $ep[1] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </x-docs-section>
                                        </div>
                                </div>

                                @push('scripts')
                                <script type="module">
                                    import mermaid from 'https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.esm.min.mjs';
                                    const dark = document.documentElement.classList.contains('dark');
                                    mermaid.initialize({
                                        startOnLoad: false,
                                        securityLevel: 'loose',
                                        theme: dark ? 'dark' : 'default',
                                        fontFamily: 'inherit',
                                        themeVariables: dark ? {
                                            background: 'transparent',
                                            primaryColor: '#1e293b',
                                            primaryTextColor: '#e2e8f0',
                                            primaryBorderColor: '#334155',
                                            lineColor: '#334155',
                                            secondaryColor: '#0f172a',
                                            tertiaryColor: '#1e293b',
                                        } : {
                                            background: 'transparent',
                                            primaryColor: '#ffffff',
                                            primaryTextColor: '#0f172a',
                                            primaryBorderColor: '#cbd5e1',
                                            lineColor: '#94a3b8',
                                            secondaryColor: '#f8fafc',
                                            tertiaryColor: '#f1f5f9',
                                        },
                                    });
                                    mermaid.run({ querySelector: '.mermaid' }).catch(err => console.warn('Mermaid render error:', err));
                                </script>
                                @endpush
                        </x-app-layout>