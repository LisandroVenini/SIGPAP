<?php

namespace App\Modules\Predictivo\Enums;

enum TipoRecomendacion: string
{
    case ReordenarCola = 'reordenar_cola';
    case PedirInsumo = 'pedir_insumo';
    case VeredictoPedido = 'veredicto_pedido';

    public function etiqueta(): string
    {
        return match ($this) {
            self::ReordenarCola => 'Reordenar la cola',
            self::PedirInsumo => 'Pedir insumo',
            self::VeredictoPedido => 'Pedido urgente',
        };
    }

    /**
     * Permission that lets a user apply or discard this kind of recommendation.
     */
    public function permisoParaDecidir(): string
    {
        return match ($this) {
            self::ReordenarCola => 'produccion.gestionar',
            self::PedirInsumo => 'compras.gestionar',
            self::VeredictoPedido => 'predictivo.simular',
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
            fn (self $tipo): array => ['valor' => $tipo->value, 'etiqueta' => $tipo->etiqueta()],
            self::cases(),
        );
    }
}
