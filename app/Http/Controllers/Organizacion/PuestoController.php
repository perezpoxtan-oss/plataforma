<?php

namespace App\Http\Controllers\Organizacion;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Organizacion\Concerns\CatalogoDeEmpresa;
use App\Models\Departamento;
use App\Models\Puesto;
use App\Services\Bajas\AntesDeDarDeBaja;
use App\Services\Organizacion\AdministradorPuestos;
use App\Services\Permisos\AdministradorRoles;
use App\Services\Permisos\Autorizador;
use App\Support\Tenancy\EmpresaDeTrabajo;
use App\Support\Tenancy\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Puestos (réplica de modules/puestos de SEGCAT): catálogo de rangos,
 * independiente del departamento.
 */
class PuestoController extends Controller
{
    use CatalogoDeEmpresa;

    public function __construct(
        private readonly EmpresaDeTrabajo $empresa,
        private readonly Tenant $tenant,
        private readonly Autorizador $autorizadorPermisos,
        private readonly AdministradorRoles $auditoria,
        private readonly AdministradorPuestos $puestos,
    ) {}

    protected function autorizador(): Autorizador
    {
        return $this->autorizadorPermisos;
    }

    public function index(Request $request): View
    {
        Gate::authorize('puestos.ver');
        $actor = $request->user();
        $empresaId = $this->empresa->id($actor);

        if ($empresaId === null) {
            return view('organizacion.puestos.index', ['sinEmpresa' => true]);
        }

        return $this->tenant->conEmpresa($empresaId, fn () => view('organizacion.puestos.index', [
            'sinEmpresa' => false,
            'puestos' => Puesto::with(['departamentos' => fn ($q) => $q->select('departamentos.id', 'departamentos.nombre', 'departamentos.activo')->orderBy('departamentos.nombre')])
                ->leftJoin('users as uc', 'uc.id', '=', 'puestos.creado_por')
                ->leftJoin('users as ua', 'ua.id', '=', 'puestos.actualizado_por')
                ->select('puestos.*', 'uc.name as creado_por_nombre', 'ua.name as actualizado_por_nombre')
                ->orderBy('puestos.nombre')
                ->get(),
            'departamentos' => Departamento::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
            'puede' => $this->permisosCatalogo($actor, 'puestos'),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('puestos.crear');
        $this->exigirAlcanceDeEmpresa($request->user(), 'puestos.crear');
        $empresaId = $this->empresa->id($request->user());
        abort_if($empresaId === null, 404);

        // Mismas reglas y auditoría que Importar departamentos y puestos (AdministradorPuestos)
        $puesto = $this->tenant->conEmpresa($empresaId, fn () => $this->puestos->crear($request->user(), $empresaId, $request->all()));

        return redirect()->route('puestos.index')->with('ok', "Puesto «{$puesto->nombre}» creado correctamente.");
    }

    public function update(Request $request, int $puesto): RedirectResponse
    {
        Gate::authorize('puestos.editar');
        $this->exigirAlcanceDeEmpresa($request->user(), 'puestos.editar');
        [$modelo, $empresaId] = $this->buscar($request, $puesto);

        $this->tenant->conEmpresa($empresaId, fn () => $this->puestos->actualizar($request->user(), $empresaId, $modelo, $request->all()));

        return redirect()->route('puestos.index')->with('ok', "Puesto «{$modelo->nombre}» actualizado correctamente.");
    }

    public function estado(Request $request, int $puesto): RedirectResponse
    {
        Gate::authorize('puestos.eliminar');
        $this->exigirAlcanceDeEmpresa($request->user(), 'puestos.eliminar');
        [$modelo, $empresaId] = $this->buscar($request, $puesto);

        $activo = $request->boolean('activo');
        // C-20: «Antes de dar de baja» si algo vigente lo usa
        $revision = $activo ? null : $this->tenant->conEmpresa($empresaId, fn () => app(AntesDeDarDeBaja::class)->exigirRevisado('puestos', $modelo, $request));
        $this->tenant->conEmpresa($empresaId, fn () => $modelo->forceFill(['activo' => $activo])->save());
        if ($revision !== null && $revision['items'] !== []) {
            $this->tenant->conEmpresa($empresaId, fn () => app(AntesDeDarDeBaja::class)->aplicar('puestos', $modelo, $revision, $request->all(), $request->user()));
        }
        $this->auditoria->auditar($request->user(), $activo ? 'puestos.reactivado' : 'puestos.desactivado', $modelo, ['activo' => ! $activo], ['activo' => $activo]);

        return redirect()->route('puestos.index')->with($activo ? 'ok' : 'aviso', $activo
            ? "Puesto «{$modelo->nombre}» reactivado."
            : "Puesto «{$modelo->nombre}» dado de baja. Puedes reactivarlo con el mismo botón cuando quieras.");
    }

    /**
     * @return array{0: Puesto, 1: int}
     */
    private function buscar(Request $request, int $id): array
    {
        $empresaId = $this->empresa->id($request->user());
        abort_if($empresaId === null, 404);

        $modelo = $this->tenant->conEmpresa($empresaId, fn () => Puesto::find($id));
        abort_if($modelo === null, 404);

        return [$modelo, $empresaId];
    }
}
