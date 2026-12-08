<?php

namespace App\Services\People;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Cliente de la API de integración de People (/api/integracion/v1).
 * Servidor a servidor: el token nunca llega al navegador.
 */
class PeopleClient
{
    public function configurada(): bool
    {
        return (bool) config('people.activa')
            && config('people.api_url') !== ''
            && filled(config('people.api_token'));
    }

    public function asegurarConfigurada(): void
    {
        if (! $this->configurada()) {
            throw new PeopleException('La integración con People no está configurada (PEOPLE_INTEGRACION_ACTIVA, PEOPLE_API_URL, PEOPLE_API_TOKEN).');
        }
    }

    /**
     * @param  array<string, scalar|null>  $query
     * @return array<string, mixed>
     */
    public function get(string $ruta, array $query = []): array
    {
        $this->asegurarConfigurada();

        return $this->interpretar(fn () => $this->http()->get($this->url($ruta), array_filter($query, fn ($v) => $v !== null && $v !== '')), $ruta);
    }

    /**
     * @param  array<string, mixed>  $cuerpo
     * @return array<string, mixed>
     */
    public function post(string $ruta, array $cuerpo): array
    {
        $this->asegurarConfigurada();

        return $this->interpretar(fn () => $this->http()->post($this->url($ruta), $cuerpo), $ruta);
    }

    /**
     * Recorre todas las páginas de un listado paginado por cursor.
     *
     * @param  array<string, scalar|null>  $query
     * @param  callable(list<array<string, mixed>>): void  $porPagina
     * @return array{server_time: ?string, total: int}
     */
    public function recorrer(string $ruta, array $query, callable $porPagina): array
    {
        $cursor = null;
        $serverTime = null;
        $total = 0;
        $paginas = 0;

        do {
            $respuesta = $this->get($ruta, $query + ['cursor' => $cursor]);
            /** @var list<array<string, mixed>> $datos */
            $datos = $respuesta['data'] ?? [];
            $meta = is_array($respuesta['meta'] ?? null) ? $respuesta['meta'] : [];
            $serverTime ??= is_string($meta['server_time'] ?? null) ? $meta['server_time'] : null;

            $porPagina($datos);
            $total += count($datos);

            $cursor = ($meta['hay_mas'] ?? false) ? ($meta['siguiente_cursor'] ?? null) : null;
            $paginas++;
        } while ($cursor !== null && $paginas < 1000);

        return ['server_time' => $serverTime, 'total' => $total];
    }

    private function http(): PendingRequest
    {
        return Http::withToken((string) config('people.api_token'))
            ->acceptJson()
            ->asJson()
            ->withUserAgent('Inventario-MrLana/1.0')
            ->timeout((int) config('people.timeout', 20))
            ->connectTimeout(8)
            ->retry(2, 400, fn ($e) => $e instanceof ConnectionException, throw: false);
    }

    private function url(string $ruta): string
    {
        return config('people.api_url').'/'.ltrim($ruta, '/');
    }

    /**
     * @param  callable(): Response  $llamada
     * @return array<string, mixed>
     */
    private function interpretar(callable $llamada, string $ruta): array
    {
        try {
            $respuesta = $llamada();
        } catch (ConnectionException $e) {
            throw new PeopleException("No se pudo conectar con People ({$ruta}): {$e->getMessage()}", 0, $e);
        }

        if ($respuesta->successful()) {
            $json = $respuesta->json();

            return is_array($json) ? $json : [];
        }

        $codigo = $respuesta->json('codigo');
        $mensaje = $respuesta->json('message') ?? $respuesta->reason();

        throw new PeopleException(
            sprintf('People respondió %d en %s%s: %s', $respuesta->status(), $ruta, is_string($codigo) ? " ({$codigo})" : '', is_string($mensaje) ? $mensaje : ''),
            $respuesta->status(),
        );
    }
}
