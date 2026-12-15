<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saving(function (OrderItem $item) {
            if (($item->ticket_type_id === null) === ($item->addon_id === null) || ($item->addon_id && $item->seat_id)) {
                throw new \InvalidArgumentException('Позиция заказа должна содержать либо билет, либо услугу.');
            }
        });
    }

    public function order()
    {
        return $this->belongsTo(TicketOrder::class, 'ticket_order_id');
    }

    public function ticketType()
    {
        return $this->belongsTo(TicketType::class);
    }

    public function addon()
    {
        return $this->belongsTo(Addon::class);
    }

    public function seat()
    {
        return $this->belongsTo(Seat::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
}
