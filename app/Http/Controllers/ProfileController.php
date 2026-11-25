<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'rfid' => [
                'masked_uid' => $request->user()->rfid_uid
                    ? str_repeat('*', max(0, strlen($request->user()->rfid_uid) - 4)) . substr($request->user()->rfid_uid, -4)
                    : null,
                'has_pin' => (bool) $request->user()->pin,
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $oldProfilePhotoPath = null;

        unset($validated['profile_photo']);

        if ($request->hasFile('profile_photo')) {
            $oldProfilePhotoPath = $user->profile_photo_path;
            $validated['profile_photo_path'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($oldProfilePhotoPath && Storage::disk('public')->exists($oldProfilePhotoPath)) {
            Storage::disk('public')->delete($oldProfilePhotoPath);
        }

        return Redirect::route('profile.edit');
    }

    public function updateRfid(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!$user->isAdmin()) {
            abort(403, 'Akses ditolak. Pendaftaran kartu RFID hanya untuk administrator.');
        }

        $validated = $request->validate([
            'rfid_uid' => ['nullable', 'string', 'max:100', 'unique:users,rfid_uid,' . $user->id],
            'pin' => ['nullable', 'digits_between:4,6'],
            'remove_rfid' => ['nullable', 'boolean'],
        ]);

        if ($validated['remove_rfid'] ?? false) {
            $user->rfid_uid = null;
            $user->pin = null;
        } else {
            if (array_key_exists('rfid_uid', $validated) && $validated['rfid_uid'] !== null) {
                $user->rfid_uid = trim($validated['rfid_uid']);
            }
            if (!empty($validated['pin'])) {
                $user->pin = Hash::make($validated['pin']);
            }
        }

        $user->save();

        return Redirect::route('profile.edit')->with('success', 'Pengaturan kartu RFID berhasil disimpan.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        if ($user->profile_photo_path && Storage::disk('public')->exists($user->profile_photo_path)) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
