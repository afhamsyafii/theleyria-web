<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaqCategory extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'active' => 'boolean'];
    }

    public function faqs()
    {
        return $this->hasMany(Faq::class, 'category_id');
    }
}
