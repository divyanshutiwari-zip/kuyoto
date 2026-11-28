<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class EventResource extends Resource
{
    public static string $model = \App\Models\Event::class;
    public static string $label = 'Events';
    public static string $singular = 'Event';
    public static string $icon = 'fa-ticket';
    public static string $permission = 'cms';
    public static string $group = 'Growth';
    public static array $searchable = ['title', 'venue'];

    public function fields(): array
    {
        return [['name' => 'title', 'type' => 'text', 'label' => 'Title', 'rules' => 'required|max:160'],
            ['name' => 'slug', 'type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:120|unique:events,slug,{id}', 'col' => 'half'],
            ['name' => 'audience', 'type' => 'select', 'label' => 'For', 'rules' => 'required|in:all,creator,brand', 'options' => self::enum(['all' => 'Everyone', 'creator' => 'Creators', 'brand' => 'Brands']), 'col' => 'half'],
            ['name' => 'city_id', 'type' => 'relation', 'label' => 'City', 'rules' => 'nullable|integer', 'lookup' => 'locations', 'col' => 'half'],
            ['name' => 'venue', 'type' => 'text', 'label' => 'Venue', 'rules' => 'nullable|max:190', 'col' => 'half'],
            ['name' => 'starts_at', 'type' => 'datetime', 'label' => 'Starts', 'rules' => 'required|date', 'col' => 'half'],
            ['name' => 'ends_at', 'type' => 'datetime', 'label' => 'Ends', 'rules' => 'nullable|date|after:starts_at', 'col' => 'half'],
            ['name' => 'price', 'type' => 'money', 'label' => 'Ticket price (₹, 0 = free, incl. GST)', 'rules' => 'required|numeric|min:0', 'col' => 'half'],
            ['name' => 'capacity', 'type' => 'number', 'label' => 'Seats (blank = unlimited)', 'rules' => 'nullable|integer|min:1', 'col' => 'half'],
            ['name' => 'cover_path', 'type' => 'image', 'label' => 'Cover image', 'rules' => 'nullable|string|max:255'],
            ['name' => 'description', 'type' => 'textarea', 'label' => 'Details', 'rules' => 'nullable|string|max:5000'],
            ['name' => 'is_published', 'type' => 'bool', 'label' => 'Published', 'default' => true]];
    }

    public function columns(): array
    {
        return [['name' => 'title', 'label' => 'Event'], ['name' => 'starts_at', 'label' => 'When', 'type' => 'datetime'], ['name' => 'price', 'label' => 'Price', 'type' => 'money'], ['name' => 'capacity', 'label' => 'Seats', 'type' => 'number'], ['name' => 'is_published', 'label' => 'Live', 'type' => 'bool']];
    }
}
