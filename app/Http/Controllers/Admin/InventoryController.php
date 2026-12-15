<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventSeat;
use App\Models\Seat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function inventory(Event $event)
    {
        $event->load(['addons', 'seatingChart', 'ticketTypes' => fn ($q) => $q->whereNotNull('section_id')->with('section', 'eventSeats.seat')]);

        return view('admin.inventory', compact('event'));
    }

    public function saveAddon(Request $request, Event $event, ?int $addon = null)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'price' => 'required|integer|min:0|max:10000000', 'stock' => 'required|integer|min:0|max:100000']);
        DB::transaction(function () use ($data, $event, $addon) {
            Event::lockForUpdate()->findOrFail($event->id);
            $product = $addon ? $event->addons()->findOrFail($addon) : $event->addons()->make();
            $product->fill(['name' => $data['name'], 'price_cents' => $data['price'] * 100, 'stock' => $data['stock']])->save();
        });

        return back()->with('status', 'Услуга сохранена.');
    }

    public function deleteAddon(Event $event, int $addon)
    {
        DB::transaction(function () use ($event, $addon) {
            Event::lockForUpdate()->findOrFail($event->id);
            $product = $event->addons()->findOrFail($addon);
            if ($product->items()->exists()) {
                throw ValidationException::withMessages(['addon' => 'Услуга есть в истории заказов. Для остановки продаж задайте остаток 0.']);
            }
            $product->delete();
        });

        return back()->with('status', 'Услуга удалена.');
    }

    public function toggle(Request $r, Event $event, int $entry)
    {
        $data = $r->validate(['status' => 'required|in:available,blocked']);
        DB::transaction(function () use ($event, $entry, $data) {
            Event::lockForUpdate()->findOrFail($event->id);
            $row = $event->eventSeats()->lockForUpdate()->findOrFail($entry);
            if (! in_array($row->status, ['available', 'blocked'])) {
                throw ValidationException::withMessages(['seat' => 'Место уже занято.']);
            }
            $row->update($data);
        });

        return back()->with('status', 'Доступность места обновлена.');
    }

    public function layout(Request $r, Event $event, int $section)
    {
        $data = $r->validate(['columns' => 'required|integer|min:1|max:100']);
        DB::transaction(function () use ($event, $section, $data) {
            $chart = $event->seatingChart()->lockForUpdate()->firstOrFail();
            $chart->events()->withTrashed()->orderBy('id')->lockForUpdate()->get();
            $zone = $chart->sections()->findOrFail($section);
            $seats = $zone->seats()->orderBy('id')->lockForUpdate()->get();
            if ($seats->isEmpty() || EventSeat::whereIn('seat_id', $seats->modelKeys())->whereIn('status', ['held', 'sold'])->exists()) {
                throw ValidationException::withMessages(['columns' => 'Ряды нельзя менять при наличии броней или проданных мест на любой дате.']);
            }
            $geometry = $chart->geometry ?? [];
            $geometry['columns'][$section] = (int) $data['columns'];
            $chart->update(['geometry' => $geometry]);
            foreach ($seats as $seat) {
                Seat::whereKey($seat->id)->update(['row_label' => 'tmp-'.$seat->id]);
            }
            foreach ($seats as $i => $seat) {
                Seat::whereKey($seat->id)->update(Seat::position($i, $data['columns']));
            }
        });

        return back()->with('status','Ряды сохранены для всех событий этой схемы.');
    }
}
