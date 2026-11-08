<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;

/**
 * Pengaturan branding tenant (admin tenant saja):
 * nama perusahaan + logo yang dipakai dinamis di seluruh UI tenant.
 */
class TenantBrandingController extends Controller
{
    public function edit(Request $request): View
    {
        $tenant = $this->resolveTenant();

        return view('settings.branding', compact('tenant'));
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->resolveTenant();

        $validated = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'logo' => [
                'nullable',
                File::image()
                    ->types(['jpeg', 'png', 'jpg', 'webp', 'svg'])
                    ->max(2048),
            ],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $data = ['company_name' => $validated['company_name'] ?? null];

        if ($request->boolean('remove_logo')) {
            $this->deleteLogo($tenant);
            $data['logo'] = null;
        } elseif ($request->hasFile('logo')) {
            $this->deleteLogo($tenant);
            $data['logo'] = $request->file('logo')->store('tenant-logos', 'public');
        }

        $tenant->update($data);

        activity('tenant')
            ->performedOn($tenant)
            ->causedBy($request->user())
            ->withProperties(['changes' => $tenant->getChanges()])
            ->log('Branding tenant diperbarui: '.$tenant->brandName());

        return redirect()
            ->route('settings.branding')
            ->with('success', 'Branding tenant berhasil diperbarui.');
    }

    protected function resolveTenant(): Tenant
    {
        $tenant = TenantContext::tenant();

        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan.');
        }

        return $tenant;
    }

    protected function deleteLogo(Tenant $tenant): void
    {
        if (! empty($tenant->logo)) {
            Storage::disk('public')->delete($tenant->logo);
        }
    }
}