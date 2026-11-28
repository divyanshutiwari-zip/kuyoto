<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use \App\Models\Concerns\TranslatableLogic;

    protected $table = 'lessons';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['title' => 'array', 'summary' => 'array', 'body' => 'array', 'is_published' => 'boolean'];
    }
}
