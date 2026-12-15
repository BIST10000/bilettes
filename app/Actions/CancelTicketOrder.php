<?php

namespace App\Actions;

use App\Models\Event;
use App\Models\TicketOrder;
use Illuminate\Support\Facades\DB;

class CancelTicketOrder
{
    public function handle(TicketOrder $ticketOrder, bool $expiredOnly = false, ?string $refundReference = null): string
    {
        return DB::transaction(function () use ($ticketOrder, $expiredOnly, $refundReference): string {
            $event = Event::withTrashed()->whereKey($ticketOrder->event_id)->lockForUpdate()->firstOrFail();
            $order = TicketOrder::whereKey($ticketOrder->id)->lockForUpdate()->firstOrFail();
            if ($expiredOnly && ($order->status !== 'pending' || ! $order->expires_at?->isPast())) {
                return 'not-cancellable';
            }
            if ($order->status !== 'pending' && ($event->trashed() || ! $event->starts_at->isFuture())) {
                return 'event-started';
            }
            $refund = $refundReference !== null;
            if ($refund && ! $order->payments()->where(['status' => 'paid', 'provider' => 'manual', 'amount_cents' => $order->total_cents])->exists()) {
                return 'not-cancellable';
            }
            $demo = $order->isDemoPaid();
            if ((! $demo && ! in_array($order->status, $refund ? ['paid'] : ['pending', 'confirmed'])) || $order->tickets()->where('status', 'used')->exists()) {
                return 'not-cancellable';
            }
            foreach ($order->items as $item) {
                if ($item->addon_id) {
                    $item->addon()->increment('stock', $item->quantity);
                } elseif (! $item->seat_id) {
                    $item->ticketType()->increment('quantity', $item->quantity);
                }
            }
            $event->eventSeats()->where('ticket_order_id', $order->id)->update([
                'status' => 'available', 'ticket_order_id' => null, 'ticket_id' => null, 'held_until' => null,
            ]);
            $order->tickets()->update(['status' => 'cancelled']);
            DB::table('ticket_order_seat')->where('ticket_order_id', $order->id)->delete();
            if ($demo) {
                $order->recordDemoPayment('refunded');
            } elseif ($refund) {
                $order->payments()->create(['provider' => 'manual', 'external_id' => $refundReference, 'status' => 'refunded', 'amount_cents' => $order->total_cents]);
            }
            $order->update(['status' => $refund ? 'refunded' : 'cancelled', 'expires_at' => null]);

            return $order->status;
        });
    }
}
