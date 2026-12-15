<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TicketOrder extends Model
{
    public const STATUSES = ['pending' => 'Резерв', 'confirmed' => 'Подтверждён', 'paid' => 'Оплачен', 'cancelled' => 'Отменён', 'refunded' => 'Возврат', 'archived' => 'Архив'];

    protected $fillable = ['user_id', 'event_id', 'email', 'status', 'total_cents', 'reference', 'currency', 'expires_at'];

    protected $casts = ['expires_at' => 'datetime'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function seats(): BelongsToMany
    {
        return $this->belongsToMany(Seat::class, 'tickets')->wherePivot('status', '!=', 'cancelled');
    }

    public function isArchived(): bool
    {
        return $this->status === 'archived' || (in_array($this->status, ['confirmed', 'paid'])
            && ($this->event->trashed() || ! $this->event->starts_at->isFuture()));
    }

    public function canBeCancelled(): bool
    {
        return ! $this->isArchived() && (in_array($this->status, ['pending', 'confirmed']) || $this->isDemoPaid());
    }

    public function isDemoPaid(): bool
    {
        return $this->status === 'paid' && $this->payments->contains(fn (Payment $payment) => $payment->provider === 'demo' && $payment->status === 'paid' && $payment->amount_cents === $this->total_cents
        );
    }

    public function recordDemoPayment(string $status): void
    {
        $this->payments()->create([
            'provider' => 'demo',
            'external_id' => 'demo-'.$this->reference.'-'.$status,
            'status' => $status,
            'amount_cents' => $this->total_cents,
        ]);
        $this->unsetRelation('payments');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
