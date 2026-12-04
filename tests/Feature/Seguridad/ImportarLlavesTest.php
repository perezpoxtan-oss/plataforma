<?php

namespace Tests\Feature\Seguridad;

use App\Models\Empresa;
use App\Models\Espacio;
use App\Models\GrupoEspacio;
use App\Models\Importacion;
use App\Models\Llave;
use App\Models\Sede;
use App\Models\User;
use App\Services\Espacios\AdministradorEspacios;
use App\Services\Llaves\AdministradorLlaves;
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
 * Importar llaves desde Excel (docs/tecnico/importacion.md, «Importar
 * llaves»): plantilla .xlsx con instrucciones, vista previa sin guardar,
 * crear con lugares por ruta, secciones y horarios, ya existe (omitir o
 * actualizar sin borrar), errores por celda, otra empresa, permisos y la
 * migración de la acción «importar» de ida y vuelta.
 */
class ImportarLlavesTest extends TestCase
{
    use CreaDatosNucleo, RefreshDatabase;

    private Empresa $empresa;

    private Sede $centro;

    private Sede $playa;

    private User $admin;

    private ?User $superadmin = null;

    private const ENCABEZADOS = 'Sede *,Nombre de la llave *,Descripción de accesos *,Tipo de dispositivo,Alcance de apertura,Lugares que abre,Especificar espacio,Horarios de apertura';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->sembrarCatalogo();
        $this->empresa = $this->crearEmpresa();
        $this->centro = $this->crearSede($this->empresa, 'CEN');
        $this->playa = $this->crearSede($this->empresa, 'PLA');
        $this->admin = $this->crearUsuario($this->empresa, 'Administrador');

