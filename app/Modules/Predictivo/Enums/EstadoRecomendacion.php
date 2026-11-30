<?php

namespace App\Modules\Predictivo\Enums;

enum EstadoRecomendacion: string
{
    case Nueva = 'nueva';
    case Aceptada = 'aceptada';
    case Descartada = 'descartada';
    case Vencida = 'vencida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Nueva => 'Nueva',
            self::Aceptada => 'Aceptada',
            self::Descartada => 'Descartada',
            self::Vencida => 'Vencida',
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
            fn (self $estado): array => ['valor' => $estado->value, 'etiqueta' => $estado->etiqueta()],
            self::cases(),
        );
    }
}
