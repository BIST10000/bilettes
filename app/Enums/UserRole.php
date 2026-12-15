<?php

namespace App\Enums;

enum UserRole: string
{
    case Buyer = 'buyer';
    case Organizer = 'organizer';
    case Manager = 'manager';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Buyer => 'Покупатель',
            self::Organizer => 'Организатор',
            self::Manager => 'Менеджер',
            self::Admin => 'Администратор',
        };
    }

    public function canCreateEdit(): bool
    {
        return $this === self::Organizer || $this === self::Manager || $this === self::Admin;
    }

    public function canDelete(): bool
    {
        return $this === self::Admin;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /** @return list<string> */
    public static function staffValues(): array
    {
        return [self::Manager->value, self::Admin->value, self::Organizer->value];
    }
}
