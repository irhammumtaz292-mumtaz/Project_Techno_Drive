<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            return redirect()->route('login')->withErrors([
                'email' => 'Autentikasi Google dibatalkan atau gagal.',
            ]);
        }

        $email = $googleUser->getEmail();
        $emailVerified = (bool) ($googleUser->user['email_verified'] ?? false);
        if (empty($email) || ! $emailVerified) {
            return redirect()->route('login')->withErrors([
                'email' => 'Email Google Anda belum terverifikasi.',
            ]);
        }

        // Cari user berdasarkan email yang sudah didaftarkan Supervisor di sistem
        $user = User::where('email', $email)->first();

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Google Anda (' . $email . ') tidak terdaftar di sistem. 
                Silahkan Hubungi Supervisor.',
            ]);
        }

        $googleId = (string) $googleUser->getId();

        // Jika sudah pernah terikat google_id, pastikan cocok dengan akun Google saat ini
        if (! empty($user->google_id) && $user->google_id !== $googleId) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Google tidak cocok dengan identitas yang terikat pada akun ini.',
            ]);
        }

        // Simpan google_id saat pertama kali user tersebut login via Google
        if (empty($user->google_id)) {
            $user->update([
                'google_id' => $googleId,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}