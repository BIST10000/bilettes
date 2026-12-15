<?php

namespace App\Enums;

enum EventMapTemplate: string
{
    case ClassicHall = 'classic_hall';
    case Amphitheater = 'amphitheater';
    case FestivalFloor = 'festival_floor';
    case SportsArena = 'sports_arena';

    public function title(): string
    {
        return match ($this) {
            self::ClassicHall => 'Классический зал',
            self::Amphitheater => 'Амфитеатр',
            self::FestivalFloor => 'Концерт и фестиваль',
            self::SportsArena => 'Спортивная арена',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ClassicHall => 'Ряды и сектора, сцена сбоку',
            self::Amphitheater => 'Три прямых яруса с равномерными рядами мест',
            self::FestivalFloor => 'Танцпол, VIP и места по периметру',
            self::SportsArena => 'Трибуны вокруг игрового поля',
        };
    }

    /** @return list<string> */
    public function categories(): array
    {
        return match ($this) {
            self::ClassicHall, self::Amphitheater => ['Концерт', 'Театр'],
            self::FestivalFloor => ['Концерт', 'Фестиваль'],
            self::SportsArena => ['Спорт'],
        };
    }

    public function supportsCategory(string $category): bool
    {
        $category = mb_strtolower(trim($category));

        return in_array($category, array_map(mb_strtolower(...), $this->categories()), true);
    }

    public static function defaultForCategory(string $category): self
    {
        return match (mb_strtolower(trim($category))) {
            'театр' => self::Amphitheater,
            'спорт' => self::SportsArena,
            'фестиваль' => self::FestivalFloor,
            default => self::FestivalFloor,
        };
    }

    /** @return list<string> */
    public function defaultSectionLabels(): array
    {
        return match ($this) {
            self::ClassicHall, self::Amphitheater => ['Балкон', 'Амфитеатр', 'Партер'],
            self::FestivalFloor => ['Партер', 'Танцпол', 'VIP'],
            self::SportsArena => ['Трибуна A', 'Трибуна B', 'VIP-трибуна'],
        };
    }
}
