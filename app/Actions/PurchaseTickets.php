<?php

namespace App\Actions;

use App\Models\Addon;
use App\Models\Event;
use App\Models\TicketOrder;
use App\Models\TicketType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseTickets
{
    public function handle(Event $event, int $userId, string $email, array $seatIds, array $types = [], array $addons = [], bool $simulatePayment = true): TicketOrder
    {
        return DB::transaction(fn () => $this->confirm($this->reserve($event, $userId, $email, $seatIds, $types, $addons), $simulatePayment));
    }

    // Unnumbered tickets and extras are keyed by product ID.
    public function reserve(Event $event, int $userId, string $email, array $seatIds, array $types = [], array $addons = []): TicketOrder
    {
        return DB::transaction(function () use ($event, $userId, $email, $seatIds, $types, $addons) {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            abort_unless($event->status === 'published', 404);
            $this->check($event->starts_at->isFuture(), 'Мероприятие уже началось.');
            foreach ([$types, $addons] as $products) {
                foreach ($products as $id => $qty) {
                    $this->check(is_int($id) && $id > 0 && filter_var($qty, FILTER_VALIDATE_INT) !== false && $qty >= 0 && $qty <= 8);
                }
            }
            $count = count($seatIds) + array_sum($types);
            $this->check($count > 0 && $count <= 8, 'Выберите от 1 до 8 билетов.');
            $inventory = $event->eventSeats()->whereIn('seat_id', $seatIds)->lockForUpdate()->get();
            $this->check($inventory->count() === count($seatIds));
            $order = $event->orders()->create([
                'user_id' => $userId, 'email' => $email, 'reference' => Str::upper(Str::random(12)),
                'status' => 'pending', 'expires_at' => now()->addMinutes(10)->min($event->starts_at), 'total_cents' => 0, 'currency' => 'RUB',
            ]);
            $total = 0;
            foreach ($inventory->groupBy('ticket_type_id') as $id => $rows) {
                $type = $event->ticketTypes()->lockForUpdate()->find($id);
                $this->check($type && $type->seated && $type->onSale() && $rows->count() <= $type->per_order_limit);
                foreach ($rows as $row) {
                    $this->check($row->status === 'available');
                    $row->update(['status' => 'held', 'held_until' => $order->expires_at, 'ticket_order_id' => $order->id]);
                    $total += $this->line($order, $type, 1, $row->seat_id);
                }
            }
            foreach (array_filter($types) as $id => $qty) {
                $type = $event->ticketTypes()->lockForUpdate()->find($id);
                $this->check($type && ! $type->seated && $type->onSale() && $qty <= $type->per_order_limit && $qty <= $type->quantity);
                $type->decrement('quantity', (int) $qty);
                $total += $this->line($order, $type, $qty);
            }
            foreach (array_filter($addons) as $id => $qty) {
                $addon = $event->addons()->lockForUpdate()->find($id);
                $this->check($addon && $qty <= $addon->stock);
                $addon->decrement('stock', (int) $qty);
                $total += $this->line($order, $addon, $qty);
            }
            $order->update(['total_cents' => $total]);

            return $order;
        });
    }

    private function line(TicketOrder $order, TicketType|Addon $product, int $qty, ?int $seat = null): int
    {
        $order->items()->create([
            ($product instanceof Addon ? 'addon_id' : 'ticket_type_id') => $product->id,
            'name' => $product->name, 'seat_id' => $seat, 'price_cents' => $product->price_cents, 'quantity' => $qty,
        ]);

        return $qty * $product->price_cents;
    }

    public function confirm(TicketOrder $order, bool $simulatePayment = true): TicketOrder
    {
        return DB::transaction(function () use ($order, $simulatePayment) {
            $event = Event::whereKey($order->event_id)->lockForUpdate()->firstOrFail();
            $order = TicketOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->check($order->status === 'pending' && $order->expires_at?->isFuture() && $event->starts_at->isFuture() && $event->status === 'published', 'Резерв недействителен.');
            foreach ($order->items()->whereNotNull('ticket_type_id')->get() as $item) {
                for ($i = 0; $i < $item->quantity; $i++) {
                    $ticket = $order->tickets()->create(['order_item_id' => $item->id, 'seat_id' => $item->seat_id, 'user_id' => $order->user_id, 'code' => (string) Str::uuid(), 'status' => 'valid']);
                    if ($item->seat_id) {
                        $updated = $event->eventSeats()->where(['ticket_order_id' => $order->id, 'seat_id' => $item->seat_id, 'status' => 'held'])
                            ->where('held_until', '>', now())->update(['status' => 'sold', 'held_until' => null, 'ticket_id' => $ticket->id]);
                        $this->check($updated === 1);
                    }
                }
            }
            if ($simulatePayment) {
                $order->recordDemoPayment('paid');
            }
            $order->update(['status' => $simulatePayment ? 'paid' : 'confirmed', 'expires_at' => null]);

            return $order;
        });
    }

    private function check(bool $valid, string $message = 'Билеты или услуги недоступны. Обновите выбор.'): void
    {
        if (! $valid) {
            throw ValidationException::withMessages(['seats' => $message]);
        }
    }
}
