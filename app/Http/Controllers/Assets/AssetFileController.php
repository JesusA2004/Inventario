<?php

namespace App\Http\Controllers\Assets;

use App\Enums\AssetFileType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\StoreAssetFileRequest;
use App\Models\Asset;
use App\Models\AssetFile;
use App\Services\AssetFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetFileController extends Controller implements HasMiddleware
{
    public function __construct(private readonly AssetFileService $files) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:editar-activos', only: ['store', 'destroy']),
            new Middleware('permission:ver-activos', only: ['download']),
        ];
    }

    /**
     * Sube fotos o una factura directamente desde la ficha del activo (sin
     * pasar por el formulario completo de edición). Acepta `file` (un solo
     * archivo) o `files[]` (varias fotos tomadas seguidas con la cámara del
     * teléfono). Si la petición pide JSON (subida con barra de progreso),
     * responde con los archivos creados en vez de redirigir.
     */
    public function store(StoreAssetFileRequest $request, Asset $asset): RedirectResponse|JsonResponse
    {
        $type = $request->fileType();
        $userId = $request->user()?->id;

        /** @var list<AssetFile> $stored */
        $stored = DB::transaction(fn () => array_map(
            fn (UploadedFile $file) => $this->files->storeForType($asset, $file, $type, $userId),
            $request->uploadedFiles(),
        ));

        if ($request->wantsJson()) {
            return response()->json([
                'files' => array_map(fn (AssetFile $file) => [
                    'id' => $file->id,
                    'type' => $file->type->value,
                    'url' => $file->setRelation('asset', $asset)->url,
                    'original_name' => $file->original_name,
                    'created_at' => $file->created_at?->toISOString(),
                ], $stored),
            ], 201);
        }

        $count = count($stored);
        $message = match (true) {
            $type === AssetFileType::Foto && $count > 1 => "{$count} fotos subidas.",
            $type === AssetFileType::Foto => 'Foto subida.',
            default => 'Archivo subido correctamente.',
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    public function destroy(Asset $asset, AssetFile $file): RedirectResponse
    {
        abort_unless($file->asset_id === $asset->id, 404);

        $this->files->delete($file);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Archivo eliminado.']);

        return back();
    }

    /**
     * Único punto de descarga para facturas/documentos privados. Verifica
     * autenticación (vía middleware), permiso para ver activos, y que el
     * archivo realmente pertenece al activo solicitado en la URL, antes de
     * transmitir el contenido — nunca se revela la ruta física en disco.
     */
    public function download(Asset $asset, AssetFile $file): StreamedResponse
    {
        abort_unless($file->asset_id === $asset->id, 404);
        abort_unless(Storage::disk($file->disk)->exists($file->path), 404);

        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }
}
