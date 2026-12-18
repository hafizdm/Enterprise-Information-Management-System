<?php

namespace App\Enums\Travel;

enum PassengerTravelPurpose: string
{
    case ROTA_ON = 'rota_on';
    case ROTA_OFF = 'rota_off';
    case MOBILIZATION = 'mobilization';
    case DEMOBILIZATION = 'demobilization';
    case VISIT_ON = 'visit_on';
    case VISIT_OFF = 'visit_off';

    public function label(): string
    {
        return match ($this) {
            self::ROTA_ON => 'ROTA ON',
            self::ROTA_OFF => 'ROTA OFF',
            self::MOBILIZATION => 'MOBILIZATION',
            self::DEMOBILIZATION => 'DEMOBILIZATION',
            self::VISIT_ON => 'VISIT ON',
            self::VISIT_OFF => 'VISIT OFF',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    public static function labelFor(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return self::tryFrom(strtolower(trim($value)))?->label();
    }
}
