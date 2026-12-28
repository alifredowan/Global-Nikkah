<?php

namespace Tests\Unit;

use App\Services\MessageModerationService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MessageModerationTest extends TestCase
{
    private MessageModerationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MessageModerationService;
    }

    #[DataProvider('ordinaryMessages')]
    public function test_it_leaves_ordinary_messages_alone(string $body): void
    {
        $result = $this->service->scan($body);

        $this->assertNull($result['flag_reason'], $result['sanitized_body']);
        $this->assertTrue($result['is_safe']);
        $this->assertSame($body, $result['sanitized_body']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function ordinaryMessages(): array
    {
        $messages = [
            'As-salamu alaykum. I appreciated reading your profile. How is your study of the Quran progressing?',
            'Religious values matter to me most.',
            'You have a big family, right?',
            'I am not into dating, I only want nikah.',
            'What\'s appropriate to ask at this stage?',
            'What app do you use for prayer times?',
            'I will discuss it with my father.',
            'I deleted Facebook last year because it wasted my time.',
            'I deleted my facebook account.',
            'I use facebook no more, my facebook profile is old.',
            'Facebook 2019 e khulechilam.',
            'I saw a good lecture on Facebook about marriage.',
            'Facebook is not good for deen.',
            'My insta is private and I rarely post.',
            'I work at Yahoo as an engineer.',
            'We should not meet alone, my wali will be there.',
            'My uncle owns a hotel in Sylhet.',
            'I was born on 12/05/1998 and my sister on 03-11-2001.',
            'Nikah could be 12/05/2027 - 15/05/2027 inshallah.',
            'জন্ম তারিখ ১২/০৫/১৯৯৮, বিয়ে ১৫/০৮/২০২৭',
            'I studied 2015-2019, 2020 - 2022.',
            'My salary is 50,000 - 60,000 taka.',
            'My salary is 50000-60000 taka.',
            'The mahr could be 10,00,000 taka.',
            'My siblings are 21, 24, 27, 30, 33 years old.',
            'Prayer times here: 5:30, 1:15, 4:45, 6:10, 7:40',
            'Prayer times here: 5.30, 1.15, 4.45, 6.10, 7.40',
            'Please read 2:187, 4:21, 24:32 and 30:21.',
            'Height 5\'8", weight 65 kg, age 28.',
            'one two three four five six seven eight nine ten',
            'আমার বয়স ২৮, ওজন ৬৫ কেজি, উচ্চতা ৫ ফুট ৮',
            'আমরা দুই ভাই এক বোন, আমি সাত বছর ঢাকায় আছি।',
            'ami ek dui din pore bolbo, char bochor dhore job kori',
            'Do one or two of your brothers live with you?',
            'No one told me about it. I do agree with you.',
            'In imo opinion we need more time.',
            'Can we talk in signal range?',
            'We could meet at the hotel with both families.',
            'Ramadan 1447, 1448, 1449',
            'He sent me a signal that he agreed.',
            'Tasbih is 33 33 34 after salah.',
        ];

        return array_combine($messages, array_map(fn (string $message): array => [$message], $messages));
    }

    #[DataProvider('phoneNumbers')]
    public function test_it_hides_phone_numbers(string $body, string $expected): void
    {
        $result = $this->service->scan($body);

        $this->assertStringContainsString('Phone number', (string) $result['flag_reason']);
        $this->assertSame($expected, $result['sanitized_body']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function phoneNumbers(): array
    {
        $hidden = '[Phone Number Hidden]';

        return [
            'international' => ['Please call me at +1 555 234 5678 to discuss.', "Please call me at {$hidden} to discuss."],
            'local' => ['01712345678', $hidden],
            'dashes and brackets' => ['call (017) 12-34-56-78 ok', "call ({$hidden} ok"],
            'Bangla digits' => ['আমার নাম্বার ০১৭১২৩৪৫৬৭৮ কল দিন', "আমার নাম্বার {$hidden} কল দিন"],
            'Bangla and Latin mixed' => ['০১৭12৩৪৫678', $hidden],
            'Arabic digits' => ['٠١٧١٢٣٤٥٦٧٨', $hidden],
            'Hindi digits' => ['०१७१२३४५६७८', $hidden],
            'keycap emoji' => ["0\u{FE0F}\u{20E3}1\u{FE0F}\u{20E3}7\u{FE0F}\u{20E3}1\u{FE0F}\u{20E3}2\u{FE0F}\u{20E3}3\u{FE0F}\u{20E3}4\u{FE0F}\u{20E3}5\u{FE0F}\u{20E3}6\u{FE0F}\u{20E3}7\u{FE0F}\u{20E3}8", $hidden],
            'spaced out' => ['my no 0 1 7 1 2 3 4 5 6 7 8 thanks', "my no {$hidden} thanks"],
            'dots and stars' => ['0.1.7*1.2.3*4.5.6*7.8', $hidden],
            'letter o for zero' => ['O17I2345678', $hidden],
            'invisible characters' => ["017\u{200B}123\u{200B}45678", $hidden],
            'English words' => ['call zero one seven one two three four five six seven eight', "call {$hidden}"],
            'words and digits' => ['zero 1 seven 1 two 345 six 78', $hidden],
            'joined words' => ['zerooneseven onetwothree fourfivesixseveneight', $hidden],
            'double and oh' => ['oh one seven double five triple three 2 1', $hidden],
            'pairs in words' => ['zero seventeen twelve thirty four fifty six seventy eight', $hidden],
            'Bangla words' => ['শূন্য এক সাত এক দুই তিন চার পাঁচ ছয় সাত আট', $hidden],
            'Banglish words' => ['shunno ek sat ek dui tin char pach choy sat aat', $hidden],
            'then between' => ['01712 then 345 then 678', $hidden],
            'fake time' => ['01:71:23:45:67:89', $hidden],
        ];
    }

    #[DataProvider('contactDetails')]
    public function test_it_hides_emails_and_social_accounts(string $body, string $reason): void
    {
        $result = $this->service->scan($body);

        $this->assertStringContainsString($reason, (string) $result['flag_reason'], $body);
        $this->assertStringContainsString('Hidden]', $result['sanitized_body']);
        $this->assertDoesNotMatchRegularExpression('/zayd/i', $result['sanitized_body']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function contactDetails(): array
    {
        $email = 'Email address';
        $social = 'Social media';

        return [
            'email' => ['You can email brother.zayd@gmail.com anytime.', $email],
            'email with spaces' => ['zayd @ gmail . com', $email],
            'email in words' => ['zayd at gmail dot com', $email],
            'email with brackets' => ['zayd (at) example (dot) org', $email],
            'email without ending' => ['zayd99@gmail', $email],
            'whatsapp' => ['Add me on whatsapp', $social],
            'whatsapp misspelt' => ['watsapp e asho', $social],
            'whatsapp joined suffix' => ['whatsappe kotha boli', $social],
            'whatsapp in Bangla' => ['হোয়াটসঅ্যাপে আসেন', $social],
            'whatsapp link' => ['https://wa.me/zayd', $social],
            'handle' => ['my insta @brother_zayd', $social],
            'handle after is' => ['my insta is zayd_99', $social],
            'handle after colon' => ['fb: zayd', $social],
            'account id' => ['insta id: zayd.khan', $social],
            'bare handle' => ['look for @zayd.khan', $social],
            'profile link' => ['facebook.com/zayd.khan', $social],
            'invitation' => ['Let us talk on Telegram', $social],
            'Banglish invitation' => ['facebook e amake knock dao', $social],
            'Bangla invitation' => ['ইমোতে কল দিন', $social],
            'asking for a number' => ['ইমো নাম্বার দেন', $social],
            'asking for a number in Banglish' => ['imo number ta den', $social],
            'asking for an account' => ['apnar fb id den', $social],
        ];
    }

    #[DataProvider('indecentMessages')]
    public function test_it_blocks_indecent_proposals(string $body): void
    {
        $result = $this->service->scan($body);

        $this->assertSame('Inappropriate content', $result['flag_reason']);
        $this->assertStringContainsString('[Content Blocked]', $result['sanitized_body']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function indecentMessages(): array
    {
        return [
            'hookup' => ['Looking for a hookup'],
            'alone' => ['Can we meet alone tomorrow?'],
            'hotel' => ['Come to my hotel room'],
            'nudes' => ['send nudes'],
        ];
    }

    public function test_several_problems_are_all_reported(): void
    {
        $result = $this->service->scan('whatsapp 01712345678 or zayd@example.com');

        $this->assertSame('Email address sharing detected & Phone number sharing detected & Social media sharing detected', $result['flag_reason']);
        $this->assertSame('[External Handle Hidden] [Phone Number Hidden] or [Contact Info Hidden]', $result['sanitized_body']);
        $this->assertSame(['zayd@example.com', '01712345678', 'whatsapp'], $result['found']);
    }

    public function test_it_catches_a_number_split_over_messages(): void
    {
        $this->assertTrue($this->service->scan('345678', ['01712'])['is_flagged']);
        $this->assertTrue($this->service->scan('৬৭৮', ['345', '012', '017'])['is_flagged']);
        $this->assertTrue($this->service->scan('78', ['[Phone Number Hidden]', '01712'])['is_flagged']);

        $this->assertFalse($this->service->scan('28', ['What about you?', '01712'])['is_flagged']);
        $this->assertFalse($this->service->scan('345678', ['Salam'])['is_flagged']);
        $this->assertFalse($this->service->scan('65', ['28'])['is_flagged']);
    }

    public function test_it_copes_with_broken_and_very_long_text(): void
    {
        $this->assertFalse($this->service->scan("salam \xff\xfe")['is_flagged']);

        $start = microtime(true);
        foreach (['one ', '1 ', 'a.', '@', 'insta ', 'meet ', '12/05/1998 ', '১'] as $piece) {
            $this->service->scan(mb_substr(str_repeat($piece, 2000), 0, 2000));
        }
        $this->assertLessThan(3, microtime(true) - $start);
    }
}
