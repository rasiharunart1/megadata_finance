<?php

namespace App\Http\Controllers;

use App\Models\PasswordResetRequest;
use App\Services\AccountSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Antrean permintaan reset password untuk Super Admin SaaS. Super Admin memverifikasi identitas pemohon
 * di luar aplikasi (mis. telepon/WhatsApp resmi perusahaan), lalu memberikan password sementara
 * yang tampil sekali dan wajib diganti pemohon saat login berikutnya.
 */
class PasswordResetRequestAdminController extends Controller
{
    public function index(): View
    {
        $open = PasswordResetRequest::open()->with(['user.tenant'])->orderBy('created_at')->get();

        $recent = PasswordResetRequest::query()
            ->where(fn ($q) => $q->where('status', '!=', PasswordResetRequest::PENDING)
                ->orWhere('created_at', '<', now()->subDays(PasswordResetRequest::EXPIRES_AFTER_DAYS)))
            ->with(['user.tenant', 'handler'])
            ->latest()
            ->limit(30)
            ->get();

        return view('platform.password-requests.index', compact('open', 'recent'));
    }

    public function process(Request $request, PasswordResetRequest $passwordRequest, AccountSecurityService $security): RedirectResponse
    {
        if (! $passwordRequest->isOpen()) {
            return redirect()->route('platform.password-requests.index')->with('error', 'Permintaan ini sudah diproses atau kedaluwarsa.');
        }

        $user = $passwordRequest->user;

        if (! $user || ! $user->is_active || $user->isSuperAdmin()) {
            return redirect()->route('platform.password-requests.index')->with('error', 'Akun pemohon tidak ditemukan atau tidak aktif.');
        }

        $temporary = $security->resetWithTemporaryPassword($user);

        $passwordRequest->update([
            'status' => PasswordResetRequest::COMPLETED,
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);

        activity('user')
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['email' => $user->email, 'metode' => 'permintaan reset password', 'request_id' => $passwordRequest->id])
            ->log("Memproses permintaan reset password {$user->email}");

        return redirect()->route('platform.password-requests.index')
            ->with('temporary_password', $temporary)
            ->with('temporary_for', $user->email)
            ->with('success', 'Password direset. Berikan password sementara ke pemohon lewat jalur aman setelah identitasnya terverifikasi.');
    }

    public function reject(Request $request, PasswordResetRequest $passwordRequest): RedirectResponse
    {
        $validated = $request->validate(['response_note' => ['nullable', 'string', 'max:300']]);

        if (! $passwordRequest->isOpen()) {
            return redirect()->route('platform.password-requests.index')->with('error', 'Permintaan ini sudah diproses atau kedaluwarsa.');
        }

        $passwordRequest->update([
            'status' => PasswordResetRequest::REJECTED,
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
            'response_note' => $validated['response_note'] ?? null,
        ]);

        activity('user')
            ->performedOn($passwordRequest)
            ->causedBy($request->user())
            ->withProperties(['email' => $passwordRequest->email, 'alasan' => $validated['response_note'] ?? null])
            ->log("Menolak permintaan reset password {$passwordRequest->email}");

        return redirect()->route('platform.password-requests.index')->with('success', 'Permintaan ditolak.');
    }
}
