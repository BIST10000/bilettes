<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketType extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['sales_start' => 'datetime', 'sales_end' => 'datetime', 'seated' => 'boolean'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function eventSeats()
    {
        return $this->hasMany(EventSeat::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function onSale(): bool
    {
        return ! $this->sales_start?->isFuture() && ! $this->sales_end?->isPast();
    }

    public function assignSeats(): void
    {
        $ids = $this->section->seats()->whereNotIn('id', $this->event->eventSeats()->select('seat_id'))->pluck('id');
        foreach ($ids->chunk(100) as $chunk) {
            EventSeat::insert($chunk->map(fn ($id) => ['event_id' => $this->event_id, 'seat_id' => $id, 'ticket_type_id' => $this->id])->all());
        }
    }
}
