<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CancelTicketOrder;
use App\Actions\SaveEvent;
use App\Enums\EventMapTemplate;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\SeatingChart;
use App\Models\TicketOrder;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventAdminController extends Controller
{
    public function assignOrganizer(Request $request, Event $event): RedirectResponse
    {
        $event->update($request->validate(['organizer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('role', ['admin', 'organizer'])]]));

        return back()->with('status', 'Организатор назначен.');
    }

    public function index(): View
    {
        $events = Event::with(['venue', 'organizer', 'orders' => fn ($query) => $query->whereIn('status', ['confirmed', 'paid'])->with('user', 'payments')->withCount('tickets as seats_count')])->withCount('bookedSeats')->orderByDesc('starts_at')->get();

        $organizers = User::whereIn('role', ['admin', 'organizer'])->orderBy('name')->get();

        return view('admin.events.index', compact('events', 'organizers'));
    }

    public function create(Request $request): View
    {
        $venue = $request->filled('venue_id') ? Venue::findOrFail($request->integer('venue_id')) : null;
        $chart = $request->filled('chart_id') ? SeatingChart::with('venue')->findOrFail($request->integer('chart_id')) : null;

        return $this->form(null, $chart?->venue ?? $venue, $chart);
    }

    private function form(?Event $event, ?Venue $venue, ?SeatingChart $chart): View
    {
        $venues = Venue::with('seatingCharts')->orderBy('name')->get();
        $categories = Category::orderBy('name')->pluck('name');
        $organizers = User::whereIn('role', ['admin', 'organizer'])->orderBy('name')->get();
        $shared = $chart && (! $event || $chart->events()->withTrashed()->whereKeyNot($event->id)->exists());
        $sections = $chart?->sections()->withCount('seats')->orderBy('sort_order')->get()->map(function ($section) use ($event) {
            $type = $event?->ticketTypes->firstWhere('section_id', $section->id);

            return ['label' => $section->label, 'tier' => $type?->name, 'limit' => $type?->per_order_limit ?? 8,
                'sales_start' => $type?->sales_start?->format('Y-m-d\TH:i'), 'sales_end' => $type?->sales_end?->format('Y-m-d\TH:i'),
                'price' => intdiv($type?->price_cents ?? $section->price_cents, 100), 'capacity' => $section->capacity, 'standing' => $section->seats_count === 0];
        })->all() ?? $this->emptySections(EventMapTemplate::defaultForCategory('Концерт'));

        return view('admin.events.form', compact('event', 'sections', 'venues', 'venue', 'chart', 'shared', 'categories', 'organizers'));
    }

    public function store(Request $request, SaveEvent $saveEvent): RedirectResponse
    {
        $event = $saveEvent->handle($this->validated($request));

        return redirect()->route('admin.events.edit', $event)->with('status', 'Событие создано.');
    }

    public function edit(Event $event): View
    {
        return $this->form($event->load('ticketTypes'), $event->venue, $event->seatingChart);
    }

    public function update(Request $request, Event $event, SaveEvent $saveEvent): RedirectResponse
    {
        $event = $saveEvent->handle($this->validated($request), $event);

        return redirect()->route('admin.events.edit', $event)->with('status', 'Изменения сохранены.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {

        $deleted = DB::transaction(function () use ($event, $request): bool {
            $lockedEvent = Event::whereKey($event->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedEvent->bookedSeats()->exists() && ! $request->boolean('force')) {
                return false;
            }
            if ($lockedEvent->starts_at->isFuture()) {
                foreach ($lockedEvent->orders()->where('status', 'paid')->with('payments')->get() as $paid) {
                    if (! $paid->isDemoPaid() || app(CancelTicketOrder::class)->handle($paid) !== 'cancelled') {
                        throw ValidationException::withMessages(['orders' => 'Сначала оформите возвраты по оплаченным заказам.']);
                    }
                    $paid->update(['status' => 'archived']);
                }
            }
            $lockedEvent->orders()->whereIn('status', ['confirmed', 'paid'])->update(['status' => 'archived']);
            foreach ($lockedEvent->orders()->where('status', 'pending')->get() as $order) {
                app(CancelTicketOrder::class)->handle($order);
            }
            $lockedEvent->bookedSeats()->where('tickets.status', 'valid')->get()->each->update(['status' => 'cancelled']);
            $lockedEvent->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()->route('admin.events.index')->with('error', 'У события есть купленные билеты. Нажмите «Удалить» и подтвердите удаление вместе с билетами.');
        }

        return redirect()->route('admin.events.index')->with('status', 'Событие удалено.');
    }

    public function cancelOrder(Event $event, TicketOrder $ticketOrder, CancelTicketOrder $cancelTicketOrder): RedirectResponse
    {
        abort_unless($ticketOrder->event_id === $event->id, 404);
        $result = $cancelTicketOrder->handle($ticketOrder);

        return redirect()->route('admin.events.index')->with(
            $result === 'cancelled' ? 'status' : 'error',
            match ($result) {
                'cancelled' => 'Бронь отменена. Билеты снова доступны для покупки.',
                'event-started' => 'Мероприятие закончилось. Отменить бронь нельзя.',
                default => 'Этот заказ уже отменён или не может быть отменён.',
            }
        );
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'map_template' => ['nullable', Rule::enum(EventMapTemplate::class)],
            'category' => ['required', 'string', 'exists:categories,name'],
            'venue_id' => 'nullable|integer|exists:venues,id', 'chart_id' => 'nullable|integer|exists:seating_charts,id',
            'organizer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', ['admin', 'organizer'])],
            'sections.*.tier' => 'nullable|string|max:60', 'sections.*.limit' => 'nullable|integer|min:1|max:8',
            'sections.*.sales_start' => 'nullable|date|before:starts_at',
            'sections.*.sales_end' => 'nullable|date|before_or_equal:starts_at',
            'description' => ['required', 'string', 'max:5000'],
            'venue_name' => ['required_without:venue_id', 'string', 'max:160'],
            'address' => ['required_without:venue_id', 'string', 'max:255'],
            'starts_at' => ['required', 'date', 'after:now'],
            'image_url' => ['nullable', 'url:http,https', 'max:2048'],
            'status' => ['required', 'in:draft,published'],
            'sections' => ['required', 'array', 'min:1', 'max:5'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'], 'sections.*.standing' => ['nullable', 'boolean'],
            'sections.*.capacity' => ['required', 'integer', 'min:1', 'max:5000'],
            'sections.*.label' => ['required', 'string', 'max:60'],
            'sections.*.price' => ['required', 'integer', 'min:1', 'max:10000000'],
        ], ['starts_at.after' => 'Событие можно назначить только на будущее время.'], [
            'starts_at' => 'дата и время', 'image_url' => 'ссылка на афишу', 'sections.*.price' => 'цена билета',
        ]);

        if (! $request->has('map_template')) {
            $validated['map_template'] = $request->route('event')?->map_template;
        }
        $validated['map_template'] ??= EventMapTemplate::defaultForCategory($validated['category'])->value;

        foreach ($validated['sections'] as $i => $zone) {
            if (! empty($zone['sales_start']) && ! empty($zone['sales_end']) && strtotime($zone['sales_end']) <= strtotime($zone['sales_start'])) {
                throw ValidationException::withMessages(["sections.$i.sales_end" => 'Завершение продаж должно быть позже начала.']);
            }
        }
        if (! $request->route('event')) {
            $validated['organizer_id'] ??= $request->user()->id;
        }

        return $validated;
    }

    private function emptySections(EventMapTemplate $mapTemplate): array
    {
        $labels = $mapTemplate->defaultSectionLabels();

        return [
            ['label' => $labels[0], 'price' => 4900, 'capacity' => 96],
            ['label' => $labels[1], 'price' => 3200, 'capacity' => 160],
            ['label' => $labels[2], 'price' => 8900, 'capacity' => 48],
        ];
    }
}
