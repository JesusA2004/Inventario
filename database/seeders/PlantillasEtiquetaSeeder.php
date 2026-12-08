<?php

namespace Database\Seeders;

use App\Models\PlantillaEtiqueta;
use App\Services\Labels\DefaultLabelTemplates;
use App\Services\Labels\LabelTemplateService;
use Illuminate\Database\Seeder;

/**
 * Plantillas de etiqueta de fábrica. Idempotente: sólo crea las que no
 * existen (por nombre) y nunca sobreescribe las que el usuario ya editó.
 */
class PlantillasEtiquetaSeeder extends Seeder
{
    public function run(LabelTemplateService $service): void
    {
        $hasDefault = PlantillaEtiqueta::query()->where('es_predeterminada', true)->exists();

        foreach (DefaultLabelTemplates::all() as $template) {
            if (PlantillaEtiqueta::query()->where('nombre', $template['nombre'])->exists()) {
                continue;
            }

            $normalized = $service->normalizeTemplate($template);

            PlantillaEtiqueta::create([
                'nombre' => $normalized['nombre'],
                'descripcion' => $template['descripcion'],
                'ancho_mm' => $normalized['ancho_mm'],
                'alto_mm' => $normalized['alto_mm'],
                'radio_mm' => $normalized['radio_mm'],
                'diseno' => $normalized['diseno'],
                'hoja' => $normalized['hoja'],
                'es_predeterminada' => $template['es_predeterminada'] && ! $hasDefault,
                'activo' => true,
            ]);
        }
    }
}
