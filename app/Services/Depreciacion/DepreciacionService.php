<?php

namespace App\Services\Depreciacion;

use App\Models\Asset;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Depreciación en línea recta, mensual, a partir de la fecha de compra (o
 * la fecha de alta si no hay fecha de compra). Los cálculos se hacen en
 * centavos enteros para que la depreciación acumulada llegue exactamente al
 * valor depreciable en el último mes, sin residuos de punto flotante.
 */
class DepreciacionService
{
    public const string LINEA_RECTA = 'linea_recta';

    /**
     * @return array{
     *     calculable: bool,
     *     motivo: ?string,
     *     metodo: string,
     *     moneda: string,
     *     valor_adquisicion: ?float,
     *     valor_residual: float,
     *     vida_util_meses: ?int,
     *     vida_util_heredada: bool,
     *     fecha_inicio: ?string,
     *     fecha_fin: ?string,
     *     depreciacion_mensual: ?float,
     *     meses_transcurridos: ?int,
     *     meses_restantes: ?int,
     *     depreciacion_acumulada: ?float,
     *     valor_en_libros: ?float,
     *     porcentaje_depreciado: ?float,
     *     serie: array<int, array{fecha: string, valor: float}>
     * }
     */
    public function calcular(Asset $asset, ?CarbonInterface $fecha = null): array
    {
        $valor = $asset->valor_adquisicion !== null ? (float) $asset->valor_adquisicion : null;
        $residual = $asset->valor_residual !== null ? (float) $asset->valor_residual : 0.0;
        $vida = $asset->vidaUtilEfectiva();
        $inicio = $asset->purchase_date ?? $asset->acquired_at;

        $base = [
            'calculable' => false,
            'motivo' => null,
            'metodo' => $asset->metodo_depreciacion ?: self::LINEA_RECTA,
            'moneda' => $asset->moneda ?: 'MXN',
            'valor_adquisicion' => $valor,
            'valor_residual' => $residual,
            'vida_util_meses' => $vida,
            'vida_util_heredada' => ! $asset->vida_util_meses && $vida !== null,
            'fecha_inicio' => $inicio?->toDateString(),
            'fecha_fin' => $inicio && $vida ? Carbon::parse($inicio->toDateString())->addMonthsNoOverflow($vida)->toDateString() : null,
            'depreciacion_mensual' => null,
            'meses_transcurridos' => null,
            'meses_restantes' => null,
            'depreciacion_acumulada' => null,
            'valor_en_libros' => $valor,
            'porcentaje_depreciado' => null,
            'serie' => [],
        ];

        if ($valor === null) {
            return [...$base, 'motivo' => 'Captura el valor de adquisición para calcular la depreciación.'];
        }

        if (! $vida) {
            return [...$base, 'motivo' => 'Captura la vida útil del activo (o de su tipo) para calcular la depreciación.'];
        }

        if (! $inicio) {
            return [...$base, 'motivo' => 'El activo no tiene fecha de compra ni de alta.'];
        }

        $calculo = $this->linearecta($valor, $residual, $vida, $inicio, $fecha ?? now());

        return [
            ...$base,
            'calculable' => true,
            'depreciacion_mensual' => $calculo['mensual'],
            'meses_transcurridos' => $calculo['meses'],
            'meses_restantes' => $vida - $calculo['meses'],
            'depreciacion_acumulada' => $calculo['acumulada'],
            'valor_en_libros' => $calculo['libros'],
            'porcentaje_depreciado' => $calculo['porcentaje'],
            'serie' => $this->serie($valor, $residual, $vida, $inicio),
        ];
    }

    /**
     * Cálculo puro de línea recta (sin depender del modelo).
     *
     * @return array{mensual: float, meses: int, acumulada: float, libros: float, porcentaje: float}
     */
    public function linearecta(float $valor, float $residual, int $vidaMeses, CarbonInterface $inicio, CarbonInterface $fecha): array
    {
        $valorCentavos = (int) round($valor * 100);
        $residualCentavos = min((int) round($residual * 100), $valorCentavos);
        $depreciable = max(0, $valorCentavos - $residualCentavos);

        $meses = $this->mesesCompletos($inicio, $fecha);
        $meses = max(0, min($vidaMeses, $meses));

        $acumuladaCentavos = $vidaMeses > 0 ? intdiv($depreciable * $meses, $vidaMeses) : 0;

        if ($meses >= $vidaMeses) {
            $acumuladaCentavos = $depreciable;
        }

        return [
            'mensual' => round($depreciable / max(1, $vidaMeses) / 100, 2),
            'meses' => $meses,
            'acumulada' => $acumuladaCentavos / 100,
            'libros' => ($valorCentavos - $acumuladaCentavos) / 100,
            'porcentaje' => $depreciable > 0 ? round($acumuladaCentavos / $depreciable * 100, 1) : 0.0,
        ];
    }

    /**
     * Puntos (fecha, valor en libros) para una gráfica sencilla: como
     * máximo ~25 puntos repartidos a lo largo de la vida útil.
     *
     * @return array<int, array{fecha: string, valor: float}>
     */
    public function serie(float $valor, float $residual, int $vidaMeses, CarbonInterface $inicio): array
    {
        $paso = max(1, (int) ceil($vidaMeses / 24));
        $inicio = Carbon::parse($inicio->toDateString());
        $puntos = [];

        for ($mes = 0; $mes <= $vidaMeses; $mes += $paso) {
            $fecha = $inicio->copy()->addMonthsNoOverflow($mes);
            $puntos[] = ['fecha' => $fecha->toDateString(), 'valor' => $this->linearecta($valor, $residual, $vidaMeses, $inicio, $fecha)['libros']];
        }

        if ($vidaMeses % $paso !== 0) {
            $fecha = $inicio->copy()->addMonthsNoOverflow($vidaMeses);
            $puntos[] = ['fecha' => $fecha->toDateString(), 'valor' => $this->linearecta($valor, $residual, $vidaMeses, $inicio, $fecha)['libros']];
        }

        return $puntos;
    }

    /** Meses completos transcurridos entre dos fechas (0 si $hasta es anterior). */
    public function mesesCompletos(CarbonInterface $desde, CarbonInterface $hasta): int
    {
        $desde = Carbon::parse($desde->toDateString());
        $hasta = Carbon::parse($hasta->toDateString());

        if ($hasta->lt($desde)) {
            return 0;
        }

        $meses = ($hasta->year - $desde->year) * 12 + ($hasta->month - $desde->month);

        // Si todavía no llega el "día de aniversario" del mes, ese mes no
        // está completo (considerando meses más cortos: 31-ene → 28-feb sí
        // cuenta como mes completo).
        $aniversario = $desde->copy()->addMonthsNoOverflow($meses);

        if ($aniversario->gt($hasta)) {
            $meses--;
        }

        return max(0, $meses);
    }
}
