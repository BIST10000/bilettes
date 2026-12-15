<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    protected $fillable = ['venue_id', 'seating_chart_id', 'capacity', 'name', 'label', 'price_cents', 'color', 'sort_order'];

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }

    public function seatingChart()
    {
        return $this->belongsTo(SeatingChart::class);
    }

    public function ticketTypes()
    {
        return $this->hasMany(TicketType::class);
    }
}
