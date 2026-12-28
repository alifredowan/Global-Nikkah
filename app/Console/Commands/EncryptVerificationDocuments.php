<?php

namespace App\Console\Commands;

use App\Models\VerificationRequest;
use App\Services\VerificationDocumentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

#[Signature('app:encrypt-verification-documents')]
#[Description('Encrypt identity documents that were uploaded before encryption was introduced')]
class EncryptVerificationDocuments extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(VerificationDocumentService $documents): int
    {
        $encrypted = 0;
        $skipped = 0;

        VerificationRequest::query()
            ->select(['id', 'document_path', 'selfie_path'])
            ->chunkById(100, function (Collection $requests) use ($documents, &$encrypted, &$skipped): void {
                foreach ($requests as $request) {
                    foreach (array_filter([$request->document_path, $request->selfie_path]) as $path) {
                        if ($documents->exists($path) && $documents->encryptExisting($path)) {
                            $encrypted++;
                        } else {
                            $skipped++;
                        }
                    }
                }
            });

        $this->info("Encrypted {$encrypted} document(s); skipped {$skipped} already encrypted or missing document(s).");

        return self::SUCCESS;
    }
}
