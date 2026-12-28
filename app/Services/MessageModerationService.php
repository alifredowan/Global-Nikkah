<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

/**
 * Hides contact details and indecent proposals in what members write to each other (FR-4.4, FR-6.5).
 */
class MessageModerationService
{
    private const PHONE_PLACEHOLDER = '[Phone Number Hidden]';

    /**
     * Fewer digits than this are left alone: ages, heights, dates and salaries are normal here.
     */
    private const MINIMUM_PHONE_DIGITS = 9;

    /**
     * Code points of the zero in each script members may type digits in.
     */
    private const ZEROS = [0x30, 0x09E6, 0x0966, 0x0660, 0x06F0, 0xFF10, 0x1D7CE, 0x1D7D8, 0x1D7E2, 0x1D7EC, 0x1D7F6];

    private const DIGIT = '\p{Nd}\x{2460}-\x{2468}\x{24EA}';

    /**
     * Characters that can sit between two digits of one number, including the pieces of a keycap emoji.
     */
    private const GAP = '/^(?:[^\p{L}\p{M}\p{N}]|[\x{FE0F}\x{20E3}]){0,12}$/u';

    /**
     * Number words in English, Bangla and romanised Bangla, Hindi and Urdu. Words that are
     * also common English ("at", "to", "for") are left out.
     */
    private const NUMBER_WORDS = [
        '0' => ['zero', 'shunno', 'shunnyo', 'shunyo', 'sunno', 'sifar', 'শূন্য', 'শুন্য', 'জিরো'],
        '1' => ['one', 'ek', 'aik', 'এক', 'ওয়ান'],
        '2' => ['two', 'dui', 'duo', 'do', 'দুই', 'টু'],
        '3' => ['three', 'tin', 'teen', 'তিন', 'থ্রি'],
        '4' => ['four', 'char', 'chaar', 'চার', 'ফোর'],
        '5' => ['five', 'pach', 'paach', 'panch', 'paanch', 'পাঁচ', 'পাচ', 'ফাইভ'],
        '6' => ['six', 'choy', 'choi', 'chhoy', 'chay', 'chhay', 'chhe', 'ছয়', 'সিক্স'],
        '7' => ['seven', 'sat', 'saat', 'shat', 'সাত', 'সেভেন'],
        '8' => ['eight', 'aat', 'aath', 'ath', 'আট', 'এইট'],
        '9' => ['nine', 'noy', 'noi', 'nau', 'নয়', 'নাইন'],
        '10' => ['ten'], '11' => ['eleven'], '12' => ['twelve'], '13' => ['thirteen'], '14' => ['fourteen'],
        '15' => ['fifteen'], '16' => ['sixteen'], '17' => ['seventeen'], '18' => ['eighteen'], '19' => ['nineteen'],
        '20' => ['twenty'], '30' => ['thirty'], '40' => ['forty', 'fourty'], '50' => ['fifty'],
        '60' => ['sixty'], '70' => ['seventy'], '80' => ['eighty'], '90' => ['ninety'],
        'x2' => ['double', 'dabol', 'ডাবল'],
        'x3' => ['triple', 'tripol', 'ট্রিপল'],
        '' => ['dash', 'hyphen', 'then', 'tarpor', 'plus', 'তারপর', 'ড্যাশ', 'প্লাস'],
    ];

    private const EMAIL_PATTERNS = [
        '/[\p{L}\p{N}._%+-]+\s*(?:@|\(\s*at\s*\)|\[\s*at\s*\])\s*(?:gmail|yahoo|hotmail|outlook|icloud|proton(?:mail)?)\b(?:\s*(?:\.|\bdot\b|\(\s*dot\s*\)|\[\s*dot\s*\])\s*[a-z]{2,6}\b)*/iu',
        '/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/iu',
        '/[a-z0-9._%+-]+\s*(?:@|\(\s*at\s*\)|\[\s*at\s*\])\s*[a-z0-9-]+(?:\s*(?:\.|\bdot\b|\(\s*dot\s*\)|\[\s*dot\s*\])\s*(?:com|net|org|me|co|info|bd|uk))+\b/iu',
        '/[a-z0-9._%+-]+\s+at\s+[a-z0-9-]+(?:\s+dot\s+|\s*\.\s*)(?:com|net|org|me)\b/iu',
    ];

