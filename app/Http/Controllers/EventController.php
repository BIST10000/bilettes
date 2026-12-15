<?php

namespace App\Http\Controllers;

use App\Enums\EventMapTemplate;
use App\Models\Category;
use App\Models\Event;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        return $this->renderCatalog(false);
    }

    public function catalog(): View
    {
        return $this->renderCatalog(true);
    }

    private function renderCatalog(bool $catalogOnly): View
    {
        $catalog = Event::with('venue', 'ticketTypes', 'categoryRecord')
            ->where('status', 'published')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->get();
        $cities = $catalog->map(fn ($event) => $event->venue->city ?? trim(explode(',', $event->venue->address)[0] ?? ''))
            ->filter()->unique()->sort()->values();
        $selectedCity = request()->query('city', '');
        $selectedCategory = request()->query('category', '');
        $keys = ['концерт' => 'concert', 'театр' => 'theatre', 'спорт' => 'sport', 'фестиваль' => 'festival'];
        $categoryFilters = [['', 'Все события']];
        $ids = [];
        foreach (Category::orderBy('id')->get() as $category) {
            $key = $keys[mb_strtolower($category->name)] ?? 'cat-'.$category->id;
            $categoryFilters[] = [$key, $category->name];
            $ids[$key][] = $category->id;
        }
        $events = $catalog->filter(function ($event) use ($selectedCity, $selectedCategory, $ids) {
            $city = $event->venue->city ?? trim(explode(',', $event->venue->address)[0] ?? '');

            return ($selectedCity === '' || $city === $selectedCity) && (! isset($ids[$selectedCategory]) || in_array($event->category_id, $ids[$selectedCategory]));
        })->values();
        $catalogRoute = $catalogOnly ? 'events.index' : 'home';

        return view('events.index', compact('categoryFilters', 'events', 'cities', 'selectedCity', 'selectedCategory', 'catalog', 'catalogOnly', 'catalogRoute'));
    }

    public function show(Event $event): View
    {
        abort_unless($event->status === 'published', 404);
        $event->load(['venue', 'addons', 'ticketTypes.eventSeats' => fn ($q) => $q->orderBy('seat_id')->with('seat')]);

        $template = EventMapTemplate::tryFrom((string) $event->map_template) ?? EventMapTemplate::defaultForCategory($event->category);
        $types = $event->ticketTypes->filter->onSale();

        return view('events.show', compact('event', 'template', 'types'));
    }
}
