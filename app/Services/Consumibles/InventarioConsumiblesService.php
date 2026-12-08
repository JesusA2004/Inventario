<?php

namespace App\Services\Consumibles;

use App\Enums\MovimientoConsumibleTipo;
use App\Models\Almacen;
use App\Models\Consumible;
use App\Models\ConsumibleExistencia;
use App\Models\MovimientoConsumible;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Única puerta de entrada para modificar existencias de consumibles.
 *
 * Reglas:
 *  - Toda operación corre en una transacción y bloquea primero el renglón
 *    del consumible (serializa todos los movimientos de ese SKU) y luego la
 *    existencia del almacén (en orden de almacén para transferencias).
 *  - Nunca se permite existencia negativa.
 *  - Los movimientos son inmutables; las correcciones son ajustes con motivo.
 *  - Una clave de idempotencia repetida devuelve el movimiento original en
 *    vez de registrar uno nuevo (doble envío del formulario).
 *  - Las cantidades se manejan como cadenas decimales con bcmath (3
 *    decimales) para no acumular errores de punto flotante.
 */
class InventarioConsumiblesService
{
    private const int ESCALA = 3;

    /**
     * Entrada de mercancía (compra/recepción). Actualiza el costo promedio
     * ponderado cuando se indica costo unitario.
     *
     * @param  array{referencia?: ?string, motivo?: ?string}  $datos
     */
    public function entrada(
        Consumible $consumible,
        Almacen $almacen,
        string|float|int $cantidad,
        string|float|int|null $costoUnitario = null,
        array $datos = [],
        ?string $claveIdempotencia = null,
    ): MovimientoConsumible {
        $cantidad = $this->cantidadPositiva($cantidad);
        $costo = $costoUnitario !== null && $costoUnitario !== '' ? $this->decimal($costoUnitario, 4) : null;

        if ($costo !== null && bccomp($costo, '0', 4) < 0) {
            throw ValidationException::withMessages(['costo_unitario' => 'El costo unitario no puede ser negativo.']);
        }

        $this->validarAlmacen($consumible, $almacen, requiereActivo: true);

        return $this->idempotente($consumible, $claveIdempotencia, function (Consumible $producto) use ($almacen, $cantidad, $costo, $datos, $claveIdempotencia) {
            if (! $producto->activo) {
                throw ValidationException::withMessages(['consumible' => 'El consumible está inactivo; actívalo antes de registrar entradas.']);
            }

            $stockTotal = $this->stockTotal($producto);
            $promedioActual = $this->decimal($producto->costo_promedio ?? '0', 4);

            if ($costo !== null) {
                $nuevoStock = bcadd($stockTotal, $cantidad, self::ESCALA);
                $nuevoPromedio = bccomp($stockTotal, '0', self::ESCALA) <= 0
                    ? $costo
                    : $this->redondear(bcdiv(
                        bcadd(bcmul($stockTotal, $promedioActual, 8), bcmul($cantidad, $costo, 8), 8),
                        $nuevoStock,
                        8,
                    ), 4);

                $producto->forceFill(['costo_promedio' => $nuevoPromedio])->save();
            }

            return $this->aplicar($producto, $almacen, MovimientoConsumibleTipo::Entrada, $cantidad, [
                'costo_unitario' => $costo ?? $promedioActual,
                'referencia' => $datos['referencia'] ?? null,
                'motivo' => $datos['motivo'] ?? null,
                'clave_idempotencia' => $claveIdempotencia,
            ]);
        });
    }

    /**
     * Salida (consumo/entrega). Falla con error de validación si no hay
     * existencia suficiente en el almacén.
     *
     * @param  array{referencia?: ?string, motivo?: ?string, responsable_id?: ?int, department_id?: ?int}  $datos
     */
    public function salida(
        Consumible $consumible,
        Almacen $almacen,
        string|float|int $cantidad,
        array $datos = [],
        ?string $claveIdempotencia = null,
    ): MovimientoConsumible {
        $cantidad = $this->cantidadPositiva($cantidad);
        $this->validarAlmacen($consumible, $almacen);

        return $this->idempotente($consumible, $claveIdempotencia, function (Consumible $producto) use ($almacen, $cantidad, $datos, $claveIdempotencia) {
            return $this->aplicar($producto, $almacen, MovimientoConsumibleTipo::Salida, $cantidad, [
                'costo_unitario' => $this->decimal($producto->costo_promedio ?? '0', 4),
                'referencia' => $datos['referencia'] ?? null,
                'motivo' => $datos['motivo'] ?? null,
                'responsable_id' => $datos['responsable_id'] ?? null,
                'department_id' => $datos['department_id'] ?? null,
                'clave_idempotencia' => $claveIdempotencia,
            ]);
        });
    }

