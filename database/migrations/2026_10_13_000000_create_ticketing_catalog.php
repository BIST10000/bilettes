<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address');
            $table->json('map_config')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category');
            $table->text('description');
            $table->string('image_url')->nullable();
            $table->dateTime('starts_at');
            $table->string('status')->default('published');
            $table->timestamps();
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('label');
            $table->unsignedInteger('price_cents');
            $table->string('color')->default('#c5f06f');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->string('row_label');
            $table->unsignedSmallInteger('number');
            $table->string('status')->default('available');
            $table->unique(['section_id', 'row_label', 'number']);
            $table->timestamps();
        });

        Schema::create('ticket_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('status')->default('pending');
            $table->unsignedInteger('total_cents');
            $table->string('reference')->unique();
            $table->timestamps();
        });

        Schema::create('ticket_order_seat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seat_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price_cents');
            $table->unique('seat_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_order_seat');
        Schema::dropIfExists('ticket_orders');
        Schema::dropIfExists('seats');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('events');
        Schema::dropIfExists('venues');
    }
};
