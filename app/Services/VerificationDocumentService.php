<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\VerificationRequest;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Keeps identity documents encrypted on disk with the application key (AES-256).
 */
class VerificationDocumentService
{
    /**
     * How long documents are kept after a moderator has reviewed them.
     */
    public const RETENTION_DAYS = 30;

    private const DISK = 'local';

    public function store(UploadedFile $file): string
    {
        $path = 'verifications/'.Str::uuid()->toString().'.'.($file->extension() ?: 'bin');

        if (! Storage::disk(self::DISK)->put($path, Crypt::encryptString($file->getContent()))) {
            throw new RuntimeException('The identity document could not be saved.');
        }

        return $path;
    }

    public function exists(?string $path): bool
    {
        return filled($path) && Storage::disk(self::DISK)->exists($path);
    }

    /**
     * Original file contents. Files saved before encryption was introduced are returned as they are.
     *
     * @throws DecryptException when the file is encrypted but the application key does not match
     */
    public function contents(string $path): string
    {
        $stored = (string) Storage::disk(self::DISK)->get($path);

        return $this->looksEncrypted($stored) ? Crypt::decryptString($stored) : $stored;
    }

    /**
     * Encrypt a file saved before encryption was introduced. Returns false when there was nothing to do.
     */
    public function encryptExisting(string $path): bool
    {
        $stored = (string) Storage::disk(self::DISK)->get($path);

        if ($stored === '' || $this->looksEncrypted($stored)) {
            return false;
        }

        $encrypted = Crypt::encryptString($stored);

        if (Crypt::decryptString($encrypted) !== $stored || ! Storage::disk(self::DISK)->put($path, $encrypted)) {
            throw new RuntimeException("Could not encrypt {$path}.");
        }

        return true;
    }

    /**
     * Delete the files of a reviewed request for good. The decision, reviewer and dates stay on record.
     */
    public function deleteFor(VerificationRequest $request): void
    {
        foreach (array_filter([$request->document_path, $request->selfie_path]) as $path) {
            Storage::disk(self::DISK)->delete($path);

            // The path is only forgotten once the file is really gone.
            if (Storage::disk(self::DISK)->exists($path)) {
                throw new RuntimeException("The files of verification request {$request->id} could not be deleted.");
            }
        }

        $request->update([
            'document_path' => null,
            'selfie_path' => null,
            'documents_deleted_at' => now(),
        ]);

        AuditLog::record(null, 'verification_documents_deleted', 'VerificationRequest', $request->id, [
            'member_id' => $request->user_id,
        ]);
    }

    private function looksEncrypted(string $stored): bool
    {
        $payload = json_decode((string) base64_decode($stored, true), true);

        return is_array($payload) && isset($payload['iv'], $payload['value'], $payload['mac']);
    }
}
