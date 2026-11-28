<?php

namespace App\Domain\Moderation;

/**
 * Detects off-platform contact sharing (bio, captions, chat, OCR text).
 * Handles spaced/dotted digits, number words (English + Hindi), "at the rate", "dot com",
 * UPI ids, links, @handles and Hinglish phrases like "DM karo".
 */
final class ContactScanner
{
    private const WORDS = ['zero' => '0', 'one' => '1', 'two' => '2', 'three' => '3', 'four' => '4', 'five' => '5', 'six' => '6', 'seven' => '7', 'eight' => '8', 'nine' => '9',
        'shunya' => '0', 'ek' => '1', 'teen' => '3', 'char' => '4', 'chaar' => '4', 'paanch' => '5', 'chhe' => '6', 'saat' => '7', 'aath' => '8', 'nau' => '9'];

    private const UPI = 'ok[a-z]+|ybl|paytm|upi|ibl|axl|apl|icici|sbi|hdfcbank|kotak|axisbank|yesbank|freecharge|jio';

    /** @var array<int, string> */
    private array $phrases;

    public function __construct(array $extraPhrases = [], private readonly bool $allowLinks = false)
    {
        $this->phrases = array_values(array_unique(array_filter(array_merge([
            'dm me', 'dm karo', 'dm kro', 'inbox karo', 'whatsapp karo', 'whatsapp me', 'call karo', 'call me', 'msg me', 'message me directly',
            'contact me directly', 'direct contact', 'ping me', 'telegram', 'bahar baat', 'number do', 'personal number',
        ], array_map('mb_strtolower', $extraPhrases)))));
    }

    /** @return array<int, array{type: string, match: string}> */
    public function scan(string $text): array
    {
        $out = [];
        $lower = mb_strtolower($text);

        $norm = preg_replace_callback('/\b('.implode('|', array_keys(self::WORDS)).')\b/u', fn ($m) => self::WORDS[$m[1]], $lower);
        // Hindi "do" (2) only between other digits, so normal sentences ("do reels") stay clean.
        $norm = preg_replace('/(?<=\d)\s+do\s+(?=\d)/u', ' 2 ', preg_replace('/(?<=\d)\s+do\s+(?=\d)/u', ' 2 ', $norm));
        $digits = preg_replace('/(?<=\d)[\s.\-()\/_,|*]+(?=\d)/u', '', $norm);
        if (preg_match_all('/(?:\+?91|0)?([6-9]\d{9})(?!\d)/', $digits, $m)) {
            foreach ($m[1] as $p) {
                $out[] = ['type' => 'phone', 'match' => $p];
            }
        }
        $emailText = preg_replace(['/\s*(\[at\]|\(at\)|at the rate|\s@\s)\s*/u', '/\s*(\[dot\]|\(dot\)|\sdot\s)\s*/u'], ['@', '.'], $lower);
        if (preg_match_all('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/u', $emailText, $m)) {
            foreach ($m[0] as $e) {
                $out[] = ['type' => 'email', 'match' => $e];
            }
        }
        if (preg_match_all('/\b[a-z0-9.\-_]{2,}@('.self::UPI.')\b/u', $lower, $m)) {
            foreach ($m[0] as $u) {
                $out[] = ['type' => 'upi', 'match' => $u];
            }
        }
        if (! $this->allowLinks && preg_match_all('/\b(?:https?:\/\/|www\.)\S+|\b[a-z0-9\-]+\.(?:com|in|me|io|link|ly|co|net|org|bio)(?:\/\S*)?/u', $lower, $m)) {
            foreach ($m[0] as $l) {
                $out[] = ['type' => 'link', 'match' => $l];
            }
        }
        if (preg_match_all('/(?<![a-z0-9._%+\-])@[a-z0-9._]{3,30}\b/u', $lower, $m)) {
            foreach ($m[0] as $h) {
                $out[] = ['type' => 'handle', 'match' => $h];
            }
        }
        if (preg_match_all('/\b(wa\.me|t\.me|instagram\.com|youtube\.com|fb\.com|facebook\.com|snapchat\.com)\S*/u', $lower, $m)) {
            foreach ($m[0] as $s) {
                $out[] = ['type' => 'social_link', 'match' => $s];
            }
        }
        foreach ($this->phrases as $p) {
            if (str_contains($lower, $p)) {
                $out[] = ['type' => 'phrase', 'match' => $p];
            }
        }
        $u = [];
        foreach ($out as $f) {
            $u[$f['type'].'|'.$f['match']] = $f;
        }

        return array_values($u);
    }

    public function isClean(string $text): bool
    {
        return $this->scan($text) === [];
    }

    /** Masks phones (98****21), emails, UPI and links for chat display. */
    public function mask(string $text): string
    {
        $text = preg_replace_callback('/(?:\+?91[\s\-]?)?([6-9])(\d)[\d\s.\-]{6,12}(\d)(\d)\b/u', fn ($m) => $m[1].$m[2].'****'.$m[3].$m[4], $text);
        $text = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+(\.[A-Za-z]{2,})?/u', '[hidden]', $text);

        return preg_replace('/\b(?:https?:\/\/|www\.)\S+/u', '[link hidden]', $text);
    }

    public static function describe(array $findings, string $locale = 'en'): string
    {
        $labels = $locale === 'hi'
            ? ['phone' => 'फ़ोन नंबर', 'email' => 'ईमेल', 'upi' => 'UPI ID', 'link' => 'वेबसाइट लिंक', 'handle' => 'सोशल हैंडल', 'social_link' => 'सोशल प्रोफ़ाइल लिंक', 'phrase' => 'बाहर संपर्क करने की बात']
            : ['phone' => 'a phone number', 'email' => 'an email address', 'upi' => 'a UPI ID', 'link' => 'a website link', 'handle' => 'a social media handle', 'social_link' => 'a social profile link', 'phrase' => 'a request to contact outside Kuyoto'];
        $parts = [];
        foreach ($findings as $f) {
            $parts[$f['type']] = ($labels[$f['type']] ?? $f['type']).' ("'.$f['match'].'")';
        }

        return $locale === 'hi'
            ? 'आपके कंटेंट में '.implode(', ', $parts).' है। Kuyoto पर संपर्क जानकारी शेयर करना मना है।'
            : 'Your content contains '.implode(', ', $parts).'. Sharing contact details is not allowed on Kuyoto.';
    }
}
