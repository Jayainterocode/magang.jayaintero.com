<?php

namespace App\Enums;

/**
 * How an organisation works with the internship program.
 */
enum PartnerType: string
{
    case Collaborator = 'collaborator';
    case School = 'school';
    case University = 'university';
    case Company = 'company';

    public function label(): string
    {
        return match ($this) {
            self::Collaborator => 'Kolaborasi',
            self::School => 'Sekolah',
            self::University => 'Perguruan Tinggi',
            self::Company => 'Industri',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
