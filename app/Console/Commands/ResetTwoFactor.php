<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:reset-two-factor {email : Email address of the account}')]
#[Description('Turn off two-step sign in for someone who lost their phone and their recovery codes')]
class ResetTwoFactor extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(TwoFactorService $twoFactor): int
    {
        $user = User::where('email', strtolower(trim((string) $this->argument('email'))))->first();

        if (! $user) {
            $this->error('No account uses that email address.');

            return self::FAILURE;
        }

        $twoFactor->disable($user);
        AuditLog::record(null, 'two_factor_reset', 'User', $user->id, ['source' => 'console']);
        $this->info("Two-step sign in is off for {$user->email}. Staff set it up again at their next sign in.");

        return self::SUCCESS;
    }
}