    /**
     * Ajuste manual con motivo obligatorio (merma, error de captura,
     * conteo físico...). $direccion: 'positivo' suma, 'negativo' resta.
     */
    public function ajuste(
        Consumible $consumible,
        Almacen $almacen,
        string|float|int $cantidad,
        string $direccion,
        ?string $motivo,
        ?string $claveIdempotencia = null,
    ): MovimientoConsumible {
        $cantidad = $this->cantidadPositiva($cantidad);
        $motivo = $this->motivoObligatorio($motivo);

        if (! in_array($direccion, ['positivo', 'negativo'], true)) {
            throw ValidationException::withMessages(['direccion' => 'Indica si el ajuste suma o resta existencias.']);
        }

        $this->validarAlmacen($consumible, $almacen);

        return $this->idempotente($consumible, $claveIdempotencia, function (Consumible $producto) use ($almacen, $cantidad, $direccion, $motivo, $claveIdempotencia) {
            return $this->aplicar(
                $producto,
                $almacen,
                $direccion === 'positivo' ? MovimientoConsumibleTipo::AjustePositivo : MovimientoConsumibleTipo::AjusteNegativo,
                $cantidad,
                [
                    'costo_unitario' => $this->decimal($producto->costo_promedio ?? '0', 4),
                    'motivo' => $motivo,
                    'clave_idempotencia' => $claveIdempotencia,
                ],
            );
        });
    }

    /**
     * Ajuste a partir de un conteo físico: registra la diferencia entre lo
     * contado y la existencia del sistema (calculada ya con el bloqueo
     * tomado, para no ajustar contra un saldo viejo).
     */
    public function ajustarAConteo(
        Consumible $consumible,
        Almacen $almacen,
        string|float|int $conteo,
        ?string $motivo,
        ?string $claveIdempotencia = null,
    ): MovimientoConsumible {
        $conteo = $this->decimal($conteo, self::ESCALA);

        if (bccomp($conteo, '0', self::ESCALA) < 0) {
            throw ValidationException::withMessages(['conteo' => 'El conteo físico no puede ser negativo.']);
        }

        $motivo = $this->motivoObligatorio($motivo);
        $this->validarAlmacen($consumible, $almacen);

        return $this->idempotente($consumible, $claveIdempotencia, function (Consumible $producto) use ($almacen, $conteo, $motivo, $claveIdempotencia) {
            $existencia = $this->existenciaBloqueada($producto->id, $almacen->id);
            $diferencia = bcsub($conteo, $this->decimal($existencia->cantidad, self::ESCALA), self::ESCALA);

            if (bccomp($diferencia, '0', self::ESCALA) === 0) {
                throw ValidationException::withMessages(['conteo' => 'El conteo coincide con la existencia del sistema; no hay nada que ajustar.']);
            }

            $positivo = bccomp($diferencia, '0', self::ESCALA) > 0;

            return $this->aplicar(
                $producto,
                $almacen,
                $positivo ? MovimientoConsumibleTipo::AjustePositivo : MovimientoConsumibleTipo::AjusteNegativo,
                $positivo ? $diferencia : bcmul($diferencia, '-1', self::ESCALA),
                [
                    'costo_unitario' => $this->decimal($producto->costo_promedio ?? '0', 4),
                    'motivo' => $motivo,
                    'clave_idempotencia' => $claveIdempotencia,
                ],
            );
        });
    }

