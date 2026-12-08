<?php

namespace App\Services\Pdf;

use Barryvdh\DomPDF\Facade\Pdf as DomPdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Spatie\Browsershot\Browsershot;
use Throwable;

/**
 * Convierte HTML (normalmente una vista Blade) en PDF.
 *
 * Usa Browsershot para obtener un render idéntico al del navegador —
 * tipografías web, flex/grid, medidas en mm— y cae a dompdf si Chromium no
 * está instalado en el servidor (config/pdf.php).
 */
class PdfRenderer
{
    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     * @param  array{format?:string, width_mm?:float, height_mm?:float, landscape?:bool, margins_mm?:array{0:float,1:float,2:float,3:float}, footer?:bool}  $options
     */
    public function fromView(string $view, array $data = [], array $options = []): string
    {
        return $this->fromHtml(view($view, $data)->render(), $options);
    }

    /**
     * @param  array{format?:string, width_mm?:float, height_mm?:float, landscape?:bool, margins_mm?:array{0:float,1:float,2:float,3:float}, footer?:bool}  $options
     */
    public function fromHtml(string $html, array $options = []): string
    {
        if (config('pdf.engine') === 'browsershot') {
            try {
                return $this->browsershot($html, $options)->pdf();
            } catch (Throwable $e) {
                if (! config('pdf.fallback_to_dompdf')) {
                    throw $e;
                }
                Log::warning('Browsershot no pudo generar el PDF; se usa dompdf.', ['error' => $e->getMessage()]);
            }
        }

        return $this->dompdf($html, $options);
    }

    /**
     * @param  array{format?:string, width_mm?:float, height_mm?:float, landscape?:bool, margins_mm?:array{0:float,1:float,2:float,3:float}, footer?:bool}  $options
     */
    public function download(string $html, string $filename, array $options = [], bool $inline = true): Response
    {
        return new Response($this->fromHtml($html, $options), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('%s; filename="%s"', $inline ? 'inline' : 'attachment', addslashes($filename)),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  array{format?:string, width_mm?:float, height_mm?:float, landscape?:bool, margins_mm?:array{0:float,1:float,2:float,3:float}, footer?:bool}  $options
     */
    public function browsershot(string $html, array $options = []): Browsershot
    {
        $shot = Browsershot::html($html)
            ->timeout((int) config('pdf.timeout', 90))
            ->showBackground()
            ->emulateMedia('print')
            ->waitUntilNetworkIdle();

        if ($path = config('pdf.chrome_path')) {
            $shot->setChromePath((string) $path);
        }
        if ($node = config('pdf.node_binary')) {
            $shot->setNodeBinary((string) $node);
        }
        if ($npm = config('pdf.npm_binary')) {
            $shot->setNpmBinary((string) $npm);
        }
        if ($modules = config('pdf.node_modules_path')) {
            $shot->setNodeModulePath((string) $modules);
        }
        if (config('pdf.no_sandbox')) {
            $shot->noSandbox();
        }

        if (isset($options['width_mm'], $options['height_mm'])) {
            $shot->paperSize((float) $options['width_mm'], (float) $options['height_mm'], 'mm');
        } else {
            $shot->format($options['format'] ?? 'Letter');
        }

        if (! empty($options['landscape'])) {
            $shot->landscape();
        }

        [$top, $right, $bottom, $left] = $options['margins_mm'] ?? [0, 0, 0, 0];
        $shot->margins($top, $right, $bottom, $left, 'mm');

        if (! empty($options['footer'])) {
            $shot->showBrowserHeaderAndFooter()
                ->headerHtml('<span></span>')
                ->footerHtml('<div style="width:100%;font:8px Helvetica,Arial,sans-serif;color:#64748b;padding:0 12mm;display:flex;justify-content:space-between"><span>'.e(config('app.name')).'</span><span>Página <span class="pageNumber"></span> de <span class="totalPages"></span></span></div>');
        }

        return $shot;
    }

    /**
     * @param  array{format?:string, width_mm?:float, height_mm?:float, landscape?:bool, margins_mm?:array{0:float,1:float,2:float,3:float}, footer?:bool}  $options
     */
    private function dompdf(string $html, array $options): string
    {
        $pdf = DomPdf::loadHTML($html);

        if (isset($options['width_mm'], $options['height_mm'])) {
            $pt = 72 / 25.4;
            $pdf->setPaper([0, 0, (float) $options['width_mm'] * $pt, (float) $options['height_mm'] * $pt]);
        } else {
            $pdf->setPaper(strtolower($options['format'] ?? 'letter'), ! empty($options['landscape']) ? 'landscape' : 'portrait');
        }

        return $pdf->output();
    }
}
