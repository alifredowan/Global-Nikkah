<?php

namespace App\Console\Commands;

use App\Models\VerificationRequest;
use App\Services\VerificationDocumentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Throwable;

#[Signature('app:delete-reviewed-verification-documents {--dry-run : Only count what would be deleted}')]
#[Description('Delete identity documents and selfies once 30 days have passed since their review')]
class DeleteReviewedVerificationDocuments extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(VerificationDocumentService $documents): int
    {
        $due = VerificationRequest::query()->documentsDueForDeletion();

        if ($this->option('dry-run')) {
            $this->info("{$due->count()} review(s) have documents due for deletion. Nothing was deleted.");

            return self::SUCCESS;
        }

        $deleted = 0;
        $failed = 0;

        $due->chunkById(100, function (Collection $requests) use ($documents, &$deleted, &$failed): void {
            foreach ($requests as $request) {
                try {
                    $documents->deleteFor($request);
                    $deleted++;
                } catch (Throwable $exception) {
                    report($exception);
                    $failed++;
                }
            }
        });

        $this->info("Deleted the documents of {$deleted} review(s).");

        if ($failed > 0) {
            $this->error("Could not delete the documents of {$failed} review(s). They will be tried again on the next run.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