    /**
     * Transferencia entre almacenes de la misma empresa: dos movimientos
     * (salida del origen y entrada al destino) con el mismo UUID, atómicos.
     *
     * @param  array{referencia?: ?string, motivo?: ?string}  $datos
     * @return array{salida: MovimientoConsumible, entrada: MovimientoConsumible}
     */
    public function transferir(
        Consumible $consumible,
        Almacen $origen,
        Almacen $destino,
        string|float|int $cantidad,
        array $datos = [],
        ?string $claveIdempotencia = null,
    ): array {
        $cantidad = $this->cantidadPositiva($cantidad);

        if ($origen->id === $destino->id) {
            throw ValidationException::withMessages(['almacen_destino_id' => 'El almacén destino debe ser distinto del origen.']);
        }

        $this->validarAlmacen($consumible, $origen, campo: 'almacen_id');
        $this->validarAlmacen($consumible, $destino, requiereActivo: true, campo: 'almacen_destino_id');

        if ($claveIdempotencia && ($previa = MovimientoConsumible::query()->where('clave_idempotencia', $claveIdempotencia)->first())) {
            return $this->parTransferencia($previa);
        }

        try {
            return DB::transaction(function () use ($consumible, $origen, $destino, $cantidad, $datos, $claveIdempotencia) {
                $producto = $this->bloquearConsumible($consumible);

                if ($claveIdempotencia && ($previa = MovimientoConsumible::query()->where('clave_idempotencia', $claveIdempotencia)->first())) {
                    return $this->parTransferencia($previa);
                }

                // Orden fijo de bloqueo por id de almacén para evitar interbloqueos.
                foreach (collect([$origen->id, $destino->id])->sort() as $almacenId) {
                    $this->existenciaBloqueada($producto->id, $almacenId);
                }

                $uuid = (string) Str::uuid();
                $costo = $this->decimal($producto->costo_promedio ?? '0', 4);
                $comunes = [
                    'costo_unitario' => $costo,
                    'referencia' => $datos['referencia'] ?? null,
                    'motivo' => $datos['motivo'] ?? null,
                    'transferencia_uuid' => $uuid,
                ];

                $salida = $this->aplicar($producto, $origen, MovimientoConsumibleTipo::TransferenciaSalida, $cantidad, [
                    ...$comunes,
                    'clave_idempotencia' => $claveIdempotencia,
                ], campoError: 'cantidad');

                $entrada = $this->aplicar($producto, $destino, MovimientoConsumibleTipo::TransferenciaEntrada, $cantidad, [
                    ...$comunes,
                    'clave_idempotencia' => $claveIdempotencia ? $claveIdempotencia.':entrada' : null,
                ]);

                return ['salida' => $salida, 'entrada' => $entrada];
            });
        } catch (UniqueConstraintViolationException $e) {
            $previa = $claveIdempotencia ? MovimientoConsumible::query()->where('clave_idempotencia', $claveIdempotencia)->first() : null;

            if (! $previa) {
                throw $e;
            }

            return $this->parTransferencia($previa);
        }
    }

