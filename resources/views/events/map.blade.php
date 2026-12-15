@if($types->count() > 1)
    <div class="zone-tabs flex flex-wrap gap-2 mb-4" hidden>
        @foreach($types as $type)
            <button type="button" aria-controls="zone-{{ $type->id }}">{{ $type->name }} <span>{{ number_format($type->price_cents / 100, 2, ',', ' ') }} ₽</span></button>
        @endforeach
    </div>
@endif
@forelse($types as $type)
    <fieldset class="sector" id="zone-{{ $type->id }}" data-limit="{{ $type->per_order_limit }}">
        <legend>{{ $type->name }} · {{ number_format($type->price_cents / 100, 2, ',', ' ') }} ₽ @if($type->per_order_limit < 8) · до {{ $type->per_order_limit }} в заказе @endif</legend>
        @if(!$type->seated)
            <label class="flex items-center gap-3">Без места · Количество
                <input type="number" form="checkout-form" name="types[{{ $type->id }}]" min="0" max="{{ min(8,$type->quantity,$type->per_order_limit) }}" value="0" data-zone="{{ $type->name }}" data-price="{{ $type->price_cents }}">
            </label>
        @elseif($type->eventSeats->isEmpty())
            <p class="sold-out">Билетов нет</p>
        @else
            @php
                $rows = $type->eventSeats->groupBy('seat.row_label')->sortKeys(SORT_NATURAL)
                    ->flatMap(function ($group, $label) {
                        $sorted = $group->sortBy('seat.number', SORT_NATURAL)->values();
                        return $label === 'GA' ? $sorted->chunk(10)->values()->all() : [$sorted];
                    });
                $arena = $template->value === 'sports_arena';
                $free = $type->eventSeats->where('status', 'available')->count();
            @endphp
            <div class="plan w-full" data-layout="{{ $template->value }}">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span>{{ $template->title() }} · Свободно {{ $free }} из {{ $type->eventSeats->count() }}</span>
                    <div class="zoom shrink-0" hidden>
                        <button type="button" data-scale="-1" aria-label="Уменьшить">−</button>
                        <button type="button" data-scale="0" aria-label="Сбросить масштаб">100%</button>
                        <button type="button" data-scale="1" aria-label="Увеличить">+</button>
                    </div>
                </div>
                <div class="viewport" tabindex="0" role="region" aria-label="Карта мест · {{ $type->name }}">
                    <div class="stands">
                        @unless($arena)
                            <div class="stage">Сцена</div>
                        @endunless
                        @foreach($rows as $row)
                            @php
                                $label = $row->first()->seat->row_label;
                            @endphp
                            <div class="tier">
                                @if($label !== 'GA')<small>{{ $label }}</small>@endif
                                @foreach($row as $entry)
                                    @php
                                        $seat = $entry->seat;
                                        $caption = $label === 'GA' ? "Место $seat->number" : "Ряд $label, место $seat->number";
                                        $aisle = $loop->count >= 6 && $loop->index === intdiv($loop->count, 2);
                                        $curve = round(0.55 * (2 * $loop->index / max(1, $loop->count - 1) - 1) ** 2, 2);
                                    @endphp
                                    <label @class(['chair', 'aisle' => $aisle]) style="--lift: {{ $curve }}em" title="{{ $caption }}{{ $entry->status !== 'available' ? ' · Занято' : '' }}">
                                        @if($entry->status === 'available')
                                            <input class="sr-only" type="checkbox" name="seats[]" value="{{ $entry->seat_id }}" form="checkout-form" aria-label="{{ $caption }}" data-zone="{{ $type->name }}" data-row="{{ $label }}" data-number="{{ $seat->number }}" data-price="{{ $type->price_cents }}" @checked(in_array($entry->seat_id, (array)old('seats', [])))>
                                            <span aria-hidden="true">{{ $seat->number }}</span>
                                        @else
                                            <span class="taken" role="img" aria-label="{{ $caption }} · Занято">×</span>
                                        @endif
                                    </label>
                                @endforeach
                                @if($label !== 'GA')<small aria-hidden="true">{{ $label }}</small>@endif
                            </div>
                            @if($arena && $loop->iteration === (int) ceil($rows->count() / 2))
                                <div class="pitch" role="img" aria-label="Игровое поле"><i></i></div>
                            @endif
                        @endforeach
                    </div>
                </div>
                <div class="key flex flex-wrap items-center justify-center gap-x-5 gap-y-2 mt-4">
                    <span>Свободно</span><span>Выбрано</span><span>Занято</span>
                </div>
            </div>
        @endif
    </fieldset>
@empty
    <p>Сейчас продажи закрыты.</p>
@endforelse
