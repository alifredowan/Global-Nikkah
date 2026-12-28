<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureTwoFactorConfirmed;
use App\Models\AuditLog;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    private const PENDING_SECRET = 'two_factor_pending_secret';

    private const MAX_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 900;

    public function __construct(private readonly TwoFactorService $twoFactor) {}

    /**
     * Setup page, or the management page once two-step sign in is on.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return view('auth.two-factor', [
                'user' => $user,
                'recoveryCodes' => $request->session()->get('two_factor_recovery_codes'),
                'recoveryCodesLeft' => count($user->two_factor_recovery_codes ?? []),
            ]);
        }

        // Kept between visits so a mistyped code does not need a new scan.
        $secret = $this->pendingSecret($request) ?? $this->twoFactor->generateSecret();
        $request->session()->put(self::PENDING_SECRET, Crypt::encryptString($secret));

        return view('auth.two-factor', [
            'user' => $user,
            'secret' => $secret,
            'qrCode' => $this->twoFactor->qrCodeSvg($user, $secret),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']], ['code.required' => 'Enter the 6 digit code from your app.']);

        $user = $request->user();
        $secret = $this->pendingSecret($request);

        if ($user->hasTwoFactorEnabled() || $secret === null) {
            return redirect()->route('two-factor.show');
        }

        $recoveryCodes = $this->twoFactor->enable($user, $secret, $request->string('code')->toString());

        if ($recoveryCodes === null) {
            return back()->withErrors(['code' => 'That code did not match. Check that your phone sets its time automatically, then try the newest code.']);
        }

        $request->session()->forget(self::PENDING_SECRET);
        $this->confirmSession($request);
        AuditLog::record($user->id, 'two_factor_enabled', 'User', $user->id);

        return redirect()->route('two-factor.show')->with('two_factor_recovery_codes', $recoveryCodes);
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        if (! $request->user()->hasTwoFactorEnabled() || $request->session()->get(EnsureTwoFactorConfirmed::SESSION_KEY) === $request->user()->id) {
            return redirect()->route('dashboard');
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:40']], ['code.required' => 'Enter your code.']);

        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('dashboard');
        }

        $throttleKey = 'two-factor:'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

            return back()->withErrors(['code' => "Too many wrong codes. Try again in {$minutes} minute(s)."]);
        }

        // Counted before checking, so parallel guesses cannot slip past the limit.
        RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

        $code = $request->string('code')->toString();
        $isValid = $this->twoFactor->verifyCode($user, $code);
        $usedRecoveryCode = ! $isValid && $this->twoFactor->useRecoveryCode($user, $code);

        if (! $isValid && ! $usedRecoveryCode) {
            AuditLog::record($user->id, 'two_factor_failed', 'User', $user->id);

            return back()->withErrors(['code' => 'That code is not right or was already used. Wait for the next one and try again.']);
        }

        RateLimiter::clear($throttleKey);
        $this->confirmSession($request);

        if ($usedRecoveryCode) {
            AuditLog::record($user->id, 'two_factor_recovery_code_used', 'User', $user->id);
            $left = count($user->fresh()->two_factor_recovery_codes ?? []);

            return redirect()->route('two-factor.show')->with('warning', "You signed in with a recovery code. {$left} left. If you lost your phone, set up a new one now.");
        }

        return redirect()->intended(route('dashboard'));
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $this->confirmPassword($request);
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.show');
        }

        $recoveryCodes = $this->twoFactor->regenerateRecoveryCodes($user);
        AuditLog::record($user->id, 'two_factor_recovery_codes_regenerated', 'User', $user->id);

        return redirect()->route('two-factor.show')->with('two_factor_recovery_codes', $recoveryCodes);
    }

    /**
     * Forget the current phone. Staff are asked to set up the new one straight away.
     */
    public function disable(Request $request): RedirectResponse
    {
        $this->confirmPassword($request);
        $user = $request->user();

        $this->twoFactor->disable($user);
        $request->session()->forget(EnsureTwoFactorConfirmed::SESSION_KEY);
        AuditLog::record($user->id, 'two_factor_disabled', 'User', $user->id);

        return redirect()->route('two-factor.show');
    }

    private function confirmPassword(Request $request): void
    {
        $request->validate(
            ['current_password' => ['required', 'string', 'current_password']],
            ['current_password.required' => 'Enter your password.', 'current_password.current_password' => 'That password is not correct.']
        );
    }

    private function confirmSession(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put(EnsureTwoFactorConfirmed::SESSION_KEY, $request->user()->id);
    }

    private function pendingSecret(Request $request): ?string
    {
        $encrypted = $request->session()->get(self::PENDING_SECRET);

        return $encrypted === null ? null : Crypt::decryptString($encrypted);
    }
}
