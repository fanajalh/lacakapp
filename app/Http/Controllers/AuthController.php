<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardCacheService;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const DUMMY_BCRYPT_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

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
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:128'],
        ], [
            'identifier.required' => 'Email atau NISN wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identifier = trim($credentials['identifier']);
        $throttleKey = 'login:'.sha1(Str::lower($identifier).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => "Terlalu banyak percobaan login gagal. Coba lagi dalam {$seconds} detik."]);
        }

        $user = str_contains($identifier, '@')
            ? User::where('email', $identifier)->first()
            : (ctype_digit($identifier)
                ? User::where('nisn', $identifier)->first()
                : User::where('email', $identifier)->orWhere('nisn', $identifier)->first());

        $validPassword = $user
            ? Hash::check($credentials['password'], $user->password)
            : Hash::check($credentials['password'], self::DUMMY_BCRYPT_HASH) && false;

        if (! $user || ! $validPassword) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Email, NISN, atau kata sandi salah.']);
        }

        RateLimiter::clear($throttleKey);

        if (is_null($user->email_verified_at)) {
            $this->otpService->send($user, 'verify');

            return redirect()
                ->route('otp.verify.form', ['email' => $user->email])
                ->with('warning', 'Akun Anda belum terverifikasi. Kami telah mengirim kode OTP baru ke email Anda.');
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
            'school_id' => ['required', Rule::exists('schools', 'id')->where('is_active', true)],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ], [
            'nisn.digits' => 'NISN harus terdiri dari 10 digit angka.',
            'nisn.unique' => 'NISN ini sudah terdaftar.',
            'email.unique' => 'Email ini sudah digunakan.',
            'school_id.required' => 'Silakan pilih asal sekolah Anda.',
            'school_id.exists' => 'Sekolah yang dipilih tidak aktif atau tidak ditemukan.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'nisn' => ($data['nisn'] ?? null) ?: null,
            'email' => $data['email'],
            'school_id' => $data['school_id'],
            'role' => 'alumni',
            'password' => Hash::make($data['password']),
        ]);

        $this->otpService->send($user, 'verify');

        return redirect()
            ->route('otp.verify.form', ['email' => $user->email])
            ->with('success', 'Pendaftaran berhasil! Silakan masukkan kode OTP 6-digit yang dikirim ke email Anda.');
    }

    public function showVerifyOtp(Request $request): View
    {
        $email = $request->query('email', old('email', ''));

        return view('auth.verify-otp', compact('email'));
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.digits' => 'Kode OTP harus 6 digit angka.',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $this->otpService->verify($user, $data['otp'], 'verify')) {
            return back()
                ->withInput($request->only('email'))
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
            'email' => ['required', 'email', 'max:255'],
            'context' => ['required', 'in:verify,reset'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user && ! ($data['context'] === 'verify' && ! is_null($user->email_verified_at))) {
            $this->otpService->send($user, $data['context']);
        }

        return back()
            ->withInput(['email' => $data['email']])
            ->with('success', 'Jika email terdaftar, kode OTP baru telah dikirim ke email Anda.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if ($user) {
            $this->otpService->send($user, 'reset');
        }

        return redirect()
            ->route('password.reset.form', ['email' => $data['email']])
            ->with('success', 'Jika email terdaftar, kode OTP reset kata sandi telah dikirim ke email Anda.');
    }

    public function showResetPassword(Request $request): View
    {
        $email = $request->query('email', old('email', ''));

        return view('auth.reset-password', compact('email'));
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $this->otpService->verify($user, $data['otp'], 'reset')) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa.']);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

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
