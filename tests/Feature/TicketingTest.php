<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Seat;
use App\Models\Section;
use App\Models\TicketOrder;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TicketingTest extends TestCase
{
    use RefreshDatabase;

    private function createEventWithSeats(): Event
    {
        $venue = Venue::create([
            'name' => 'Концертный зал',
            'address' => 'ул. Ленина, 1',
        ]);

        $event = Event::create([
            'venue_id' => $venue->id,
            'title' => 'Тестовый концерт',
            'slug' => 'test-concert',
            'category' => 'Концерт',
            'map_template' => 'festival_floor',
            'description' => 'Описание концерта',
            'starts_at' => now()->addDays(10),
            'status' => 'published',
        ]);

        $section = Section::create([
            'venue_id' => $venue->id,
            'name' => 'parterre',
            'label' => 'Партер',
            'price_cents' => 300000,
            'color' => '#c4dfa9',
            'sort_order' => 0,
        ]);

        Seat::create([
            'section_id' => $section->id,
            'row_label' => 'A',
            'number' => 1,
            'status' => 'available',
        ]);

        $chart = $venue->seatingCharts()->create(['name' => 'Зал']);
        $venue->sections()->update(['seating_chart_id' => $chart->id, 'capacity' => 1]);
        $event->useChart($chart);

        return $event;
    }

    public function test_home_page_shows_published_events(): void
    {
        $event = $this->createEventWithSeats();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee($event->title);
    }

    public function test_event_page_can_be_rendered(): void
    {
        $event = $this->createEventWithSeats();

        $response = $this->get("/events/{$event->slug}");

        $response->assertOk();
        $response->assertSee($event->title);
    }

    public function test_all_map_templates_render_successfully(): void
    {
        $templates = ['classic_hall', 'amphitheater', 'festival_floor', 'sports_arena'];

        foreach ($templates as $tmpl) {
            $venue = Venue::create(['name' => "Зал {$tmpl}", 'address' => 'Адрес']);
            $event = Event::create([
                'venue_id' => $venue->id,
                'title' => "Событие {$tmpl}",
                'slug' => "event-{$tmpl}",
                'category' => 'Концерт',
                'map_template' => $tmpl,
                'description' => 'Описание',
                'starts_at' => now()->addDays(5),
                'status' => 'published',
            ]);
            $sec = Section::create(['venue_id' => $venue->id, 'name' => 'parterre', 'label' => 'Партер', 'price_cents' => 100000]);
            Seat::create(['section_id' => $sec->id, 'row_label' => 'A', 'number' => 1, 'status' => 'available']);

            $chart = $venue->seatingCharts()->create(['name' => 'Зал']);
            $venue->sections()->update(['seating_chart_id' => $chart->id, 'capacity' => 1]);
            $event->useChart($chart);
            $response = $this->get("/events/{$event->slug}");
            $response->assertOk();
            $response->assertSee('Ряд A, место 1')->assertSee('data-layout="'.$tmpl.'"', false);

        }
    }

    public function test_legacy_numbering_and_occupied_places_survive_template_changes(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $data = $this->eventData(1);
        $data['sections'][0]['capacity'] = 12;
        $this->post(route('admin.events.store'), $data)->assertSessionHasNoErrors();
        $event = Event::firstOrFail();
        $places = $event->eventSeats()->orderBy('seat_id')->get();
        $places[1]->update(['status' => 'held']);
        $places[2]->update(['status' => 'sold']);
        $this->get(route('events.show', $event))->assertOk()
            ->assertSeeInOrder(['Место 1', 'Место 2 · Занято', 'Место 3 · Занято', 'Место 4', 'Место 12'])
            ->assertDontSee('name="seats[]" value="'.$places[1]->seat_id.'"', false)
            ->assertDontSee('name="seats[]" value="'.$places[2]->seat_id.'"', false);

        $this->put(route('admin.events.update', $event), $data + ['map_template' => 'sports_arena'])->assertSessionHasNoErrors();
        $this->get(route('events.show', $event->refresh()))->assertOk()->assertSee('Игровое поле')
            ->assertSee('name="seats[]" value="'.$places[11]->seat_id.'"', false);
        $this->assertSame('GA', $places[11]->seat->row_label);
    }

    public function test_user_can_purchase_tickets(): void
    {
        $event = $this->createEventWithSeats();
        $seat = Seat::first();

        $response = $this->actingAs(User::factory()->create())->post("/events/{$event->slug}/checkout", [
            'email' => 'buyer@example.com',
            'seats' => [$seat->id],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('ticket_orders', [
            'event_id' => $event->id,
            'email' => 'buyer@example.com',
        ]);
    }

    public function test_regular_user_cannot_access_admin_events(): void
    {
        $user = User::factory()->create(['role' => UserRole::Manager]);

        $response = $this->actingAs($user)->get('/admin/events');

        $response->assertForbidden();
    }

    public function test_admin_can_access_admin_events(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get('/admin/events');

        $response->assertOk();
    }

    public function test_make_admin_command_promotes_user(): void
    {
        $user = User::factory()->create(['role' => UserRole::Manager]);

        $this->artisan('tickets:make-admin', ['email' => $user->email])
            ->assertSuccessful();

        $this->assertSame(UserRole::Admin, $user->fresh()->role);
    }

    public function test_guest_checkout_redirects_without_reserving_a_seat(): void
    {
        $event = $this->createEventWithSeats();
        $seat = Seat::first();
        $this->post(route('events.checkout', $event), ['email' => 'guest@example.com', 'seats' => [$seat->id]])
            ->assertRedirect(route('login'));
        $this->assertDatabaseCount('ticket_orders', 0);
        $this->assertSame('available', $seat->eventSeats()->first()->status);
    }

    public function test_checkout_rejects_more_than_eight_tickets(): void
    {
        $event = $this->createEventWithSeats();
        $section = Section::first();
        for ($number = 2; $number <= 9; $number++) {
            Seat::create(['section_id' => $section->id, 'row_label' => 'A', 'number' => $number]);
        }
        $this->actingAs(User::factory()->create())->post(route('events.checkout', $event), [
            'email' => 'buyer@example.com', 'seats' => Seat::pluck('id')->all(),
        ])->assertSessionHasErrors(['seats' => 'Можно выбрать до 8 билетов']);
        $this->assertDatabaseCount('ticket_orders', 0);
    }

    public function test_returned_tickets_allow_complete_event_deletion(): void
    {
        $event = $this->createEventWithSeats();
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('events.checkout', $event), [
            'email' => $buyer->email, 'seats' => [Seat::first()->id],
        ])->assertSessionHasNoErrors();
        $order = $buyer->ticketOrders()->firstOrFail();
        $this->post(route('profile.orders.confirm', $order))->assertSessionHasNoErrors();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->get(route('admin.events.index'))->assertSee('Просмотреть')->assertSee($buyer->email);
        $this->delete(route('admin.events.destroy', $event))->assertSessionHas('error');
        $this->actingAs($buyer)->post(route('profile.orders.cancel', $order))->assertSessionHas('status');
        $this->assertSame(0, $event->bookedSeats()->count());
        $this->actingAs($admin)->get(route('admin.events.index'))->assertSee('Удалить')->assertDontSee('Есть заказы');
        $this->delete(route('admin.events.destroy', $event))->assertSessionHas('status');
        $this->assertSoftDeleted('events', ['id' => $event->id]);
        $this->assertDatabaseCount('ticket_orders', 1);
        $this->assertDatabaseCount('ticket_order_seat', 0);
        $this->actingAs($buyer)->get(route('profile'))->assertOk()->assertSee($event->title)->assertSee('Заказ отменён');

    }

    private function eventData(int $count): array
    {
        return [
            'title' => 'Новое событие', 'category' => 'Концерт', 'description' => 'Описание',
            'venue_name' => 'Зал', 'address' => 'Москва, 1', 'starts_at' => now()->addDays(5)->toDateTimeString(),
            'image_url' => null, 'status' => 'published',
            'sections' => array_map(fn ($i) => ['label' => 'Зона '.$i, 'price' => 1000 * $i, 'capacity' => $i + 1], range(1, $count)),
        ];
    }

    public function test_admin_can_create_one_to_five_zones_with_exact_capacities(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        foreach (range(1, 5) as $count) {
            $this->post(route('admin.events.store'), $this->eventData($count))->assertSessionHasNoErrors();
            $event = Event::latest('id')->firstOrFail();
            $sections = $event->venue->sections()->orderBy('sort_order')->get();
            $this->assertCount($count, $sections);
            foreach ($sections as $i => $section) {
                $this->assertSame($i + 2, $section->seats()->count());
            }
            $this->get(route('admin.events.edit', $event))->assertOk();
            $this->get(route('events.show', $event))->assertOk()->assertSee('Зона '.$count);
        }
        $this->post(route('admin.events.store'), $this->eventData(6))->assertSessionHasErrors('sections');
    }

    public function test_editing_zones_preserves_sold_seats_and_rejects_removing_them(): void
    {
        $event = $this->createEventWithSeats();
        $seat = Seat::first();
        $seat->eventSeats()->update(['status' => 'sold']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->put(route('admin.events.update', $event), $this->eventData(2))->assertSessionHasNoErrors();
        $this->assertSame('sold', $seat->eventSeats()->first()->status);
        $this->assertSame(2, $seat->section->seats()->count());
        $secondSection = $event->venue->sections()->orderBy('sort_order')->get()->last();
        $secondSection->seats()->first()->eventSeats()->update(['status' => 'sold']);
        $this->put(route('admin.events.update', $event), $this->eventData(1))->assertSessionHasErrors('sections');
        $this->assertDatabaseHas('sections', ['id' => $secondSection->id]);
    }

    private function reserveFor(Event $event, User $buyer): TicketOrder
    {
        $this->actingAs($buyer)->post(route('events.checkout', $event), [
            'email' => 'delivery@example.com', 'seats' => [$event->venue->sections->first()->seats()->first()->id],
        ])->assertSessionHasNoErrors();

        $order = $buyer->ticketOrders()->latest('id')->firstOrFail();
        $this->post(route('profile.orders.confirm', $order))->assertSessionHasNoErrors();

        return $order;
    }

    public function test_admin_can_view_and_cancel_a_booking_in_the_buyers_profile(): void
    {
        $event = $this->createEventWithSeats();
        $buyer = User::factory()->create();
        $order = $this->reserveFor($event, $buyer);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get(route('admin.events.index'))->assertOk()->assertSee($buyer->email)
            ->assertSee('Просмотреть')->assertSee('Отменить бронь')->assertSee('dialog', false);
        $this->post(route('admin.events.orders.cancel', [$event, $order]))->assertSessionHas('status');
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(0, $order->seats()->count());
        $this->assertSame('available', Seat::first()->eventSeats()->first()->status);
        $this->actingAs($buyer)->get(route('profile'))->assertSee('Заказ отменён')->assertDontSee('Отменить заказ');
    }

    public function test_only_an_admin_can_cancel_other_users_bookings(): void
    {
        $event = $this->createEventWithSeats();
        $order = $this->reserveFor($event, User::factory()->create());
        $this->actingAs(User::factory()->create());
        $this->post(route('admin.events.orders.cancel', [$event, $order]))->assertForbidden();
        $this->post(route('profile.orders.cancel', $order))->assertNotFound();
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_forced_deletion_archives_tickets_and_keeps_user_history(): void
    {
        $event = $this->createEventWithSeats();
        $buyer = User::factory()->create();
        $order = $this->reserveFor($event, $buyer);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->delete(route('admin.events.destroy', $event))->assertSessionHas('error');
        $this->assertNotSoftDeleted('events', ['id' => $event->id]);
        $this->delete(route('admin.events.destroy', $event), ['force' => 1])->assertSessionHas('status');
        $this->assertSoftDeleted('events', ['id' => $event->id]);
        $this->assertSame('archived', $order->fresh()->status);
        $this->get(route('admin.events.index'))->assertDontSee($event->title);
        $this->get(route('home'))->assertDontSee($event->title);
        $this->get(route('events.show', $event))->assertNotFound();
        $this->actingAs($buyer)->get(route('profile'))->assertOk()->assertSee($event->title)
            ->assertSee('Мероприятие закончилось')->assertDontSee('Отменить заказ');
        $this->post(route('profile.orders.cancel', $order))->assertSessionHas('error');
        $this->post(route('events.checkout', $event), ['email' => $buyer->email, 'seats' => [Seat::first()->id]])->assertNotFound();
    }

    public function test_start_time_archives_history_and_blocks_cancellation_and_purchase(): void
    {
        $event = $this->createEventWithSeats();
        $buyer = User::factory()->create();
        $order = $this->reserveFor($event, $buyer);
        $this->travelTo($event->starts_at);
        $this->get(route('profile'))->assertSee('Мероприятие закончилось')->assertDontSee('Отменить заказ');
        $this->post(route('profile.orders.cancel', $order))->assertSessionHas('error');
        $this->post(route('events.checkout', $event), ['email' => $buyer->email, 'seats' => [Seat::first()->id]])->assertSessionHasErrors('seats');
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get(route('admin.events.index'))->assertDontSee('Отменить бронь');
        $this->post(route('admin.events.orders.cancel', [$event, $order]))->assertSessionHas('error');
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertTrue($order->fresh()->isArchived());
        $this->assertSame('sold', Seat::first()->eventSeats()->first()->status);
    }

    public function test_admin_cannot_create_or_reschedule_an_event_in_the_past(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        foreach ([now()->subDay(), now()] as $date) {
            $data = $this->eventData(1);
            $data['starts_at'] = $date->toDateTimeString();
            $this->post(route('admin.events.store'), $data)->assertSessionHasErrors('starts_at');
        }
        $this->assertDatabaseCount('events', 0);
        $event = $this->createEventWithSeats();
        $data['starts_at'] = now()->subDay()->toDateTimeString();
        $this->put(route('admin.events.update', $event), $data)->assertSessionHasErrors('starts_at');
        $this->assertTrue($event->fresh()->starts_at->isFuture());
    }

    public function test_archived_slugs_are_not_reused_when_creating_events(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->post(route('admin.events.store'), $this->eventData(1))->assertSessionHasNoErrors();
        $event = Event::firstOrFail();
        $this->delete(route('admin.events.destroy', $event))->assertSessionHas('status');
        $this->post(route('admin.events.store'), $this->eventData(1))->assertSessionHasNoErrors();
        $this->assertNotSame($event->slug, Event::firstOrFail()->slug);
    }

    public function test_same_seat_is_sold_independently_on_two_dates(): void
    {
        $first = $this->createEventWithSeats();
        $second = $first->replicate();
        $second->slug = 'second-date';
        $second->starts_at = now()->addDays(15);
        $second->save();
        $second->useChart($first->seatingChart);
        $second->ticketTypes()->update(['price_cents' => 12345]);
        $buyer = User::factory()->create();
        $order = $this->reserveFor($first, $buyer);
        $this->post(route('events.checkout', $first), ['email' => $buyer->email, 'seats' => [Seat::first()->id]])->assertSessionHasErrors('seats');
        $other = $this->reserveFor($second, $buyer);
        $this->assertSame(12345, $other->total_cents);
        $this->assertSame(300000, $order->total_cents);
        $this->post(route('profile.orders.cancel', $order))->assertSessionHas('status');
        $this->assertSame('cancelled', $order->tickets()->first()->status);
        $this->assertSame('sold', $second->eventSeats()->first()->status);
        $this->assertSame('available', $first->eventSeats()->first()->status);
    }

    public function test_expiration_restores_all_inventory_once(): void
    {
        $event = $this->createEventWithSeats();
        $type = $event->ticketTypes()->create(['name' => 'Вход', 'seated' => false, 'quantity' => 2, 'price_cents' => 105]);
        $addon = $event->addons()->create(['name' => 'Парковка', 'stock' => 1, 'price_cents' => 700]);
        $buyer = User::factory()->create();
        $data = ['email' => $buyer->email, 'types' => [$type->id => 2], 'addons' => [$addon->id => 1], 'seats' => [Seat::first()->id], 'hold' => 1];
        $this->actingAs($buyer)->post(route('events.checkout', $event), $data)->assertRedirect(route('profile'));
        $order = $buyer->ticketOrders()->firstOrFail();
        $this->assertSame(300910, $order->total_cents);
        $this->assertSame('held', $event->eventSeats()->first()->status);
        $this->assertSame(0, $type->fresh()->quantity);
        $this->assertSame(0, $addon->fresh()->stock);
        $this->assertDatabaseCount('tickets', 0);
        $this->post(route('events.checkout', $event), $data)->assertSessionHasErrors('seats');
        $this->travel(11)->minutes();
        $this->post(route('profile.orders.confirm', $order))->assertSessionHasErrors('seats');
        $this->artisan('tickets:expire')->assertSuccessful();
        $this->artisan('tickets:expire')->assertSuccessful();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(2, $type->fresh()->quantity);
        $this->assertSame(1, $addon->fresh()->stock);
        $this->assertSame('available', $event->eventSeats()->first()->status);
    }

    public function test_standing_admission_with_addon_and_confirmation_by_owner(): void
    {
        $data = $this->eventData(1);
        $data['sections'][0]['standing'] = 1;
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))->post(route('admin.events.store'), $data)->assertSessionHasNoErrors();
        $event = Event::firstOrFail();
        $this->assertDatabaseCount('event_seats', 0);
        $type = $event->ticketTypes()->firstOrFail();
        $addon = $event->addons()->create(['name' => 'Парковка', 'stock' => 1, 'price_cents' => 700]);
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('events.checkout', $event), ['email' => $buyer->email, 'types' => [$type->id => 2], 'addons' => [$addon->id => 1], 'hold' => 1])->assertSessionHasNoErrors();
        $order = $buyer->ticketOrders()->firstOrFail();
        $this->assertDatabaseCount('payments', 0);
        $this->actingAs(User::factory()->create())->post(route('profile.orders.confirm', $order))->assertNotFound();
        $this->actingAs($buyer)->post(route('profile.orders.confirm', $order))->assertSessionHasNoErrors();
        $this->assertCount(2, $order->tickets->pluck('code')->unique());
        $this->assertNull($order->tickets->first()->seat_id);
        $this->get(route('profile'))->assertSee($order->tickets->first()->code);
        $this->post(route('profile.orders.confirm', $order))->assertSessionHasErrors('seats');
        $this->assertDatabaseCount('tickets', 2);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['ticket_order_id' => $order->id, 'provider' => 'demo', 'amount_cents' => 200700, 'status' => 'paid']);
    }

    public function test_migration_preserves_historical_price_and_links_only_the_original_event(): void
    {
        $migration = require database_path('migrations/2026_12_13_000000_expand_ticketing.php');
        $migration->down();
        $db = DB::class;
        $venue = $db::table('venues')->insertGetId(['name' => 'Зал', 'address' => 'Москва']);
        $section = $db::table('sections')->insertGetId(['venue_id' => $venue, 'name' => 'A', 'label' => 'A', 'price_cents' => 500]);
        $seat = $db::table('seats')->insertGetId(['section_id' => $section, 'row_label' => 'A', 'number' => 1, 'status' => 'sold']);
        foreach (['one', 'two'] as $slug) {
            $db::table('events')->insert(['venue_id' => $venue, 'title' => $slug, 'slug' => $slug, 'description' => '', 'category' => 'Театр', 'starts_at' => now()->addDay()]);
        }
        $first = $db::table('events')->where('slug', 'one')->value('id');
        $order = $db::table('ticket_orders')->insertGetId(['event_id' => $first, 'email' => 'old@example.com', 'status' => 'confirmed', 'reference' => 'old', 'total_cents' => 300]);
        $db::table('ticket_order_seat')->insert(['ticket_order_id' => $order, 'seat_id' => $seat, 'price_cents' => 300]);
        $migration->up();
        $this->assertDatabaseHas('order_items', ['price_cents' => 300, 'ticket_order_id' => $order]);
        $this->assertDatabaseHas('event_seats', ['event_id' => $first, 'seat_id' => $seat, 'status' => 'sold']);
        $this->assertDatabaseHas('event_seats', ['event_id' => Event::whereSlug('two')->first()->id, 'seat_id' => $seat, 'status' => 'available']);
        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_demo_checkout_and_cancellation_change_dashboard_total_once(): void
    {
        $event = $this->createEventWithSeats();
        $order = $this->reserveFor($event, User::factory()->create());
        $this->assertDatabaseHas('payments', ['ticket_order_id' => $order->id, 'provider' => 'demo', 'status' => 'paid', 'amount_cents' => 300000]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get(route('admin.dashboard'))->assertViewHas('collected', 300000);
        $this->get(route('admin.order', $order))->assertSee('Операция')->assertDontSee('Номер операции');
        $this->post(route('admin.events.orders.cancel', [$event, $order]))->assertSessionHas('status');
        $this->post(route('admin.events.orders.cancel', [$event, $order]))->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 2);
        $this->get(route('admin.dashboard'))->assertViewHas('collected', 0);
    }

    public function test_bel_requires_the_owner_and_an_explicit_confirmation(): void
    {
        $event = $this->createEventWithSeats();
        $buyer = User::factory()->create();
        $response = $this->actingAs($buyer)->post(route('events.checkout', $event), ['email' => $buyer->email, 'seats' => [Seat::first()->id]]);
        $order = $buyer->ticketOrders()->firstOrFail();
        $url = route('orders.bel', $order);
        $response->assertRedirect($url);
        $this->get(route('profile'))->assertSee($url);
        $this->get($url)->assertOk()->assertSee('Подтвердить оплату')->assertSee('3 000,00')->assertSee($order->reference);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('tickets', 0);
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs($buyer)->post(route('profile.orders.confirm', $order), ['amount' => 1])->assertRedirect(route('profile'));
        $this->assertDatabaseHas('payments', ['amount_cents' => 300000, 'provider' => 'demo']);
        $this->get($url)->assertRedirect(route('profile'));
        $this->assertDatabaseCount('payments', 1);
    }
}
