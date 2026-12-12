<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardCacheService;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected OtpService $otpService,
        protected DashboardCacheService $dashboardCache,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => 'Email atau NISN wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('email', $credentials['identifier'])
            ->orWhere('nisn', $credentials['identifier'])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Email, NISN, atau kata sandi salah.']);
        }

        if (is_null($user->email_verified_at)) {
            $otp = $this->otpService->send($user, 'verify');

            return redirect()
                ->route('otp.verify.form', ['email' => $user->email])
                ->with('warning', 'Akun Anda belum terverifikasi. Kami telah mengirim kode OTP baru ke email Anda.')
                ->with('dev_otp', app()->isLocal() ? $otp : null);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $user->isAdmin()
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('alumni.dashboard'));
    }

    public function showRegister(): View
    {
        $schools = $this->dashboardCache->getActiveSchools();

        return view('auth.register', compact('schools'));
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nisn' => ['nullable', 'string', 'digits:10', 'unique:users,nisn'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'school_id' => ['required', 'exists:schools,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nisn.digits' => 'NISN harus terdiri dari 10 digit angka.',
            'nisn.unique' => 'NISN ini sudah terdaftar.',
            'email.unique' => 'Email ini sudah digunakan.',
            'school_id.required' => 'Silakan pilih asal sekolah Anda.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'nisn' => $data['nisn'] ?: null,
            'email' => $data['email'],
            'school_id' => $data['school_id'],
            'role' => 'alumni',
            'password' => Hash::make($data['password']),
        ]);

        $otp = $this->otpService->send($user, 'verify');

        return redirect()
            ->route('otp.verify.form', ['email' => $user->email])
            ->with('success', 'Pendaftaran berhasil! Silakan masukkan kode OTP 6-digit yang dikirim ke email Anda.')
            ->with('dev_otp', app()->isLocal() ? $otp : null);
    }

    public function showVerifyOtp(Request $request): View
    {
        $email = $request->query('email', old('email', ''));

        return view('auth.verify-otp', compact('email'));
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.digits' => 'Kode OTP harus 6 digit angka.',
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();

        if (! $this->otpService->verify($user, $data['otp'], 'verify')) {
            return back()
                ->withInput()
                ->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa (berlaku 5 menit).']);
        }

        $user->update(['email_verified_at' => now()]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('alumni.profile.edit')
            ->with('success', 'Email berhasil diverifikasi! Silakan lengkapi profil alumni Anda.');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'context' => ['required', 'in:verify,reset'],
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();

        if ($data['context'] === 'verify' && ! is_null($user->email_verified_at)) {
            return redirect()->route('login')->with('success', 'Akun ini sudah terverifikasi. Silakan login.');
        }

        $otp = $this->otpService->send($user, $data['context']);

        return back()
            ->withInput(['email' => $user->email])
            ->with('success', 'Kode OTP baru telah dikirim ke email Anda.')
            ->with('dev_otp', app()->isLocal() ? $otp : null);
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ], [
            'email.exists' => 'Email tersebut tidak terdaftar di sistem.',
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();
        $otp = $this->otpService->send($user, 'reset');

        return redirect()
            ->route('password.reset.form', ['email' => $user->email])
            ->with('success', 'Kode OTP reset kata sandi telah dikirim ke email Anda.')
            ->with('dev_otp', app()->isLocal() ? $otp : null);
    }

    public function showResetPassword(Request $request): View
    {
        $email = $request->query('email', old('email', ''));

        return view('auth.reset-password', compact('email'));
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();

        if (! $this->otpService->verify($user, $data['otp'], 'reset')) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa.']);
        }

        $user->update(['password' => Hash::make($data['password'])]);

        return redirect()
            ->route('login')
            ->with('success', 'Kata sandi berhasil diperbarui. Silakan login kembali.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah berhasil keluar.');
    }
}
