<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\SystemSetting;
use App\Services\Pdf\PdfRenderer;
use App\Services\Qr\StyledQrRenderer;
use App\Services\QrCodeService;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;

/**
 * Expediente individual del activo en PDF: ficha, QR permanente,
 * responsable actual e historial completo de movimientos.
 */
class AssetDossierController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:ver-activos')];
    }

    public function __invoke(Asset $asset, PdfRenderer $pdf, QrCodeService $qr, StyledQrRenderer $styled): Response
    {
        $asset->load([
            'company', 'branch', 'department', 'assetType', 'brand', 'currentResponsible.branch',
            'movements' => fn ($q) => $q->with('user:id,name')->latest('id'),
            'loans' => fn ($q) => $q->with('assignedTo:id,full_name')->latest('id'),
            'responsibilities' => fn ($q) => $q->latest('id'),
        ]);

        $html = view('pdf.browsershot.asset-dossier', [
            'asset' => $asset,
            'qrSvg' => $styled->svg($qr->publicUrl($asset), ['quiet_zone' => 1]),
            'publicUrl' => $qr->publicUrl($asset),
            'systemName' => SystemSetting::current()->system_name ?: config('app.name'),
            'generatedAt' => now()->translatedFormat('d \d\e F \d\e Y, H:i'),
            'generatedBy' => Auth::user()?->name,
        ])->render();

        return $pdf->download($html, "expediente-{$asset->internal_code}.pdf", [
            'format' => 'Letter',
            'margins_mm' => [14, 14, 16, 14],
            'footer' => true,
        ]);
    }
}
