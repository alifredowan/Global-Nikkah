<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerificationDocumentRetentionTest extends TestCase
{
    use RefreshDatabase;

    private const COMMAND = 'app:delete-reviewed-verification-documents';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function createRequest(string $status, ?int $reviewedDaysAgo): VerificationRequest
    {
        $member = User::factory()->create(['role' => 'seeker', 'is_active' => true, 'is_verified' => $status === 'approved']);
        $request = VerificationRequest::create([
            'user_id' => $member->id,
            'document_type' => 'passport',
            'document_path' => "verifications/{$member->id}.pdf",
            'selfie_path' => "verifications/{$member->id}.jpg",
            'status' => $status,
            'reviewed_at' => $reviewedDaysAgo === null ? null : now()->subDays($reviewedDaysAgo),
        ]);
        Storage::disk('local')->put($request->document_path, 'document');
        Storage::disk('local')->put($request->selfie_path, 'selfie');

        return $request;
    }

    private function assertFilesKept(VerificationRequest $request): void
    {
        Storage::disk('local')->assertExists([$request->document_path, $request->selfie_path]);
        $this->assertSame($request->document_path, $request->fresh()->document_path);
    }

    public function test_files_are_deleted_thirty_days_after_review_and_the_decision_is_kept(): void
    {
        $approved = $this->createRequest('approved', 30);
        $rejected = $this->createRequest('rejected', 45);

        $this->artisan(self::COMMAND)->expectsOutputToContain('Deleted the documents of 2')->assertSuccessful();

        foreach ([$approved, $rejected] as $request) {
            Storage::disk('local')->assertMissing([$request->document_path, $request->selfie_path]);
            $after = $request->fresh();
            $this->assertNull($after->document_path);
            $this->assertNull($after->selfie_path);
            $this->assertNotNull($after->documents_deleted_at);
            $this->assertSame($request->status, $after->status);
            $this->assertNotNull($after->reviewed_at);
        }

        $this->assertTrue($approved->user->fresh()->is_verified);
        $this->assertDatabaseHas('audit_logs', ['action' => 'verification_documents_deleted', 'target_id' => $approved->id, 'user_id' => null]);
        $this->artisan(self::COMMAND)->expectsOutputToContain('Deleted the documents of 0')->assertSuccessful();
    }

    public function test_recent_and_waiting_requests_keep_their_files(): void
    {
        $recent = $this->createRequest('approved', 29);
        $waiting = $this->createRequest('pending', null);
        VerificationRequest::whereKey($waiting->id)->update(['created_at' => now()->subYear(), 'updated_at' => now()->subYear()]);

        $this->artisan(self::COMMAND)->assertSuccessful();

        $this->assertFilesKept($recent);
        $this->assertFilesKept($waiting);
    }

    public function test_old_review_without_a_review_date_uses_the_last_change(): void
    {
        $undated = $this->createRequest('approved', null);
        $this->artisan(self::COMMAND)->assertSuccessful();
        $this->assertFilesKept($undated);

        VerificationRequest::whereKey($undated->id)->update(['updated_at' => now()->subDays(31)]);
        $this->artisan(self::COMMAND)->assertSuccessful();
        Storage::disk('local')->assertMissing($undated->document_path);
    }

    public function test_dry_run_deletes_nothing(): void
    {
        $request = $this->createRequest('approved', 40);

        $this->artisan(self::COMMAND, ['--dry-run' => true])->expectsOutputToContain('1 review(s)')->assertSuccessful();

        $this->assertFilesKept($request);
    }

    public function test_file_already_missing_does_not_stop_the_clean_up(): void
    {
        $request = $this->createRequest('approved', 40);
        Storage::disk('local')->delete($request->document_path);

        $this->artisan(self::COMMAND)->assertSuccessful();

        $this->assertNotNull($request->fresh()->documents_deleted_at);
        Storage::disk('local')->assertMissing($request->selfie_path);
    }

    public function test_file_that_cannot_be_deleted_stays_on_record_and_others_go_on(): void
    {
        $stuck = $this->createRequest('approved', 40);
        $other = $this->createRequest('approved', 40);
        $disk = Storage::disk('local');
        Storage::shouldReceive('disk')->andReturn(new class($disk, $stuck->document_path)
        {
            public function __construct(private $disk, private string $stuckPath) {}

            public function delete(string $path): bool
            {
                return $path !== $this->stuckPath && $this->disk->delete($path);
            }

            public function exists(string $path): bool
            {
                return $this->disk->exists($path);
            }
        });

        $this->artisan(self::COMMAND)->expectsOutputToContain('Could not delete the documents of 1')->assertFailed();

        $this->assertSame($stuck->document_path, $stuck->fresh()->document_path);
        $this->assertNull($stuck->fresh()->documents_deleted_at);
        $this->assertNotNull($other->fresh()->documents_deleted_at);
    }

    public function test_clean_up_runs_every_day(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn (Event $event): bool => str_contains((string) $event->command, self::COMMAND));

        $this->assertSame('0 3 * * *', $event?->expression);
    }

    public function test_staff_see_deleted_files_and_a_warning_when_the_clean_up_is_not_running(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $request = $this->createRequest('approved', 33);

        $this->actingAs($admin)->get(route('admin.verifications'))->assertSee('The daily clean-up is not running')->assertSee('Download ID');

        $this->artisan(self::COMMAND);

        $this->get(route('admin.verifications'))->assertOk()->assertSee('Files deleted')->assertDontSee('Download ID')->assertDontSee('The daily clean-up is not running');
        $this->get(route('admin.verifications.documents', [$request->id, 'document']))->assertNotFound();
    }
}
