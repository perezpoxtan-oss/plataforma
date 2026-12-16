<?php

namespace Tests\Feature\Organizacion;

use App\Models\Colaborador;
use App\Models\Departamento;
use App\Models\Empresa;
use App\Models\Puesto;
use App\Models\Sede;
use App\Models\Turno;
use App\Models\User;
use App\Services\Permisos\AdministradorRoles;
use App\Services\Permisos\Alcance;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Nucleo\CreaDatosNucleo;
use Tests\TestCase;

/**
 * Rendimiento de Colaboradores (15/12/2026): la lista va por páginas y el
 * buscador y los filtros se aplican en el servidor, sin perder el alcance
 * por sede ni la empresa, y «Exportar a Excel» lleva todas las coincidencias.
 */
class ColaboradoresPaginacionTest extends TestCase
{
    use CreaDatosNucleo, RefreshDatabase;

    private Empresa $empresa;

    private Sede $centro;

    private Sede $playa;

    private User $admin;

    private Departamento $cocina;

    private Departamento $seguridad;

    private Puesto $chef;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sembrarCatalogo();
        $this->empresa = $this->crearEmpresa();
        $this->centro = $this->crearSede($this->empresa, 'CEN');
        $this->playa = $this->crearSede($this->empresa, 'PLA');
        $this->admin = $this->crearUsuario($this->empresa, 'Administrador');
        [$this->cocina, $this->seguridad, $this->chef] = $this->enEmpresa(fn () => [
            Departamento::create(['nombre' => 'Cocina', 'todas_las_sedes' => true]),
            Departamento::create(['nombre' => 'Seguridad', 'todas_las_sedes' => true]),
            Puesto::create(['nombre' => 'Chef ejecutivo']),
        ]);
    }

    private function enEmpresa(callable $fn, ?Empresa $empresa = null): mixed
    {
        return app(Tenant::class)->conEmpresa(($empresa ?? $this->empresa)->id, $fn);
    }

    private function crear(string $num, string $nombre, string $paterno, ?Sede $sede, array $extra = [], array $adicionales = []): Colaborador
    {
        return $this->enEmpresa(function () use ($num, $nombre, $paterno, $sede, $extra, $adicionales) {
            $c = Colaborador::create(array_merge(['num_empleado' => $num, 'nombre' => $nombre, 'apellido_paterno' => $paterno, 'sede_id' => $sede?->id], $extra));
            $c->sedesAdicionales()->sync(array_map(fn (Sede $s) => $s->id, $adicionales));

            return $c;
        });
    }

    /** $n colaboradores de relleno en la sede indicada. */
    private function relleno(int $n, Sede $sede, string $prefijo = 'R', array $extra = []): void
    {
        for ($i = 1; $i <= $n; $i++) {
            $this->crear($prefijo.str_pad((string) $i, 4, '0', STR_PAD_LEFT), 'Relleno', 'Lista', $sede, $extra);
        }
    }

    private function fichas(string $html): int
    {
        return substr_count($html, 'data-colaborador data-registro');
    }

    public function test_la_lista_va_por_paginas_de_sesenta_con_el_total_real(): void
    {
        $this->relleno(130, $this->centro);

        $html = $this->actingAs($this->admin)->get('/colaboradores')->assertOk()
            ->assertSee('130 colaboradores · página 1 de 3')
            ->assertSee('page=2', false)
            ->getContent();
        $this->assertSame(60, $this->fichas($html));
        // Los más recientes primero, como antes
        $this->assertStringContainsString('#R0130', $html);
        $this->assertStringNotContainsString('#R0070<', $html);

        $html = $this->actingAs($this->admin)->get('/colaboradores?page=3')->assertOk()->assertSee('página 3 de 3')->getContent();
        $this->assertSame(10, $this->fichas($html));
        $this->assertStringContainsString('#R0001', $html);

        // Una página que ya no existe lleva a la última
        $this->actingAs($this->admin)->get('/colaboradores?page=9')->assertRedirect();
        $this->assertStringContainsString('page=3', $this->actingAs($this->admin)->get('/colaboradores?page=9')->headers->get('Location'));
    }

    public function test_busca_por_nombre_numero_puesto_y_departamento_en_toda_la_lista(): void
    {
        $this->relleno(70, $this->centro);
        $laura = $this->crear('E-0012', 'Laura', 'Gómez', $this->centro, ['puesto_id' => $this->chef->id, 'departamento_id' => $this->cocina->id]);
        $this->relleno(70, $this->centro, 'S');

        // Por nombre y apellido (en cualquier orden, sin importar mayúsculas)
        $this->actingAs($this->admin)->get('/colaboradores?q=gómez+LAURA')->assertOk()
            ->assertSee('1 colaborador con estos filtros')->assertSee('id="colaborador-'.$laura->id.'"', false)
            ->assertSee('value="gómez LAURA"', false);
        // Por número, con o sin «#»
        foreach (['E-0012', '#E-0012', 'e-001'] as $numero) {
            $html = $this->actingAs($this->admin)->get('/colaboradores?q='.urlencode($numero))->assertOk()->getContent();
            $this->assertStringContainsString('id="colaborador-'.$laura->id.'"', $html, $numero);
            $this->assertSame(1, $this->fichas($html), $numero);
        }
        // Por puesto y por departamento
        $this->actingAs($this->admin)->get('/colaboradores?q=chef')->assertSee('id="colaborador-'.$laura->id.'"', false)->assertSee('1 colaborador con estos filtros');
        $this->actingAs($this->admin)->get('/colaboradores?q=cocina')->assertSee('id="colaborador-'.$laura->id.'"', false);
        // Los enlaces de Privacidad usan ?buscar=
        $this->actingAs($this->admin)->get('/colaboradores?buscar=Laura+Gómez')->assertSee('id="colaborador-'.$laura->id.'"', false);
        // Sin coincidencias
        $this->actingAs($this->admin)->get('/colaboradores?q=zzzz')->assertOk()
            ->assertSee('0 colaboradores con estos filtros')->assertSee('No hay colaboradores que coincidan con tu búsqueda.')
            ->assertDontSee('Todavía no hay colaboradores registrados.');
        // Comodines de SQL no rompen la búsqueda
        $this->actingAs($this->admin)->get('/colaboradores?q=%25_')->assertOk()->assertSee('0 colaboradores');
    }

    public function test_filtros_combinados_de_sede_departamento_turno_y_registro(): void
    {
        $turno = $this->enEmpresa(fn () => Turno::create(['nombre' => 'Matutino', 'hora_inicio' => '07:00', 'hora_fin' => '15:00', 'todas_las_sedes' => true, 'activo' => true]));
        $a = $this->crear('A-1', 'Ana', 'Cocina', $this->centro, ['departamento_id' => $this->cocina->id, 'turno_id' => $turno->id]);
        $b = $this->crear('B-1', 'Beto', 'Cocina', $this->playa, ['departamento_id' => $this->cocina->id]);
        // Sede adicional: también cuenta para el filtro de sede
        $c = $this->crear('C-1', 'Carla', 'Cocina', $this->centro, ['departamento_id' => $this->cocina->id], [$this->playa]);
        $d = $this->crear('D-1', 'Dora', 'Guardia', $this->playa, ['departamento_id' => $this->seguridad->id]);
        $p = $this->enEmpresa(function () {
            $p = Colaborador::create(['num_empleado' => null, 'nombre' => 'Pepe', 'apellido_paterno' => 'Caseta', 'sede_id' => $this->playa->id]);
            $p->forceFill(['provisional' => true])->save();

            return $p;
        });

        $ids = fn (string $url) => collect([$a, $b, $c, $d, $p])->filter(fn ($x) => str_contains($this->actingAs($this->admin)->get($url)->assertOk()->getContent(), 'id="colaborador-'.$x->id.'"'))
            ->map(fn ($x) => $x->num_empleado ?? 'P')->values()->all();

        $this->assertSame(['B-1', 'C-1', 'D-1', 'P'], $ids('/colaboradores?sede='.$this->playa->id));
        $this->assertSame(['B-1', 'C-1'], $ids('/colaboradores?sede='.$this->playa->id.'&depto='.$this->cocina->id));
        $this->assertSame(['A-1'], $ids('/colaboradores?depto='.$this->cocina->id.'&turno='.$turno->id));
        $this->assertSame(['B-1', 'C-1'], $ids('/colaboradores?depto='.$this->cocina->id.'&turno=sin'));
        $this->assertSame(['C-1'], $ids('/colaboradores?sede='.$this->playa->id.'&depto='.$this->cocina->id.'&q=carla'));
        $this->assertSame(['P'], $ids('/colaboradores?registro=provisional'));

        // Las listas muestran lo elegido
        $this->actingAs($this->admin)->get('/colaboradores?sede='.$this->playa->id.'&turno=sin')
            ->assertSee('<option value="'.$this->playa->id.'" selected>', false)->assertSee('<option value="sin" selected>', false);

        // El aviso de altas por verificar cuenta todo, no solo lo filtrado
        $this->actingAs($this->admin)->get('/colaboradores?sede='.$this->centro->id)->assertSee('Por verificar (1)');
    }

    public function test_los_filtros_se_conservan_al_volver_y_limpiar_los_quita(): void
    {
        $this->crear('A-1', 'Ana', 'Uno', $this->centro);
        $b = $this->crear('B-1', 'Beto', 'Dos', $this->playa);

        $this->actingAs($this->admin)->get('/colaboradores?sede='.$this->playa->id)->assertSee('1 colaborador con estos filtros');
        // Al volver desde el menú (sin filtros en la dirección) se conservan
        $this->actingAs($this->admin)->get('/colaboradores')->assertSee('1 colaborador con estos filtros')->assertSee('Limpiar')
            ->assertSee('id="colaborador-'.$b->id.'"', false);
        // «Limpiar» los quita
        $this->actingAs($this->admin)->get('/colaboradores?limpiar=1')->assertSee('2 colaboradores')->assertDontSee('con estos filtros');
        $this->actingAs($this->admin)->get('/colaboradores')->assertSee('2 colaboradores')->assertDontSee('con estos filtros');
    }

    public function test_despues_de_una_accion_regresa_a_la_misma_pagina_y_filtros(): void
    {
        $this->relleno(70, $this->centro);
        $primero = $this->enEmpresa(fn () => Colaborador::where('num_empleado', 'R0001')->firstOrFail());
        $lista = route('colaboradores.index', ['q' => 'relleno', 'page' => 2]);

        $this->actingAs($this->admin)->from($lista)->patch("/colaboradores/{$primero->id}/estado", ['activo' => '0'])
            ->assertRedirect($lista);
        // Desde otra dirección (o de otro sitio) vuelve a la lista sin más
        $this->actingAs($this->admin)->from('https://otro.example/colaboradores?page=2')->patch("/colaboradores/{$primero->id}/estado", ['activo' => '1'])
            ->assertRedirect(route('colaboradores.index'));
    }

    public function test_alcance_por_sede_y_empresa_se_respetan_con_filtros_y_busqueda(): void
    {
        $this->crear('C-1', 'Carmen', 'Centro', $this->centro);
        $pla = $this->crear('P-1', 'Carmen', 'Playa', $this->playa);
        $otra = $this->crearEmpresa('Hotel Dos');
        $sedeOtra = $this->crearSede($otra, 'OTR');
        $ajena = $this->enEmpresa(fn () => Colaborador::create(['num_empleado' => 'X-1', 'nombre' => 'Carmen', 'apellido_paterno' => 'Ajena', 'sede_id' => $sedeOtra->id]), $otra);

        $sa = $this->crearSuperadmin();
        $roles = app(AdministradorRoles::class);
        $rol = $roles->crearRol($sa, $this->empresa->id, ['nombre' => 'Gerente', 'nivel_jerarquia' => 40]);
        $roles->sincronizarPermisos($sa, $rol, ['colaboradores.ver' => Alcance::Sede, 'colaboradores.exportar' => Alcance::Sede]);
        $gerente = $this->crearUsuario($this->empresa, 'Gerente', $this->playa);

        // Pedir la sede ajena por la dirección no abre nada
        $this->actingAs($gerente)->get('/colaboradores?sede='.$this->centro->id)->assertOk()->assertSee('0 colaboradores')->assertDontSee('Centro');
        $html = $this->actingAs($gerente)->get('/colaboradores?q=carmen')->assertOk()->assertSee('1 colaborador con estos filtros')->getContent();
        $this->assertStringContainsString('id="colaborador-'.$pla->id.'"', $html);
        $this->assertStringNotContainsString('Ajena', $html);
        $this->assertStringNotContainsString('id="colaborador-'.$ajena->id.'"', $html);

        $csv = $this->actingAs($gerente)->get('/colaboradores/exportar?q=carmen')->assertOk()->streamedContent();
        $this->assertStringContainsString('P-1', $csv);
        $this->assertStringNotContainsString('C-1', $csv);
        $this->assertStringNotContainsString('X-1', $csv);

        // El administrador de la empresa tampoco ve la otra empresa
        $this->actingAs($this->admin)->get('/colaboradores?q=ajena')->assertSee('0 colaboradores');
    }

    public function test_exportar_lleva_todas_las_coincidencias_del_filtro_no_solo_la_pagina(): void
    {
        $this->relleno(75, $this->playa, 'P', ['departamento_id' => $this->cocina->id]);
        $this->relleno(5, $this->centro, 'C', ['departamento_id' => $this->cocina->id]);
        $this->relleno(5, $this->playa, 'G', ['departamento_id' => $this->seguridad->id]);

        $html = $this->actingAs($this->admin)->get('/colaboradores?sede='.$this->playa->id.'&depto='.$this->cocina->id)->assertOk()->getContent();
        $this->assertSame(60, $this->fichas($html));
        // El botón lleva los mismos filtros
        $this->assertStringContainsString(e(route('colaboradores.exportar', ['sede' => $this->playa->id, 'depto' => $this->cocina->id])), $html);

        $csv = $this->actingAs($this->admin)->get('/colaboradores/exportar?sede='.$this->playa->id.'&depto='.$this->cocina->id)->assertOk()->streamedContent();
        $filas = array_values(array_filter(explode("\n", trim($csv))));
        $this->assertCount(76, $filas, 'Encabezado + las 75 coincidencias');
        $this->assertStringNotContainsString('C0001', $csv);
        $this->assertStringNotContainsString('G0001', $csv);

        // Sin filtros, todos
        $csv = $this->actingAs($this->admin)->get('/colaboradores/exportar')->assertOk()->streamedContent();
        $this->assertCount(86, array_filter(explode("\n", trim($csv))));
    }

    public function test_la_lista_de_es_el_mismo_solo_viaja_si_hay_altas_por_verificar_en_la_pagina(): void
    {
        $ana = $this->crear('A-1', 'Ana', 'Validada', $this->centro);
        $this->actingAs($this->admin)->get('/colaboradores')->assertOk()
            ->assertDontSee('<option value="'.$ana->id.'">Ana Validada', false);

        $this->enEmpresa(function () {
            $p = Colaborador::create(['num_empleado' => null, 'nombre' => 'Pepe', 'apellido_paterno' => 'Caseta', 'sede_id' => $this->centro->id]);
            $p->forceFill(['provisional' => true])->save();
        });
        $this->actingAs($this->admin)->get('/colaboradores')->assertOk()
            ->assertSee('<option value="'.$ana->id.'">Ana Validada · #A-1', false)->assertSee('Es el mismo');
    }
}
