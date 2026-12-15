<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('map_template')->default('festival_floor')->after('category');
        });

        DB::table('events')->whereIn('category', ['Театр', 'ТЕАТР'])->update(['map_template' => 'amphitheater']);
        DB::table('events')->whereIn('category', ['Спорт', 'СПОРТ'])->update(['map_template' => 'sports_arena']);
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('map_template');
        });
    }
};