    private const LINK_PATTERN = '~(?:https?://)?(?:[a-z0-9-]+\.)*(?:wa\.me|t\.me|m\.me|telegram\.me|fb\.(?:com|me)|(?:facebook|instagram|snapchat|messenger|whatsapp|tiktok|linkedin|viber)\.com|discord\.gg)(?:/\S*)?~iu';

    private const WHATSAPP_PATTERN = '/\bwh?ats?[\'’]?s[\s.-]?a+pp?s?(?:-?e|-?te)?\b|\bwh?atsa+pp?(?:-?e|-?te)?\b|হোয়াটস?\s?(?:অ্যা|এ্যা|এ|আ|অ)প/iu';

    /**
     * Apps that are fine to mention, but not to swap details for.
     */
    private const APPS = '(?:instagram|insta|ig|snapchat|snap|sc|telegram|tg|facebook|fb|messenger|viber|imo|(?<!in )signal|discord|skype|tiktok|ফেসবুক|মেসেঞ্জার|ম্যাসেঞ্জার|ইনস্টাগ্রাম|ইনস্টা|টেলিগ্রাম|ভাইবার|ইমো)';

    private const NOT_IN_WORD_BEFORE = '(?<![\p{L}\p{M}\p{N}_])';

    private const NOT_IN_WORD_AFTER = '(?![\p{L}\p{M}\p{N}_])';

    private const HANDLE = '(?:@[\p{L}\p{N}._]{2,}|(?=[a-z0-9._]*[0-9_])(?=[0-9._]*[a-z])[a-z0-9][a-z0-9._]{3,}|[a-z0-9]+\.[a-z0-9_]+)';

    /**
     * Scan a chat message, also catching a phone number split over several messages in a row.
     *
     * @return array{is_safe: bool, is_flagged: bool, flag_reason: ?string, sanitized_body: string, found: array<int, string>}
     */
    public function scanMessage(string $body, Conversation $conversation, User $sender): array
    {
        $previousBodies = Message::query()
            ->where('conversation_id', $conversation->id)
            ->latest('id')
            ->limit(12)
            ->get(['sender_id', 'body', 'created_at'])
            ->takeWhile(fn (Message $message): bool => $message->sender_id === $sender->id
                && $message->created_at->gt(now()->subMinutes(10)))
            ->pluck('body')
            ->all();

        return $this->scan($body, $previousBodies);
    }

    /**
     * Scan text for contact details or inappropriate content.
     *
     * @param  array<int, string>  $previousBodies  The sender's messages just before this one, newest first.
     * @return array{is_safe: bool, is_flagged: bool, flag_reason: ?string, sanitized_body: string, found: array<int, string>}
     */
    public function scan(string $body, array $previousBodies = []): array
    {
        // Invisible characters have no use in a message except to break up a word.
        $text = preg_replace('/[\x{200B}\x{2060}\x{FEFF}\x{00AD}]/u', '', mb_scrub($body));
        $reasons = [];
        $found = [];

        $text = $this->hide(self::EMAIL_PATTERNS, '[Contact Info Hidden]', $text, 'Email address sharing detected', $reasons, $found);
        $text = $this->hide([self::LINK_PATTERN], '[External Handle Hidden]', $text, 'Social media sharing detected', $reasons, $found);
        $text = $this->hidePhoneNumbers($text, $previousBodies, $reasons, $found);
        $text = $this->hide($this->socialPatterns(), '[External Handle Hidden]', $text, 'Social media sharing detected', $reasons, $found);
        $text = $this->hide($this->indecentPatterns(), '[Content Blocked]', $text, 'Inappropriate content', $reasons, $found);

        return [
            'is_safe' => $reasons === [],
            'is_flagged' => $reasons !== [],
            'flag_reason' => $reasons === [] ? null : implode(' & ', array_unique($reasons)),
            'sanitized_body' => $text,
            'found' => $found,
        ];
    }

