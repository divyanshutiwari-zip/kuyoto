<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    public function locale(Request $r, string $locale)
    {
        abort_unless(in_array($locale, (array) setting('i18n.enabled_locales', ['en', 'hi']), true) && array_key_exists($locale, config('kuyoto.locales')), 404);
        $r->session()->put('locale', $locale);
        foreach (['web', 'influencer'] as $g) {
            $r->user($g)?->forceFill(['locale' => $locale])->save();
        }
        $back = url()->previous() ?: '/';

        return redirect(str_starts_with($back, url('/')) ? preg_replace('/([?&])lang=[a-z]{2,4}(&|$)/', '$1', $back) : '/')->withCookie(cookie('kuyoto_locale', $locale, 60 * 24 * 365));
    }

    public function theme(Request $r)
    {
        $d = $r->validate(['theme' => 'required|in:light,dark,system', 'accent' => 'nullable|regex:/^#[0-9a-fA-F]{6}$/']);
        foreach (['web', 'influencer'] as $g) {
            $r->user($g)?->forceFill(array_filter(['theme' => $d['theme'], 'accent' => $d['accent'] ?? null]))->save();
        }

        return back()->withCookie(cookie('kuyoto_theme', $d['theme'], 60 * 24 * 365, null, null, null, false));
    }
}
