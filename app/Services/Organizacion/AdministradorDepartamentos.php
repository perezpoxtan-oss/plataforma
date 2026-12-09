<?php

namespace App\Services\Organizacion;

use App\Http\Controllers\Organizacion\Concerns\CatalogoDeEmpresa;
use App\Models\Departamento;
use App\Models\Sede;
use App\Models\User;
use App\Services\Permisos\AdministradorRoles;
use App\Services\Permisos\Autorizador;
use App\Support\Entrada;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Alta y edición de departamentos: lo usan la pantalla (Estructura →
 * Departamentos) e «Importar departamentos y puestos», con las mismas reglas
 * (nombre único en la empresa sin importar mayúsculas, todas las sedes o al
 * menos una sede activa de la empresa) y el mismo evento de auditoría.
 *
 * Los permisos (y el alcance de empresa del catálogo) los revisa quien llama.
 * Debe correr con la empresa de trabajo fijada en el Tenant.
 */
class AdministradorDepartamentos
{
    use CatalogoDeEmpresa;

    public function __construct(
        private readonly Autorizador $autorizadorPermisos,
        private readonly AdministradorRoles $auditoria,
    ) {}

    protected function autorizador(): Autorizador
    {
        return $this->autorizadorPermisos;
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre, todas_las_sedes, sedes[] (como el formulario)
     */
    public function crear(User $actor, int $empresaId, array $entrada): Departamento
    {
        [$datos, $sedes] = $this->validar($entrada, $empresaId);
        $departamento = DB::transaction(function () use ($datos, $sedes) {
            $departamento = Departamento::create($datos);
            $departamento->sedes()->sync($sedes);

            return $departamento;
        });

        $this->auditoria->auditar($actor, 'departamentos.creado', $departamento, null, $this->foto($departamento));

        return $departamento;
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre, todas_las_sedes, sedes[] (como el formulario)
     */
    public function actualizar(User $actor, int $empresaId, Departamento $departamento, array $entrada): Departamento
    {
        $antes = $this->foto($departamento);
        [$datos, $sedes] = $this->validar($entrada, $empresaId, $departamento);
        DB::transaction(function () use ($departamento, $datos, $sedes) {
            $departamento->fill($datos)->save();
            $departamento->sedes()->sync($sedes);
        });

        $this->auditoria->auditar($actor, 'departamentos.actualizado', $departamento, $antes, $this->foto($departamento));

        return $departamento;
    }

    /**
     * @param  array<string, mixed>  $entrada
     * @return array{0: array<string, mixed>, 1: list<int>}
     */
    private function validar(array $entrada, int $empresaId, ?Departamento $departamento = null): array
    {
        $entrada['nombre'] = $this->normalizarNombre(Entrada::texto($entrada['nombre'] ?? null));
        $todas = filter_var($entrada['todas_las_sedes'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $datos = Validator::make($entrada, [
            'nombre' => ['required', 'string', 'max:100', $this->nombreLibre('departamentos', $empresaId, $departamento?->id, 'Ya existe un departamento con ese nombre en esta empresa.')],
            'todas_las_sedes' => ['boolean'],
            'sedes' => [$todas ? 'nullable' : 'required', 'array'],
            'sedes.*' => ['integer'],
        ], [
            'sedes.required' => 'Marca al menos una sede o elige «Todas las sedes».',
        ])->validate();

        // Solo sedes activas de esta misma empresa
        $sedes = $todas ? [] : Sede::where('activo', true)->whereIn('id', array_map('intval', $datos['sedes'] ?? []))->pluck('id')->all();
        if (! $todas && $sedes === []) {
            throw ValidationException::withMessages(['sedes' => 'Marca al menos una sede o elige «Todas las sedes».']);
        }

        return [['nombre' => $datos['nombre'], 'todas_las_sedes' => $todas], $sedes];
    }

    /**
     * @return array<string, mixed>
     */
    public function foto(Departamento $d): array
    {
        return $d->only(['nombre', 'todas_las_sedes', 'activo']) + ['sedes' => $d->sedes()->pluck('sedes.id')->all()];
    }
}
