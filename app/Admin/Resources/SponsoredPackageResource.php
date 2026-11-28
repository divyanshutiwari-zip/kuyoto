<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class SponsoredPackageResource extends Resource
{
    public static string $model = \App\Models\SponsoredPostPackage::class;
    public static string $label = 'Sponsored post packages';
    public static string $singular = 'Package';
    public static string $icon = 'fa-newspaper';
    public static string $permission = 'ads';
    public static string $group = 'Growth';

    public function fields(): array
    {
        return [['name' => 'name', 'type' => 'trans', 'label' => 'Name', 'rules' => 'required|string|max:120'],
            ['name' => 'slug', 'type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:60|unique:sponsored_post_packages,slug,{id}', 'col' => 'third'],
            ['name' => 'price', 'type' => 'money', 'label' => 'Price (₹)', 'rules' => 'required|numeric|min:0', 'col' => 'third'],
            ['name' => 'audience', 'type' => 'select', 'label' => 'Who can buy', 'rules' => 'required|in:all,brand,creator', 'options' => self::enum(['all', 'brand', 'creator']), 'col' => 'third'],
            ['name' => 'description', 'type' => 'trans_area', 'label' => 'What they get', 'rules' => 'nullable|string|max:2000'],
            ['name' => 'links', 'type' => 'number', 'label' => 'Links allowed', 'rules' => 'required|integer|min:0|max:10', 'col' => 'third'],
            ['name' => 'word_limit', 'type' => 'number', 'label' => 'Word limit', 'rules' => 'required|integer|min:100', 'col' => 'third'],
            ['name' => 'turnaround_days', 'type' => 'number', 'label' => 'Publish within (days)', 'rules' => 'required|integer|min:1', 'col' => 'third'],
            ['name' => 'link_rel', 'type' => 'select', 'label' => 'Link rel', 'rules' => 'required|in:sponsored,nofollow,dofollow', 'options' => self::enum(['sponsored' => 'rel="sponsored" (Google-safe)', 'nofollow' => 'nofollow', 'dofollow' => 'dofollow (risky)']), 'col' => 'half'],
            ['name' => 'requires_approval', 'type' => 'bool', 'label' => 'Admin approves before publishing', 'default' => true, 'col' => 'half'],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'On sale', 'default' => true]];
    }

    public function columns(): array
    {
        return [['name' => 'name', 'label' => 'Package', 'type' => 'trans'], ['name' => 'price', 'label' => 'Price', 'type' => 'money'], ['name' => 'links', 'label' => 'Links'], ['name' => 'link_rel', 'label' => 'Rel', 'type' => 'badge'], ['name' => 'is_active', 'label' => 'On sale', 'type' => 'bool']];
    }
}
