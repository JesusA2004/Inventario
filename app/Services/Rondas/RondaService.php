<?php

namespace App\Services\Rondas;

use App\Enums\AssetStatus;
use App\Enums\MovementType;
use App\Enums\RondaActivoEstado;
use App\Enums\RondaCondicion;
use App\Enums\RondaEscaneoResultado;
use App\Enums\RondaEstado;
use App\Enums\RondaRecurrencia;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Ronda;
use App\Models\RondaActivo;
use App\Models\RondaEscaneo;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Ciclo de vida de una ronda de escaneo: alta con la foto de activos
 * esperados, lecturas (idempotentes), marcas manuales, cierre, cancelación,
 * vencimiento y generación de la siguiente ronda de una serie.
 */
class RondaService
{
    /**
     * Activos que entran al alcance de una ronda: en inventario, no dados de
     * baja, de la empresa y sucursal (y opcionalmente área y tipos).
     *
     * @param  list<int>  $assetTypeIds
     * @return Builder<Asset>
     */
    public function consultaEsperados(int $companyId, int $branchId, ?int $departmentId = null, array $assetTypeIds = []): Builder
    {
        return Asset::query()
            ->where('assets.company_id', $companyId)
            ->where('assets.branch_id', $branchId)
            ->when($departmentId, fn (Builder $query, int $id) => $query->where('assets.department_id', $id))
            ->when($assetTypeIds !== [], fn (Builder $query) => $query->whereIn('assets.asset_type_id', $assetTypeIds))
            ->where('assets.in_inventory', true)
            ->where('assets.status', '!=', AssetStatus::Baja->value);
    }

    /**
     * @param  array{nombre?: string|null, company_id: int, branch_id: int, department_id?: int|null, responsable_id: int, programada_para: string, hora_inicio_programada?: string|null, fecha_limite?: string|null, recurrencia?: string|null, asset_type_ids?: list<int>|null, notas?: string|null}  $datos
     */
    public function crear(array $datos, ?User $creador, ?int $rondaOrigenId = null): Ronda
    {
        $assetTypeIds = array_map('intval', $datos['asset_type_ids'] ?? []);
        $departmentId = isset($datos['department_id']) ? (int) $datos['department_id'] : null;
        $programada = CarbonImmutable::parse($datos['programada_para'])->startOfDay();

        return DB::transaction(function () use ($datos, $creador, $rondaOrigenId, $assetTypeIds, $departmentId, $programada) {
            $nombre = trim((string) ($datos['nombre'] ?? ''));

            if ($nombre === '') {
                $sucursal = Branch::query()->whereKey($datos['branch_id'])->value('name');
                $nombre = 'Ronda '.$sucursal.' — '.self::fechaCorta($programada);
            }

            $ronda = Ronda::create([
                'nombre' => $nombre,
                'company_id' => (int) $datos['company_id'],
                'branch_id' => (int) $datos['branch_id'],
                'department_id' => $departmentId,
                'responsable_id' => (int) $datos['responsable_id'],
                'programada_para' => $programada->toDateString(),
                'hora_inicio_programada' => $datos['hora_inicio_programada'] ?? null,
                'fecha_limite' => $datos['fecha_limite'] ?? null,
                'estado' => RondaEstado::Programada,
                'recurrencia' => RondaRecurrencia::tryFrom((string) ($datos['recurrencia'] ?? '')) ?? RondaRecurrencia::Ninguna,
                'ronda_origen_id' => $rondaOrigenId,
                'alcance' => ['asset_type_ids' => $assetTypeIds],
                'notas' => $datos['notas'] ?? null,
                'created_by' => $creador?->id,
            ]);

            $this->tomarFotoDeEsperados($ronda, $assetTypeIds);

            return $ronda;
        });
    }

