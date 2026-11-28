<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AffiliateController extends Controller
{
    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:190|unique:affiliates,email', 'phone' => 'nullable|string|max:20', 'website' => 'nullable|url|max:255', 'notes' => 'nullable|string|max:1000']);
        do {
            $code = strtoupper(Str::slug(Str::before($d['name'], ' '), '')).random_int(10, 99);
        } while (Affiliate::where('code', $code)->exists());
        Affiliate::create([...$d, 'code' => substr($code, 0, 20), 'status' => 'pending', 'commission_type' => 'percent', 'commission_value' => (float) setting('growth.affiliate_default_percent', 10)]);

        return back()->with('success', __('ui.affiliates.applied'));
    }
}
