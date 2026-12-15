<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Seat extends Model
{
    public static function position(int $index, int $columns): array
    {
        return ['row_label' => (string) (intdiv($index, $columns) + 1), 'number' => $index % $columns + 1, 'x' => $index % $columns, 'y' => intdiv($index, $columns)];
    }

    protected $fillable = ['section_id', 'row_label', 'number', 'x', 'y', 'status'];

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function eventSeats()
    {
        return $this->hasMany(EventSeat::class);
    }
}
