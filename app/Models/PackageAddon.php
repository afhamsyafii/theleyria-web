<?php

namespace App\Models;

use App\Services\OfferingPrice;
use Illuminate\Database\Eloquent\Model;

class PackageAddon extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'show_price' => 'boolean', 'active' => 'boolean'];
    }

    public function packages()
    {
        return $this->belongsToMany(Offering::class, 'offering_addons')->where('kind', 'package');
    }

    public function priceLabel(): ?string
    {
        return $this->show_price && $this->price !== null ? OfferingPrice::format($this->price, $this->currency) : null;
    }
}
