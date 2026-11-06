<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferingCategory extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function offerings()
    {
        return $this->hasMany(Offering::class, 'category_id');
    }
}