    /**
     * Kárdex del consumible, del más reciente al más antiguo.
     *
     * @return Builder<MovimientoConsumible>
     */
    public function kardex(Consumible $consumible, ?int $almacenId = null): Builder
    {
        return MovimientoConsumible::query()
            ->where('consumible_id', $consumible->id)
            ->when($almacenId, fn (Builder $query, int $id) => $query->where('almacen_id', $id))
            ->with(['almacen:id,nombre,clave', 'user:id,name', 'responsable:id,full_name', 'department:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * @param  numeric-string  $cantidad
     * @param  array<string, mixed>  $atributos
     */
    private function aplicar(
        Consumible $producto,
        Almacen $almacen,
        MovimientoConsumibleTipo $tipo,
        string $cantidad,
        array $atributos,
        string $campoError = 'cantidad',
    ): MovimientoConsumible {
        $existencia = $this->existenciaBloqueada($producto->id, $almacen->id);
        $saldoAnterior = $this->decimal($existencia->cantidad, self::ESCALA);
        $saldo = $tipo->signo() > 0
            ? bcadd($saldoAnterior, $cantidad, self::ESCALA)
            : bcsub($saldoAnterior, $cantidad, self::ESCALA);

        if (bccomp($saldo, '0', self::ESCALA) < 0) {
            throw ValidationException::withMessages([
                $campoError => sprintf(
                    'Existencia insuficiente en %s: hay %s %s disponibles y se intentan retirar %s.',
                    $almacen->nombre,
                    $this->formatear($saldoAnterior),
                    $producto->unidadLabel(),
                    $this->formatear($cantidad),
                ),
            ]);
        }

        $existencia->forceFill(['cantidad' => $saldo])->save();

        return MovimientoConsumible::query()->create([
            'consumible_id' => $producto->id,
            'almacen_id' => $almacen->id,
            'tipo' => $tipo,
            'cantidad' => $cantidad,
            'saldo_resultante' => $saldo,
            'user_id' => Auth::id(),
            ...$atributos,
        ]);
    }

    /**
     * Corre la operación en una transacción con el consumible bloqueado. Si
     * la clave de idempotencia ya se usó (antes o mientras se esperaba el
     * bloqueo), devuelve el movimiento original sin registrar otro.
     *
     * @param  callable(Consumible): MovimientoConsumible  $operacion
     */
    private function idempotente(Consumible $consumible, ?string $clave, callable $operacion): MovimientoConsumible
    {
        if ($clave && ($previo = MovimientoConsumible::query()->where('clave_idempotencia', $clave)->first())) {
            return $previo;
        }

        try {
            return DB::transaction(function () use ($consumible, $clave, $operacion) {
                $producto = $this->bloquearConsumible($consumible);

                if ($clave && ($previo = MovimientoConsumible::query()->where('clave_idempotencia', $clave)->first())) {
                    return $previo;
                }

                return $operacion($producto);
            });
        } catch (UniqueConstraintViolationException $e) {
            $previo = $clave ? MovimientoConsumible::query()->where('clave_idempotencia', $clave)->first() : null;

            if (! $previo) {
                throw $e;
            }

            return $previo;
        }
    }

    /**
     * @return array{salida: MovimientoConsumible, entrada: MovimientoConsumible}
     */
    private function parTransferencia(MovimientoConsumible $movimiento): array
    {
        $par = MovimientoConsumible::query()
            ->where('transferencia_uuid', $movimiento->transferencia_uuid)
            ->get()
            ->keyBy(fn (MovimientoConsumible $m) => $m->tipo->value);

        return [
            'salida' => $par[MovimientoConsumibleTipo::TransferenciaSalida->value] ?? $movimiento,
            'entrada' => $par[MovimientoConsumibleTipo::TransferenciaEntrada->value] ?? $movimiento,
        ];
    }

    private function bloquearConsumible(Consumible $consumible): Consumible
    {
        return Consumible::query()->lockForUpdate()->findOrFail($consumible->id);
    }

    private function existenciaBloqueada(int $consumibleId, int $almacenId): ConsumibleExistencia
    {
        ConsumibleExistencia::query()->insertOrIgnore([
            'consumible_id' => $consumibleId,
            'almacen_id' => $almacenId,
            'cantidad' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ConsumibleExistencia::query()
            ->where('consumible_id', $consumibleId)
            ->where('almacen_id', $almacenId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * @return numeric-string
     */
    private function stockTotal(Consumible $consumible): string
    {
        $suma = ConsumibleExistencia::query()->where('consumible_id', $consumible->id)->sum('cantidad');

        return $this->decimal($suma, self::ESCALA);
    }

    private function validarAlmacen(Consumible $consumible, Almacen $almacen, bool $requiereActivo = false, string $campo = 'almacen_id'): void
    {
        if ($almacen->company_id !== $consumible->company_id) {
            throw ValidationException::withMessages([$campo => 'El almacén no pertenece a la empresa del consumible.']);
        }

        if ($requiereActivo && ! $almacen->activo) {
            throw ValidationException::withMessages([$campo => 'El almacén está inactivo.']);
        }
    }

    /**
     * @return numeric-string
     */
    private function cantidadPositiva(string|float|int $cantidad): string
    {
        if (! is_numeric($cantidad)) {
            throw ValidationException::withMessages(['cantidad' => 'La cantidad debe ser un número.']);
        }

        $valor = $this->decimal($cantidad, self::ESCALA);

        if (bccomp($valor, '0', self::ESCALA) <= 0) {
            throw ValidationException::withMessages(['cantidad' => 'La cantidad debe ser mayor a cero.']);
        }

        return $valor;
    }

    private function motivoObligatorio(?string $motivo): string
    {
        $motivo = trim((string) $motivo);

        if (mb_strlen($motivo) < 5) {
            throw ValidationException::withMessages(['motivo' => 'Explica el motivo del ajuste (mínimo 5 caracteres).']);
        }

        return $motivo;
    }

    /**
     * Normaliza cualquier número a cadena decimal con la escala dada (redondeo half-up).
     *
     * @return numeric-string
     */
    private function decimal(string|float|int|null $valor, int $escala): string
    {
        $texto = is_float($valor) ? sprintf('%.'.($escala + 2).'F', $valor) : trim((string) ($valor ?? '0'));

        if (! is_numeric($texto)) {
            $texto = '0';
        }

        return $this->redondear($texto, $escala);
    }

    /**
     * @param  numeric-string  $numero
     * @return numeric-string
     */
    private function redondear(string $numero, int $escala): string
    {
        // 0.0005 para escala 3: medio dígito más allá de la escala.
        $ajuste = bcdiv('5', bcpow('10', (string) ($escala + 1)), $escala + 1);

        return str_starts_with($numero, '-')
            ? bcsub($numero, $ajuste, $escala)
            : bcadd($numero, $ajuste, $escala);
    }

    /**
     * @param  numeric-string  $cantidad
     */
    private function formatear(string $cantidad): string
    {
        return rtrim(rtrim(number_format((float) $cantidad, self::ESCALA, '.', ','), '0'), '.');
    }
}
