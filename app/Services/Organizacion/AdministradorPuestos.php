<?php

namespace App\Services\Organizacion;

use App\Http\Controllers\Organizacion\Concerns\CatalogoDeEmpresa;
use App\Models\Departamento;
use App\Models\Puesto;
use App\Models\User;
use App\Services\Permisos\AdministradorRoles;
use App\Services\Permisos\Autorizador;
use App\Support\Entrada;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Alta y edición de puestos: lo usan la pantalla (Estructura → Puestos) e
 * «Importar departamentos y puestos», con las mismas reglas (nombre único en
 * la empresa sin importar mayúsculas, solo departamentos de la empresa, al
 * editar se conservan las ligas con departamentos desactivados) y el mismo
 * evento de auditoría.
 *
 * Los permisos (y el alcance de empresa del catálogo) los revisa quien llama.
 * Debe correr con la empresa de trabajo fijada en el Tenant.
 */
class AdministradorPuestos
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
     * @param  array<string, mixed>  $entrada  nombre, departamentos[] (como el formulario)
     */
    public function crear(User $actor, int $empresaId, array $entrada): Puesto
    {
        [$datos, $departamentos] = $this->validar($entrada, $empresaId);
        $puesto = DB::transaction(function () use ($datos, $departamentos) {
            $puesto = Puesto::create($datos);
            $puesto->departamentos()->sync($departamentos);

            return $puesto;
        });

        $this->auditoria->auditar($actor, 'puestos.creado', $puesto, null, $this->foto($puesto));

        return $puesto;
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre, departamentos[] (como el formulario)
     */
    public function actualizar(User $actor, int $empresaId, Puesto $puesto, array $entrada): Puesto
    {
        $antes = $this->foto($puesto);
        [$datos, $departamentos] = $this->validar($entrada, $empresaId, $puesto);
        DB::transaction(function () use ($puesto, $datos, $departamentos) {
            $puesto->fill($datos)->save();
            $puesto->departamentos()->sync($departamentos);
        });

        $this->auditoria->auditar($actor, 'puestos.actualizado', $puesto, $antes, $this->foto($puesto));

        return $puesto;
    }

    /**
     * @param  array<string, mixed>  $entrada
     * @return array{0: array<string, mixed>, 1: list<int>}
     */
    private function validar(array $entrada, int $empresaId, ?Puesto $puesto = null): array
    {
        $entrada['nombre'] = $this->normalizarNombre(Entrada::texto($entrada['nombre'] ?? null));

        $datos = Validator::make($entrada, [
            'nombre' => ['required', 'string', 'max:100', $this->nombreLibre('puestos', $empresaId, $puesto?->id, 'Ya existe un puesto con ese nombre en esta empresa.')],
            'departamentos' => ['nullable', 'array'],
            'departamentos.*' => ['integer'],
        ])->validate();

        // Solo departamentos de esta empresa (el filtro de empresa aplica solo)
        $departamentos = Departamento::whereIn('id', array_map('intval', $datos['departamentos'] ?? []))->pluck('id')->all();
        // Los departamentos desactivados no salen en la lista: se conservan sus ligas
        if ($puesto !== null) {
            $departamentos = array_values(array_unique([...$departamentos, ...$puesto->departamentos()->where('departamentos.activo', false)->pluck('departamentos.id')->all()]));
        }

        return [['nombre' => $datos['nombre']], $departamentos];
    }

    /**
     * @return array<string, mixed>
     */
    public function foto(Puesto $p): array
    {
        return $p->only(['nombre', 'activo']) + ['departamentos' => $p->departamentos()->pluck('departamentos.id')->all()];
    }
}
