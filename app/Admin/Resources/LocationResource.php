<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class LocationResource extends Resource
{
    public static string $model = Location::class;
    public static string $label = 'Locations';
    public static string $singular = 'Location';
    public static string $icon = 'fa-location-dot';
    public static string $permission = 'catalog';
    public static string $group = 'Marketplace';
    public static array $searchable = ['name', 'name_hi', 'pincode', 'slug'];
    public static string $sort = 'creators_count';

    public function fields(): array
    {
        return [
            ['name' => 'type', 'type' => 'select', 'label' => 'Type', 'rules' => 'required|in:state,district,city,town,area', 'options' => self::enum(['state', 'district', 'city', 'town', 'area']), 'col' => 'third'],
            ['name' => 'parent_id', 'type' => 'relation', 'label' => 'Parent', 'rules' => 'nullable|exists:locations,id', 'endpoint' => 'locations', 'col' => 'third'],
            ['name' => 'tier', 'type' => 'select', 'label' => 'Tier', 'rules' => 'nullable|in:1,2,3', 'options' => self::enum([1 => 'Tier 1', 2 => 'Tier 2', 3 => 'Tier 3']), 'col' => 'third'],
            ['name' => 'name', 'type' => 'text', 'label' => 'Name (English)', 'rules' => 'required|max:120', 'col' => 'half'],
            ['name' => 'name_hi', 'type' => 'text', 'label' => 'Name (Hindi)', 'rules' => 'nullable|max:120', 'col' => 'half'],
            ['name' => 'slug', 'type' => 'text', 'label' => 'URL slug', 'rules' => 'required|alpha_dash|max:120', 'col' => 'third', 'help' => 'Used in /city/{slug}'],
            ['name' => 'pincode', 'type' => 'text', 'label' => 'Pincode', 'rules' => 'nullable|digits:6', 'col' => 'third'],
            ['name' => 'lat', 'type' => 'number', 'label' => 'Latitude', 'rules' => 'nullable|numeric|between:-90,90', 'col' => 'sixth'],
            ['name' => 'lng', 'type' => 'number', 'label' => 'Longitude', 'rules' => 'nullable|numeric|between:-180,180', 'col' => 'sixth'],
            ['name' => 'is_approved', 'type' => 'bool', 'label' => 'Approved (shown in pickers)', 'default' => true, 'col' => 'third'],
            ['name' => 'is_live', 'type' => 'bool', 'label' => 'LIVE — Kuyoto works here', 'default' => true, 'col' => 'third', 'help' => 'Off = visitors see “Coming soon — vote for your city”. Turning it on notifies everyone who voted.'],
            ['name' => 'is_featured', 'type' => 'bool', 'label' => 'Featured on homepage', 'col' => 'third'],
        ];
    }

    public function columns(): array
    {
        return [
            ['name' => 'name', 'label' => 'Name'], ['name' => 'type', 'label' => 'Type', 'type' => 'badge'],
            ['name' => 'parent', 'label' => 'Parent', 'value' => fn ($m) => $m->parent?->name],
            ['name' => 'pincode', 'label' => 'PIN'], ['name' => 'creators_count', 'label' => 'Creators', 'type' => 'number'],
            ['name' => 'is_live', 'label' => 'Live', 'type' => 'bool'], ['name' => 'votes_count', 'label' => 'Votes', 'type' => 'number'],
            ['name' => 'is_approved', 'label' => 'Approved', 'type' => 'bool'], ['name' => 'is_featured', 'label' => 'Featured', 'type' => 'bool'],
        ];
    }

    public function with(): array
    {
        return ['parent'];
    }

    public function filters(): array
    {
        return [['name' => 'type', 'label' => 'Type', 'options' => self::enum(['state', 'district', 'city', 'town', 'area'])],
            ['name' => 'is_approved', 'label' => 'Status', 'options' => [['value' => '1', 'label' => 'Approved'], ['value' => '0', 'label' => 'Suggested (pending)']]],
            ['name' => 'is_live', 'label' => 'Live', 'options' => [['value' => '1', 'label' => 'Live'], ['value' => '0', 'label' => 'Coming soon (voting)']]]];
    }

    public function actions(): array
    {
        return [['key' => 'approve', 'label' => 'Approve', 'icon' => 'fa-check', 'tone' => 'success', 'when' => fn ($m) => ! $m->is_approved],
            ['key' => 'go_live', 'label' => 'Make live', 'icon' => 'fa-rocket', 'tone' => 'success', 'when' => fn ($m) => ! $m->is_live && $m->type !== 'state'],
            ['key' => 'pause', 'label' => 'Coming soon', 'icon' => 'fa-hourglass-half', 'when' => fn ($m) => $m->is_live && $m->type !== 'state']];
    }

    public function saved(Model $m, array $data, Request $r): void
    {
        app(\App\Domain\Geo\Geo::class)->flush();
        if ($m->is_live && $m->wasChanged('is_live')) {
            \App\Http\Controllers\Web\GeoController::announce($m);
        }
    }

    public function runAction(string $key, Model $m, Request $r): ?string
    {
        if ($key === 'approve') {
            $m->update(['is_approved' => true]);
            app(\App\Domain\Geo\Geo::class)->flush();

            return 'Location approved.';
        }
        if ($key === 'go_live' || $key === 'pause') {
            $m->update(['is_live' => $key === 'go_live']);
            app(\App\Domain\Geo\Geo::class)->flush();
            $n = $key === 'go_live' ? \App\Http\Controllers\Web\GeoController::announce($m) : 0;

            return $key === 'go_live' ? "{$m->name} is live. {$n} voter(s) notified." : "{$m->name} set to coming soon.";
        }

        return null;
    }

    public function bulkActions(): array
    {
        return [['key' => 'approve', 'label' => 'Approve selected', 'tone' => 'success'], ['key' => 'go_live', 'label' => 'Make selected LIVE', 'tone' => 'success'],
            ['key' => 'pause', 'label' => 'Set selected to coming soon'], ...parent::bulkActions()];
    }
}
