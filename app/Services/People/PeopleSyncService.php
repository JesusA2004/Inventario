<?php

namespace App\Services\People;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Integracion\IntegracionEstado;
use App\Models\Integracion\IntegracionSincronizacion;
use App\Models\ResponsiblePerson;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Trae de People empresas, sucursales y colaboradores y los refleja en los
 * catálogos de Inventario (companies, branches, responsible_people) por su ID
 * de People. Nunca borra nada: un colaborador dado de baja se desactiva y sus
 * activos regresan al stock de la empresa (BajaColaboradorService).
 */
class PeopleSyncService
{
    public const MARCA_COLABORADORES = 'people.colaboradores.actualizado_desde';

    /** @var array<string, int> */
    private array $resumen = [];

    /** @var list<string> */
    private array $avisos = [];

    /** @var array<int, int> people_empresa_id → company_id */
    private array $empresas = [];

    /** @var array<int, int> people_sucursal_id → branch_id */
    private array $sucursales = [];

    public function __construct(
        private readonly PeopleClient $client,
        private readonly BajaColaboradorService $bajas,
    ) {}

    /**
     * @param  'completa'|'incremental'  $tipo
     */
    public function sincronizar(string $tipo = 'incremental', string $origen = 'programada', ?int $userId = null): IntegracionSincronizacion
    {
        $registro = $this->iniciarRegistro($tipo, $origen, $userId);

        try {
            $this->client->asegurarConfigurada();
            $this->sincronizarEmpresas();
            $this->sincronizarSucursales();

            $desde = $tipo === 'incremental' ? IntegracionEstado::obtener(self::MARCA_COLABORADORES) : null;
            $resultado = $this->client->recorrer('colaboradores', [
                'estatus' => 'todos',
                'por_pagina' => (int) config('people.por_pagina', 500),
                'actualizado_desde' => is_string($desde) ? $desde : null,
            ], function (array $pagina) use ($origen): void {
                foreach ($pagina as $colaborador) {
                    $this->aplicarColaborador($colaborador, $origen);
                }
            });

            if ($resultado['server_time'] !== null) {
                IntegracionEstado::guardar(self::MARCA_COLABORADORES, $resultado['server_time']);
            }

            return $this->cerrarRegistro($registro);
        } catch (Throwable $e) {
            return $this->cerrarRegistro($registro, $e);
        }
    }

    /**
     * Refresca un solo colaborador (tras un webhook de People).
     */
    public function sincronizarColaborador(int $peopleId, string $origen = 'webhook'): IntegracionSincronizacion
    {
        $registro = $this->iniciarRegistro('colaborador', $origen, null);

        try {
            $this->cargarMapas();
            $respuesta = $this->client->get("colaboradores/{$peopleId}");
            $colaborador = $respuesta['data'] ?? null;

            if (is_array($colaborador)) {
                $this->asegurarCatalogosDe($colaborador);
                $this->aplicarColaborador($colaborador, $origen);
            }

            return $this->cerrarRegistro($registro);
        } catch (Throwable $e) {
            return $this->cerrarRegistro($registro, $e);
        }
    }

    // ---------------------------------------------------------------- catálogos

    private function sincronizarEmpresas(): void
    {
        $datos = $this->client->get('empresas')['data'] ?? [];

        foreach (is_array($datos) ? $datos : [] as $empresa) {
            if (is_array($empresa) && isset($empresa['id'])) {
                $this->vincularEmpresa($empresa);
            }
        }
    }

