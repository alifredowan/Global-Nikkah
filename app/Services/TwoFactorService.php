<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Six digit codes from an authenticator app, with single-use recovery codes for a lost phone.
 */
class TwoFactorService
{
    private const RECOVERY_CODES = 8;

    public function __construct(private readonly Google2FA $google2fa) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function qrCodeSvg(User $user, string $secret): string
    {
        $url = $this->google2fa->getQRCodeUrl('Global Nikkah', $user->email, $secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(208, 1), new SvgImageBackEnd)))->writeString($url);

        return Str::after($svg, "?>\n");
    }

    /**
     * Turn on two-step sign in once the app proves it holds the secret.
     *
     * @return array<int, string>|null the recovery codes, or null when the code is wrong
     */
    public function enable(User $user, string $secret, string $code): ?array
    {
        $timestep = $this->matchingTimestep($secret, $code, 0);

        if ($timestep === null) {
            return null;
        }

        $user->forceFill([
            'two_factor_enabled' => true,
            'two_factor_secret' => $secret,
            'two_factor_last_timestep' => $timestep,
        ])->save();

        // API tokens never ask for a code, so none may outlive the switch.
        $user->tokens()->delete();

        return $this->regenerateRecoveryCodes($user);
    }

    /**
     * Accept a code from the app. Each code works once.
     */
    public function verifyCode(User $user, string $code): bool
    {
        $timestep = $this->matchingTimestep((string) $user->two_factor_secret, $code, (int) $user->two_factor_last_timestep);

        if ($timestep === null) {
            return false;
        }

        return User::whereKey($user->id)
            ->where(fn ($query) => $query->whereNull('two_factor_last_timestep')->orWhere('two_factor_last_timestep', '<', $timestep))
            ->update(['two_factor_last_timestep' => $timestep]) === 1;
    }

    /**
     * Accept a recovery code and use it up.
     */
    public function useRecoveryCode(User $user, string $code): bool
    {
        $hash = $this->hashRecoveryCode($code);

        return DB::transaction(function () use ($user, $hash): bool {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $remaining = array_values(array_filter(
                $locked->two_factor_recovery_codes ?? [],
                fn (string $stored): bool => ! hash_equals($stored, $hash)
            ));

            if (count($remaining) === count($locked->two_factor_recovery_codes ?? [])) {
                return false;
            }

            $locked->forceFill(['two_factor_recovery_codes' => $remaining])->save();

            return true;
        });
    }

    /**
     * Replace the recovery codes. Only hashes are kept, so this is the one time they can be shown.
     *
     * @return array<int, string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = collect(range(1, self::RECOVERY_CODES))
            ->map(fn (): string => Str::lower(Str::random(5).'-'.Str::random(5)))
            ->all();

        $user->forceFill(['two_factor_recovery_codes' => array_map($this->hashRecoveryCode(...), $codes)])->save();

        return $codes;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_timestep' => null,
        ])->save();
    }

    private function matchingTimestep(string $secret, string $code, int $lastTimestep): ?int
    {
        $code = preg_replace('/\s+/', '', $code);

        if ($secret === '' || preg_match('/^\d{6}$/D', $code) !== 1) {
            return null;
        }

        $timestep = $this->google2fa->verifyKeyNewer($secret, $code, $lastTimestep, 1);

        return is_int($timestep) ? $timestep : null;
    }

    private function hashRecoveryCode(string $code): string
    {
        return hash_hmac('sha256', Str::lower(preg_replace('/[^A-Za-z0-9]/', '', $code)), (string) config('app.key'));
    }
}
