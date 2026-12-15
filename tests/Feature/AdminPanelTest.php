<?php

namespace Tests\Feature;

use App\Actions\PurchaseTickets;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Event;
use App\Models\TicketOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->buyer = User::factory()->create(['role' => UserRole::Buyer]);
        $this->actingAs($this->admin);
    }

    private function data(): array
    {
        return ['title' => 'Премьера', 'category' => 'Театр', 'description' => 'Спектакль', 'venue_name' => 'Зал', 'address' => 'Улица 1', 'starts_at' => now()->addDay()->toDateTimeString(), 'image_url' => null, 'status' => 'published', 'organizer_id' => $this->admin->id,
            'sections' => [['label' => 'Партер', 'price' => 120, 'capacity' => 5, 'tier' => 'Стандарт', 'limit' => 2, 'sales_start' => now()->subDay()->toDateTimeString(), 'sales_end' => now()->addHour()->toDateTimeString()]]];
    }

    private function createShow(): Event
    {
        $this->post(route('admin.events.store'), $this->data())->assertSessionHasNoErrors();

        return Event::firstOrFail();
    }

    private function buy(Event $event): TicketOrder
    {
        return app(PurchaseTickets::class)->handle($event, $this->buyer->id, $this->buyer->email, [$event->eventSeats()->first()->seat_id]);
    }

    public function test_event_list_displays_day_first_and_24_hour_time(): void
    {
        $event = $this->createShow();
        $event->update(['starts_at' => '2035-03-05 21:07:00']);

        $this->get(route('admin.events.index'))->assertOk()
            ->assertSeeTextInOrder(['05.03.2035', '21:07']);
    }

    public function test_admin_pages_and_access(): void
    {
        $event = $this->createShow();
        $order = $this->buy($event);
        foreach (['dashboard', 'orders', 'tickets', 'payments', 'categories', 'venues', 'users', 'events.index', 'events.create'] as $name) {
            $this->get(route('admin.'.$name))->assertOk()->assertSee('Площадки');
        }
        $this->get(route('admin.order', $order))->assertOk()->assertSee('Стандарт');
        $this->get(route('admin.inventory', $event))->assertOk()->assertSee('Предпросмотр');
        $this->get(route('admin.events.edit', $event))->assertOk()->assertSee('Стандарт');
        $this->patch(route('admin.organizer', $event), ['organizer_id' => $this->buyer->id])->assertSessionHasErrors('organizer_id');
        $this->patch(route('admin.role', $this->buyer), ['role' => 'organizer'])->assertSessionHasNoErrors();
        $this->patch(route('admin.organizer', $event), ['organizer_id' => $this->buyer->id])->assertSessionHasNoErrors();
        $this->assertSame($this->buyer->id, $event->fresh()->organizer_id);
        $this->patch(route('admin.role', $this->admin), ['role' => 'buyer'])->assertSessionHasErrors('role');
        $this->actingAs($this->buyer)->get(route('admin.dashboard'))->assertForbidden();
        $this->patch(route('admin.role', $this->buyer), ['role' => 'admin'])->assertForbidden();
        $this->post(route('admin.payment', $order), ['external_id' => 'abc'])->assertForbidden();
    }

    public function test_directories_and_shared_seating_inventory(): void
    {
        $this->post(route('admin.saveCategory'), ['name' => 'Опера'])->assertSessionHasNoErrors();
        $category = Category::whereName('Опера')->firstOrFail();
        $this->post(route('admin.saveCategory', $category), ['name' => 'Опера', 'parent_id' => $category->id])->assertSessionHasErrors('parent_id');
        $this->post(route('admin.saveVenue'), ['name' => 'Сцена', 'address' => 'Площадь'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('venues', ['name' => 'Сцена']);
        $event = $this->createShow();
        $this->post(route('admin.layout', [$event, $event->seatingChart->sections->first()]), ['columns' => 2])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('seats', ['row_label' => '3', 'number' => 1]);
        $this->get(route('admin.events.create', ['chart_id' => $event->seating_chart_id]))->assertOk()->assertSee('Партер');
        $data = $this->data() + ['venue_id' => $event->venue_id, 'chart_id' => $event->seating_chart_id];
        $data['category'] = 'Опера';
        $this->post(route('admin.events.store'), $data)->assertSessionHasNoErrors();
        $second = Event::latest('id')->firstOrFail();
        $this->assertSame($event->venue_id, $second->venue_id);
        $this->assertCount(5, $second->eventSeats);
        $this->delete(route('admin.deleteCategory', $category))->assertSessionHasErrors('category');
        $entry = $event->eventSeats()->first();
        $this->post(route('admin.toggle', [$event, $entry]), ['status' => 'blocked'])->assertSessionHasNoErrors();
        $this->assertSame('blocked', $entry->fresh()->status);
        $this->assertSame('available', $second->eventSeats->first()->status);
        $this->buy($second);
        $this->post(route('admin.layout', [$event, $event->seatingChart->sections->first()]), ['columns' => 4])->assertSessionHasErrors('columns');
    }

    public function test_payment_and_refund_restore_stock_once(): void
    {
        $event = $this->createShow();
        $this->post(route('admin.saveAddon', $event), ['name' => 'Гардероб', 'price' => 30, 'stock' => 1])->assertSessionHasNoErrors();
        $addon = $event->addons()->firstOrFail();
        $order = app(PurchaseTickets::class)->handle($event, $this->buyer->id, $this->buyer->email, [$event->eventSeats()->first()->seat_id], [], [$addon->id => 1], simulatePayment: false);
        $this->assertSame(15000, $order->total_cents);
        $this->post(route('admin.payment', $order), ['external_id' => 'A1'])->assertSessionHasNoErrors();
        $this->assertSame('paid', $order->fresh()->status);
        $this->get(route('admin.order', $order))->assertSee('A1');
        $this->get(route('admin.payments'))->assertSee('A1');
        $this->post(route('admin.payment', $order), ['external_id' => 'A2'])->assertSessionHasErrors();
        $this->post(route('admin.refund', $order), ['external_id' => 'R1'])->assertSessionHasNoErrors();
        $this->post(route('admin.refund', $order), ['external_id' => 'R2'])->assertSessionHasErrors();
        $this->assertSame('refunded', $order->fresh()->status);
        $this->assertSame('cancelled', $order->tickets()->first()->status);
        $this->assertSame(1, $addon->fresh()->stock);
        $this->assertSame('available', $event->eventSeats()->first()->status);
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_check_in_only_once_and_only_for_the_selected_event(): void
    {
        $show = $this->createShow();
        $order = $this->buy($show);
        $ticket = $order->tickets()->firstOrFail();
        $this->post(route('admin.events.store'), $this->data());
        $this->post(route('admin.check'), ['code' => $ticket->code, 'event_id' => Event::max('id')])->assertSessionHasErrors('code');
        $data = ['code' => $ticket->code, 'event_id' => $show->id];
        $this->post(route('admin.check'), $data)->assertSessionHasNoErrors();
        $this->assertNotNull($ticket->fresh()->checked_in_at);
        $this->post(route('admin.check'), $data)->assertSessionHasErrors('code');
        $this->post(route('admin.events.orders.cancel', [$show, $order]))->assertSessionHas('error');
    }
}
