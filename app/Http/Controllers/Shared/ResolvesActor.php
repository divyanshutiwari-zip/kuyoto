<?php

namespace App\Http\Controllers\Shared;

use App\Models\Influencer;
use App\Models\User;
use Illuminate\Http\Request;

/** Shared screens (chat, ads, plan, support…) serve both apps; the route name tells us which. */
trait ResolvesActor
{
    protected function area(Request $r): string
    {
        return str_starts_with(preg_replace('/^api\./', '', (string) $r->route()?->getName()), 'creator.') ? 'creator' : 'brand';
    }

    protected function actor(Request $r): User|Influencer
    {
        return $this->area($r) === 'creator' ? $r->user('influencer') : $r->user('web');
    }

    protected function r(Request $r, string $name, mixed $params = []): string
    {
        return route($this->area($r).'.'.$name, $params);
    }

    protected function page(Request $r, string $component): string
    {
        return 'App/'.$component;
    }
}
