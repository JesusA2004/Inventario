<?php

use App\Http\Controllers\Labels\LabelPrintController;
use App\Http\Controllers\Labels\LabelTemplateController;
use Illuminate\Support\Facades\Route;

/*
| Diseñador de plantillas de etiqueta e impresión (HTML, PDF, ZPL, SVG).
| El centro de impresión (/etiquetas) vive en routes/labels.php.
*/

Route::middleware(['auth', 'verified', 'active'])->group(function () {
    // Plantillas (permiso disenar-etiquetas; ver LabelTemplateController::middleware).
    Route::get('etiquetas/plantillas', [LabelTemplateController::class, 'index'])->name('label-templates.index');
    Route::get('etiquetas/plantillas/crear', [LabelTemplateController::class, 'create'])->name('label-templates.create');
    Route::post('etiquetas/plantillas', [LabelTemplateController::class, 'store'])->name('label-templates.store');
    Route::post('etiquetas/plantillas/vista-previa-qr', [LabelTemplateController::class, 'qrPreview'])->name('label-templates.qr-preview');
    Route::get('etiquetas/plantillas/datos-activo', [LabelTemplateController::class, 'assetData'])->name('label-templates.asset-data');
    Route::post('etiquetas/plantillas/vista-previa', [LabelTemplateController::class, 'sheetPreview'])->name('label-templates.sheet-preview');
    Route::get('etiquetas/plantillas/{plantilla}/editar', [LabelTemplateController::class, 'edit'])->whereNumber('plantilla')->name('label-templates.edit');
    Route::put('etiquetas/plantillas/{plantilla}', [LabelTemplateController::class, 'update'])->whereNumber('plantilla')->name('label-templates.update');
    Route::delete('etiquetas/plantillas/{plantilla}', [LabelTemplateController::class, 'destroy'])->whereNumber('plantilla')->name('label-templates.destroy');
    Route::post('etiquetas/plantillas/{plantilla}/duplicar', [LabelTemplateController::class, 'duplicate'])->whereNumber('plantilla')->name('label-templates.duplicate');
    Route::post('etiquetas/plantillas/{plantilla}/predeterminada', [LabelTemplateController::class, 'makeDefault'])->whereNumber('plantilla')->name('label-templates.default');

    // Impresión (permiso imprimir-etiquetas). GET para enlaces; POST para
    // selecciones grandes que no caben en una URL.
    Route::match(['get', 'post'], 'etiquetas/imprimir', [LabelPrintController::class, 'html'])->name('labels.print.html');
    Route::match(['get', 'post'], 'etiquetas/imprimir/pdf', [LabelPrintController::class, 'pdf'])->name('labels.print.pdf');
    Route::match(['get', 'post'], 'etiquetas/imprimir/zpl', [LabelPrintController::class, 'zpl'])->name('labels.print.zpl');
    Route::match(['get', 'post'], 'etiquetas/imprimir/svg', [LabelPrintController::class, 'svg'])->name('labels.print.svg');
    Route::post('etiquetas/impresiones', [LabelPrintController::class, 'register'])->name('labels.print.log');
    Route::get('etiquetas/bitacora', [LabelPrintController::class, 'bitacora'])->name('labels.log.index');
});
