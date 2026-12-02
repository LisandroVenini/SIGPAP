<?php

namespace Tests\Unit\Modules\Produccion;

use App\Modules\Produccion\Services\ParserDeCalendario;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ParserDeCalendarioTest extends TestCase
{
    /**
     * @return array<string, array{string, int|null}>
     */
    public static function horas(): array
    {
        return [
            'medianoche' => ['00:00', 0],
            'hora de un dígito' => ['8:00', 480],
            'mediodía' => ['12:30', 750],
            'último minuto del día' => ['23:59', 1439],
            'hora 24 fuera de rango' => ['24:00', null],
            'minuto 60 fuera de rango' => ['08:60', null],
            'sin dos puntos' => ['0800', null],
            'minutos de un dígito' => ['08:5', null],
            'texto libre' => ['ocho', null],
            'vacío' => ['', null],
        ];
    }

    #[DataProvider('horas')]
    public function test_minutos_convierte_una_hora_valida_y_rechaza_el_resto(string $hora, ?int $esperado): void
    {
        // Arrange
        $parser = new ParserDeCalendario;

        // Act
        $minutos = $parser->minutos($hora);

        // Assert
        $this->assertSame($esperado, $minutos);
    }

    public function test_interpretar_convierte_cada_dia_y_completa_los_dias_ausentes_como_cerrados(): void
    {
        // Arrange
        $parser = new ParserDeCalendario;
        $crudo = json_encode([
            '1' => [['08:00', '12:00'], ['16:00', '20:00']],
            '6' => [['08:00', '12:00']],
        ]);

        // Act
        $calendario = $parser->interpretar((string) $crudo);

        // Assert
        $this->assertSame([
            1 => [[480, 720], [960, 1200]],
            2 => [],
            3 => [],
            4 => [],
            5 => [],
            6 => [[480, 720]],
            7 => [],
        ], $calendario);
    }

    public function test_interpretar_ordena_los_intervalos_de_cada_dia_por_su_inicio(): void
    {
        // Arrange
        $parser = new ParserDeCalendario;
        $crudo = json_encode(['2' => [['16:00', '20:00'], ['08:00', '12:00']]]);

        // Act
        $calendario = $parser->interpretar((string) $crudo);

        // Assert
        $this->assertSame([[480, 720], [960, 1200]], $calendario[2]);
    }

    public function test_interpretar_acepta_un_intervalo_de_un_solo_minuto(): void
    {
        // Arrange
        $parser = new ParserDeCalendario;
        $crudo = json_encode(['3' => [['08:00', '08:01']]]);

        // Act
        $calendario = $parser->interpretar((string) $crudo);

        // Assert
        $this->assertSame([[480, 481]], $calendario[3]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function calendariosInvalidos(): array
    {
        return [
            'json inválido' => ['{no es json'],
            'json escalar' => ['"lunes"'],
            'día que no es lista' => ['{"1": "08:00-12:00"}'],
            'intervalo que no es lista' => ['{"1": ["08:00"]}'],
            'intervalo con un extremo' => ['{"1": [["08:00"]]}'],
            'intervalo con tres extremos' => ['{"1": [["08:00", "10:00", "12:00"]]}'],
            'fin igual al inicio' => ['{"1": [["08:00", "08:00"]]}'],
            'fin anterior al inicio' => ['{"1": [["12:00", "08:00"]]}'],
            'hora inválida' => ['{"1": [["08:00", "25:00"]]}'],
        ];
    }

    #[DataProvider('calendariosInvalidos')]
    public function test_interpretar_devuelve_null_ante_un_calendario_invalido(string $crudo): void
    {
        // Arrange
        $parser = new ParserDeCalendario;

        // Act
        $calendario = $parser->interpretar($crudo);

        // Assert
        $this->assertNull($calendario);
    }
}
