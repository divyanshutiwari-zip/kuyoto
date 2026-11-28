<?php

namespace App\Domain\Ai;

use App\Domain\Pricing\Pricing;
use App\Domain\Search\CreatorSearch;
use App\Domain\Settings\Entitlements;
use App\Models\AiUsage;
use App\Models\Influencer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * AI features behind one provider interface (AI_DRIVER=none|openai_compatible). Plan-wise monthly
 * limits + caching. With no provider, features fall back to deterministic heuristics so the UI works.
 */
class AiService
{
    public function enabled(): bool
    {
        return config('kuyoto.ai_driver') !== 'none' && (bool) config('services.ai.key');
    }

    private function guard(Model $actor, string $feature): void
    {
        if (! feature('ai_'.$feature, $actor)) {
            throw ValidationException::withMessages(['ai' => __('ui.ai.disabled')]);
        }
        $used = AiUsage::where('actor_type', $actor->getMorphClass())->where('actor_id', $actor->getKey())->where('created_at', '>=', now()->startOfMonth())->count();
        if (! app(Entitlements::class)->within($actor, 'ai.requests_per_month', $used)) {
            throw ValidationException::withMessages(['ai' => __('ui.plan.limit_reached')]);
        }
    }

    private function complete(string $system, string $prompt, int $max = 500): ?string
    {
        if (! $this->enabled()) {
            return null;
        }
        $r = Http::withToken(config('services.ai.key'))->timeout(30)->post(rtrim((string) config('services.ai.base_url'), '/').'/chat/completions', [
            'model' => config('services.ai.model'), 'max_tokens' => $max, 'temperature' => 0.7,
            'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]],
        ]);

        return $r->successful() ? (string) data_get($r->json(), 'choices.0.message.content') : null;
    }

    /** Owner-only helper (Site Doctor). No plan limits; returns null when no AI provider is configured. */
    public function adminAdvice(string $system, string $prompt): ?string
    {
        try {
            return $this->complete($system, $prompt, 900);
        } catch (\Throwable) {
            return null;
        }
    }

    private function track(Model $actor, string $feature, bool $cached): void
    {
        AiUsage::create(['actor_type' => $actor->getMorphClass(), 'actor_id' => $actor->getKey(), 'feature' => $feature, 'cached' => $cached]);
    }

    /**
     * Turn one rough line into a clear brief. Uses AI when a key is configured, otherwise a tidy template —
     * so the button always works (flag `brief_helper`).
     */
    public function brief(Model $brand, string $idea, ?string $deliverable = null, ?string $creator = null): string
    {
        $idea = trim(preg_replace('/\s+/', ' ', strip_tags($idea)));
        $biz = trim((string) ($brand->business_name ?: $brand->name));
        $city = $brand->city?->name;
        $what = $deliverable ? __('ui.deliverable.'.$deliverable) : 'video';
        if ($this->enabled()) {
            $out = rescue(fn () => $this->complete('You write short, friendly briefs for Indian local businesses hiring a social media creator. Plain text, max 120 words, same language as the input (Hindi, Hinglish or English). '
                .'Structure: 1) who we are 2) what to show 3) offer/price to mention 4) must-haves. Never include phone numbers, emails or links.',
                "Business: {$biz}".($city ? " ({$city})" : '')."\nContent type: {$what}\nRough idea: {$idea}", 260), null, false);
            if ($out) {
                $this->track($brand, 'brief', false);

                return trim($out);
            }
        }

        return trim("About us: {$biz}".($city ? ", {$city}" : '').".\n\nWhat we want: {$idea}\n\nPlease show in the {$what}:\n• Our shop / product clearly in the first 3 seconds\n• What makes it special (taste, price, offer)\n• How to reach us (area / landmark — no phone number in the video caption)\n\n"
            ."Style: natural, in your own voice — your followers should feel it is your honest take.\nMust have: tag our page and mention the offer.");
    }

