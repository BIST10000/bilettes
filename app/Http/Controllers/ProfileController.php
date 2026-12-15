<?php

namespace App\Http\Controllers;

use App\Actions\CancelTicketOrder;
use App\Models\TicketOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $orders = $request->user()->ticketOrders()
            ->with(['event.venue', 'items', 'tickets', 'payments'])
            ->latest()
            ->get();

        return view('profile.index', compact('orders'));
    }

    public function cancelOrder(Request $request, TicketOrder $ticketOrder, CancelTicketOrder $cancelTicketOrder): RedirectResponse
    {
        abort_unless($ticketOrder->user_id === $request->user()->id, 404);
        $result = $cancelTicketOrder->handle($ticketOrder);

        if ($result === 'not-cancellable') {
            return redirect()->route('profile')->with('error', 'Этот заказ уже отменён или не может быть отменён.');
        }

        if ($result === 'event-started') {
            return redirect()->route('profile')->with('error', 'Заказ нельзя отменить после начала события.');
        }

        return redirect()->route('profile')->with('status', 'Заказ отменён. Места снова доступны для покупки.');
    }
}
