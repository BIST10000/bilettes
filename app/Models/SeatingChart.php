<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeatingChart extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['geometry' => 'array'];

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    public function sections()
    {
        return $this->hasMany(Section::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }
}
