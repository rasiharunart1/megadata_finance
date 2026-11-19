<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\AccountSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's own profile (name, email).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        activity('profil')
            ->performedOn($request->user())
            ->causedBy($request->user())
            ->withProperties(['name' => $request->user()->name, 'email' => $request->user()->email])
            ->log('Memperbarui profil sendiri');

        return Redirect::route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);
        app(AccountSecurityService::class)->markPasswordChangedByOwner($request->user());

        activity('profil')
            ->performedOn($request->user())
            ->causedBy($request->user())
            ->withProperties(['email' => $request->user()->email])
            ->log('Mengganti password sendiri');

        return Redirect::route('profile.edit')->with('success', 'Password berhasil diganti.');
    }
}
