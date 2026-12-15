<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CancelTicketOrder;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\TicketOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalesController extends Controller
{
    public function dashboard()
    {
        $events = Event::withCount('bookedSeats', 'orders')->orderByDesc('starts_at')->paginate(15);

        return view('admin.dashboard', [
            'events' => $events, 'pending' => TicketOrder::where('status', 'pending')->count(),
            'issued' => Ticket::whereIn('status', ['valid', 'used'])->count(),
            'collected' => Payment::where('status', 'paid')->sum('amount_cents') - Payment::where('status', 'refunded')->sum('amount_cents'),
            'checked' => Ticket::where('status', 'used')->count()]);
    }

    public function orders(Request $r)
    {
        $q = $r->string('q')->trim()->value();
        $orders = TicketOrder::with('event')->withCount('tickets')
            ->when($q, fn ($b) => $b->where(fn ($sub) => $sub->where('reference', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhereHas('event', fn ($e) => $e->where('title', 'like', "%$q%"))))
            ->when($r->filled('status'), fn ($b) => $b->where('status', (string) $r->string('status')))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.orders', compact('orders'));
    }

    public function order(TicketOrder $order)
    {
        $order->load('event', 'user', 'items.seat', 'tickets', 'payments');

        return view('admin.order', compact('order'));
    }

    public function payments()
    {
        return view('admin.payments', ['payments' => Payment::with('order')->latest('id')->paginate(25)]);
    }

    public function payment(Request $r, TicketOrder $order)
    {
        $data = $r->validate(['external_id' => ['required', 'string', 'max:100', Rule::unique('payments')->where('provider', 'manual')]]);
        DB::transaction(function () use ($order, $data) {
            $order = TicketOrder::lockForUpdate()->findOrFail($order->id);
            if ($order->isArchived() || $order->tickets()->where('status', 'used')->exists() || $order->status !== 'confirmed' || $order->currency !== 'RUB') {
                throw ValidationException::withMessages(['payment' => 'Заказ не ожидает оплаты.']);
            }
            $order->payments()->create($data + ['provider' => 'manual', 'status' => 'paid', 'amount_cents' => $order->total_cents]);
            $order->update(['status' => 'paid']);
        });

        return back()->with('status', 'Оплата зарегистрирована.');
    }

    public function refund(Request $r, TicketOrder $order, CancelTicketOrder $cancel)
    {
        $data = $r->validate(['external_id' => ['required', 'string', 'max:100', Rule::unique('payments')->where('provider', 'manual')]]);
        if ($cancel->handle($order, refundReference: $data['external_id']) !== 'refunded') {
            return back()->withErrors(['refund' => 'Возврат недоступен. Проверьте оплату, дату события и статус билетов.']);
        }

        return back()->with('status', 'Возврат зарегистрирован. Билеты аннулированы.');
    }

    public function tickets(Request $r)
    {
        $q = $r->string('q')->trim()->value();
        $tickets = Ticket::with('order.event', 'item', 'seat')->when($q, fn ($b) => $b->where(fn ($sub) => $sub->where('code', 'like', "%$q%")->orWhereHas('order', fn ($o) => $o->where('reference', 'like', "%$q%"))))
            ->when($r->filled('event_id'), fn ($b) => $b->whereHas('order', fn ($o) => $o->where('event_id', $r->integer('event_id'))))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.tickets', ['tickets' => $tickets, 'events' => Event::orderByDesc('starts_at')->get()]);
    }

    public function check(Request $r)
    {
        $data = $r->validate(['code' => 'required|string|max:100', 'event_id' => 'required|integer']);
        DB::transaction(function () use ($data) {
            $event = Event::lockForUpdate()->findOrFail($data['event_id']);
            $ticket = Ticket::where('code', $data['code'])->lockForUpdate()->first();
            if (! $ticket || $ticket->order->event_id !== $event->id || ! in_array($ticket->order->status, ['confirmed', 'paid']) || $ticket->status !== 'valid' || $event->status !== 'published' || ($event->ends_at ?? $event->starts_at->copy()->endOfDay())->isPast()) {
                throw ValidationException::withMessages(['code' => 'Вход отклонён. Билет недействителен, уже использован или относится к другому событию.']);
            }
            $ticket->update(['status' => 'used', 'checked_in_at' => now()]);
        });

        return back()->with('status','Вход подтверждён. Билет отмечен как использованный.');
    }
}
