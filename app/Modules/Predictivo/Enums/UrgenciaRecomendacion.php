<?php

namespace App\Modules\Predictivo\Enums;

enum UrgenciaRecomendacion: string
{
    case Alta = 'alta';
    case Media = 'media';
    case Baja = 'baja';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Alta => 'Alta',
            self::Media => 'Media',
            self::Baja => 'Baja',
        };
    }

    /**
     * Higher number, more urgent: used to sort the list.
     */
    public function peso(): int
    {
        return match ($this) {
            self::Alta => 3,
            self::Media => 2,
            self::Baja => 1,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return array<int, array{valor: string, etiqueta: string}>
     */
    public static function opciones(): array
    {
        return array_map(
            fn (self $urgencia): array => ['valor' => $urgencia->value, 'etiqueta' => $urgencia->etiqueta()],
            self::cases(),
        );
    }
}
