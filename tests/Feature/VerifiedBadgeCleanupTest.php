<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifiedBadgeCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_members_without_an_approved_id_review_lose_the_badge(): void
    {
        $approved = $this->verifiedUser('seeker', 'approved');
        $moderator = $this->verifiedUser('moderator');
        $losing = [
            $this->verifiedUser('seeker'),
            $this->verifiedUser('wali'),
            $this->verifiedUser('seeker', 'pending'),
            $this->verifiedUser('seeker', 'rejected'),
        ];

        (require database_path('migrations/2026_12_28_082436_remove_verified_badge_without_approved_id_review.php'))->up();

        $this->assertTrue($approved->fresh()->is_verified);
        $this->assertTrue($moderator->fresh()->is_verified);
        foreach ($losing as $user) {
            $this->assertFalse($user->fresh()->is_verified);
        }
        $this->assertEqualsCanonicalizing(
            array_column($losing, 'id'),
            AuditLog::where('action', 'verified_badge_removed')->pluck('target_id')->all(),
        );
    }

    private function verifiedUser(string $role, ?string $reviewStatus = null): User
    {
        $user = User::factory()->create(['role' => $role, 'is_verified' => true]);

        if ($reviewStatus) {
            VerificationRequest::create([
                'user_id' => $user->id,
                'document_type' => 'passport',
                'document_path' => 'verifications/test.jpg',
                'selfie_path' => 'verifications/selfie.jpg',
                'status' => $reviewStatus,
            ]);
        }

        return $user;
    }
}
