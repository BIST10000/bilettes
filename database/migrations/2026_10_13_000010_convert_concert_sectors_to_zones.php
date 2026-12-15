<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('venues')->orderBy('id')->get() as $venue) {
            $sections = DB::table('sections')->where('venue_id', $venue->id)->get()->keyBy('name');
            $parterre = $sections->get('B') ?? $sections->get('parterre');
            $dancefloor = $sections->get('A') ?? $sections->get('dancefloor');
            $vip = $sections->get('Сцена') ?? $sections->get('vip');

            if ($parterre) {
                DB::table('sections')->where('id', $parterre->id)->update(['name' => 'parterre', 'label' => 'Партер', 'sort_order' => 0]);
            }
            if ($dancefloor) {
                DB::table('sections')->where('id', $dancefloor->id)->update(['name' => 'dancefloor', 'label' => 'Танцпол', 'sort_order' => 1]);
            }
            if ($vip) {
                DB::table('sections')->where('id', $vip->id)->update(['name' => 'vip', 'label' => 'VIP', 'sort_order' => 2]);
            }

            $oldSideSector = $sections->get('C');
            if ($oldSideSector && $parterre) {
                foreach (DB::table('seats')->where('section_id', $oldSideSector->id)->get() as $ticket) {
                    DB::table('seats')->where('id', $ticket->id)->update([
                        'section_id' => $parterre->id,
                        'row_label' => 'legacy-'.$ticket->row_label,
                    ]);
                }
                DB::table('sections')->where('id', $oldSideSector->id)->delete();
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('venues')->orderBy('id')->get() as $venue) {
            $sections = DB::table('sections')->where('venue_id', $venue->id)->get()->keyBy('name');
            $parterre = $sections->get('parterre');
            $dancefloor = $sections->get('dancefloor');
            $vip = $sections->get('vip');

            if ($parterre) {
                $hasMergedInventory = DB::table('seats')->where('section_id', $parterre->id)->where('row_label', 'like', 'legacy-%')->exists();
                if ($hasMergedInventory) {
                    $now = now();
                    $sideSectorId = DB::table('sections')->insertGetId([
                        'venue_id' => $venue->id,
                        'name' => 'C',
                        'label' => 'Сектор C',
                        'price_cents' => 320000,
                        'color' => '#7ea941',
                        'sort_order' => 3,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    foreach (DB::table('seats')->where('section_id', $parterre->id)->where('row_label', 'like', 'legacy-%')->get() as $ticket) {
                        DB::table('seats')->where('id', $ticket->id)->update([
                            'section_id' => $sideSectorId,
                            'row_label' => substr($ticket->row_label, 7),
                        ]);
                    }
                }
                DB::table('sections')->where('id', $parterre->id)->update(['name' => 'B', 'label' => 'Сектор B', 'sort_order' => 2]);
            }
            if ($dancefloor) {
                DB::table('sections')->where('id', $dancefloor->id)->update(['name' => 'A', 'label' => 'Сектор A', 'sort_order' => 1]);
            }
            if ($vip) {
                DB::table('sections')->where('id', $vip->id)->update(['name' => 'Сцена', 'label' => 'Партер', 'sort_order' => 0]);
            }
        }
    }
};
