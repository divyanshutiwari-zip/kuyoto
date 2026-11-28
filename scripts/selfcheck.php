<?php

/**
 * Framework-free check of Kuyoto's pure domain engines. Run: php scripts/selfcheck.php
 * (works even before `composer install`).
 */
spl_autoload_register(function (string $c) {
    $f = __DIR__.'/../app/'.str_replace('\\', '/', substr($c, 4)).'.php';
    if (str_starts_with($c, 'App\\Domain\\') && is_file($f)) {
        require $f;
    }
});

use App\Domain\Booking\BookingStateMachine;
use App\Domain\Cms\HtmlSanitizer;
use App\Domain\Cms\SectionRegistry as R;
use App\Domain\Moderation\ContactScanner;
use App\Domain\Moderation\StrikeLadder;
use App\Domain\Pricing\CommissionCalculator;
use App\Domain\Pricing\CommissionRule;
use App\Domain\Pricing\RuleResolver;
use App\Domain\Security\Totp;
use App\Domain\Seo\SeoScorer;
use App\Domain\Theme\ThemeCss;

$pass = $fail = 0;
function ok(string $name, bool $c): void
{
    global $pass, $fail;
    $c ? $pass++ : $fail++;
    echo ($c ? "  \033[32m✓\033[0m " : "  \033[31m✗\033[0m ").$name.PHP_EOL;
}

echo "Pricing (spec worked example)\n";
$b = (new CommissionCalculator)->calculate(50000, new CommissionRule(15, 4000, 10, 18));
ok('brand pays ₹635.70', $b->brandPaysTotal === 63570);
ok('markup 75 / fee 40 / GST 20.70', [$b->brandMarkup, $b->platformFee, $b->gstOnFees] === [7500, 4000, 2070]);
ok('creator net ₹450, commission ₹50', [$b->influencerNetPayout, $b->influencerCommission] === [45000, 5000]);
ok('platform revenue ₹165', $b->platformRevenue === 16500);
$c = (new CommissionCalculator)->calculate(50000, new CommissionRule(15, 4000, 10, 18), 10000, 5000);
ok('extras + coupon: discount reduces platform revenue', $c->brandPaysTotal === 63570 + 10000 + 1500 + 270 - 5000 && $c->platformRevenue === 9000 + 4000 + 6000 - 5000);
ok('coupon never below creator rate', (new CommissionCalculator)->calculate(50000, new CommissionRule(15, 4000, 10, 18), 0, 999999)->brandPaysTotal === 50000);
$rules = [['scope' => 'global', 'brand_markup_percent' => 15, 'platform_fee_flat' => 4000, 'influencer_commission_percent' => 10, 'gst_percent' => 18],
    ['scope' => 'category', 'category_id' => 3, 'influencer_commission_percent' => 12], ['scope' => 'city', 'city_id' => 9, 'brand_markup_percent' => 12],
    ['scope' => 'city_category', 'city_id' => 9, 'category_id' => 3, 'brand_markup_percent' => 10], ['scope' => 'influencer', 'influencer_id' => 77, 'influencer_commission_percent' => 5]];
$r = new RuleResolver;
ok('rule: global', $r->resolve($rules, 1, 1, [1])->markupPercent == 15);
ok('rule: category commission', $r->resolve($rules, 1, 1, [3])->commissionPercent == 12);
ok('rule: city+category beats city', $r->resolve($rules, 1, 9, [3])->markupPercent == 10);
ok('rule: influencer override + fallthrough', ($x = $r->resolve($rules, 77, 9, [3]))->commissionPercent == 5 && $x->gstPercent == 18 && $x->flatFee === 4000);

echo "Contact scanner\n";
$s = new ContactScanner;
$has = fn ($t, $type) => count(array_filter($s->scan($t), fn ($f) => $f['type'] === $type)) > 0;
foreach (['9876543210', '98 765 432 10', '+91.98765.43210', 'nine eight seven six five four three two one zero', 'nau aath saat chhe paanch char teen do ek shunya'] as $p) {
    ok("phone: $p", $has($p, 'phone'));
}
ok('email at-the-rate', $has('riya at the rate gmail dot com', 'email'));
ok('UPI', $has('pay riya@okaxis', 'upi'));
ok('handle', $has('follow @riya.vlogs', 'handle'));
ok('wa.me link', $has('wa.me/919876543210', 'social_link'));
ok('Hinglish phrase', $has('Collab ke liye DM karo', 'phrase'));
ok('"do reels" is not a phone', $s->isClean('Main do reels aur ek story karti hoon'));
ok('clean bio passes', $s->isClean('Varanasi ki foodie. Reel 1500, story 500, 3 saal se.'));
ok('mask 98****10', str_contains($s->mask('call 9876543210'), '98****10'));
ok('Hindi reason', str_contains(ContactScanner::describe($s->scan('9876543210'), 'hi'), 'फ़ोन'));
$l = new StrikeLadder(1, 2, 3, 7);
ok('ladder warn/hide/suspend', [$l->actionFor(1)['action'], $l->actionFor(2)['action'], $l->actionFor(3)['action']] === ['warn', 'hide', 'suspend']);

