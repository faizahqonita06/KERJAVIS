<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('ringkasan');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginField = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $attemptData = [
            $loginField => $credentials['login'],
            'password' => $credentials['password'],
        ];

        if (Auth::attempt($attemptData, $request->boolean('remember'))) {
            $user = Auth::user();

            if (! $user->status_aktif) {
                Auth::logout();

                return back()->withErrors(['login' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.'])->withInput();
            }

            $user->update(['last_login_at' => now()]);
            $request->session()->regenerate();

            return redirect()->intended(route('ringkasan'))->with('success', 'Selamat datang kembali, '.$user->name.'!');
        }

        return back()->withErrors(['login' => 'Kombinasi kredensial (email/username atau kata sandi) salah.'])->withInput();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('ringkasan')->with('success', 'Anda telah berhasil keluar.');
    }
}
