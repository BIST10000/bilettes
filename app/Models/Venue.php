<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venue extends Model
{
    protected $fillable = ['name', 'address', 'city', 'latitude', 'longitude', 'map_config'];

    protected function casts(): array
    {
        return ['map_config' => 'array'];
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('sort_order');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function seatingCharts()
    {
        return $this->hasMany(SeatingChart::class);
    }
}
