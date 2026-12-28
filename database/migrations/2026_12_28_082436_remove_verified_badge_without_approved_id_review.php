<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Confirming an email address used to grant the "ID verified" badge. Remove it from every member
     * whose identity was never approved by a moderator. Staff flags are set by administrators and stay.
     */
    public function up(): void
    {
        DB::table('users')
            ->where('is_verified', true)
            ->whereIn('role', ['seeker', 'wali'])
            ->whereNotExists(fn ($query) => $query->from('verification_requests')
                ->whereColumn('verification_requests.user_id', 'users.id')
                ->where('verification_requests.status', 'approved'))
            ->select('id')
            ->chunkById(500, function ($users): void {
                $ids = $users->pluck('id');

                DB::transaction(function () use ($ids): void {
                    DB::table('users')->whereIn('id', $ids)->update(['is_verified' => false]);
                    DB::table('audit_logs')->insert($ids->map(fn (int $id): array => [
                        'action' => 'verified_badge_removed',
                        'target_type' => 'User',
                        'target_id' => $id,
                        'details' => json_encode(['reason' => 'No approved ID review']),
                        'created_at' => now(),
                    ])->all());
                });
            });
    }

    /**
     * Not reversed: the affected members are listed in the audit log as "verified_badge_removed".
     */
    public function down(): void
    {
        //
    }
};
