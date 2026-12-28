<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\AuditLog;
use App\Models\PhotoAccessGrant;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\TurnstileService;
use App\Services\WaliWorkflowService;
use Carbon\Carbon;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(TurnstileService $turnstileService): View
    {
        return view('auth.register', [
            'countries' => config('countries'),
            'turnstileEnabled' => $turnstileService->isEnabled(),
            'turnstileSiteKey' => $turnstileService->getSiteKey(),
        ]);
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $role = $validated['role'];

        $normalizedPhoneNumber = ! empty($validated['phone']) && ! empty($validated['phone_country'])
            ? phone($validated['phone'], $validated['phone_country'])->formatE164()
            : null;

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $normalizedPhoneNumber,
            'gender' => $validated['gender'],
            'dob' => Carbon::createFromFormat('d/m/Y', $validated['dob']),
            'marital_status' => $validated['marital_status'] ?? 'never_married',
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'is_active' => true,
            'email_verified_at' => null,
        ]);

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::warning('Email verification dispatch failed: '.$e->getMessage());
        }

        if ($role === 'seeker') {
            // Initialize user profile
            Profile::create([
                'user_id' => $user->id,
                'wali_required' => ($validated['gender'] === 'female'),
                'completeness_percentage' => 15,
            ]);

            // Initialize free subscription tier
            Subscription::create([
                'user_id' => $user->id,
                'plan' => 'free',
                'status' => 'active',
                'starts_at' => now(),
            ]);

            AuditLog::record($user->id, 'user_registered', 'User', $user->id, ['role' => 'seeker', 'email' => $user->email]);

            // User must approve email verification first before accessing the platform
            return redirect()->route('verification.notice')
                ->with('registered_email', $user->email)
                ->with('success', 'Assalamu Alaikum! Your candidate account has been registered. Please check your email inbox and click the verification link to activate your account.');
        }

        // Wali Registration
        AuditLog::record($user->id, 'wali_registered', 'User', $user->id, ['role' => 'wali', 'email' => $user->email, 'relationship_type' => $validated['relationship_type']]);

        app(WaliWorkflowService::class)->autoLinkWaliUser($user);

        // Wali must approve email verification first before accessing the platform
        return redirect()->route('verification.notice')
            ->with('registered_email', $user->email)
            ->with('success', 'Assalamu Alaikum! Your Guardian account has been registered. Please check your email inbox and click the verification link to activate your account.');
    }

    public function showLogin(TurnstileService $turnstileService): View
    {
        return view('auth.login', [
            'turnstileEnabled' => $turnstileService->isEnabled(),
            'turnstileSiteKey' => $turnstileService->getSiteKey(),
        ]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only(['email', 'password']);
        $throttleKey = $request->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();
            RateLimiter::clear($throttleKey);

            if (! $user->hasVerifiedEmail()) {
                Auth::logout();

                return redirect()->route('verification.notice')
                    ->with('unverified_email', $user->email)
                    ->withErrors([
                        'email' => 'Your email address has not been approved yet. Please check your inbox and click the verification link to activate your account.',
                    ]);
            }

            if (! $user->is_active) {
                Auth::logout();

                return back()->withErrors(['email' => 'This account has been deactivated or suspended.']);
            }

            $request->session()->regenerate();

            AuditLog::record($user->id, 'user_login');

            // Auto-link any pending guardian links for this user
            app(WaliWorkflowService::class)->autoLinkWaliUser($user);

            if ($user->isSuperAdmin() || $user->isModerator()) {
                return redirect()->route('admin.dashboard');
            }

            if ($user->isWali()) {
                return redirect()->route('wali.dashboard');
            }

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        AuditLog::record($userId, 'user_logout');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('status', 'You have been signed out.');
    }

    public function deactivate(Request $request): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $user = Auth::user();
        $user->update([
            'is_active' => false,
            'deactivation_reason' => $request->reason,
        ]);
        $user->tokens()->delete();
        PhotoAccessGrant::query()
            ->where(function ($query) use ($user): void {
                $query->whereHas('profile', fn ($profileQuery) => $profileQuery->where('user_id', $user->id))
                    ->orWhere('granted_to_user_id', $user->id);
            })
            ->where('status', 'active')
            ->update(['status' => 'revoked']);

        AuditLog::record($user->id, 'account_deactivated', 'User', $user->id, ['reason' => $request->reason]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('success', 'Your account has been deactivated.');
    }

    public function deleteAccount(Request $request, AccountDeletionService $accountDeletionService): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'current_password'],
            'reason' => ['required', 'string', 'max:500'],
            'confirmation' => ['accepted'],
        ]);

        $user = Auth::user();
        $accountDeletionService->delete($user, $validated['reason']);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('success', 'Your account and personal data have been permanently deleted.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $normalizedEmail = strtolower(trim($request->input('email')));
        $request->merge(['email' => $normalizedEmail]);

        try {
            $status = PasswordBroker::sendResetLink(
                $request->only('email')
            );
        } catch (\Throwable $e) {
            Log::error('Password reset email sending failed: '.$e->getMessage(), [
                'email' => $normalizedEmail,
                'exception' => $e,
            ]);

            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Unable to send password reset email due to a mail delivery error. Please check your mail settings or contact support.',
            ]);
        }

        if ($status === PasswordBroker::RESET_THROTTLED) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
        }

        return back()->with('status', 'If an account exists for that email address, a password reset link has been sent.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::defaults()],
        ]);

        $request->merge(['email' => strtolower(trim($request->input('email')))]);

        $status = PasswordBroker::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();
                $user->tokens()->delete();

                event(new PasswordReset($user));
                AuditLog::record($user->id, 'password_reset', 'User', $user->id);
            }
        );

        if ($status === PasswordBroker::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', __($status));
        }

        return back()->withErrors(['email' => __($status)]);
    }

    /**
     * Show email verification notice page.
     */
    public function showVerificationNotice(): View
    {
        return view('auth.verify-email');
    }

    /**
     * Handle email verification link.
     */
    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            return redirect()->route('verification.notice')->with('error', 'This email verification link has expired or is invalid. Please request a new link below.');
        }

        $user = User::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return redirect()->route('verification.notice')->with('error', 'Invalid verification link parameters.');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route(Auth::check() ? 'dashboard' : 'login')
                ->with('info', 'Your email address is already verified. Please sign in to your account.');
        }

        // Confirms the inbox only. The "is_verified" identity badge is granted by a moderator after an ID review.
        $user->markEmailAsVerified();
        AuditLog::record($user->id, 'email_verified', 'User', $user->id, ['email' => $user->email]);

        if (! $user->is_active) {
            return redirect()->route('login')->withErrors(['email' => 'This account has been deactivated or suspended.']);
        }

        if (! Auth::check()) {
            Auth::login($user);
        }

        if ($user->isWali()) {
            return redirect()->route('wali.link')->with('success', 'Alhamdulillah! Your email address has been approved and verified. Welcome to Global Nikkah!');
        }

        return redirect()->route('profile.edit')->with('success', 'Alhamdulillah! Your email address has been approved and verified. Welcome to Global Nikkah! You can now proceed to set up your profile.');
    }

    /**
     * Resend verification notification email.
     */
    public function resendVerification(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['nullable', 'string', 'email']]);

        $email = $request->input('email') ?: session('registered_email') ?: session('unverified_email');
        $user = Auth::user();

        if ($user && $user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        if (! $user && ! $email) {
            return back()->withErrors(['email' => 'Please enter the email address you used during registration.']);
        }

        $email = $user ? $user->email : strtolower(trim((string) $email));
        $user ??= User::where('email', $email)->first();

        if ($user && ! $user->hasVerifiedEmail() && RateLimiter::attempt('verification-email:'.$user->id, 1, fn () => true, 60)) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                Log::warning('Resend email verification failed: '.$e->getMessage());
            }
        }

        return back()
            ->with('registered_email', $email)
            ->with('success', 'If '.$email.' belongs to an unverified account, a fresh verification email has been sent. Please check your inbox and spam folder.');
    }
}