    /**
     * @param  array<int, string>  $patterns
     * @param  array<int, string>  $reasons
     * @param  array<int, string>  $found
     */
    private function hide(array $patterns, string $placeholder, string $text, string $reason, array &$reasons, array &$found): string
    {
        $hidden = preg_replace_callback($patterns, function (array $match) use ($placeholder, &$found): string {
            $found[] = trim($match[0]);

            return $placeholder;
        }, $text, -1, $count);

        if ($hidden === null || $count === 0) {
            return $text;
        }

        $reasons[] = $reason;

        return $hidden;
    }

    /**
     * @return array<int, string>
     */
    private function socialPatterns(): array
    {
        $app = self::NOT_IN_WORD_BEFORE.self::APPS;
        $end = self::NOT_IN_WORD_AFTER;
        $ask = '(?:add|find|follow|text|message|msg|dm|call|knock|inbox|search|reach|contact|talk|chat|speak)';
        $askBangla = '(?:add|knock|nok|msg|message|call|inbox|text|kotha|asho|ashen|aso|asen|dao|den|diyo|diben|এড|অ্যাড|নক|কল|মেসেজ|ম্যাসেজ|ইনবক্স|কথা|আসো|আসেন|আসুন|দাও|দেন|দিন)';
        $account = '(?:id|username|user\s?name|handle|link|number(?!\s+one)|আইডি|লিংক|নাম্বার|নম্বর)';

        return [
            self::WHATSAPP_PATTERN,
            // "my insta is alif_99", "fb: alif", "insta id alif", "facebook e alif_99"
            "/{$app}{$end}\s*(?:{$account}{$end})\s*(?:is|holo|hocche|হলো|[:=-])*\s*(?:".self::HANDLE.')?/iu',
            "/{$app}{$end}\s*(?:account\s+|profile\s+|name\s+|is\s+|holo\s+|e\s+|[:=-]\s*)*".self::HANDLE.'/iu',
            "/{$app}{$end}\s*[:=@]\s*[\p{L}\p{N}._]{3,}/iu",
            // "add me on facebook", "let us talk on telegram"
            '/'.self::NOT_IN_WORD_BEFORE."{$ask}{$end}(?:\s+[\p{L}']+){0,3}\s+(?:on|in|at|via|through)\s+(?:my\s+|your\s+)?".self::APPS."{$end}/iu",
            // "facebook e knock dao", "ইমোতে কল দিন"
            "/{$app}(?:\s?-?(?:te|e|তে|য়|এ|ে)){$end}(?:\s+[\p{L}\p{M}]+){0,2}\s+{$askBangla}{$end}/iu",
            '/(?<![\p{L}\p{N}._])@[a-z][a-z0-9._]{3,}/iu',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function indecentPatterns(): array
    {
        return [
            '/\b(?:hook[\s-]?ups?|casual\s*sex|one[\s-]night\s+stand|friends\s+with\s+benefits|sexting|nudes?|sexy)\b/iu',
            '/(?<!not )(?<!never )(?<!n\'t )(?<!n’t )(?<!without )\bmeet(?:\s+(?:me|you|up|us))?\s+(?:alone|secretly|in\s+secret)\b/iu',
            '/\b(?:come|meet)\b[^.!?\n]{0,30}\b(?:hotel\s*room|private\s*place)\b/iu',
            '/\bcome\s+to\s+(?:my|a|the)\s+hotel\b/iu',
        ];
    }

    /**
     * @param  array<int, string>  $previousBodies
     * @param  array<int, string>  $reasons
     * @param  array<int, string>  $found
     */
    private function hidePhoneNumbers(string $text, array $previousBodies, array &$reasons, array &$found): string
    {
        $reason = 'Phone number sharing detected';

        if ($this->completesSplitNumber($text, $previousBodies)) {
            $reasons[] = $reason;

            return self::PHONE_PLACEHOLDER;
        }

        foreach (array_reverse($this->numberRuns($text)) as $run) {
            if (! $this->isPhoneNumber($run)) {
                continue;
            }

            $reasons[] = $reason;
            $start = $run[0]['start'];

            if ($start > 0 && $text[$start - 1] === '+') {
                $start--;
            }

            $end = $run[array_key_last($run)]['end'];
            $found[] = substr($text, $start, $end - $start);
            $text = substr($text, 0, $start).self::PHONE_PLACEHOLDER.substr($text, $end);
        }

        return $text;
    }

    /**
     * @param  array<int, string>  $previousBodies
     */
    private function completesSplitNumber(string $text, array $previousBodies): bool
    {
        if ($previousBodies === [] || ! $this->isOnlyNumber($text)) {
            return false;
        }

        if ($previousBodies[0] === self::PHONE_PLACEHOLDER) {
            return true;
        }

        $joined = $text;

        foreach ($previousBodies as $previousBody) {
            if (! $this->isOnlyNumber($previousBody)) {
                break;
            }

            $joined = $previousBody.' '.$joined;
            $runs = $this->numberRuns($joined);

            if (count($runs) === 1 && $this->isPhoneNumber($runs[0])) {
                return true;
            }
        }

        return false;
    }

    private function isOnlyNumber(string $text): bool
    {
        $runs = $this->numberRuns($text);

        if (count($runs) !== 1) {
            return false;
        }

        $run = $runs[0];
        $rest = substr($text, 0, $run[0]['start']).substr($text, $run[array_key_last($run)]['end']);

        return strlen($this->digitsOf($run)) >= 2 && preg_match(self::GAP, $rest) === 1;
    }

    /**
     * Find groups of digits and number words that are written as one number.
     *
     * @return array<int, array<int, array{value: string, isWord: bool, raw: string, start: int, end: int}>>
     */
    private function numberRuns(string $text): array
    {
        $masked = $this->maskDatesAndTimes($text);
        $digit = self::DIGIT;
        $words = $this->numberWordPattern();

        $pattern = "/(?<digits>(?:(?<![\p{L}\p{M}])[oO](?=[{$digit}]))?[{$digit}](?:[{$digit}]|[oOlI]+(?=[{$digit}]))*)"
            ."|(?<![\p{L}\p{M}])(?<words>(?:{$words})+)(?![\p{L}\p{M}])"
            .'|(?<![\p{L}\p{M}])(?<oh>oh|o)(?![\p{L}\p{M}])/iu';

        if (! preg_match_all($pattern, $masked, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL)) {
            return [];
        }

        $runs = [];
        $previousEnd = null;

        foreach ($matches as $match) {
            [$raw, $start] = $match[0];
            $isDigits = $match['digits'][0] !== null;
            $values = match (true) {
                $isDigits => [$this->toAsciiDigits($raw)],
                $match['oh'][0] !== null => ['0'],
                default => $this->wordValues($raw),
            };

            if ($previousEnd === null || preg_match(self::GAP, substr($masked, $previousEnd, $start - $previousEnd)) !== 1) {
                $runs[] = [];
            }

            foreach ($values as $value) {
                $runs[array_key_last($runs)][] = [
                    'value' => $value,
                    'isWord' => ! $isDigits,
                    'raw' => $raw,
                    'start' => $start,
                    'end' => $start + strlen($raw),
                ];
            }

            $previousEnd = $start + strlen($raw);
        }

        return array_values(array_filter(
            array_map($this->trimRun(...), $runs),
            fn (array $run): bool => $run !== [],
        ));
    }

    /**
     * Drop joining words such as "then" from the ends, so ordinary text around a number is kept.
     *
     * @param  array<int, array{value: string, isWord: bool, raw: string, start: int, end: int}>  $run
     * @return array<int, array{value: string, isWord: bool, raw: string, start: int, end: int}>
     */
    private function trimRun(array $run): array
    {
        while ($run !== [] && $run[0]['value'] === '') {
            array_shift($run);
        }

        while ($run !== [] && ! ctype_digit($run[array_key_last($run)]['value'])) {
            array_pop($run);
        }

        return $run;
    }

    /**
     * Blank out dates, times and Quran references, keeping every byte offset the same.
     */
    private function maskDatesAndTimes(string $text): string
    {
        $edge = '(?<![\p{Nd}:.\/+-])';
        $end = '(?![\p{Nd}]|[:.\/-]\p{Nd})';
        $ascii = $this->toAsciiDigitsKeepingLength($text);

        $patterns = [
            "/{$edge}(?:0?[1-9]|[12]\d|3[01])([\/.-])(?:0?[1-9]|1[0-2])\\1(?:19|20)?\d{2}{$end}/u",
            "/{$edge}(?:19|20)\d{2}([\/.-])(?:0?[1-9]|1[0-2])\\1(?:0?[1-9]|[12]\d|3[01]){$end}/u",
            "/{$edge}(?:[01]?\d|2[0-3]):[0-5]\d{$end}/u",
            "/{$edge}(?:[1-9]|1\d|2[0-3])\.[0-5]\d{$end}/u",
            "/{$edge}[1-9]\d{0,2}:[1-9]\d{0,2}{$end}/u",
        ];

        foreach ($patterns as $pattern) {
            if (! preg_match_all($pattern, $ascii['text'], $matches, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            foreach ($matches[0] as [$match, $offset]) {
                $ascii['text'] = substr_replace($ascii['text'], str_repeat('x', strlen($match)), $offset, strlen($match));
                $start = $ascii['offsets'][$offset];
                $length = $ascii['offsets'][$offset + strlen($match)] - $start;
                $text = substr_replace($text, str_repeat('x', $length), $start, $length);
            }
        }

        return $text;
    }

    /**
     * The text with every digit as 0-9, and where each of its bytes starts in the original.
     *
     * @return array{text: string, offsets: array<int, int>}
     */
    private function toAsciiDigitsKeepingLength(string $text): array
    {
        $ascii = '';
        $offsets = [];
        $position = 0;

        foreach (mb_str_split($text) as $character) {
            $converted = $this->toAsciiDigits($character);

            for ($byte = 0; $byte < strlen($converted); $byte++) {
                $offsets[] = $position + $byte;
            }

            $ascii .= $converted;
            $position += strlen($character);
        }

        $offsets[] = $position;

        return ['text' => $ascii, 'offsets' => $offsets];
    }

    private function toAsciiDigits(string $text): string
    {
        if (preg_match('/^[0-9]*$/', $text) === 1) {
            return $text;
        }

        $isNumber = preg_match('/['.self::DIGIT.']/u', $text) === 1;

        if (! $isNumber) {
            return $text;
        }

        return implode('', array_map(function (string $character): string {
            $code = mb_ord($character);

            if ($code >= 0x2460 && $code <= 0x2468) {
                return (string) ($code - 0x245F);
            }

            if ($code === 0x24EA || $character === 'o' || $character === 'O') {
                return '0';
            }

            if ($character === 'l' || $character === 'I') {
                return '1';
            }

            foreach (self::ZEROS as $zero) {
                if ($code >= $zero && $code <= $zero + 9) {
                    return (string) ($code - $zero);
                }
            }

            // Digits of another script still count towards the length of a number.
            return preg_match('/\p{Nd}/u', $character) === 1 ? '5' : $character;
        }, mb_str_split($text)));
    }

    private function numberWordPattern(): string
    {
        static $pattern = null;

        if ($pattern === null) {
            $words = array_keys($this->wordLookup());
            usort($words, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
            $pattern = implode('|', array_map(fn (string $word): string => preg_quote($word, '/'), $words));
        }

        return $pattern;
    }

    /**
     * Each number word and its value. The letter য় can be typed as one character or two, so both are listed.
     *
     * @return array<string, string>
     */
    private function wordLookup(): array
    {
        static $lookup = null;

        if ($lookup === null) {
            $lookup = [];

            foreach (self::NUMBER_WORDS as $value => $words) {
                foreach ($words as $word) {
                    $decomposed = str_replace("\u{09DF}", "\u{09AF}\u{09BC}", $word);
                    $lookup[$decomposed] = (string) $value;
                    $lookup[str_replace("\u{09AF}\u{09BC}", "\u{09DF}", $decomposed)] = (string) $value;
                }
            }
        }

        return $lookup;
    }

    /**
     * @return array<int, string>
     */
    private function wordValues(string $words): array
    {
        preg_match_all('/'.$this->numberWordPattern().'/iu', $words, $matches);

        return array_map(fn (string $word): string => $this->wordLookup()[mb_strtolower($word)], $matches[0]);
    }

    /**
     * @param  array<int, array{value: string, isWord: bool, raw: string, start: int, end: int}>  $run
     * @return array<int, string>
     */
    private function numbersOf(array $run): array
    {
        $numbers = [];
        $repeat = 1;

        foreach ($run as $token) {
            $value = $token['value'];

            if ($value === '') {
                continue;
            }

            if ($value[0] === 'x') {
                $repeat = (int) $value[1];

                continue;
            }

            $last = array_key_last($numbers);

            // "twenty three" is 23, not 20 and 3.
            if ($last !== null && $token['isWord'] && $value !== '0' && strlen($value) === 1
                && preg_match('/^[2-9]0$/', $numbers[$last]) === 1) {
                $numbers[$last] = $numbers[$last][0].$value;
            } else {
                $numbers[] = str_repeat($value[0], $repeat - 1).$value;
            }

            $repeat = 1;
        }

        return $numbers;
    }

    /**
     * @param  array<int, array{value: string, isWord: bool, raw: string, start: int, end: int}>  $run
     */
    private function digitsOf(array $run): string
    {
        return implode('', $this->numbersOf($run));
    }

    /**
     * Long enough to be a phone number, and not a list of years, ages, amounts or a count.
     *
     * @param  array<int, array{value: string, isWord: bool, raw: string, start: int, end: int}>  $run
     */
    private function isPhoneNumber(array $run): bool
    {
        $numbers = $this->numbersOf($run);

        if (strlen(implode('', $numbers)) < self::MINIMUM_PHONE_DIGITS) {
            return false;
        }

        if (count($numbers) === 1) {
            return true;
        }

        $every = fn (callable $test): bool => array_all($numbers, $test);
        $steps = array_map(
            fn (string $current, string $previous): int => (int) $current - (int) $previous,
            array_slice($numbers, 1),
            array_slice($numbers, 0, -1),
        );
        $isCount = $every(fn (string $number): bool => strlen($number) <= 2)
            && (array_all($steps, fn (int $step): bool => $step === 1) || array_all($steps, fn (int $step): bool => $step === -1));
        $areYears = $every(fn (string $number): bool => preg_match('/^(?:1[34]|19|20)\d{2}$/', $number) === 1);
        $areAmounts = $every(fn (string $number): bool => preg_match('/^[1-9]\d{1,5}00$/', $number) === 1);
        $areAges = $every(fn (string $number): bool => preg_match('/^[1-9]\d$/', $number) === 1)
            && array_all($steps, fn (int $step): bool => $step > 0);

        return ! ($isCount || $areYears || $areAmounts || $areAges || $this->areGroupedAmounts($run));
    }

    /**
     * Amounts written with thousands separators, such as "50,000 - 60,000" or "10,00,000".
     *
     * @param  array<int, array{value: string, isWord: bool, raw: string, start: int, end: int}>  $run
     */
    private function areGroupedAmounts(array $run): bool
    {
        $groups = [[$run[0]]];

        foreach (array_slice($run, 1) as $index => $token) {
            $isJoined = $token['start'] - $run[$index]['end'] === 1;

            if ($isJoined) {
                $groups[array_key_last($groups)][] = $token;
            } else {
                $groups[] = [$token];
            }
        }

        return array_all($groups, function (array $group): bool {
            $amount = implode(',', array_column($group, 'value'));

            return preg_match('/^[1-9]\d{0,2}(?:,\d{2,3})*,\d{3}$/', $amount) === 1
                && strlen(str_replace(',', '', $amount)) <= 9
                && str_ends_with($amount, '00');
        });
    }
}
