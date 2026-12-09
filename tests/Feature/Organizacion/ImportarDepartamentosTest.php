<?php

namespace Tests\Feature\Organizacion;

use App\Models\Departamento;
use App\Models\Empresa;
use App\Models\Importacion;
use App\Models\Puesto;
use App\Models\Sede;
use App\Models\User;
use App\Services\Permisos\AdministradorRoles;
use App\Services\Permisos\Alcance;
use App\Support\Importacion\LectorArchivo;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Nucleo\CreaDatosNucleo;
use Tests\TestCase;
use ZipArchive;

/**
 * Importar departamentos y puestos desde Excel (docs/tecnico/importacion.md,
 * «Importar departamentos y puestos»): una fila por puesto, el departamento
 * se crea una vez, el puesto que ya existe gana la liga sin perder las suyas,
 * sedes por nombre o código (vacío = todas), conflicto de sedes, omitir o
 * actualizar, otra empresa, permisos y la migración de ida y vuelta.
 */
class ImportarDepartamentosTest extends TestCase
{
    use CreaDatosNucleo, RefreshDatabase;

    private Empresa $empresa;

    private Sede $centro;

    private Sede $playa;

    private User $admin;

    private ?User $superadmin = null;

    private const ENCABEZADOS = 'Departamento *,Puesto,Sedes del departamento';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->sembrarCatalogo();
        $this->empresa = $this->crearEmpresa();
        $this->centro = $this->crearSede($this->empresa, 'CEN');
        $this->playa = $this->crearSede($this->empresa, 'PLA');
        $this->admin = $this->crearUsuario($this->empresa, 'Administrador');
    }

    // ------------------------------------------------------------------ Apoyo

    private function enEmpresa(callable $fn, ?Empresa $empresa = null): mixed
    {
        return app(Tenant::class)->conEmpresa(($empresa ?? $this->empresa)->id, $fn);
    }

    /**
     * @param  array<string, Alcance>  $permisos
     */
    private function usuarioCon(array $permisos, string $nombre = 'Capturista de estructura', ?Sede $sede = null): User
    {
        $sa = $this->superadmin ??= $this->crearSuperadmin();
        $roles = app(AdministradorRoles::class);
        $rol = $roles->crearRol($sa, $this->empresa->id, ['nombre' => $nombre, 'nivel_jerarquia' => 45]);
        $roles->sincronizarPermisos($sa, $rol, $permisos);

        return $this->crearUsuario($this->empresa, $nombre, $sede);
    }

    private function subir(User $usuario, string $filas): TestResponse
    {
        return $this->actingAs($usuario)->post('/importar/departamentos', [
            'archivo' => UploadedFile::fake()->createWithContent('departamentos.csv', self::ENCABEZADOS."\n".$filas),
        ]);
    }

    private function guardar(string $existentes = 'omitir', ?User $usuario = null): Importacion
    {
        $i = $this->ultima();
        $this->actingAs($usuario ?? $this->admin)->post(route('importaciones.aplicar', $i), ['existentes' => $existentes])->assertRedirect();

        return $i->fresh();
    }

    private function ultima(): Importacion
    {
        return Importacion::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function estados(Importacion $i): array
    {
        return collect($i->aplicada() ? $i->resultado : $i->filas)->mapWithKeys(fn ($f) => [$f['fila'] => $f['estado']])->all();
    }

    private function filaDe(Importacion $i, int $renglon): array
    {
        return collect($i->aplicada() ? $i->resultado : $i->filas)->firstWhere('fila', $renglon);
    }

    private function depto(string $nombre): ?Departamento
    {
        return $this->enEmpresa(fn () => Departamento::with(['sedes', 'puestos'])->where('nombre', $nombre)->first());
    }

    private function puesto(string $nombre): ?Puesto
    {
        return $this->enEmpresa(fn () => Puesto::with('departamentos')->where('nombre', $nombre)->first());
    }

    private function crearDepto(string $nombre, array $sedes = []): Departamento
    {
        return $this->enEmpresa(function () use ($nombre, $sedes) {
            $d = Departamento::create(['nombre' => $nombre, 'todas_las_sedes' => $sedes === []]);
            $d->sedes()->sync(array_map(fn (Sede $s) => $s->id, $sedes));

            return $d;
        });
    }

    private function crearPuesto(string $nombre, array $deptos): Puesto
    {
        return $this->enEmpresa(function () use ($nombre, $deptos) {
            $p = Puesto::create(['nombre' => $nombre]);
            $p->departamentos()->sync(array_map(fn (Departamento $d) => $d->id, $deptos));

            return $p;
        });
    }

    // ---------------------------------------------------------------- Plantilla

    public function test_plantilla_xlsx_con_ejemplo_de_sede_real_e_instrucciones(): void
    {
        $r = $this->actingAs($this->admin)->get('/importar/departamentos/plantilla')->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $r->headers->get('Content-Type'));
        $this->assertStringContainsString('Plantilla_Departamentos_y_puestos.xlsx', (string) $r->headers->get('Content-Disposition'));

        $ruta = tempnam(sys_get_temp_dir(), 'plantilla');
        file_put_contents($ruta, $r->streamedContent());
        $leido = LectorArchivo::leer($ruta, 'xlsx');
        $this->assertSame(['Departamento *', 'Puesto', 'Sedes del departamento'], $leido['encabezados']);
        $this->assertSame(['Seguridad', 'Agente de seguridad', 'Sede CEN'], $leido['filas'][0]['celdas'], 'el ejemplo usa una sede real');

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($ruta) === true);
        $this->assertStringContainsString('name="Instrucciones"', (string) $zip->getFromName('xl/workbook.xml'));
        $hoja2 = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        $this->assertStringContainsString('Ejemplo de cómo se llena', $hoja2);
        $this->assertStringContainsString('Sede PLA (PLA)', $hoja2);

        // La fila de ejemplo es válida tal cual
        $this->actingAs($this->admin)->post('/importar/departamentos', ['archivo' => new UploadedFile($ruta, 'plantilla.xlsx', null, null, true)])->assertRedirect();
        $this->assertSame([2 => 'nueva'], $this->estados($this->ultima()));

        $this->actingAs($this->admin)->get('/importar/departamentos')->assertOk()
            ->assertSee('Departamentos y puestos')->assertSee('Descargar plantilla')->assertSee('Instrucciones')
            ->assertSee('Departamento + Puesto')->assertSee('Revisar archivo');
    }

    // ------------------------------------------------------ Vista previa y crear

    public function test_vista_previa_no_guarda_y_guardar_crea_departamento_solo_y_con_varios_puestos(): void
    {
        $this->subir($this->admin, "Seguridad,Agente,\nSeguridad,Supervisor,\nSeguridad,Jefe de turno,\nRecepción,,\n")->assertRedirect();
        $i = $this->ultima();
        $this->assertSame([2 => 'nueva', 3 => 'nueva', 4 => 'nueva', 5 => 'nueva'], $this->estados($i));
        $this->assertStringContainsString('Se crea el departamento «Seguridad» (todas las sedes)', $this->filaDe($i, 2)['mensaje']);
        $this->assertStringContainsString('se crea el puesto «Agente» en «Seguridad»', $this->filaDe($i, 2)['mensaje']);
        $this->assertSame('Se crea el puesto «Supervisor» en «Seguridad».', $this->filaDe($i, 3)['mensaje']);
        $this->assertNull($this->depto('Seguridad'), 'la vista previa no guarda');
        $this->assertNull($this->puesto('Agente'));

        $this->actingAs($this->admin)->get(route('importaciones.show', $i))->assertOk()->assertSee('Se crea el departamento');

        $i = $this->guardar();
        $this->assertSame([2 => 'creada', 3 => 'creada', 4 => 'creada', 5 => 'creada'], $this->estados($i));
        $seguridad = $this->depto('Seguridad');
        $this->assertTrue($seguridad->todas_las_sedes);
        $this->assertEqualsCanonicalizing(['Agente', 'Supervisor', 'Jefe de turno'], $seguridad->puestos->pluck('nombre')->all());
        $this->assertSame(1, $this->enEmpresa(fn () => Departamento::where('nombre', 'Seguridad')->count()), 'se crea una sola vez');
        $this->assertCount(0, $this->depto('Recepción')->puestos);

        // Misma auditoría que las pantallas y un evento por importación
        $this->assertDatabaseHas('auditoria', ['evento' => 'departamentos.creado', 'auditable_id' => $seguridad->id]);
        $this->assertDatabaseHas('auditoria', ['evento' => 'puestos.creado', 'auditable_id' => $this->puesto('Agente')->id]);
        $this->assertDatabaseHas('auditoria', ['evento' => 'departamentos.importado', 'auditable_id' => $i->id]);
    }

    public function test_puesto_existente_ligado_a_otro_departamento_gana_la_liga_sin_perder_la_suya(): void
    {
        $limpieza = $this->crearDepto('Limpieza');
        $this->crearPuesto('Supervisor', [$limpieza]);

        $this->subir($this->admin, "Seguridad,supervisor,\n")->assertRedirect();
        $this->assertStringContainsString('el puesto «Supervisor» (ya existe) se liga también a «Seguridad» sin quitarle los que tiene', $this->filaDe($this->ultima(), 2)['mensaje']);
        $this->guardar();

        $this->assertEqualsCanonicalizing(['Limpieza', 'Seguridad'], $this->puesto('Supervisor')->departamentos->pluck('nombre')->all());
        $this->assertSame(1, $this->enEmpresa(fn () => Puesto::count()), 'no se duplica el puesto');
        $this->assertDatabaseHas('auditoria', ['evento' => 'puestos.actualizado', 'auditable_id' => $this->puesto('Supervisor')->id]);

        // Ya ligado = ya existe
        $this->subir($this->admin, "SEGURIDAD,Supervisor,\nLimpieza,Supervisor,\n")->assertRedirect();
        $this->assertSame([2 => 'existe', 3 => 'existe'], $this->estados($this->ultima()));
    }

    public function test_sedes_por_nombre_o_codigo_todas_y_errores_de_sede(): void
    {
        $baja = $this->crearSede($this->empresa, 'BAJ');
        $this->enEmpresa(fn () => $baja->forceFill(['activo' => false])->save());

        $this->subir($this->admin, "Mantenimiento,Técnico,PLA\nMantenimiento,Ayudante,\nClub de playa,,sede cen; Sede PLA\nAma de llaves,Camarista,Todas\n"
            ."Cocina,,Sede Luna\nBar,,BAJ\nSpa,,Todas; PLA\n")->assertRedirect();
        $i = $this->ultima();
        $this->assertSame([2 => 'nueva', 3 => 'nueva', 4 => 'nueva', 5 => 'nueva', 6 => 'error', 7 => 'error', 8 => 'error'], $this->estados($i));
        $this->assertStringContainsString('No existe la sede «Sede Luna»', $this->filaDe($i, 6)['errores']['sede']);
        $this->assertStringContainsString('está dada de baja', $this->filaDe($i, 7)['errores']['sede']);
        $this->assertStringContainsString('«Todas» va sola', $this->filaDe($i, 8)['errores']['sede']);

        $this->guardar();
        $mantenimiento = $this->depto('Mantenimiento');
        $this->assertFalse($mantenimiento->todas_las_sedes);
        $this->assertSame([$this->playa->id], $mantenimiento->sedes->pluck('id')->all(), 'la fila sin sedes toma las del departamento');
        $this->assertCount(2, $mantenimiento->puestos);
        $this->assertEqualsCanonicalizing([$this->centro->id, $this->playa->id], $this->depto('Club de playa')->sedes->pluck('id')->all());
        $this->assertTrue($this->depto('Ama de llaves')->todas_las_sedes);
        $this->assertNull($this->depto('Cocina'));
        $this->assertSame(3, $this->enEmpresa(fn () => Sede::count()), 'nunca se crean sedes');
    }

    public function test_conflicto_de_sedes_en_el_mismo_departamento_y_repetidos(): void
    {
        $this->subir($this->admin, "Mantenimiento,Técnico,PLA\nMantenimiento,Ayudante,CEN\nmantenimiento,Jefe,Sede PLA\nMantenimiento,Técnico,\n")->assertRedirect();
        $i = $this->ultima();
        $this->assertSame([2 => 'nueva', 3 => 'error', 4 => 'nueva', 5 => 'error'], $this->estados($i));
        $this->assertStringContainsString('«Mantenimiento» ya trae otras sedes en la fila 2 («PLA»)', $this->filaDe($i, 3)['errores']['sede']);
        $this->assertStringContainsString('Repetido en el archivo', $this->filaDe($i, 5)['mensaje']);

        // Departamento vacío
        $this->subir($this->admin, ",Agente,\n")->assertRedirect();
        $this->assertSame('error', $this->filaDe($this->ultima(), 2)['estado']);
        $this->assertArrayHasKey('departamento', $this->filaDe($this->ultima(), 2)['errores']);
    }

    // ------------------------------------------------- Ya existe: omitir o actualizar

    public function test_ya_existe_se_omite_o_actualiza_solo_las_sedes_que_vienen(): void
    {
        $seguridad = $this->crearDepto('Seguridad');
        $limpieza = $this->crearDepto('Limpieza', [$this->centro]);
        $this->crearPuesto('Agente', [$seguridad]);

        $csv = "Seguridad,Agente,Sede PLA\nLimpieza,,\nSeguridad,Supervisor,\n";
        $this->subir($this->admin, $csv)->assertRedirect();
        $i = $this->ultima();
        $this->assertSame([2 => 'existe', 3 => 'existe', 4 => 'nueva'], $this->estados($i));
        $this->assertStringContainsString('Ya existe: Seguridad · Agente · Todas las sedes', $this->filaDe($i, 2)['mensaje']);
        $this->assertStringContainsString('Las sedes de «Seguridad» cambian solo si eliges «Actualizar»', $this->filaDe($i, 4)['mensaje']);

        // Omitir: no cambia sedes, pero el puesto nuevo sí se agrega
        $i = $this->guardar('omitir');
        $this->assertSame([2 => 'omitida', 3 => 'omitida', 4 => 'creada'], $this->estados($i));
        $this->assertTrue($this->depto('Seguridad')->todas_las_sedes);
        $this->assertContains('Supervisor', $this->depto('Seguridad')->puestos->pluck('nombre')->all());

        // Actualizar: cambia las sedes que vienen; la celda vacía no borra
        $this->subir($this->admin, $csv)->assertRedirect();
        $i = $this->guardar('actualizar');
        $this->assertSame([2 => 'actualizada', 3 => 'actualizada', 4 => 'actualizada'], $this->estados($i));
        $this->assertFalse($this->depto('Seguridad')->todas_las_sedes);
        $this->assertSame([$this->playa->id], $this->depto('Seguridad')->sedes->pluck('id')->all());
        $this->assertSame([$this->centro->id], $this->depto('Limpieza')->sedes->pluck('id')->all(), 'celda vacía no borra');
        $this->assertDatabaseHas('auditoria', ['evento' => 'departamentos.actualizado', 'auditable_id' => $seguridad->id]);
        $this->assertDatabaseMissing('auditoria', ['evento' => 'departamentos.actualizado', 'auditable_id' => $limpieza->id]);
    }

    public function test_actualizar_en_fila_nueva_cambia_las_sedes_del_departamento_existente(): void
    {
        $this->crearDepto('Seguridad');
        $this->subir($this->admin, "Seguridad,Supervisor,CEN\n")->assertRedirect();
        $i = $this->guardar('actualizar');
        $this->assertSame([2 => 'creada'], $this->estados($i));
        $this->assertStringContainsString('Las sedes de «Seguridad» cambian a: solo en: Sede CEN;', $this->filaDe($i, 2)['mensaje']);
        $this->assertSame([$this->centro->id], $this->depto('Seguridad')->sedes->pluck('id')->all());
    }

    public function test_departamento_dado_de_baja_no_recibe_puestos(): void
    {
        $d = $this->crearDepto('Vigilancia');
        $this->enEmpresa(fn () => $d->forceFill(['activo' => false])->save());

        $this->subir($this->admin, "Vigilancia,Rondín,\nVigilancia,,\n")->assertRedirect();
        $i = $this->ultima();
        $this->assertSame([2 => 'error', 3 => 'existe'], $this->estados($i));
        $this->assertStringContainsString('está dado de baja', $this->filaDe($i, 2)['errores']['departamento']);
        $this->assertStringContainsString('(dado de baja)', $this->filaDe($i, 3)['mensaje']);
    }

    // ------------------------------------------------- Empresas y permisos

    public function test_otra_empresa_no_ve_la_importacion_ni_sus_sedes_ni_sus_catalogos(): void
    {
        $otra = $this->crearEmpresa();
        $this->crearSede($otra, 'OTR');
        $adminOtra = $this->crearUsuario($otra, 'Administrador');
        $ajeno = $this->enEmpresa(fn () => Departamento::create(['nombre' => 'Seguridad']), $otra);

        $this->subir($this->admin, "Seguridad,,OTR\nSeguridad,Agente,\n")->assertRedirect();
        $i = $this->ultima();
        $this->assertStringContainsString('No existe la sede «OTR»', $this->filaDe($i, 2)['errores']['sede']);
        $this->assertSame('nueva', $this->filaDe($i, 3)['estado'], 'el «Seguridad» de otra empresa no cuenta');

        $this->actingAs($adminOtra)->get(route('importaciones.show', $i))->assertNotFound();
        $this->actingAs($adminOtra)->post(route('importaciones.aplicar', $i))->assertNotFound();

        $this->guardar();
        $this->assertNotNull($this->depto('Seguridad'));
        $this->assertCount(0, $this->enEmpresa(fn () => Departamento::find($ajeno->id)->puestos, $otra));
    }

    public function test_boton_y_pantallas_solo_con_el_permiso_importar_y_altas_con_su_permiso(): void
    {
        $url = route('importaciones.create', 'departamentos');
        $this->actingAs($this->admin)->get(route('departamentos.index'))->assertOk()->assertSee($url, false);
        $this->actingAs($this->admin)->get(route('puestos.index'))->assertOk()->assertSee($url, false);

        $consulta = $this->usuarioCon(['departamentos.ver' => Alcance::Empresa, 'puestos.ver' => Alcance::Empresa], 'Consulta de estructura');
        $this->actingAs($consulta)->get(route('departamentos.index'))->assertOk()->assertDontSee($url, false);
        $this->actingAs($consulta)->get(route('puestos.index'))->assertOk()->assertDontSee($url, false);
        $this->actingAs($consulta)->get('/importar/departamentos')->assertForbidden();
        $this->actingAs($consulta)->get('/importar/departamentos/plantilla')->assertForbidden();
        $this->subir($consulta, "Seguridad,,\n")->assertForbidden();

        // Con «importar» pero sin «crear»: las filas nuevas salen con error
        $sinCrear = $this->usuarioCon(['departamentos.ver' => Alcance::Empresa, 'departamentos.importar' => Alcance::Empresa]);
        $this->actingAs($sinCrear)->get('/importar/departamentos')->assertOk()->assertSee('Tu rol no puede dar de alta');
        $this->subir($sinCrear, "Seguridad,,\n")->assertRedirect();
        $this->assertStringContainsString('No tienes permiso para dar de alta departamentos ni puestos', $this->filaDe($this->ultima(), 2)['mensaje']);

        // Crea departamentos pero no puestos: el puesto nuevo es error de su celda
        $soloDeptos = $this->usuarioCon(['departamentos.ver' => Alcance::Empresa, 'departamentos.importar' => Alcance::Empresa, 'departamentos.crear' => Alcance::Empresa], 'Solo departamentos');
        $this->subir($soloDeptos, "Seguridad,,\nSeguridad,Agente,\n")->assertRedirect();
        $i = $this->ultima();
        $this->assertSame([2 => 'nueva', 3 => 'error'], $this->estados($i));
        $this->assertStringContainsString('no tienes permiso para dar de alta puestos', $this->filaDe($i, 3)['errores']['puesto']);

        // Ligar un puesto que ya existe pide «Editar» en Puestos
        $this->crearPuesto('Supervisor', []);
        $conPuestos = $this->usuarioCon(['departamentos.ver' => Alcance::Empresa, 'departamentos.importar' => Alcance::Empresa, 'departamentos.crear' => Alcance::Empresa, 'puestos.crear' => Alcance::Empresa], 'Crea puestos');
        $this->subir($conPuestos, "Seguridad,Agente,\nSeguridad,Supervisor,\n")->assertRedirect();
        $i = $this->ultima();
        $this->assertSame([2 => 'nueva', 3 => 'error'], $this->estados($i));
        $this->assertStringContainsString('pide «Editar» en Puestos', $this->filaDe($i, 3)['errores']['puesto']);

        // Alcance de sede: el catálogo es de toda la empresa
        $deSede = $this->usuarioCon(['departamentos.ver' => Alcance::Sede, 'departamentos.importar' => Alcance::Sede, 'departamentos.crear' => Alcance::Sede], 'Jefe de sede', $this->centro);
        $this->flushSession();
        $this->subir($deSede, "Seguridad,,\n")->assertRedirect();
        $this->assertSame('error', $this->filaDe($this->ultima(), 2)['estado']);
        $this->assertNull($this->depto('Seguridad'));
    }

    // ----------------------------------------------------------- Pantallas

    public function test_las_pantallas_de_alta_y_edicion_siguen_igual_con_el_servicio(): void
    {
        $this->actingAs($this->admin)->post('/departamentos', ['nombre' => '  Club   de Playa ', 'todas_las_sedes' => '0', 'sedes' => [$this->playa->id]])
            ->assertSessionHas('ok', 'Departamento «Club de Playa» creado correctamente.');
        $club = $this->depto('Club de Playa');
        $this->assertSame([$this->playa->id], $club->sedes->pluck('id')->all());
        $this->actingAs($this->admin)->post('/puestos', ['nombre' => 'Salvavidas', 'departamentos' => [$club->id]])
            ->assertSessionHas('ok', 'Puesto «Salvavidas» creado correctamente.');
        $this->assertSame([$club->id], $this->puesto('Salvavidas')->departamentos->pluck('id')->all());
        $this->actingAs($this->admin)->post('/puestos', ['nombre' => 'salvavidas'])->assertSessionHasErrors('nombre');
    }

    // ----------------------------------------------------------- Migración

    public function test_migracion_de_la_accion_importar_ida_y_vuelta(): void
    {
        $ma = fn (string $accion) => DB::table('modulo_acciones')
            ->join('modulos', 'modulos.id', '=', 'modulo_acciones.modulo_id')
            ->join('acciones', 'acciones.id', '=', 'modulo_acciones.accion_id')
            ->where('modulos.clave', 'departamentos')->where('acciones.clave', $accion)->value('modulo_acciones.id');
        $roles = fn (string $accion) => DB::table('rol_permisos')->where('modulo_accion_id', $ma($accion))->orderBy('rol_id')->pluck('alcance', 'rol_id')->all();

        $this->assertNotNull($ma('importar'), 'el catálogo la trae');
        $this->assertNotSame([], $roles('crear'));
        $this->assertSame($roles('crear'), $roles('importar'), 'quien crea departamentos importa, con el mismo alcance');

        $migracion = require database_path('migrations/2026_12_09_000100_accion_importar_en_departamentos.php');
        $migracion->down();
        $this->assertNull($ma('importar'));
        $this->assertTrue(DB::table('acciones')->where('clave', 'importar')->exists(), 'los padrones la siguen usando');

        $migracion->up();
        $this->assertNotNull($ma('importar'));
        $this->assertSame($roles('crear'), $roles('importar'));
        $migracion->up(); // dos veces no duplica
        $this->assertSame($roles('crear'), $roles('importar'));
    }
}
