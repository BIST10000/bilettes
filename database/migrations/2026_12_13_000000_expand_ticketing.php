<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('seating_charts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('venue_id')->constrained('venues');
            $t->string('name');
            $t->json('geometry')->nullable();
            $t->timestamps();
        });

        Schema::create('ticket_types', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained('events');
            $t->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $t->string('name');
            $t->unsignedBigInteger('price_cents');
            $t->unsignedInteger('quantity');
            $t->unsignedSmallInteger('per_order_limit')->default(8);
            $t->dateTime('sales_start')->nullable();
            $t->dateTime('sales_end')->nullable();
            $t->boolean('seated')->default(1);
            $t->timestamps();
        });

        Schema::create('addons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained('events');
            $t->string('name');
            $t->unsignedBigInteger('price_cents');
            $t->unsignedInteger('stock');
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_order_id')->constrained('ticket_orders');
            $t->foreignId('ticket_type_id')->nullable()->constrained('ticket_types');
            $t->foreignId('addon_id')->nullable()->constrained('addons');
            $t->foreignId('seat_id')->nullable()->constrained('seats')->nullOnDelete();
            $t->string('name');
            $t->unsignedBigInteger('price_cents');
            $t->unsignedInteger('quantity')->default(1);
            $t->timestamps();
        });

        Schema::create('tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_order_id')->constrained('ticket_orders');
            $t->foreignId('order_item_id')->constrained('order_items');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('seat_id')->nullable()->constrained('seats')->nullOnDelete();
            $t->string('code')->unique();
            $t->string('status')->default('valid');
            $t->dateTime('checked_in_at')->nullable();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_order_id')->constrained('ticket_orders');
            $t->string('provider');
            $t->string('external_id')->nullable();
            $t->string('status');
            $t->unsignedBigInteger('amount_cents');
            $t->unique(['provider', 'external_id']);
            $t->timestamps();
        });

        Schema::create('event_seats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained('events');
            $t->foreignId('seat_id')->constrained('seats')->cascadeOnDelete();
            $t->foreignId('ticket_type_id')->constrained('ticket_types');
            $t->string('status')->default('available');
            $t->dateTime('held_until')->nullable();
            $t->foreignId('ticket_order_id')->nullable()->constrained('ticket_orders')->nullOnDelete();
            $t->foreignId('ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
            $t->unique(['event_id', 'seat_id']);
            $t->timestamps();
        });

        Schema::table('venues', function (Blueprint $t) {
            $t->string('city')->nullable();
            $t->decimal('latitude', 12, 7)->nullable();
            $t->decimal('longitude', 12, 7)->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('ALTER TABLE events ADD COLUMN category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL');
            DB::statement('ALTER TABLE events ADD COLUMN organizer_id INTEGER REFERENCES users(id) ON DELETE SET NULL');
            DB::statement('ALTER TABLE events ADD COLUMN seating_chart_id INTEGER REFERENCES seating_charts(id) ON DELETE SET NULL');
            DB::statement('ALTER TABLE events ADD COLUMN ends_at DATETIME');
            DB::statement('ALTER TABLE sections ADD COLUMN seating_chart_id INTEGER REFERENCES seating_charts(id) ON DELETE SET NULL');
            DB::statement('ALTER TABLE sections ADD COLUMN capacity INTEGER');
        } else {
            Schema::table('events', function (Blueprint $t) {
                $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $t->foreignId('organizer_id')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('seating_chart_id')->nullable()->constrained('seating_charts')->nullOnDelete();
                $t->dateTime('ends_at')->nullable();
            });

            Schema::table('sections', function (Blueprint $t) {
                $t->foreignId('seating_chart_id')->nullable()->constrained('seating_charts')->nullOnDelete();
                $t->unsignedInteger('capacity')->nullable();
            });

        }
        Schema::table('seats', function (Blueprint $t) {
            $t->decimal('x', 12, 7)->nullable();
            $t->decimal('y', 12, 7)->nullable();
        });

        Schema::table('ticket_orders', function (Blueprint $t) {
            $t->string('currency')->default('RUB');
            $t->dateTime('expires_at')->nullable()->index();
            // SQLite already stores 64-bit integers. Rebuilding this parent table can cascade-delete legacy sales.
            if (DB::getDriverName() !== 'sqlite') {
                $t->unsignedBigInteger('total_cents')->change();
            }
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('ticket_orders', function (Blueprint $t) {
            $t->dropIndex(['expires_at']);
            $t->dropColumn('currency');
            $t->dropColumn('expires_at');
        });
        Schema::table('seats', function (Blueprint $t) {
            $t->dropColumn('x');
            $t->dropColumn('y');
        });
        if (DB::getDriverName() === 'sqlite') {
            Schema::dropColumns('sections', ['seating_chart_id', 'capacity']);
            Schema::dropColumns('events', ['category_id', 'organizer_id', 'seating_chart_id', 'ends_at']);
        } else {
            Schema::table('sections', function (Blueprint $t) {
                $t->dropConstrainedForeignId('seating_chart_id');
                $t->dropColumn('capacity');
            });
            Schema::table('events', function (Blueprint $t) {
                $t->dropConstrainedForeignId('category_id');
                $t->dropConstrainedForeignId('organizer_id');
                $t->dropConstrainedForeignId('seating_chart_id');
                $t->dropColumn('ends_at');
            });
        }
        Schema::table('venues', function (Blueprint $t) {
            $t->dropColumn('city');
            $t->dropColumn('latitude');
            $t->dropColumn('longitude');
        });
        Schema::dropIfExists('event_seats');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('addons');
        Schema::dropIfExists('ticket_types');
        Schema::dropIfExists('seating_charts');
        Schema::dropIfExists('categories');
    }

    private function backfill(): void
    {
        foreach (DB::table('venues')->get() as $venue) {
            $chart = DB::table('seating_charts')->insertGetId([
                'venue_id' => $venue->id, 'name' => $venue->name, 'geometry' => $venue->map_config,
            ]);
            $events = DB::table('events')->where('venue_id', $venue->id)->get();
            foreach ($events as $event) {
                DB::table('categories')->insertOrIgnore(['name' => $event->category]);
                DB::table('events')->where('id', $event->id)->update([
                    'category_id' => DB::table('categories')->where('name', $event->category)->value('id'),
                    'seating_chart_id' => $chart,
                ]);
            }
            foreach (DB::table('sections')->where('venue_id', $venue->id)->get() as $section) {
                $seats = DB::table('seats')->where('section_id', $section->id)->get();
                DB::table('sections')->where('id', $section->id)->update(['seating_chart_id' => $chart, 'capacity' => $seats->count()]);
                $sales = DB::table('ticket_order_seat as p')->join('ticket_orders as o', 'p.ticket_order_id', '=', 'o.id')
                    ->whereIn('p.seat_id', $seats->pluck('id'))->select('p.*', 'o.event_id', 'o.user_id', 'o.status')->get()->keyBy('seat_id');
                foreach ($events as $event) {
                    $type = DB::table('ticket_types')->insertGetId([
                        'event_id' => $event->id, 'section_id' => $section->id, 'name' => $section->label,
                        'price_cents' => $section->price_cents, 'quantity' => $seats->count(),
                    ]);
                    $rows = [];
                    foreach ($seats as $seat) {
                        $sale = $sales->get($seat->id);
                        $ticket = null;
                        if ($sale && $sale->event_id == $event->id && ! in_array($sale->status, ['cancelled', 'refunded'])) {
                            $item = DB::table('order_items')->insertGetId([
                                'ticket_order_id' => $sale->ticket_order_id, 'seat_id' => $seat->id, 'ticket_type_id' => $type,
                                'name' => $section->label, 'price_cents' => $sale->price_cents,
                            ]);
                            $ticket = DB::table('tickets')->insertGetId([
                                'ticket_order_id' => $sale->ticket_order_id, 'order_item_id' => $item, 'seat_id' => $seat->id,
                                'code' => Str::uuid()->toString(), 'user_id' => $sale->user_id,
                            ]);
                        }
                        $rows[] = ['event_id' => $event->id, 'seat_id' => $seat->id, 'ticket_type_id' => $type,
                            'ticket_id' => $ticket, 'ticket_order_id' => $ticket ? $sale->ticket_order_id : null,
                            'status' => $ticket || (! $sale && $seat->status === 'sold') ? 'sold' : 'available'];
                    }
                    foreach (array_chunk($rows, 100) as $batch) {
                        DB::table('event_seats')->insert($batch);
                    }
                }
            }
        }
    }
};
