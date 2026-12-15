<?php

namespace App\Actions;

use App\Enums\EventMapTemplate;
use App\Models\Event;
use App\Models\Seat;
use App\Models\Section;
use App\Models\Venue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveEvent
{
    public function handle(array $data, ?Event $event = null): Event
    {
        return DB::transaction(function () use ($data, $event) {
            if ($event?->exists) {
                $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            }
            $venue = $event?->venue ?? (! empty($data['venue_id']) ? Venue::lockForUpdate()->findOrFail($data['venue_id']) : new Venue);
            if ($event && $venue->exists) {
                $data['venue_name'] ??= $venue->name;
                $data['address'] ??= $venue->address;
            }
            if (! $event && $venue->exists) {
                $data['venue_name'] = $venue->name;
                $data['address'] = $venue->address;
            }
            $shared = $venue->exists && $venue->events()->withTrashed()->when($event, fn ($q) => $q->whereKeyNot($event->id))->exists();
            if ($shared && ($venue->name !== $data['venue_name'] || $venue->address !== $data['address'])) {
                throw ValidationException::withMessages(['venue_name' => 'Нельзя изменить общую площадку из формы события.']);
            }
            $venue->fill(['name' => $data['venue_name'], 'address' => $data['address']])->save();

            $event ??= new Event;
            $chart = $event->seatingChart ?? (! empty($data['chart_id']) ? $venue->seatingCharts()->findOrFail($data['chart_id']) : null) ?? $venue->seatingCharts()->create(['name' => $venue->name, 'geometry' => ['template' => $data['map_template']]]);

            $event->fill([
                'venue_id' => $venue->id,
                'seating_chart_id' => $chart->id,
                'organizer_id' => $data['organizer_id'] ?? $event->organizer_id ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'title' => $data['title'],
                'slug' => $this->uniqueSlug($data['title'], $event),
                'category' => $data['category'],
                'map_template' => $data['map_template'],
                'description' => $data['description'],
                'image_url' => $data['image_url'] ?? null,
                'starts_at' => $data['starts_at'],
                'status' => $data['status'],
            ])->save();

            $shared = $chart->events()->withTrashed()->whereKeyNot($event->id)->exists();
            $defaultLabels = EventMapTemplate::from($data['map_template'])->defaultSectionLabels();

            $existingSections = $chart->sections()->orderBy('sort_order')->orderBy('id')->get();
            if ($shared && count($data['sections']) !== $existingSections->count()) {
                throw ValidationException::withMessages(['sections' => 'Нельзя менять структуру общего зала.']);
            }
            $keptIds = [];
            foreach (array_values($data['sections']) as $index => $zone) {
                $section = $existingSections->get($index) ?? new Section(['venue_id' => $venue->id, 'name' => 'zone_'.Str::uuid()]);
                $capacity = (int) $zone['capacity'];
                $standing = (bool) ($zone['standing'] ?? false);
                $type = $section->exists ? $event->ticketTypes()->where('section_id', $section->id)->first() : null;
                if ($type && $type->seated === $standing) {
                    throw ValidationException::withMessages(['sections' => 'Нельзя изменить тип рассадки существующей зоны.']);
                }
                if ($shared && ($section->capacity != $capacity || $section->label !== $zone['label'] || $section->seats()->exists() === $standing)) {
                    throw ValidationException::withMessages(['sections' => 'Нельзя менять структуру общего зала.']);
                }
                $reserved = $standing && $type ? $section->capacity - $type->quantity : 0;
                if ($reserved > $capacity) {
                    throw ValidationException::withMessages(['sections' => 'В зоне уже есть бронирования.']);
                }
                if (! $shared) {
                    $section->fill([
                        'seating_chart_id' => $chart->id, 'capacity' => $capacity,
                        'label' => $zone['label'] ?: ($defaultLabels[$index] ?? 'Зона '.($index + 1)),
                        'price_cents' => (int) $zone['price'] * 100,
                        'color' => ['#c4dfa9', '#a9d5a3', '#7da87c', '#d6c5a3', '#b6bfdc'][$index],
                        'sort_order' => $index,
                    ])->save();
                }

                $keptIds[] = $section->id;
                $type ??= $event->ticketTypes()->make(['section_id' => $section->id]);
                $type->fill(['name' => $zone['tier'] ?? $section->label,
                    'per_order_limit' => $zone['limit'] ?? 8, 'sales_start' => $zone['sales_start'] ?? null, 'sales_end' => $zone['sales_end'] ?? null, 'quantity' => $capacity - $reserved, 'seated' => ! $standing, 'price_cents' => (int) $zone['price'] * 100])->save();
                if ($standing) {
                    continue;
                }
                $seats = $section->seats()->orderBy('id')->lockForUpdate()->get();
                $capacity = (int) $zone['capacity'];
                $removeCount = max(0, $seats->count() - $capacity);
                $removable = $seats->whereNotIn('id', $type->eventSeats()->where('status', '!=', 'available')->pluck('seat_id'))->sortByDesc('id')->take($removeCount);
                if ($removable->count() !== $removeCount) {
                    throw ValidationException::withMessages(["sections.$index.capacity" => 'Количество мест не может быть меньше количества занятых билетов.']);
                }
                Seat::whereKey($removable->modelKeys())->delete();
                $columns = $chart->geometry['columns'][$section->id] ?? null;
                $nextNumber = (int) $seats->max('number') + 1;
                $offset = (int) $seats->max(fn ($seat) => $columns ? ($seat->y * $columns + $seat->x + 1) : 0);
                for ($number = 0; $number < $capacity - $seats->count(); $number++) {
                    Seat::create(['section_id' => $section->id] + ($columns ? Seat::position($offset++, $columns) : ['row_label' => 'GA', 'number' => $nextNumber++]));
                }
                $type->assignSeats();
            }

            $removedSections = $chart->sections()->whereNotIn('id', $keptIds)->get();
            foreach ($removedSections as $section) {
                $type = $event->ticketTypes()->where('section_id', $section->id)->firstOrFail();
                if ($type->eventSeats()->where('status', '!=', 'available')->exists() || (! $type->seated && $type->quantity < $section->capacity)) {
                    throw ValidationException::withMessages(['sections' => 'Нельзя удалить зону с занятыми билетами.']);
                }
                if ($type->items()->exists()) {
                    $type->update(['quantity' => 0, 'sales_end' => now()]);
                } else {
                    $type->eventSeats()->delete();
                    $type->delete();
                }
                $section->delete();
            }

            return $event->fresh(['venue.sections']);
        });
    }

    private function uniqueSlug(string $title, Event $event): string
    {
        $base = Str::slug($title) ?: 'event';
        $slug = $base;
        $suffix = 2;
        $query = Event::withTrashed()->where('slug', $slug);
        if ($event->exists) {
            $query->whereKeyNot($event->getKey());
        }
        while ($query->exists()) {
            $slug = $base.'-'.$suffix++;
            $query = Event::withTrashed()->where('slug', $slug);
            if ($event->exists) {
                $query->whereKeyNot($event->getKey());
            }
        }

        return $slug;
    }
}