echo "Booking state machine\n";
$sm = new BookingStateMachine;
$path = ['requested', 'countered', 'accepted', 'payment_pending', 'paid', 'in_progress', 'delivered', 'revision_requested', 'delivered', 'approved', 'payout_released', 'completed'];
$okp = true;
for ($i = 0; $i < count($path) - 1; $i++) {
    $okp = $okp && $sm->can($path[$i], $path[$i + 1]);
}
ok('happy path legal', $okp);
$illegal = 0;
$expected = 0;
foreach (BookingStateMachine::states() as $f) {
    foreach (BookingStateMachine::states() as $t) {
        if (! $sm->can($f, $t)) {
            $expected++;
            try {
                $sm->assert($f, $t);
            } catch (DomainException) {
                $illegal++;
            }
        }
    }
}
ok("all $expected illegal transitions rejected", $illegal === $expected);
ok('kanban columns', BookingStateMachine::column('paid') === 'in_progress' && BookingStateMachine::column('completed') === 'paid');

echo "TOTP / SEO / Theme\n";
$sec = Totp::b32encode('12345678901234567890');
ok('RFC 6238 vector', Totp::code($sec, 59) === '287082' && Totp::code($sec, 1111111109) === '081804');
ok('verify window', Totp::verify($sec, Totp::code($sec, 1000), 1, 1030));
ok('SEO good page = 100', (new SeoScorer)->score(['title' => 'Lucknow Food Influencers for Local Brands | Kuyoto', 'description' => str_repeat('Book verified food creators in Lucknow. ', 3), 'h1' => 'Lucknow food influencers', 'keyword' => 'food influencers', 'body' => str_repeat('w ', 300), 'canonical' => 'x', 'og_image' => 'y', 'has_schema' => true])['score'] === 100);
ok('theme hex → rgb channels', str_contains(ThemeCss::render([], ['brand' => '#5BE584']), '--brand:91 229 132;'));
ok('theme css sanitised', ! str_contains(ThemeCss::render(['bg' => '#000;}body{x'], []), '}body{'));

echo "CMS registry\n";
$issues = 0;
foreach (R::all() as $type => $d) {
    foreach ($d['defaults'] as $k => $v) {
        if (! isset($d['fields'][$k])) {
            echo "    default without field: $type.$k\n";
            $issues++;
        }
    }
    foreach ($d['fields'] as $k => $v) {
        if (! array_key_exists($k, $d['defaults'])) {
            echo "    field without default: $type.$k\n";
            $issues++;
        }
    }
    R::sanitize($type, $d['defaults']);
}
ok(count(R::all()).' section types consistent', $issues === 0);
$x = R::sanitize('hero_facewall', ['title' => '<b>X</b>', 'primary_button' => ['label' => 'Go', 'url' => 'javascript:alert(1)'], 'overlay' => 500, 'wall_images' => [['image' => 'a/b.webp'], ['_delete' => 1]]]);
ok('xss + clamp + repeater delete', $x['title'] === 'X' && $x['primary_button']['url'] === '' && $x['overlay'] === 95 && count($x['wall_images']) === 1);
$hi = R::sanitize('hero_facewall', ['title' => 'कुयोटो', 'grayscale' => false, 'primary_button' => ['label' => 'जुड़ें', 'url' => 'x'], 'counters' => [['label' => 'क्रिएटर्स']]], true);
$m = R::mergeLocale(R::defaults('hero_facewall'), $hi);
ok('hindi: text only, shared fields kept', ! isset($hi['grayscale']) && $m['grayscale'] === true && $m['primary_button']['url'] === '/for-creators' && $m['counters'][0]['value'] === '{creators}' && $m['counters'][0]['label'] === 'क्रिएटर्स');
ok('richtext sanitizer', ! str_contains(HtmlSanitizer::clean('<p onclick="x">a<script>b()</script><a href="javascript:x">l</a></p>'), 'script'));

echo PHP_EOL."Result: {$pass} passed, {$fail} failed".PHP_EOL;
exit($fail ? 1 : 0);
