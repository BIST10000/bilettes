<?php

namespace App\Http\Controllers;

use App\Actions\PurchaseTickets;
use App\Models\Event;
use App\Models\TicketOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketCheckoutController extends Controller
{
    public function store(Request $request, Event $event, PurchaseTickets $purchaseTickets): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'types' => ['array'], 'types.*' => ['integer', 'min:0', 'max:8'], 'addons' => ['array'], 'addons.*' => ['integer', 'min:0', 'max:8'], 'seats' => ['sometimes', 'array', 'min:1', 'max:8'], 'seats.*' => ['integer', 'distinct']], [
            'seats.max' => 'Можно выбрать до 8 билетов',
        ]);
        $args = [$event, $request->user()->id, $data['email'], $data['seats'] ?? [], $data['types'] ?? [], $data['addons'] ?? []];
        $order = $purchaseTickets->reserve(...$args);
        if ($request->boolean('hold')) {

            return redirect()->route('profile')->with('status', 'Места временно зарезервированы. Оплатите заказ до истечения резерва.');
        }

        return redirect()->route('orders.bel', $order);
    }

    public function payment(Request $request, TicketOrder $ticketOrder): View|RedirectResponse
    {
        abort_unless($ticketOrder->user_id === $request->user()->id, 404);
        if ($ticketOrder->status !== 'pending' || ! $ticketOrder->expires_at?->isFuture()) {
            return redirect()->route('profile')->with('error', 'Заказ уже обработан или резерв истёк.');
        }

        $ticketOrder->load('event', 'items.seat');
        if ($ticketOrder->event->trashed() || $ticketOrder->event->status !== 'published' || ! $ticketOrder->event->starts_at->isFuture()) {
            return redirect()->route('profile')->with('error', 'Оплата этого мероприятия недоступна.');
        }

        return view('events.bel', ['order' => $ticketOrder]);
    }

    public function confirm(Request $request, TicketOrder $ticketOrder, PurchaseTickets $purchase): RedirectResponse
    {
        abort_unless($ticketOrder->user_id === $request->user()->id, 404);
        $purchase->confirm($ticketOrder);

        return redirect()->route('profile')->with('status', 'Оплата через BEL прошла. Билеты оформлены.');
    }
}