    /** Captions + hashtags + hook ideas + best time to post. */
    public function captions(Influencer $c, string $topic, string $language = 'hinglish'): array
    {
        $this->guard($c, 'captions');
        $key = 'ai.cap.'.md5($topic.$language.$c->city_id);
        $cached = Cache::has($key);
        $out = Cache::remember($key, 86400, function () use ($c, $topic, $language) {
            $city = $c->city?->name ?? 'India';
            $txt = $this->complete('You write short, catchy Instagram captions for Indian local creators. Reply as JSON {"captions":[],"hashtags":[],"hooks":[]} only.',
                "Topic: {$topic}. City: {$city}. Language: {$language}. 3 captions, 15 hashtags, 3 reel hooks.");
            $j = $txt ? json_decode(preg_replace('/^```json|```$/m', '', $txt), true) : null;
            if (! is_array($j)) {
                $slug = preg_replace('/[^a-z0-9]/', '', strtolower($topic));
                $cs = preg_replace('/[^a-z0-9]/', '', strtolower($city));
                $j = ['captions' => ["{$topic} wala scene, {$city} style", "Aaj ka plan: {$topic}! Tum kab aa rahe ho?", "{$city} ka best {$topic} — save karo, baad me thank you bolna"],
                    'hashtags' => ["#{$slug}", "#{$cs}", "#{$cs}{$slug}", '#reelsindia', '#instagood', '#explorepage', '#localbusiness', "#{$cs}diaries", '#trending', '#viral'],
                    'hooks' => ["Ruko! {$city} me ye pata hai?", "3 seconds me {$topic} ka secret", "Isko miss mat karna…"]];
            }

            return $j + ['best_time' => (array) setting('ai.best_times', ['12:30', '19:30', '21:00'])];
        });
        $this->track($c, 'captions', $cached);

        return $out;
    }

    /** Brief → top creators (ranked by text match + city + budget). */
    public function match(Model $brand, string $brief, ?string $city, ?int $budgetRupees): array
    {
        $this->guard($brand, 'match');
        $kw = $this->complete('Extract 1-3 influencer category keywords from the brief. Reply comma separated only.', $brief, 30)
            ?? implode(',', array_slice(array_filter(preg_split('/[^\p{L}]+/u', mb_strtolower($brief)), fn ($w) => mb_strlen($w) > 3), 0, 3));
        $search = app(CreatorSearch::class);
        $res = collect();
        foreach (array_filter(array_map('trim', explode(',', $kw))) as $k) {
            $res = $res->merge($search->query(['q' => $k, 'city' => $city, 'price_max' => $budgetRupees, 'sort' => 'rating'])->limit(10)->get());
        }
        if ($res->isEmpty()) {
            $res = $search->query(['city' => $city, 'price_max' => $budgetRupees, 'sort' => 'rating'])->limit(10)->get();
        }
        $this->track($brand, 'match', false);

        return $search->cards($res->unique('id')->take(10));
    }

    /** Market-rate suggestion for a creator's deliverable from completed bookings nearby. */
    public function priceSuggestion(Influencer $c, string $deliverable): array
    {
        $peers = \App\Models\RateCard::where('deliverable', $deliverable)->whereHas('influencer', fn ($q) => $q->where('city_id', $c->city_id)
            ->whereBetween('followers_count', [(int) ($c->followers_count * 0.5), (int) max(1000, $c->followers_count * 1.5)]))->pluck('rate')->sort()->values();
        if ($peers->count() < 3) {
            $per1k = (int) setting('calculator.rate_per_1k_followers', 15000);
            $base = max((int) setting('calculator.min_rate', 50000), (int) round($c->followers_count / 1000 * $per1k));

            return ['low' => (int) ($base * 0.8), 'mid' => $base, 'high' => (int) ($base * 1.3), 'sample' => $peers->count()];
        }

        return ['low' => (int) $peers[(int) floor($peers->count() * 0.25)], 'mid' => (int) $peers[(int) floor($peers->count() * 0.5)], 'high' => (int) $peers[(int) floor($peers->count() * 0.75)], 'sample' => $peers->count()];
    }

    /** Engagement / fake-follower heuristic. */
    public function authenticity(Influencer $c): array
    {
        $er = (float) $c->avg_engagement;
        $f = (int) $c->followers_count;
        $expected = $f < 10000 ? 4.0 : ($f < 100000 ? 2.5 : 1.5);
        $score = $er <= 0 ? null : (int) min(100, round($er / $expected * 70 + ($c->is_verified ? 20 : 0) + min(10, $c->reviews_count)));

        return ['score' => $score, 'engagement' => $er, 'expected' => $expected, 'note' => $score === null ? __('ui.ai.no_engagement') : ($score < 40 ? __('ui.ai.suspicious') : __('ui.ai.healthy'))];
    }

    /** Admin: SEO meta / FAQ drafts. */
    public function seoDraft(Model $admin, string $topic): array
    {
        $txt = $this->complete('You are an SEO writer for an Indian local influencer marketplace. Reply JSON {"title":"","description":"","faqs":[{"q":"","a":""}]} only.', $topic, 600);
        $j = $txt ? json_decode(preg_replace('/^```json|```$/m', '', $txt), true) : null;

        return is_array($j) ? $j : ['title' => mb_substr($topic.' | '.setting('site.name', 'Kuyoto'), 0, 60), 'description' => mb_substr('Book verified local creators for '.$topic.'. Safe payment, prices from ₹500.', 0, 160), 'faqs' => []];
    }

    public function translate(string $text, string $to): string
    {
        return $this->complete("Translate to {$to}. Keep tone casual. Reply with translation only.", $text, 800) ?? $text;
    }
}