        // Zonas y edificios de la sede Centro: «101» existe en dos torres (ambiguo sin su ruta)
        $this->enEmpresa(function () {
            $espacios = app(AdministradorEspacios::class);
            foreach (['Torre A', 'Torre B'] as $torre) {
                $zona = $espacios->crear($this->admin, $this->centro, null, Espacio::EDIFICIO, ['nombre' => $torre]);
                $piso = $espacios->crear($this->admin, $this->centro, $zona, Espacio::AREA, ['nombre' => 'Piso 1']);
                $espacios->crear($this->admin, $this->centro, $piso, Espacio::AREA_ESPECIFICA, ['nombre' => '101']);
                if ($torre === 'Torre A') {
                    $espacios->crear($this->admin, $this->centro, $piso, Espacio::AREA_ESPECIFICA, ['nombre' => '102']);
                }
            }
            GrupoEspacio::create(['sede_id' => $this->centro->id, 'nombre' => 'Vista al mar']);
        });
    }

    // ------------------------------------------------------------------ Apoyo

    private function enEmpresa(callable $fn, ?Empresa $empresa = null): mixed
    {
        return app(Tenant::class)->conEmpresa(($empresa ?? $this->empresa)->id, $fn);
    }

    /**
     * @param  array<string, Alcance>  $permisos
     */
    private function usuarioCon(array $permisos, string $nombre = 'Capturista de llaves'): User
    {
        $sa = $this->superadmin ??= $this->crearSuperadmin();
        $roles = app(AdministradorRoles::class);
        $rol = $roles->crearRol($sa, $this->empresa->id, ['nombre' => $nombre, 'nivel_jerarquia' => 45]);
        $roles->sincronizarPermisos($sa, $rol, $permisos);

        return $this->crearUsuario($this->empresa, $nombre);
    }

    private function subir(User $usuario, string $contenido, string $nombre = 'llaves.csv'): TestResponse
    {
        return $this->actingAs($usuario)->post('/importar/llaves', ['archivo' => UploadedFile::fake()->createWithContent($nombre, $contenido)]);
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

    private function llave(string $nombre, ?Sede $sede = null): ?Llave
    {
        return $this->enEmpresa(fn () => Llave::with(['espacios', 'grupos', 'horarios'])
            ->where('sede_id', ($sede ?? $this->centro)->id)->where('nomenclatura', $nombre)->first());
    }

    private function espacio(string $torre, ?string $piso = null, ?string $cuarto = null): Espacio
    {
        return $this->enEmpresa(function () use ($torre, $piso, $cuarto) {
            $nodo = Espacio::where('sede_id', $this->centro->id)->whereNull('padre_id')->where('nombre', $torre)->firstOrFail();
            foreach (array_filter([$piso, $cuarto]) as $nombre) {
                $nodo = Espacio::where('padre_id', $nodo->id)->where('nombre', $nombre)->firstOrFail();
            }

            return $nodo;
        });
    }

    /** @param  array<string, mixed>  $datos */
    private function crearLlave(array $datos): Llave
    {
        return $this->enEmpresa(fn () => app(AdministradorLlaves::class)->crear($this->admin, $datos + [
            'sede_id' => $this->centro->id, 'descripcion' => 'Descripción', 'tipo_dispositivo' => 'metalica', 'alcance' => 'global',
        ]));
    }

    // ---------------------------------------------------------------- Plantilla

    public function test_plantilla_xlsx_con_encabezados_ejemplo_con_sede_real_e_instrucciones(): void
    {
        $r = $this->actingAs($this->admin)->get('/importar/llaves/plantilla')->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $r->headers->get('Content-Type'));
        $this->assertStringContainsString('Plantilla_Catalogo_de_llaves.xlsx', (string) $r->headers->get('Content-Disposition'));

        $ruta = tempnam(sys_get_temp_dir(), 'plantilla');
        file_put_contents($ruta, $r->streamedContent());
        $leido = LectorArchivo::leer($ruta, 'xlsx');
        $this->assertSame(['Sede *', 'Nombre de la llave *', 'Descripción de accesos *', 'Tipo de dispositivo', 'Alcance de apertura', 'Lugares que abre'], array_slice($leido['encabezados'], 0, 6));
        $this->assertContains('Horarios de apertura', $leido['encabezados']);
        $this->assertContains('Etiqueta NFC / RFID', $leido['encabezados']);
        $this->assertSame('Sede CEN', $leido['filas'][0]['celdas'][0], 'el ejemplo usa una sede real');

        // Segunda hoja «Instrucciones» con los valores aceptados (el lector solo lee la primera)
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($ruta) === true);
        $this->assertStringContainsString('name="Instrucciones"', (string) $zip->getFromName('xl/workbook.xml'));
        $hoja2 = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        $this->assertStringContainsString('Metálica tradicional', $hoja2);
        $this->assertStringContainsString('Lugares que abre, según el alcance', $hoja2);

        // La fila de ejemplo de la plantilla es válida tal cual
        $this->actingAs($this->admin)->post('/importar/llaves', ['archivo' => new UploadedFile($ruta, 'plantilla.xlsx', null, null, true)])->assertRedirect();
        $this->assertSame([2 => 'nueva'], $this->estados($this->ultima()));

        $this->actingAs($this->admin)->get('/importar/llaves')->assertOk()
            ->assertSee('Importar desde Excel: Catálogo de llaves')->assertSee('Descargar plantilla')->assertSee('Instrucciones')
            ->assertSee('Sede + Nombre de la llave')->assertSee('Revisar archivo');
    }

    // ------------------------------------------------------ Vista previa y crear

    public function test_vista_previa_no_guarda_y_guardar_crea_con_lugares_secciones_y_horarios(): void
    {
        $csv = self::ENCABEZADOS."\n"
            ."Sede CEN,LL-01,Site de TI,,,,,\n"
            ."CEN,ll  02,Cuartos de la torre A,Tarjeta,Cuarto,Torre A > Piso 1 > 101; Torre A › Piso 1 › 102,,Matutino 07:00-15:00; Nocturno 23:00-07:00\n"
            ."Sede CEN,LL-03,Piso 1 de la torre A,RFID,Piso,Torre A > Piso 1,,\n"
            ."Sede CEN,LL-04,Sección vista al mar,Huella,Sección,vista al mar,,\n"
            ."Sede CEN,LL-05,Cuarto de máquinas,PIN,Otra,,Cuarto de máquinas,\n"
            ."Sede CEN,LL-06,Solo el 102,,Área específica / Cuarto,102,,\n"
            ."Sede PLA,LL-01,Misma llave en otra sede,Metálica,Global,,,\n";
        $antes = DB::table('llaves')->count();

        $this->subir($this->admin, $csv)->assertRedirect();
        $i = $this->ultima();
        $this->assertSame([2 => 'nueva', 3 => 'nueva', 4 => 'nueva', 5 => 'nueva', 6 => 'nueva', 7 => 'nueva', 8 => 'nueva'], $this->estados($i));
        $this->assertSame($antes, DB::table('llaves')->count(), 'la vista previa no guarda nada');

        $this->actingAs($this->admin)->post(route('importaciones.aplicar', $i))->assertRedirect(route('importaciones.show', $i))
            ->assertSessionHas('ok', fn ($m) => str_contains($m, '7 nuevos'));

        $global = $this->llave('LL-01');
        $this->assertSame(['metalica', 'global'], [$global->tipo_dispositivo, $global->alcance], 'vacío = Metálica y Global');

        $cuartos = $this->llave('LL 02');
        $this->assertSame(['electronica_rfid', 'area'], [$cuartos->tipo_dispositivo, $cuartos->alcance]);
        $this->assertEqualsCanonicalizing(['101', '102'], $cuartos->espacios->pluck('nombre')->all());
        $this->assertSame($this->espacio('Torre A', 'Piso 1', '101')->id, $cuartos->espacios->firstWhere('nombre', '101')->id);
        $this->assertSame(['Matutino 07:00-15:00', 'Nocturno 23:00-07:00'], $cuartos->horarios->map(fn ($h) => $h->nombre.' '.$h->inicio().'-'.$h->fin())->sort()->values()->all());

        $this->assertSame([$this->espacio('Torre A', 'Piso 1')->id], $this->llave('LL-03')->espacios->pluck('id')->all());
        $this->assertSame(['biometrica', 'seccion', ['Vista al mar']], [$this->llave('LL-04')->tipo_dispositivo, $this->llave('LL-04')->alcance, $this->llave('LL-04')->grupos->pluck('nombre')->all()]);
        $this->assertSame(['clave_pin', 'otra', 'Cuarto de máquinas'], [$this->llave('LL-05')->tipo_dispositivo, $this->llave('LL-05')->alcance, $this->llave('LL-05')->alcance_otro]);
        $this->assertSame([$this->espacio('Torre A', 'Piso 1', '102')->id], $this->llave('LL-06')->espacios->pluck('id')->all(), '«102» basta si no se repite');
        $this->assertNotNull($this->llave('LL-01', $this->playa), 'el mismo nombre en otra sede es otra llave');
    }

    // ------------------------------------------------------------- Errores

    public function test_errores_por_celda_lugares_ambiguos_o_inexistentes_horarios_y_repetidos(): void
    {
        $csv = self::ENCABEZADOS."\n"
            ."Sede CEN,LL-10,Bien,,,,,\n"
            ."Sede CEN,LL-11,Ambigua,,Cuarto,101,,\n"
            ."Sede CEN,ll-10,Repetida,,,,,\n"
            ."Sede Luna,LL-12,Sin sede,,,,,\n"
            ."Sede CEN,LL-13,Tipo raro,Madera,,,,\n"
            ."Sede CEN,LL-14,No existe,,Piso,Torre Z > Piso 9,,\n"
            ."Sede CEN,LL-15,Horario sin nombre,,,,,07:00-15:00\n"
            ."Sede CEN,LL-16,Piso sin lugares,,Piso,,,\n"
            ."Sede CEN,LL-17,Global con lugares,,Global,Torre A,,\n"
            ."Sede CEN,LL-18,Nivel equivocado,,Piso,Torre A,,\n"
            ."Sede CEN,LL-19,Otra sin espacio,,Otra,,,\n"
            .",LL-20,,,,,,\n";
        $this->subir($this->admin, $csv)->assertRedirect();
        $i = $this->ultima();

        $this->assertSame('nueva', $this->estados($i)[2]);
        foreach (range(3, 13) as $renglon) {
            $this->assertSame('error', $this->estados($i)[$renglon], "renglón {$renglon}");
        }
        $this->assertStringContainsString('está en varios lugares de la sede', $this->filaDe($i, 3)['errores']['lugares']);
        $this->assertStringContainsString('Torre A > Piso 1 > 101', $this->filaDe($i, 3)['errores']['lugares']);
        $this->assertStringContainsString('Repetido en el archivo', $this->filaDe($i, 4)['mensaje']);
        $this->assertStringContainsString('No existe la sede «Sede Luna»', $this->filaDe($i, 5)['errores']['sede']);
        $this->assertStringContainsString('«Madera» no es un tipo de dispositivo válido', $this->filaDe($i, 6)['errores']['tipo_dispositivo']);
        $this->assertStringContainsString('No existe «Torre Z > Piso 9»', $this->filaDe($i, 7)['errores']['lugares']);
        $this->assertStringContainsString('le falta el nombre', $this->filaDe($i, 8)['errores']['horarios']);
        $this->assertStringContainsString('escribe aquí los pisos que abre', $this->filaDe($i, 9)['errores']['lugares']);
        $this->assertStringContainsString('no se escriben lugares', $this->filaDe($i, 10)['errores']['lugares']);
        $this->assertStringContainsString('no es del nivel que pide el alcance', $this->filaDe($i, 11)['errores']['lugares']);
        $this->assertStringContainsString('Escribe qué espacio abre', $this->filaDe($i, 12)['errores']['alcance_otro']);
        $this->assertArrayHasKey('sede', $this->filaDe($i, 13)['errores']);
        $this->assertArrayHasKey('descripcion', $this->filaDe($i, 13)['errores'], 'todos los errores de la fila a la vez');

        // Guardar: solo la buena; las demás se reportan
        $this->actingAs($this->admin)->post(route('importaciones.aplicar', $i))->assertRedirect();
        $this->assertNotNull($this->llave('LL-10'));
        $this->assertNull($this->llave('LL-11'));
        $this->assertSame('error', $this->estados($i->fresh())[3]);
    }

    // ---------------------------------------------- Ya existe: omitir o actualizar

    public function test_ya_existe_se_omite_o_se_actualiza_sin_borrar_lo_que_viene_vacio(): void
    {
        $this->crearLlave(['nomenclatura' => 'LL-30', 'descripcion' => 'Vieja', 'horario_nombre' => ['Matutino'], 'horario_inicio' => ['07:00'], 'horario_fin' => ['15:00'], 'costo_reposicion' => '350']);
        $this->crearLlave(['nomenclatura' => 'LL-31', 'horario_nombre' => ['Nocturno'], 'horario_inicio' => ['23:00'], 'horario_fin' => ['07:00']]);
        $baja = $this->crearLlave(['nomenclatura' => 'LL-32', 'descripcion' => 'De baja']);
        $this->enEmpresa(fn () => $baja->forceFill(['activo' => false])->save());

        $csv = self::ENCABEZADOS."\n"
            ."Sede CEN,ll-30,Nueva descripción,Tarjeta,Cuarto,Torre A > Piso 1 > 101,,\n"
            ."CEN,LL-31,,,,,,24 horas\n"
            ."Sede CEN,LL-32,Corregida,,,,,\n";

        // Omitir (la opción por omisión): nada cambia
        $this->subir($this->admin, $csv)->assertRedirect();
        $i = $this->ultima();
        $this->assertSame([2 => 'existe', 3 => 'existe', 4 => 'existe'], $this->estados($i));
        $this->assertTrue($this->filaDe($i, 2)['actualizable']);
        $this->assertStringContainsString('Ya existe: LL-30 · Vieja', $this->filaDe($i, 2)['mensaje']);
        $this->assertStringContainsString('(dada de baja)', $this->filaDe($i, 4)['mensaje']);
        $this->actingAs($this->admin)->post(route('importaciones.aplicar', $i), ['existentes' => 'omitir'])->assertRedirect();
        $this->assertSame('Vieja', $this->llave('LL-30')->descripcion);

        // Actualizar: solo cambian las celdas con valor
        $this->subir($this->admin, $csv)->assertRedirect();
        $i = $this->ultima();
        $this->actingAs($this->admin)->post(route('importaciones.aplicar', $i), ['existentes' => 'actualizar'])->assertRedirect();
        $this->assertSame([2 => 'actualizada', 3 => 'actualizada', 4 => 'actualizada'], $this->estados($i->fresh()));

        $l30 = $this->llave('LL-30');
        $this->assertSame(['Nueva descripción', 'electronica_rfid', 'area'], [$l30->descripcion, $l30->tipo_dispositivo, $l30->alcance]);
        $this->assertSame([$this->espacio('Torre A', 'Piso 1', '101')->id], $l30->espacios->pluck('id')->all());
        $this->assertSame(['Matutino'], $l30->horarios->pluck('nombre')->all(), 'horarios vacíos = se quedan');
        $this->assertSame('350.00', (string) $l30->costo_reposicion, 'costo vacío = se queda');

        $l31 = $this->llave('LL-31');
        $this->assertSame('Descripción', $l31->descripcion, 'descripción vacía = se queda');
        $this->assertCount(0, $l31->horarios, '«24 horas» quita los horarios');

        $l32 = $this->llave('LL-32');
        $this->assertSame('Corregida', $l32->descripcion);
        $this->assertFalse($l32->activo, 'importar no reactiva');
    }

    public function test_cambiar_el_alcance_al_actualizar_pide_los_lugares_nuevos(): void
    {
        $this->crearLlave(['nomenclatura' => 'LL-40']);
        $this->subir($this->admin, self::ENCABEZADOS."\nSede CEN,LL-40,,,Piso,,,\n")->assertRedirect();
        $fila = $this->filaDe($this->ultima(), 2);
        $this->assertSame('existe', $fila['estado']);
        $this->assertStringContainsString('escribe aquí los pisos que abre', $fila['no_actualiza']);
    }

    // ------------------------------------------------- Empresas y permisos

    public function test_otra_empresa_no_ve_la_importacion_ni_sus_sedes(): void
    {
        $otra = $this->crearEmpresa();
        $this->crearSede($otra, 'OTR');
        $adminOtra = $this->crearUsuario($otra, 'Administrador');

        $this->subir($this->admin, self::ENCABEZADOS."\nSede OTR,LL-50,Ajena,,,,,\n")->assertRedirect();
        $i = $this->ultima();
        $this->assertStringContainsString('No existe la sede «Sede OTR»', $this->filaDe($i, 2)['errores']['sede']);

        $this->actingAs($adminOtra)->get(route('importaciones.show', $i))->assertNotFound();
        $this->actingAs($adminOtra)->post(route('importaciones.aplicar', $i))->assertNotFound();
    }

    public function test_boton_y_pantallas_solo_con_el_permiso_importar_y_altas_solo_con_crear(): void
    {
        $this->actingAs($this->admin)->get(route('llaves.index'))->assertOk()->assertSee(route('importaciones.create', 'llaves'), false);

        $agente = $this->usuarioCon(['llaves.ver' => Alcance::Empresa], 'Consulta de llaves');
        $this->actingAs($agente)->get(route('llaves.index'))->assertOk()->assertDontSee(route('importaciones.create', 'llaves'), false);
        $this->actingAs($agente)->get('/importar/llaves')->assertForbidden();
        $this->actingAs($agente)->get('/importar/llaves/plantilla')->assertForbidden();
        $this->actingAs($agente)->post('/importar/llaves', ['archivo' => UploadedFile::fake()->createWithContent('x.csv', self::ENCABEZADOS."\n")])->assertForbidden();

        // Con «importar» pero sin «crear»: las filas nuevas salen con error
        $sinCrear = $this->usuarioCon(['llaves.ver' => Alcance::Empresa, 'llaves.importar' => Alcance::Empresa]);
        $this->actingAs($sinCrear)->get('/importar/llaves')->assertOk()->assertSee('Tu rol no puede dar de alta llaves');
        $this->subir($sinCrear, self::ENCABEZADOS."\nSede CEN,LL-60,Sin permiso,,,,,\n")->assertRedirect();
        $this->assertStringContainsString('No tienes permiso para dar de alta llaves', $this->filaDe($this->ultima(), 2)['mensaje']);
    }

    // ----------------------------------------------------------- Migración

    public function test_migracion_de_la_accion_importar_ida_y_vuelta(): void
    {
        $ma = fn (string $accion) => DB::table('modulo_acciones')
            ->join('modulos', 'modulos.id', '=', 'modulo_acciones.modulo_id')
            ->join('acciones', 'acciones.id', '=', 'modulo_acciones.accion_id')
            ->where('modulos.clave', 'llaves')->where('acciones.clave', $accion)->value('modulo_acciones.id');
        $roles = fn (string $accion) => DB::table('rol_permisos')->where('modulo_accion_id', $ma($accion))->orderBy('rol_id')->pluck('alcance', 'rol_id')->all();

        $this->assertNotNull($ma('importar'), 'el catálogo la trae');
        $this->assertSame($roles('crear'), $roles('importar'), 'quien crea llaves importa, con el mismo alcance');

        $migracion = require database_path('migrations/2026_12_03_000100_accion_importar_en_llaves.php');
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
