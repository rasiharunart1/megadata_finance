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
 * Profil perusahaan (admin saja): nama, alamat, koordinat peta, kontak, dan logo
 * yang dipakai dinamis di seluruh UI perusahaan.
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
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:10', 'regex:/^[0-9A-Za-z\- ]+$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'logo' => [
                'nullable',
                File::image()
                    ->types(['jpeg', 'png', 'jpg', 'webp', 'svg'])
                    ->max(2048),
            ],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $data = [
            'company_name' => $validated['company_name'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'province' => $validated['province'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'contact_email' => $validated['contact_email'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
        ];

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
            ->log('Profil perusahaan diperbarui: '.$tenant->brandName());

        return redirect()
            ->route('settings.branding')
            ->with('success', 'Profil perusahaan berhasil diperbarui.');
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
