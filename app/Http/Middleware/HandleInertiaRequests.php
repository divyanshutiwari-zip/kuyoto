<?php

namespace App\Http\Middleware;

use App\Domain\Seo\Seo;
use App\Domain\Settings\Entitlements;
use App\Domain\Theme\ThemeManager;
use App\Models\Menu;
use App\Models\Offer;
use App\Support\Translations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $admin = trim((string) config('kuyoto.admin_path'), '/');
        $area = match (true) {
            $admin !== '' && $request->is($admin, $admin.'/*') => 'admin',
            $request->is('app', 'app/*') => 'brand',
            $request->is('creator', 'creator/*') && ! $request->is('creator/login', 'creator/register') => 'creator',
            default => 'public',
        };
        $brand = $request->user('web');
        $creator = $request->user('influencer');
        $adm = $area === 'admin' ? $request->user('admin') : null;
        $ent = app(Entitlements::class);

        return array_merge(parent::share($request), [
            'area' => $area,
            'app' => fn () => [
                'name' => setting('site.name', 'Kuyoto'), 'tagline' => setting('site.tagline'), 'url' => url('/'), 'locale' => app()->getLocale(),
                'ui' => self::ui(), 'announce' => in_array($area, ['brand', 'creator'], true) || ($area === 'public' && ($request->user('web') || $request->user('influencer'))) ? self::announce($request->user('influencer') && ! $request->user('web') ? 'creator' : ($area === 'creator' ? 'creator' : 'brand')) : null,
                'locales' => array_intersect_key(config('kuyoto.locales'), array_flip((array) setting('i18n.enabled_locales', ['en', 'hi']))),
                'mode' => app(ThemeManager::class)->defaultMode(), 'logo_dark' => media_url(setting('appearance.logo_dark', 'brand/kuyoto-logo-dark-bg.svg')),
                'logo_light' => media_url(setting('appearance.logo_light', 'brand/kuyoto-logo-light-bg.svg')), 'icon' => asset('brand/kuyoto-icon-dark-bg.svg'),
                'hide_other' => (bool) setting('home.hide_other_audience', true), 'personal_home' => feature('personal_home'),
                'pwa_after' => (int) setting('addons.pwa_prompt_after', 2),
                'protect' => $this->protect($area),
                'geo_ask' => (bool) setting('geo.ask_location', true),
                'push_key' => in_array($area, ['brand', 'creator'], true) ? rescue(fn () => app(\App\Domain\Notify\WebPush::class)->publicKey(), null, false) : null,
                'photo_rules' => $area === 'public' ? null : ['enabled' => (bool) setting('trust.photo_ocr_check', true), 'max_words' => (int) setting('trust.photo_max_words', 12),
                    'face' => (bool) setting('trust.face_detect', true),
                    'messages' => ['contact' => (string) setting('trust.photo_reject_message', ''), 'no_face' => (string) setting('trust.no_face_message', '')] ],
                'features' => collect(Cache::remember('features.keys', 300, fn () => \App\Models\Setting::where('group', 'features')->pluck('key')->all()))->mapWithKeys(fn ($f) => [$f => feature($f, $creator ?? $brand)]),
                'brand_advanced' => (bool) setting('features.brand_advanced_tools', false),
                'turnstile' => \App\Domain\Security\Turnstile::on() ? config('services.turnstile.site_key') : null,
                'reverb' => config('broadcasting.default') === 'reverb' ? ['key' => env('REVERB_APP_KEY'), 'host' => env('REVERB_HOST'), 'port' => (int) env('REVERB_PORT', 443), 'scheme' => env('REVERB_SCHEME', 'https')] : null,
                'support_whatsapp' => setting('site.support_whatsapp'), 'admin_base' => $area === 'admin' ? '/'.$admin : null,
            ],
            't' => fn () => app(Translations::class)->for(app()->getLocale()),
            'auth' => [
                'brand' => $brand ? ['id' => $brand->public_id, 'name' => $brand->name, 'business' => $brand->business_name, 'avatar' => $brand->logoUrl(), 'plan' => $ent->planSlug($brand),
                    'theme' => $brand->theme, 'accent' => $brand->accent] + $this->live($brand) : null,
                'creator' => $creator ? ['id' => $creator->public_id, 'name' => $creator->name, 'username' => $creator->username, 'avatar' => $creator->facePhotoUrl(), 'status' => $creator->status,
                    'plan' => $ent->planSlug($creator), 'trial' => $ent->inTrial($creator), 'theme' => $creator->theme, 'accent' => $creator->accent, 'prefs' => $creator->dashboard_prefs] + $this->live($creator) : null,
                'admin' => $adm ? ['name' => $adm->name, 'email' => $adm->email, 'super' => $adm->is_super, 'theme' => $adm->theme, 'permissions' => $adm->permissionList(), 'resources' => \App\Admin\Registry::nav($adm)] : null,
            ],
            'flash' => fn () => ['success' => $request->session()->get('success'), 'error' => $request->session()->get('error'), 'info' => $request->session()->get('info'), 'data' => $request->session()->get('data')],
            'site' => $area === 'public' ? fn () => $this->site() : null,
            'seo' => fn () => app(Seo::class)->toArray(),
            'csrf' => csrf_token(),
        ]);
    }

    /** Bell count, cached per "pulse" version so it is only counted again after a new notification. */
    private function live(object $who): array
    {
        $pulse = app(\App\Domain\Notify\Pulse::class);
        $v = $pulse->version($who);

        return ['pulse' => $v, 'unread' => (int) Cache::remember($pulse->key($who).'.unread.'.$v, 600, fn () => $who->unreadNotifications()->count())];
    }

    /** Owner's copy/inspect switches. Never applied inside the admin panel. */
    private function protect(string $area): ?array
    {
        if ($area === 'admin' || (setting('protect.scope', 'public') === 'public' && $area !== 'public')) {
            return null;
        }
        $c = ['right_click' => (bool) setting('protect.disable_right_click', false), 'devtools' => (bool) setting('protect.disable_devtools_keys', false),
            'copy' => (bool) setting('protect.disable_copy', false), 'paste' => (bool) setting('protect.disable_paste', false),
            'select' => (bool) setting('protect.disable_select', false), 'drag' => (bool) setting('protect.disable_image_drag', true), 'message' => (string) setting('protect.message', '')];

        return in_array(true, $c, true) ? $c : null;
    }

    private function site(): array
    {
        $loc = app()->getLocale();

        $hideBlog = ! setting('blog.enabled', true) || ! setting('blog.show_in_menus', true);
        $hideWork = ! setting('work.enabled', true) || ! setting('work.show_in_menus', true);

        return Cache::remember("site.globals.$loc.b".(int) $hideBlog.'w'.(int) $hideWork.'.v'.Cache::get('cms.version', 1), 300, function () use ($hideBlog, $hideWork) {
            $menus = Menu::with(['items' => fn ($q) => $q->where('is_visible', true)->orderBy('sort')])->get()->keyBy('location')
                ->map(fn ($m) => ['title' => $m->t('title'), 'items' => $m->items->reject(fn ($i) => ($hideBlog && preg_match('#^(https?://[^/]+)?/blog(/|$|\?)#', (string) $i->url)) || ($hideWork && preg_match('#^(https?://[^/]+)?/work(/|$|\?)#', (string) $i->url)))->map(fn ($i) => ['label' => $i->t('label'), 'url' => $i->url, 'badge' => $i->badge, 'icon' => $i->icon, 'new_tab' => $i->new_tab, 'parent' => $i->parent_id, 'id' => $i->id])->values()]);
            $offer = Offer::running()->orderByDesc('starts_at')->first();

            return ['menus' => $menus, 'blog_nav' => ! $hideBlog, 'offer' => $offer ? ['text' => $offer->t('banner_text'), 'code' => $offer->code, 'link' => $offer->link] : null,
                'footer' => ['about' => setting('site.footer_about_'.app()->getLocale()) ?: setting('site.footer_about_en'), 'socials' => (array) setting('site.social_links', []),
                    'legal' => setting('site.legal_name', 'Kuyoto'), 'made_in' => setting('site.made_in_'.app()->getLocale()) ?: setting('site.made_in_en'), 'email' => setting('site.support_email')]];
        });
    }

    /** v1.8 Look & feel switches (Superadmin → Settings → Look & feel). Also printed on <html> so there is no flash. */
    public static function ui(): array
    {
        return ['cards' => (string) setting('ui.card_style', 'ticket'), 'buttons' => (string) setting('ui.button_style', 'pressed'), 'radius' => (string) setting('ui.radius', 'normal'),
            'motion' => (string) setting('ui.motion', 'full'), 'logo_motion' => (bool) setting('ui.logo_motion', true), 'loader' => (bool) setting('ui.page_loader', true),
            'texture' => (bool) setting('ui.texture', true), 'tab_labels' => (bool) setting('ui.tab_labels', true)];
    }

    /** v1.8 in-app announcement for the signed-in side, only inside its time window. */
    public static function announce(string $side): ?array
    {
        if (! setting('announce.enabled', false) || ! in_array(setting('announce.audience', 'all'), ['all', $side], true)) {
            return null;
        }
        $now = now();
        $from = rescue(fn () => setting('announce.starts_at') ? \Illuminate\Support\Carbon::parse((string) setting('announce.starts_at')) : null, null, false);
        $to = rescue(fn () => setting('announce.ends_at') ? \Illuminate\Support\Carbon::parse((string) setting('announce.ends_at')) : null, null, false);
        if (($from && $now->lt($from)) || ($to && $now->gt($to))) {
            return null;
        }
        $text = (string) (app()->getLocale() === 'hing' && setting('announce.text_hing') ? setting('announce.text_hing') : setting('announce.text_en', ''));
        if (trim($text) === '') {
            return null;
        }

        return ['text' => \App\Support\Emoji::strip($text), 'icon' => preg_replace('/[^a-z0-9-]/', '', (string) setting('announce.icon', 'bullhorn')) ?: 'bullhorn',
            'tone' => (string) setting('announce.tone', 'brand'), 'link' => (string) setting('announce.link', ''), 'label' => (string) setting('announce.link_label', ''),
            'dismissible' => (bool) setting('announce.dismissible', true), 'key' => substr(md5($text.setting('announce.link')), 0, 10)];
    }
}
