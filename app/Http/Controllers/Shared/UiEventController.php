<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Analytics\Analytics;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Tiny beacon for UI funnel steps (only whitelisted names). Used to see where the booking sheet loses people. */
class UiEventController extends Controller
{
    public const ALLOWED = ['wizard.open', 'wizard.step', 'wizard.close'];

    public function store(Request $r, Analytics $a)
    {
        $d = $r->validate(['name' => 'required|string|in:'.implode(',', self::ALLOWED), 'step' => 'nullable|integer|min:0|max:9', 'creator' => 'nullable|string|max:40']);
        $a->track($d['name'], $r->user('web') ?? $r->user('influencer'), array_filter(['step' => $d['step'] ?? null, 'creator' => $d['creator'] ?? null], fn ($v) => $v !== null));

        return response()->noContent();
    }
}
