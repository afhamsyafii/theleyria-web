<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeddingStoryCategory extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function stories()
    {
        return $this->hasMany(WeddingStory::class, 'category_id');
    }
}
