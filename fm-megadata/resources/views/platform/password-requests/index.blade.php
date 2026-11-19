<x-platform-layout :title="'Permintaan Reset Password'">
    <div class="space-y-5">
        <div>
            <h2 class="text-lg font-semibold text-foreground">Permintaan Reset Password</h2>
            <p class="text-[13px] text-muted-foreground">Pengguna yang lupa password mengajukan permintaan dari halaman login. Hubungi pemohon dan pastikan identitasnya <strong>sebelum</strong> memproses. Permintaan yang lebih dari {{ \App\Models\PasswordResetRequest::EXPIRES_AFTER_DAYS }} hari dianggap kedaluwarsa.</p>
        </div>

        @if (session('temporary_password'))
            <div class="card p-5 border-l-4 border-amber-500 space-y-2" data-testid="temporary-password">
                <h3 class="text-[15px] font-semibold text-foreground">Password sementara untuk {{ session('temporary_for') }}</h3>
                <div class="font-mono text-lg select-all rounded-lg border px-3 py-2" style="border-color: var(--input-border);">{{ session('temporary_password') }}</div>
                <p class="text-xs text-muted-foreground">Hanya tampil sekali dan tidak disimpan dalam bentuk terbaca. Berikan lewat jalur aman; pemohon wajib menggantinya saat login.</p>
            </div>
        @endif

        <div class="card p-4 sm:p-5">
            <h3 class="text-[15px] font-semibold text-foreground mb-3">Menunggu diproses <span class="text-muted-foreground font-normal">({{ $open->count() }})</span></h3>
            <div class="overflow-x-auto -mx-4 sm:-mx-5 px-4 sm:px-5">
                <table class="table-spread w-full text-[13px]">
                    <thead>
                        <tr>
                            <th class="text-left">Diajukan</th>
                            <th class="text-left">Pemohon</th>
                            <th class="text-left">Perusahaan</th>
                            <th class="text-left">Kontak &amp; catatan</th>
                            <th class="text-left">IP</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($open as $req)
                            <tr>
                                <td class="whitespace-nowrap text-[12px]">{{ $req->created_at->format('d/m/Y H:i') }}<div class="text-xs text-muted-foreground">{{ $req->created_at->diffForHumans() }}</div></td>
                                <td>
                                    <div class="font-medium">{{ $req->user?->name ?? '-' }}</div>
                                    <div class="font-mono text-xs text-muted-foreground">{{ $req->email }}</div>
                                    <div class="text-xs text-muted-foreground">{{ $req->user?->roleLabel() }}</div>
                                </td>
                                <td>{{ $req->user?->tenant?->name ?? '-' }}</td>
                                <td class="max-w-xs">
                                    <div class="font-mono text-[12px]">{{ $req->contact ?: '-' }}</div>
                                    @if ($req->note)<div class="text-[12px] text-muted-foreground break-words">{{ $req->note }}</div>@endif
                                </td>
                                <td class="font-mono text-xs">{{ $req->ip }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <form method="POST" action="{{ route('platform.password-requests.process', $req) }}" onsubmit="return confirm('Reset password {{ addslashes($req->email) }}? Semua sesi dan token API akunnya dicabut.')">
                                            @csrf
                                            <button type="submit" class="btn-primary !py-1 !px-2.5 text-[12px]">Proses reset</button>
                                        </form>
                                        <form method="POST" action="{{ route('platform.password-requests.reject', $req) }}" onsubmit="return confirm('Tolak permintaan ini?')">
                                            @csrf
                                            <button type="submit" class="btn-secondary !py-1 !px-2.5 text-[12px]">Tolak</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted-foreground py-6">Tidak ada permintaan yang menunggu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card p-4 sm:p-5">
            <h3 class="text-[15px] font-semibold text-foreground mb-3">Riwayat terakhir</h3>
            <div class="overflow-x-auto -mx-4 sm:-mx-5 px-4 sm:px-5">
                <table class="table-spread w-full text-[13px]">
                    <thead>
                        <tr>
                            <th class="text-left">Diajukan</th>
                            <th class="text-left">Pemohon</th>
                            <th class="text-left">Status</th>
                            <th class="text-left">Diproses oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recent as $req)
                            <tr>
                                <td class="whitespace-nowrap text-[12px]">{{ $req->created_at->format('d/m/Y H:i') }}</td>
                                <td><span class="font-mono text-[12px]">{{ $req->email }}</span> <span class="text-muted-foreground text-xs">{{ $req->user?->tenant?->name }}</span></td>
                                <td>
                                    @if ($req->status === 'completed')
                                        <span class="badge-approved">Selesai</span>
                                    @elseif ($req->status === 'rejected')
                                        <span class="badge-rejected">Ditolak</span>@if ($req->response_note) <span class="text-xs text-muted-foreground">{{ $req->response_note }}</span>@endif
                                    @else
                                        <span class="badge-reversed">Kedaluwarsa</span>
                                    @endif
                                </td>
                                <td class="text-[12px]">{{ $req->handler?->name ?? '-' }} <span class="text-muted-foreground">{{ $req->handled_at?->format('d/m/Y H:i') }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted-foreground py-6">Belum ada riwayat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-platform-layout>
