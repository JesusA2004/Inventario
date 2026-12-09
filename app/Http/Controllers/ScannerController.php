<?php

namespace App\Http\Controllers;

use App\Enums\AuditStatus;
use App\Models\Asset;
use App\Models\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ScannerController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:ver-activos'),
        ];
    }

    public function index(Request $request): Response
    {
        $audit = null;

        if ($request->filled('audit_id')) {
            $audit = Audit::query()->find($request->integer('audit_id'), ['id', 'name']);
        }

        return Inertia::render('escanear/Index', [
            'audit' => $audit,
            'activeAudits' => Audit::query()
                ->where('status', AuditStatus::EnProgreso)
                ->orderByDesc('started_at')
                ->get(['id', 'name']),
        ]);
    }

    /**
     * Resuelve una lectura: el identificador público de la etiqueta QR o,
     * cuando se teclea a mano, el código interno impreso en ella.
     */
    public function lookup(string $publicId): JsonResponse
    {
        $relations = ['branch:id,name', 'department:id,name', 'currentResponsible:id,full_name', 'assetType:id,name', 'latestPhoto'];

        $asset = Asset::query()->where('public_id', $publicId)->with($relations)->first()
            ?? Asset::query()->where('internal_code', $publicId)->with($relations)->first();

        if (! $asset) {
            return response()->json(['found' => false], 404);
        }

        return response()->json([
            'found' => true,
            'asset' => [
                'public_id' => $asset->public_id,
                'internal_code' => $asset->internal_code,
                'name' => $asset->name,
                'type' => $asset->assetType?->name,
                'status' => $asset->status ? [
                    'value' => $asset->status->value,
                    'label' => $asset->status->label(),
                    'color' => $asset->status->color(),
                ] : null,
                'photo_url' => $asset->latestPhoto ? Storage::url($asset->latestPhoto->path) : null,
                'branch' => $asset->branch?->name,
                'department' => $asset->department?->name,
                'responsible' => $asset->currentResponsible?->full_name,
            ],
        ]);
    }
}
