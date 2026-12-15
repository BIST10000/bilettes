<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Event;
use App\Models\Seat;
use App\Models\Section;
use App\Models\Venue;
use Illuminate\Database\Seeder;

class TicketingDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Event::where('slug', 'neon-city-live')->exists()) {
            return;
        }

        $venue = Venue::create(['name' => 'Дворец спорта «Мегаспорт»', 'address' => 'Москва, Ходынский бульвар, 3', 'map_config' => ['type' => 'concert-zones']]);
        $event = Event::create([
            'venue_id' => $venue->id, 'title' => 'NEON CITY LIVE', 'slug' => 'neon-city-live', 'category' => 'Концерт', 'category_id' => Category::firstOrCreate(['name' => 'Концерт'])->id, 'map_template' => 'festival_floor',
            'description' => 'Большое шоу, которое превращает ночь в неоновый город. Живой звук, новые треки и один особенный вечер.',
            'image_url' => 'https://images.unsplash.com/photo-1501386761578-eac5c94b800a?auto=format&fit=crop&w=1800&q=85',
            'starts_at' => now()->addDays(18)->setTime(20, 0), 'status' => 'published',
        ]);
        $chart = $venue->seatingCharts()->create(['name' => $venue->name, 'geometry' => $venue->map_config]);
        foreach ([['parterre', 'Партер', 490000, '#c4dfa9', 96], ['dancefloor', 'Танцпол', 320000, '#a9d5a3', 160], ['vip', 'VIP', 890000, '#7da87c', 48]] as $index => [$name, $label, $price, $color, $capacity]) {
            $section = Section::create(['venue_id' => $venue->id, 'seating_chart_id' => $chart->id, 'capacity' => $capacity, 'name' => $name, 'label' => $label, 'price_cents' => $price, 'color' => $color, 'sort_order' => $index]);
            if ($name === 'dancefloor') {
                continue;
            }
            for ($ticket = 1; $ticket <= $capacity; $ticket++) {
                Seat::create(['section_id' => $section->id, 'row_label' => 'GA', 'number' => $ticket]);
            }
        }
        $event->useChart($chart);
    }
}
