<?php

namespace App\Services\Rondas;

use App\Models\Ronda;
use App\Models\RondaActivo;
use App\Models\RondaEscaneo;
use Carbon\CarbonInterface;

/**
 * Convierte los modelos del módulo en arreglos para Inertia, JSON y PDF,
 * para que todas las vistas usen exactamente la misma forma de datos.
 */
final class RondaPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function resumen(Ronda $ronda): array
    {
        return [
            'id' => $ronda->id,
            'folio' => $ronda->folio,
            'nombre' => $ronda->nombre,
            'estado' => ['value' => $ronda->estado->value, 'label' => $ronda->estado->label(), 'color' => $ronda->estado->color()],
            'company' => $ronda->relationLoaded('company') ? $ronda->company?->name : null,
            'branch' => $ronda->relationLoaded('branch') ? $ronda->branch?->name : null,
            'department' => $ronda->relationLoaded('department') ? $ronda->department?->name : null,
            'responsable' => $ronda->relationLoaded('responsable') && $ronda->responsable
                ? ['id' => $ronda->responsable->id, 'name' => $ronda->responsable->name]
                : null,
            'programada_para' => $ronda->programada_para->toDateString(),
            'hora_inicio_programada' => $ronda->hora_inicio_programada ? substr($ronda->hora_inicio_programada, 0, 5) : null,
            'fecha_limite' => $ronda->fecha_limite?->toDateString(),
            'iniciada_en' => $ronda->iniciada_en?->toIso8601String(),
            'completada_en' => $ronda->completada_en?->toIso8601String(),
            'cancelada_en' => $ronda->cancelada_en?->toIso8601String(),
            'motivo_cancelacion' => $ronda->motivo_cancelacion,
            'recurrencia' => ['value' => $ronda->recurrencia->value, 'label' => $ronda->recurrencia->label()],
            'fuera_de_plazo' => $ronda->estado->estaAbierta() ? $ronda->estaFueraDePlazo() : ($ronda->completada_en !== null && $ronda->estaFueraDePlazo()),
            'totales' => self::totales($ronda),
        ];
    }

    /**
     * @return array{esperados: int, escaneados: int, no_localizados: int, fuera_de_ruta: int, pendientes: int, porcentaje: int}
     */
    public static function totales(Ronda $ronda): array
    {
        return [
            'esperados' => $ronda->total_esperados,
            'escaneados' => $ronda->total_escaneados,
            'no_localizados' => $ronda->total_no_localizados,
            'fuera_de_ruta' => $ronda->total_fuera_de_ruta,
            'pendientes' => $ronda->totalPendientes(),
            'porcentaje' => $ronda->porcentaje(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function activo(RondaActivo $activo): array
    {
        $asset = $activo->asset;

        return [
            'id' => $activo->id,
            'esperado' => $activo->esperado,
            'estado' => ['value' => $activo->estado->value, 'label' => $activo->estado->label(), 'color' => $activo->estado->color()],
            'condicion' => $activo->condicion
                ? ['value' => $activo->condicion->value, 'label' => $activo->condicion->label(), 'color' => $activo->condicion->color()]
                : null,
            'comentario' => $activo->comentario,
            'escaneado_en' => $activo->escaneado_en?->toIso8601String(),
            'escaneado_por' => $activo->escaneadoPor?->name,
            'lat' => $activo->lat,
            'lng' => $activo->lng,
            'precision_m' => $activo->precision_m,
            'maps_url' => self::mapsUrl($activo->lat, $activo->lng),
            'asset' => $asset ? [
                'public_id' => $asset->public_id,
                'internal_code' => $asset->internal_code,
                'name' => $asset->name,
                'tipo' => $asset->assetType?->name,
                'area' => $asset->department?->name,
                'sucursal' => $asset->branch?->name,
                'responsable' => $asset->currentResponsible?->full_name,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function escaneo(RondaEscaneo $escaneo): array
    {
        return [
            'id' => $escaneo->id,
            'created_at' => $escaneo->created_at?->toIso8601String(),
            'usuario' => $escaneo->user?->name,
            'resultado' => ['value' => $escaneo->resultado->value, 'label' => $escaneo->resultado->label(), 'color' => $escaneo->resultado->color()],
            'origen' => $escaneo->origen,
            'valor_leido' => $escaneo->valor_leido,
            'asset' => $escaneo->asset ? [
                'public_id' => $escaneo->asset->public_id,
                'internal_code' => $escaneo->asset->internal_code,
                'name' => $escaneo->asset->name,
            ] : null,
            'maps_url' => self::mapsUrl($escaneo->lat, $escaneo->lng),
            'precision_m' => $escaneo->precision_m,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function resultado(ResultadoEscaneo $resultado): array
    {
        $activo = $resultado->activo;

        if ($activo) {
            $activo->loadMissing(self::relacionesActivo());
        }

        $resultado->escaneo->loadMissing(['user:id,name', 'asset:id,public_id,internal_code,name']);

        return [
            'resultado' => $resultado->resultado->value,
            'etiqueta' => $resultado->resultado->label(),
            'mensaje' => $resultado->mensaje,
            'activo' => $activo ? self::activo($activo) : null,
            'escaneo' => self::escaneo($resultado->escaneo),
            'ronda' => [
                'estado' => [
                    'value' => $resultado->ronda->estado->value,
                    'label' => $resultado->ronda->estado->label(),
                    'color' => $resultado->ronda->estado->color(),
                ],
                'totales' => self::totales($resultado->ronda),
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function relacionesActivo(): array
    {
        return [
            'escaneadoPor:id,name',
            'asset:id,public_id,internal_code,name,asset_type_id,department_id,branch_id,current_responsible_id',
            'asset.assetType:id,name',
            'asset.department:id,name',
            'asset.branch:id,name',
            'asset.currentResponsible:id,full_name',
        ];
    }

    public static function mapsUrl(?float $lat, ?float $lng): ?string
    {
        if ($lat === null || $lng === null) {
            return null;
        }

        return sprintf('https://www.google.com/maps/search/?api=1&query=%.7F,%.7F', $lat, $lng);
    }

    public static function duracionEnMinutos(Ronda $ronda): ?int
    {
        if (! $ronda->iniciada_en instanceof CarbonInterface) {
            return null;
        }

        $fin = $ronda->completada_en ?? ($ronda->estado->estaAbierta() ? now() : $ronda->cancelada_en);

        return $fin ? (int) $ronda->iniciada_en->diffInMinutes($fin) : null;
    }

    public static function duracionLegible(?int $minutos): string
    {
        if ($minutos === null) {
            return '—';
        }

        if ($minutos < 60) {
            return $minutos.' min';
        }

        return intdiv($minutos, 60).' h '.str_pad((string) ($minutos % 60), 2, '0', STR_PAD_LEFT).' min';
    }
}
