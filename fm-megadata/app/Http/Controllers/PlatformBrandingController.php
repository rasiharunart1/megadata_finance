<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;

/**
 * Pengaturan branding platform SaaS (super_admin saja):
 * nama platform + logo yang dipakai sebagai fallback di seluruh UI.
 */
class PlatformBrandingController extends Controller
{
    public function edit(): View
    {
        return view('settings.platform-branding', [
            'platformName' => PlatformSetting::getValue('platform_name'),
            'platformLogo' => PlatformSetting::getValue('platform_logo'),
            'hasCustomLogo' => PlatformSetting::hasCustomLogo(),
            'logoUrl' => PlatformSetting::platformLogoUrl(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform_name' => ['nullable', 'string', 'max:255'],
            'logo' => [
                'nullable',
                File::image()
                    ->types(['jpeg', 'png', 'jpg', 'webp', 'svg'])
                    ->max(2048),
            ],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        PlatformSetting::setValue('platform_name', $validated['platform_name'] ?? null);

        if ($request->boolean('remove_logo')) {
            $this->deleteLogo();
            PlatformSetting::setValue('platform_logo', null);
        } elseif ($request->hasFile('logo')) {
            $this->deleteLogo();
            $path = $request->file('logo')->store('platform-logos', 'public');
            PlatformSetting::setValue('platform_logo', $path);
        }

        activity('platform')
            ->causedBy($request->user())
            ->withProperties([
                'platform_name' => $validated['platform_name'] ?? null,
            ])
            ->log('Branding platform diperbarui');

        return redirect()
            ->route('settings.platform-branding')
            ->with('success', 'Branding platform berhasil diperbarui.');
    }

    protected function deleteLogo(): void
    {
        $currentLogo = PlatformSetting::getValue('platform_logo');

        if ($currentLogo) {
            Storage::disk('public')->delete($currentLogo);
        }
    }
}
