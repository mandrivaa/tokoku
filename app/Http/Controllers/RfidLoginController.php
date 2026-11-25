<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RfidLoginController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'rfid_uid' => ['required', 'string', 'max:100'],
            'pin' => ['required', 'digits_between:4,6'],
        ]);

        $uid = trim($validated['rfid_uid']);
        $user = User::where('rfid_uid', $uid)->where('role', 'admin')->where('is_active', true)->first();

        if (!$user || !$user->pin || !Hash::check($validated['pin'], $user->pin)) {
            ActivityLog::create([
                'tanggal' => now(),
                'rfid_uid' => $uid,
                'hasil' => 'gagal',
                'keterangan' => 'Kartu tidak dikenali atau PIN salah',
            ]);

            throw ValidationException::withMessages([
                'rfid_uid' => 'Kartu tidak dikenali atau PIN salah',
            ]);
        }

        ActivityLog::create([
            'tanggal' => now(),
            'rfid_uid' => $uid,
            'hasil' => 'berhasil',
            'keterangan' => 'Login RFID berhasil',
            'user_id' => $user->id,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route($user->landingRouteName(), absolute: false));
    }
}