    private function sincronizarSucursales(): void
    {
        $datos = $this->client->get('sucursales')['data'] ?? [];

        foreach (is_array($datos) ? $datos : [] as $sucursal) {
            if (is_array($sucursal) && isset($sucursal['id'])) {
                $this->vincularSucursal($sucursal);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $empresa
     */
    private function vincularEmpresa(array $empresa): ?int
    {
        $peopleId = (int) $empresa['id'];
        $nombre = trim((string) ($empresa['nombre'] ?? ''));

        $company = Company::query()->where('people_empresa_id', $peopleId)->first()
            ?? Company::query()->find($this->idPorNombre(Company::query()->whereNull('people_empresa_id')->get(['id', 'name', 'legal_name']), $nombre, ['name', 'legal_name']));

        if ($company === null) {
            if (! config('people.crear_catalogos')) {
                $this->aviso("Empresa «{$nombre}» (People #{$peopleId}) sin pareja en Inventario; vincúlala a mano.");

                return null;
            }

            $company = Company::query()->create([
                'name' => $nombre !== '' ? $nombre : "Empresa People {$peopleId}",
                'legal_name' => $empresa['razon_social'] ?? null,
                'code' => $this->codigoEmpresaUnico($nombre),
                'active' => (bool) ($empresa['activo'] ?? true),
            ]);
            $this->contar('empresas_creadas');
        } else {
            $this->contar('empresas_vinculadas');
        }

        $company->forceFill([
            'people_empresa_id' => $peopleId,
            'people_sincronizado_en' => now(),
            'legal_name' => $empresa['razon_social'] ?? $company->legal_name,
        ])->save();

        return $this->empresas[$peopleId] = $company->id;
    }

    /**
     * @param  array<string, mixed>  $sucursal
     */
    private function vincularSucursal(array $sucursal): ?int
    {
        $peopleId = (int) $sucursal['id'];
        $empresaPeople = is_array($sucursal['empresa'] ?? null) ? (int) ($sucursal['empresa']['id'] ?? 0) : 0;
        $companyId = $this->empresas[$empresaPeople] ?? Company::query()->where('people_empresa_id', $empresaPeople)->value('id');
        $nombre = trim((string) ($sucursal['nombre'] ?? ''));
        $clave = is_string($sucursal['clave'] ?? null) ? Str::upper(trim($sucursal['clave'])) : null;

        if ($companyId === null) {
            $this->aviso("Sucursal «{$nombre}» (People #{$peopleId}) pertenece a una empresa sin vincular.");

            return null;
        }

        $branch = Branch::query()->where('people_sucursal_id', $peopleId)->first();

        if ($branch === null) {
            $candidatas = Branch::query()->where('company_id', $companyId)->whereNull('people_sucursal_id')->get(['id', 'name', 'code']);
            $branch = ($clave !== null ? $candidatas->first(fn (Branch $b) => Str::upper((string) $b->code) === $clave) : null)
                ?? Branch::query()->find($this->idPorNombre($candidatas, $nombre, ['name']));
        }

        $datos = [
            'city' => $sucursal['ciudad'] ?? null,
            'state' => $sucursal['estado'] ?? null,
            'active' => (bool) ($sucursal['activo'] ?? true),
        ];

        if ($branch === null) {
            if (! config('people.crear_catalogos')) {
                $this->aviso("Sucursal «{$nombre}» (People #{$peopleId}) sin pareja en Inventario.");

                return null;
            }

            $branch = Branch::query()->create([
                'company_id' => $companyId,
                'name' => $nombre !== '' ? $nombre : "Sucursal People {$peopleId}",
                'code' => $this->codigoSucursalUnico((int) $companyId, $clave ?? $nombre),
            ] + $datos);
            $this->contar('sucursales_creadas');
        } else {
            $this->contar('sucursales_vinculadas');
        }

        $branch->forceFill(array_filter($datos, fn ($v) => $v !== null) + [
            'people_sucursal_id' => $peopleId,
            'people_sincronizado_en' => now(),
        ])->save();

        return $this->sucursales[$peopleId] = $branch->id;
    }

    /**
     * Para un colaborador recibido por webhook cuya empresa/sucursal aún no
     * se ha visto, vincula sólo lo necesario.
     *
     * @param  array<string, mixed>  $colaborador
     */
    private function asegurarCatalogosDe(array $colaborador): void
    {
        $empresa = $colaborador['empresa'] ?? null;
        if (is_array($empresa) && isset($empresa['id']) && ! isset($this->empresas[(int) $empresa['id']])) {
            $this->vincularEmpresa($empresa);
        }

        $sucursal = $colaborador['sucursal'] ?? null;
        if (is_array($sucursal) && isset($sucursal['id']) && ! isset($this->sucursales[(int) $sucursal['id']])) {
            $this->vincularSucursal($sucursal + ['empresa' => $empresa]);
        }
    }

    private function cargarMapas(): void
    {
        $this->empresas = Company::query()->whereNotNull('people_empresa_id')->pluck('id', 'people_empresa_id')->map(fn ($v) => (int) $v)->all();
        $this->sucursales = Branch::query()->whereNotNull('people_sucursal_id')->pluck('id', 'people_sucursal_id')->map(fn ($v) => (int) $v)->all();
    }

    // ------------------------------------------------------------ colaboradores

    /**
     * @param  array<string, mixed>  $c
     */
    public function aplicarColaborador(array $c, string $origen): void
    {
        $peopleId = (int) ($c['id'] ?? 0);
        if ($peopleId === 0) {
            return;
        }

        $empresaPeople = is_array($c['empresa'] ?? null) ? (int) ($c['empresa']['id'] ?? 0) : 0;
        $sucursalPeople = is_array($c['sucursal'] ?? null) ? (int) ($c['sucursal']['id'] ?? 0) : 0;
        $companyId = $this->empresas[$empresaPeople] ?? null;

        if ($companyId === null) {
            $this->contar('colaboradores_sin_empresa');

            return;
        }

        $activo = (bool) ($c['activo'] ?? false);
        $nombre = trim((string) ($c['nombre_completo'] ?? trim(($c['nombres'] ?? '').' '.($c['apellidos'] ?? ''))));
        $puesto = is_array($c['puesto'] ?? null) ? ($c['puesto']['nombre'] ?? null) : null;
        $departamento = is_array($c['departamento'] ?? null) ? (string) ($c['departamento']['nombre'] ?? '') : '';
        $estatus = is_array($c['estatus'] ?? null) ? ($c['estatus']['valor'] ?? null) : null;

        DB::transaction(function () use ($peopleId, $companyId, $sucursalPeople, $activo, $nombre, $puesto, $departamento, $estatus, $c, $origen): void {
            $persona = ResponsiblePerson::query()->where('people_colaborador_id', $peopleId)->lockForUpdate()->first();

            if ($persona === null && filled($c['numero_empleado'] ?? null)) {
                $persona = ResponsiblePerson::query()->whereNull('people_colaborador_id')
                    ->where('company_id', $companyId)->where('numero_empleado', $c['numero_empleado'])->lockForUpdate()->first();
            }

            if ($persona === null) {
                // Responsable capturado a mano antes de la integración: se vincula
                // sólo si su nombre coincide con uno y sólo un registro local.
                $locales = ResponsiblePerson::query()->whereNull('people_colaborador_id')->where('company_id', $companyId)->get(['id', 'full_name']);
                $coincidencias = $locales->filter(fn (ResponsiblePerson $r) => self::normalizar($r->full_name) === self::normalizar($nombre));
                if ($coincidencias->count() === 1) {
                    $persona = ResponsiblePerson::query()->lockForUpdate()->find($coincidencias->first()?->id);
                    $this->contar('responsables_vinculados_por_nombre');
                    $this->aviso("Responsable local «{$nombre}» vinculado con People #{$peopleId} por nombre.");
                }
            }

            $eraActivo = $persona !== null && $persona->active;
            $nuevo = $persona === null;
            $persona ??= new ResponsiblePerson;

            $persona->fill([
                'company_id' => $companyId,
                'branch_id' => $this->sucursales[$sucursalPeople] ?? $persona->branch_id,
                'department_id' => $this->departamentoId($departamento, $companyId) ?? $persona->department_id,
                'full_name' => $nombre !== '' ? $nombre : ($persona->full_name ?? "Colaborador {$peopleId}"),
                'position' => $puesto ?? $persona->position,
                'people_colaborador_id' => $peopleId,
                'numero_empleado' => $c['numero_empleado'] ?? $persona->numero_empleado,
                'people_estatus' => $estatus,
                'fecha_baja' => $c['fecha_baja'] ?? null,
                'people_actualizado_en' => isset($c['actualizado_en']) ? Carbon::parse((string) $c['actualizado_en']) : null,
                'people_sincronizado_en' => now(),
            ]);

            if ($activo) {
                $persona->active = true;
            }

            $persona->save();
            $this->contar($nuevo ? 'colaboradores_creados' : 'colaboradores_actualizados');

            if (! $activo && ($eraActivo || $nuevo || $persona->assetsInCharge()->exists())) {
                $devolucion = $this->bajas->procesar($persona, $origen === 'webhook' ? 'webhook' : 'sincronizacion');
                $this->contar('bajas_procesadas');
                if ($devolucion !== null) {
                    $this->contar('activos_devueltos_a_stock', count($devolucion->activos));
                }
            } elseif (! $activo) {
                $persona->forceFill(['active' => false])->save();
            }
        });
    }

    private function departamentoId(string $nombre, int $companyId): ?int
    {
        if ($nombre === '') {
            return null;
        }

        $normal = self::normalizar($nombre);
        $existente = Department::query()
            ->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))
            ->get(['id', 'name'])
            ->first(fn (Department $d) => self::normalizar($d->name) === $normal);

        if ($existente !== null) {
            return $existente->id;
        }

        if (! config('people.crear_catalogos')) {
            return null;
        }

        $this->contar('departamentos_creados');

        return Department::query()->create(['company_id' => $companyId, 'name' => $nombre, 'active' => true])->id;
    }

    // ------------------------------------------------------------------ apoyo

    /**
     * ID del único candidato cuyo nombre normalizado coincide; null si no hay
     * o si hay más de uno (nunca se adivina entre varios).
     *
     * @param  iterable<Model>  $candidatos
     * @param  list<string>  $campos
     */
    private function idPorNombre(iterable $candidatos, string $nombre, array $campos): ?int
    {
        $normal = self::normalizar($nombre);
        if ($normal === '') {
            return null;
        }

        $ids = [];
        foreach ($candidatos as $m) {
            foreach ($campos as $campo) {
                if (self::normalizar((string) $m->getAttribute($campo)) === $normal) {
                    $ids[] = (int) $m->getKey();
                    break;
                }
            }
        }

        return count($ids) === 1 ? $ids[0] : null;
    }

    public static function normalizar(string $texto): string
    {
        return trim((string) preg_replace('/[^A-Z0-9]+/', ' ', Str::upper(Str::ascii($texto))));
    }

    private function codigoEmpresaUnico(string $nombre): string
    {
        $palabras = array_values(array_filter(explode(' ', self::normalizar($nombre)), fn ($p) => $p !== '' && ! in_array($p, ['DE', 'LA', 'EL', 'LOS', 'LAS', 'Y', 'SA', 'CV', 'S', 'A', 'C', 'V'], true)));
        $base = implode('', array_map(fn ($p) => $p[0], $palabras)) ?: 'EMP';
        $base = substr(strlen($base) >= 2 ? $base : substr(self::normalizar($nombre).'XXX', 0, 3), 0, 6);

        $codigo = $base;
        $i = 2;
        while (Company::query()->where('code', $codigo)->exists()) {
            $codigo = substr($base, 0, 8).$i++;
        }

        return $codigo;
    }

    private function codigoSucursalUnico(int $companyId, string $semilla): string
    {
        $base = substr(str_replace(' ', '', self::normalizar($semilla)) ?: 'SUC', 0, 16);
        $codigo = $base;
        $i = 2;
        while (Branch::query()->where('company_id', $companyId)->where('code', $codigo)->exists()) {
            $codigo = substr($base, 0, 16).$i++;
        }

        return $codigo;
    }

    private function contar(string $clave, int $n = 1): void
    {
        $this->resumen[$clave] = ($this->resumen[$clave] ?? 0) + $n;
    }

    private function aviso(string $mensaje): void
    {
        if (count($this->avisos) < 200) {
            $this->avisos[] = $mensaje;
        }
    }

    private function iniciarRegistro(string $tipo, string $origen, ?int $userId): IntegracionSincronizacion
    {
        $this->resumen = [];
        $this->avisos = [];
        $this->cargarMapas();

        return IntegracionSincronizacion::query()->create([
            'tipo' => $tipo,
            'origen' => $origen,
            'estado' => 'en_curso',
            'user_id' => $userId,
            'iniciada_en' => now(),
        ]);
    }

    private function cerrarRegistro(IntegracionSincronizacion $registro, ?Throwable $error = null): IntegracionSincronizacion
    {
        if ($error !== null) {
            report($error);
        }

        $registro->update([
            'estado' => $error !== null ? 'fallida' : ($this->avisos === [] ? 'exitosa' : 'con_avisos'),
            'resumen' => $this->resumen,
            'avisos' => $this->avisos,
            'error' => $error?->getMessage(),
            'terminada_en' => now(),
        ]);

        return $registro;
    }
}
