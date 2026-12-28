<?php

namespace App\Rules;

use App\Services\MessageModerationService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Keeps contact details out of text that other members can read on a profile.
 */
class NoContactDetails implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $scan = app(MessageModerationService::class)->scan($value);

        if (! $scan['is_flagged']) {
            return;
        }

        $found = implode(', ', array_map(fn (string $text): string => "“{$text}”", array_slice(array_unique($scan['found']), 0, 3)));

        $fail($scan['flag_reason'] === 'Inappropriate content'
            ? "Please remove {$found} from your :attribute. It does not suit a marriage profile."
            : "Please remove {$found} from your :attribute. Phone numbers, emails and social accounts can only be shared once your families agree.");
    }
}