    /**
     * Copia (en bloque) los activos esperados al momento de crear la ronda.
     * Cambios posteriores en el inventario no alteran lo que se va a revisar.
     *
     * @param  list<int>  $assetTypeIds
     */
    private function tomarFotoDeEsperados(Ronda $ronda, array $assetTypeIds): void
    {
        $now = now();

        $this->consultaEsperados($ronda->company_id, $ronda->branch_id, $ronda->department_id, $assetTypeIds)
            ->orderBy('id')
            ->select('id')
            ->chunk(500, function ($assets) use ($ronda, $now) {
                DB::table('ronda_activos')->insert($assets->map(fn (Asset $asset) => [
                    'ronda_id' => $ronda->id,
                    'asset_id' => $asset->id,
                    'esperado' => true,
                    'estado' => RondaActivoEstado::Pendiente->value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            });

        $this->recalcularTotales($ronda);
    }

    public function iniciar(Ronda $ronda): Ronda
    {
        return DB::transaction(function () use ($ronda) {
            /** @var Ronda $bloqueada */
            $bloqueada = Ronda::query()->lockForUpdate()->findOrFail($ronda->id);

            if (! $bloqueada->estado->estaAbierta()) {
                throw new RuntimeException("La ronda {$bloqueada->folio} ya está {$this->estadoEnMinusculas($bloqueada)}.");
            }

            $this->marcarIniciada($bloqueada);

            return $bloqueada;
        });
    }

    private function marcarIniciada(Ronda $ronda): void
    {
        $ronda->iniciada_en ??= now();

        // Una ronda vencida se puede ejecutar tarde, pero conserva su estado.
        if ($ronda->estado === RondaEstado::Programada) {
            $ronda->estado = RondaEstado::EnCurso;
        }

        $ronda->save();
    }

    /**
     * Registra una lectura. Es idempotente: leer de nuevo un activo ya
     * registrado devuelve "duplicado" sin error ni cambios. Toda lectura,
     * válida o no, queda en la bitácora con el usuario que la hizo.
     */
    public function registrarEscaneo(
        Ronda $ronda,
        User $user,
        string $valorLeido,
        ContextoEscaneo $contexto = new ContextoEscaneo,
        ?RondaCondicion $condicion = null,
        ?string $comentario = null,
    ): ResultadoEscaneo {
        $valor = LecturaQr::normalizar($valorLeido);

        return DB::transaction(function () use ($ronda, $user, $valor, $contexto, $condicion, $comentario) {
            // Serializa las lecturas de la misma ronda (varios dispositivos o reintentos de red).
            /** @var Ronda $ronda */
            $ronda = Ronda::query()->lockForUpdate()->findOrFail($ronda->id);

            if (! $ronda->estado->estaAbierta()) {
                $escaneo = $this->bitacora($ronda, $user, $valor, RondaEscaneoResultado::RondaCerrada, $contexto);

                return new ResultadoEscaneo(
                    RondaEscaneoResultado::RondaCerrada,
                    "La ronda ya está {$this->estadoEnMinusculas($ronda)}. No se registró la lectura.",
                    $ronda,
                    $escaneo,
                );
            }

            $asset = $this->resolverActivo($valor);

            if (! $asset) {
                $escaneo = $this->bitacora($ronda, $user, $valor, RondaEscaneoResultado::NoReconocido, $contexto);

                return new ResultadoEscaneo(
                    RondaEscaneoResultado::NoReconocido,
                    'El código leído no corresponde a ningún activo registrado.',
                    $ronda,
                    $escaneo,
                );
            }

            $this->marcarIniciada($ronda);

            /** @var RondaActivo|null $activo */
            $activo = RondaActivo::query()
                ->where('ronda_id', $ronda->id)
                ->where('asset_id', $asset->id)
                ->lockForUpdate()
                ->first();

            // Un activo marcado antes como no localizado que sí aparece se verifica normalmente.
            if ($activo && ! in_array($activo->estado, [RondaActivoEstado::Pendiente, RondaActivoEstado::NoLocalizado], true)) {
                $escaneo = $this->bitacora($ronda, $user, $valor, RondaEscaneoResultado::Duplicado, $contexto, $asset->id);
                $activo->loadMissing('escaneadoPor:id,name');
                $hora = $activo->escaneado_en?->format('H:i');
                $quien = $activo->escaneadoPor?->name;

                return new ResultadoEscaneo(
                    RondaEscaneoResultado::Duplicado,
                    "{$asset->internal_code} ya estaba registrado".($hora ? " a las {$hora}" : '').($quien ? " por {$quien}" : '').'.',
                    $ronda,
                    $escaneo,
                    $asset,
                    $activo,
                );
            }

            $esperado = $activo !== null;
            $activo ??= new RondaActivo(['ronda_id' => $ronda->id, 'asset_id' => $asset->id, 'esperado' => false]);

            $activo->fill([
                'estado' => $esperado
                    ? ($condicion === RondaCondicion::Danado ? RondaActivoEstado::ConIncidencia : RondaActivoEstado::Verificado)
                    : RondaActivoEstado::FueraDeRuta,
                'condicion' => $condicion,
                'comentario' => $comentario !== null && trim($comentario) !== '' ? mb_substr(trim($comentario), 0, 1000) : null,
                'escaneado_en' => now(),
                'escaneado_por' => $user->id,
                'lat' => $contexto->lat,
                'lng' => $contexto->lng,
                'precision_m' => $contexto->precisionM,
            ])->save();

            $resultado = $esperado ? RondaEscaneoResultado::Verificado : RondaEscaneoResultado::FueraDeRuta;
            $escaneo = $this->bitacora($ronda, $user, $valor, $resultado, $contexto, $asset->id);

            $this->registrarRevisionEnActivo($asset, $ronda, $user, $esperado);
            $this->recalcularTotales($ronda);

            $mensaje = $esperado
                ? "{$asset->internal_code} verificado."
                : "{$asset->internal_code} no estaba en esta ronda. Se registró como fuera de ruta.";

            return new ResultadoEscaneo($resultado, $mensaje, $ronda, $escaneo, $asset, $activo);
        });
    }

    /**
     * Ajusta la condición observada después de una lectura (paso opcional).
     */
    public function actualizarCondicion(Ronda $ronda, RondaActivo $activo, RondaCondicion $condicion, ?string $comentario): RondaActivo
    {
        $this->asegurarPertenencia($ronda, $activo);
        $this->asegurarAbierta($ronda);

        if ($activo->escaneado_en === null || in_array($activo->estado, [RondaActivoEstado::Pendiente, RondaActivoEstado::NoLocalizado], true)) {
            throw new InvalidArgumentException('Solo se puede indicar la condición de un activo ya registrado.');
        }

        return DB::transaction(function () use ($ronda, $activo, $condicion, $comentario) {
            $activo->condicion = $condicion;
            $activo->comentario = $comentario !== null && trim($comentario) !== '' ? mb_substr(trim($comentario), 0, 1000) : $activo->comentario;

            if ($activo->esperado) {
                $activo->estado = $condicion === RondaCondicion::Danado
                    ? RondaActivoEstado::ConIncidencia
                    : ($activo->estado === RondaActivoEstado::ConIncidencia ? RondaActivoEstado::Verificado : $activo->estado);
            }

            $activo->save();
            $this->recalcularTotales($ronda);

            return $activo;
        });
    }

    /**
     * Marca manualmente un activo esperado como no localizado o con
     * incidencia (con comentario obligatorio para la incidencia).
     */
    public function marcarManual(
        Ronda $ronda,
        RondaActivo $activo,
        User $user,
        RondaActivoEstado $estado,
        ?string $comentario,
        ContextoEscaneo $contexto = new ContextoEscaneo,
    ): RondaActivo {
        $this->asegurarPertenencia($ronda, $activo);

        if (! in_array($estado, [RondaActivoEstado::NoLocalizado, RondaActivoEstado::ConIncidencia], true)) {
            throw new InvalidArgumentException('Solo se puede marcar manualmente como no localizado o con incidencia.');
        }

        if ($estado === RondaActivoEstado::NoLocalizado && ! $activo->esperado) {
            throw new InvalidArgumentException('Un activo fuera de ruta ya fue localizado; no se puede marcar como no localizado.');
        }

        return DB::transaction(function () use ($ronda, $activo, $user, $estado, $comentario, $contexto) {
            /** @var Ronda $ronda */
            $ronda = Ronda::query()->lockForUpdate()->findOrFail($ronda->id);
            $this->asegurarAbierta($ronda);
            $this->marcarIniciada($ronda);

            $activo->fill([
                'estado' => $estado,
                'comentario' => $comentario !== null && trim($comentario) !== '' ? mb_substr(trim($comentario), 0, 1000) : null,
                'escaneado_en' => now(),
                'escaneado_por' => $user->id,
                'lat' => $contexto->lat ?? $activo->lat,
                'lng' => $contexto->lng ?? $activo->lng,
                'precision_m' => $contexto->precisionM ?? $activo->precision_m,
            ])->save();

            $this->bitacora(
                $ronda,
                $user,
                null,
                $estado === RondaActivoEstado::NoLocalizado ? RondaEscaneoResultado::MarcadoNoLocalizado : RondaEscaneoResultado::MarcadoIncidencia,
                new ContextoEscaneo($contexto->lat, $contexto->lng, $contexto->precisionM, $contexto->userAgent, $contexto->ip, RondaEscaneo::ORIGEN_MANUAL),
                $activo->asset_id,
            );

            $this->recalcularTotales($ronda);

            return $activo;
        });
    }

    /**
     * Cierra la ronda: los pendientes pasan a no localizados y, si la ronda
     * es recurrente, se programa la siguiente de la serie.
     *
     * @return array{0: Ronda, 1: Ronda|null}
     */
    public function completar(Ronda $ronda, ?User $user = null): array
    {
        return DB::transaction(function () use ($ronda) {
            /** @var Ronda $ronda */
            $ronda = Ronda::query()->lockForUpdate()->findOrFail($ronda->id);
            $this->asegurarAbierta($ronda);

            $ronda->activos()
                ->where('esperado', true)
                ->where('estado', RondaActivoEstado::Pendiente->value)
                ->update([
                    'estado' => RondaActivoEstado::NoLocalizado->value,
                    'updated_at' => now(),
                ]);

            $ronda->iniciada_en ??= now();
            $ronda->estado = RondaEstado::Completada;
            $ronda->completada_en = now();
            $ronda->save();

            $this->recalcularTotales($ronda);

            return [$ronda, $this->programarSiguiente($ronda)];
        });
    }

    /**
     * @return array{0: Ronda, 1: Ronda|null}
     */
    public function cancelar(Ronda $ronda, string $motivo, bool $continuarSerie = true): array
    {
        return DB::transaction(function () use ($ronda, $motivo, $continuarSerie) {
            /** @var Ronda $ronda */
            $ronda = Ronda::query()->lockForUpdate()->findOrFail($ronda->id);
            $this->asegurarAbierta($ronda);

            $ronda->estado = RondaEstado::Cancelada;
            $ronda->cancelada_en = now();
            $ronda->motivo_cancelacion = mb_substr(trim($motivo), 0, 500);
            $ronda->save();

            return [$ronda, $continuarSerie ? $this->programarSiguiente($ronda) : null];
        });
    }

    /**
     * Marca como vencidas las rondas abiertas cuyo plazo ya pasó (fecha
     * límite o, si no tiene, el día programado). Devuelve cuántas marcó.
     */
    public function marcarVencidas(?CarbonImmutable $hoy = null): int
    {
        $hoy = ($hoy ?? CarbonImmutable::today())->toDateString();
        $total = 0;

        Ronda::query()
            ->whereIn('estado', [RondaEstado::Programada->value, RondaEstado::EnCurso->value])
            ->where(function (Builder $query) use ($hoy) {
                $query->where(fn (Builder $q) => $q->whereNotNull('fecha_limite')->whereDate('fecha_limite', '<', $hoy))
                    ->orWhere(fn (Builder $q) => $q->whereNull('fecha_limite')->whereDate('programada_para', '<', $hoy));
            })
            ->orderBy('id')
            ->pluck('id')
            ->each(function ($id) use (&$total) {
                DB::transaction(function () use ($id, &$total) {
                    /** @var Ronda|null $ronda */
                    $ronda = Ronda::query()->lockForUpdate()->find((int) $id);

                    if (! $ronda || ! in_array($ronda->estado, [RondaEstado::Programada, RondaEstado::EnCurso], true)) {
                        return;
                    }

                    $ronda->estado = RondaEstado::Vencida;
                    $ronda->save();
                    $total++;

                    // La serie continúa aunque una ronda se haya vencido.
                    $this->programarSiguiente($ronda);
                });
            });

        return $total;
    }

    /**
     * Crea la siguiente ronda de la serie con el mismo alcance y responsable.
     * Es segura ante llamadas repetidas: si la serie ya tiene una ronda
     * posterior, no se crea otra.
     */
    public function programarSiguiente(Ronda $ronda): ?Ronda
    {
        if (! $ronda->recurrencia->repite()) {
            return null;
        }

        $serieId = $ronda->serieId();

        $yaExiste = Ronda::query()
            ->where(fn (Builder $q) => $q->where('id', $serieId)->orWhere('ronda_origen_id', $serieId))
            ->whereDate('programada_para', '>', $ronda->programada_para->toDateString())
            ->exists();

        if ($yaExiste) {
            return null;
        }

        $actual = CarbonImmutable::parse($ronda->programada_para->toDateString());
        $hoy = CarbonImmutable::today();
        $siguiente = $ronda->recurrencia->siguiente($actual);

        // Si la serie se atrasó, se salta a la próxima fecha vigente para no
        // generar rondas que nacen vencidas.
        while ($siguiente->lessThan($hoy)) {
            $siguiente = $ronda->recurrencia->siguiente($siguiente);
        }

        $holgura = $ronda->fecha_limite ? (int) $actual->diffInDays(CarbonImmutable::parse($ronda->fecha_limite->toDateString())) : null;

        /** @var list<int> $tipos */
        $tipos = array_map('intval', $ronda->alcance['asset_type_ids'] ?? []);

        return $this->crear([
            'nombre' => $this->nombreSiguiente($ronda, $siguiente),
            'company_id' => $ronda->company_id,
            'branch_id' => $ronda->branch_id,
            'department_id' => $ronda->department_id,
            'responsable_id' => $ronda->responsable_id,
            'programada_para' => $siguiente->toDateString(),
            'hora_inicio_programada' => $ronda->hora_inicio_programada,
            'fecha_limite' => $holgura !== null ? $siguiente->addDays($holgura)->toDateString() : null,
            'recurrencia' => $ronda->recurrencia->value,
            'asset_type_ids' => $tipos,
            'notas' => $ronda->notas,
        ], null, $serieId);
    }

    private function nombreSiguiente(Ronda $ronda, CarbonImmutable $fecha): string
    {
        // Si el nombre terminaba con la fecha generada automáticamente, se actualiza.
        $base = preg_replace('/ — \d{2} \S+ \d{4}$/u', '', $ronda->nombre) ?? $ronda->nombre;

        return $base.' — '.self::fechaCorta($fecha);
    }

    /**
     * Fecha corta en español independiente del locale de la app (08 dic 2026).
     */
    public static function fechaCorta(CarbonImmutable $fecha): string
    {
        $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

        return $fecha->format('d').' '.$meses[$fecha->month - 1].' '.$fecha->format('Y');
    }

    public function recalcularTotales(Ronda $ronda): void
    {
        $fila = DB::table('ronda_activos')
            ->where('ronda_id', $ronda->id)
            ->selectRaw('SUM(CASE WHEN esperado = 1 THEN 1 ELSE 0 END) AS esperados')
            ->selectRaw('SUM(CASE WHEN esperado = 1 AND estado IN (?, ?) THEN 1 ELSE 0 END) AS escaneados', [
                RondaActivoEstado::Verificado->value,
                RondaActivoEstado::ConIncidencia->value,
            ])
            ->selectRaw('SUM(CASE WHEN esperado = 1 AND estado = ? THEN 1 ELSE 0 END) AS no_localizados', [RondaActivoEstado::NoLocalizado->value])
            ->selectRaw('SUM(CASE WHEN esperado = 0 THEN 1 ELSE 0 END) AS fuera_de_ruta')
            ->first();

        $ronda->forceFill([
            'total_esperados' => (int) ($fila->esperados ?? 0),
            'total_escaneados' => (int) ($fila->escaneados ?? 0),
            'total_no_localizados' => (int) ($fila->no_localizados ?? 0),
            'total_fuera_de_ruta' => (int) ($fila->fuera_de_ruta ?? 0),
        ])->save();
    }

    private function resolverActivo(string $valor): ?Asset
    {
        $candidato = LecturaQr::extraer($valor);

        if ($candidato === null) {
            return null;
        }

        if (LecturaQr::pareceUrl($valor)) {
            return Asset::query()->where('public_id', $candidato)->first();
        }

        return Asset::query()
            ->where('public_id', $candidato)
            ->orWhereIn('internal_code', array_values(array_unique([$candidato, mb_strtoupper($candidato)])))
            ->first();
    }

    private function registrarRevisionEnActivo(Asset $asset, Ronda $ronda, User $user, bool $esperado): void
    {
        $ronda->loadMissing('branch:id,name');

        $asset->movements()->create([
            'user_id' => $user->id,
            'type' => MovementType::Revision,
            'comment' => $esperado
                ? "Verificado en ronda {$ronda->folio}"
                : "Localizado fuera de ruta en ronda {$ronda->folio} ({$ronda->branch?->name})",
        ]);

        // Actualización directa: no debe disparar el registro de cambios del activo.
        Asset::query()->whereKey($asset->id)->update(['last_reviewed_at' => now()->toDateString()]);
    }

    private function bitacora(
        Ronda $ronda,
        User $user,
        ?string $valor,
        RondaEscaneoResultado $resultado,
        ContextoEscaneo $contexto,
        ?int $assetId = null,
    ): RondaEscaneo {
        return RondaEscaneo::create([
            'ronda_id' => $ronda->id,
            'user_id' => $user->id,
            'asset_id' => $assetId,
            'valor_leido' => $valor,
            'resultado' => $resultado,
            'origen' => $contexto->origen,
            'lat' => $contexto->lat,
            'lng' => $contexto->lng,
            'precision_m' => $contexto->precisionM,
            'user_agent' => $contexto->userAgent,
            'ip' => $contexto->ip,
        ]);
    }

    private function asegurarAbierta(Ronda $ronda): void
    {
        if (! $ronda->estado->estaAbierta()) {
            throw new RuntimeException("La ronda {$ronda->folio} ya está {$this->estadoEnMinusculas($ronda)}.");
        }
    }

    private function asegurarPertenencia(Ronda $ronda, RondaActivo $activo): void
    {
        if ($activo->ronda_id !== $ronda->id) {
            throw new InvalidArgumentException('El activo no pertenece a esta ronda.');
        }
    }

    private function estadoEnMinusculas(Ronda $ronda): string
    {
        return mb_strtolower($ronda->estado->label());
    }
}
