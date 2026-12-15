<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Event extends Model
{
    use SoftDeletes;

    protected $fillable = ['venue_id', 'category_id', 'organizer_id', 'seating_chart_id', 'ends_at', 'title', 'slug', 'category', 'map_template', 'description', 'image_url', 'starts_at', 'status'];

    protected function casts(): array
    {
        return ['ends_at' => 'datetime', 'starts_at' => 'datetime'];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(TicketOrder::class);
    }

    public function bookedSeats(): HasManyThrough
    {
        return $this->hasManyThrough(Ticket::class, TicketOrder::class)->where('tickets.status', '!=', 'cancelled');
    }

    protected static function booted(): void
    {
        static::saving(function (Event $event) {
            if ($event->isDirty('category_id') && $event->category_id) {
                $event->category = Category::findOrFail($event->category_id)->name;
            } elseif ($event->isDirty('category')) {
                $event->category_id = Category::firstOrCreate(['name' => $event->category])->id;
            }
        });
    }

    public function organizer()
    {
        return $this->belongsTo(User::class);
    }

    public function categoryRecord()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function seatingChart()
    {
        return $this->belongsTo(SeatingChart::class);
    }

    public function eventSeats()
    {
        return $this->hasMany(EventSeat::class);
    }

    public function ticketTypes()
    {
        return $this->hasMany(TicketType::class);
    }

    public function addons()
    {
        return $this->hasMany(Addon::class);
    }

    public function useChart(SeatingChart $chart): void
    {
        if ($chart->venue_id !== $this->venue_id || $this->ticketTypes()->exists()) {
            throw new \InvalidArgumentException('Схема недоступна для события.');
        }
        DB::transaction(function () use ($chart) {
            $this->update(['seating_chart_id' => $chart->id]);
            foreach ($chart->sections as $section) {
                $count = $section->seats()->count();
                $type = $this->ticketTypes()->create(['section_id' => $section->id, 'name' => $section->label,
                    'price_cents' => $section->price_cents, 'quantity' => $count ?: $section->capacity, 'seated' => $count > 0]);
                if ($count) {
                    $type->assignSeats();
                }
            }
        });
    }
}
