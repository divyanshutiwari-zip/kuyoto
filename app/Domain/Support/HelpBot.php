<?php

namespace App\Domain\Support;

use App\Models\HelpArticle;
use Illuminate\Support\Str;

/** Finds help articles that answer a question, so many tickets never need to be opened. No external service needed. */
class HelpBot
{
    private const STOP = ['the', 'and', 'for', 'with', 'how', 'what', 'why', 'when', 'can', 'not', 'are', 'was', 'you', 'your', 'has', 'have', 'hai', 'kya', 'kaise', 'mera', 'meri', 'mere', 'nahi', 'nhi', 'kab', 'kyu', 'kyun', 'ho', 'ka', 'ki', 'ke', 'ko', 'se', 'me', 'my', 'is', 'it', 'to', 'do', 'of', 'in', 'on', 'a', 'i'];

    /** Hinglish → English hints so "paisa kab milega" finds the payout article. */
    private const HINTS = ['paisa' => 'payout money payment', 'paise' => 'payout money payment', 'milega' => 'payout receive', 'wapas' => 'refund', 'vapas' => 'refund', 'radd' => 'cancel', 'band' => 'cancel close',
        'khata' => 'bank account', 'pehchan' => 'verification kyc', 'shikayat' => 'dispute report', 'jhagda' => 'dispute', 'bill' => 'invoice gst', 'withdraw' => 'payout', 'nikalna' => 'payout withdraw'];

    public function answer(string $q, string $audience, string $locale = 'en', int $limit = 3): array
    {
        $words = collect(preg_split('/[^\p{L}\p{N}]+/u', Str::lower($q)))->filter(fn ($w) => mb_strlen($w) > 1 && ! in_array($w, self::STOP, true));
        $words = $words->merge($words->flatMap(fn ($w) => explode(' ', self::HINTS[$w] ?? '')))->filter()->unique()->values();
        if ($words->isEmpty()) {
            return [];
        }
        $cats = [$audience === 'creator' ? 'creators' : 'brands', 'payments', 'general', 'safety'];

        return HelpArticle::where('is_published', true)->get()->map(function ($a) use ($words, $cats) {
            $title = Str::lower($a->t('title'));
            $body = Str::lower(strip_tags((string) $a->t('body')));
            $score = 0;
            foreach ($words as $w) {
                $stem = mb_strlen($w) > 5 ? mb_substr($w, 0, mb_strlen($w) - 2) : $w;
                $score += (str_contains($title, $stem) ? 5 : 0) + min(3, substr_count($body, $stem));
            }

            return ['a' => $a, 'score' => $score + ($score > 0 && in_array($a->category, array_slice($cats, 0, 2), true) ? 1 : 0)];
        })->filter(fn ($x) => $x['score'] >= 3)->sortByDesc('score')->take($limit)->values()->map(fn ($x) => [
            'slug' => $x['a']->slug, 'title' => $x['a']->t('title'), 'url' => url('/help/'.$x['a']->slug),
            'excerpt' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $x['a']->t('body')))), 220),
        ])->all();
    }
}
