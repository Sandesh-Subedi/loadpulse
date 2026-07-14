<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $guarded = [];

    public function trucks(): HasMany
    {
        return $this->hasMany(Truck::class, 'carrier_id');
    }

    public function brokeredLoads(): HasMany
    {
        return $this->hasMany(Load::class, 'broker_id');
    }
}
