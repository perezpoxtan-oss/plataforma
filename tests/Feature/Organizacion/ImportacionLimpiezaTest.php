<?php

namespace Tests\Feature\Organizacion;

use App\Models\Auditoria;
use App\Models\Colaborador;
use App\Models\Empresa;
use App\Models\Importacion;
use App\Models\Sede;
use App\Models\User;
use App\Services\Importacion\LimpiezaImportaciones;
use App\Services\Permisos\AdministradorRoles;
use App\Services\Permisos\Alcance;
use App\Services\Privacidad\ConservacionDatos;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Nucleo\CreaDatosNucleo;
use Tests\TestCase;

/**
 * Borrar los archivos de «Importar desde Excel» que ya no se ocupan (pedido
 * del dueño, 15 dic 2026; docs/tecnico/importacion.md, «Borrar archivos»):
 * Dar de baja una importación guardada (archivo y detalle fuera, resumen
 * queda) o una vista previa (se descarta), limpieza automática por
 * antigüedad sin cron, espacio ocupado, otra empresa y permisos.
 */
class ImportacionLimpiezaTest extends TestCase
{
    use CreaDatosNucleo, RefreshDatabase;

    /** Fecha fija: todas las demás se calculan a partir de ella. */
    private const HOY = '2027-01-04 10:00:00';

    private const CSV = "Número de empleado,Nombre(s),Apellido paterno,Sede\nE-1,Rosa,Uc,CEN\nE-2,Juan,Pérez,CEN\n";

    private Empresa $empresa;

    private Sede $centro;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(Carbon::parse(self::HOY));
        $this->sembrarCatalogo();
        $this->empresa = $this->crearEmpresa();
        $this->centro = $this->crearSede($this->empresa, 'CEN');
        $this->admin = $this->crearUsuario($this->empresa, 'Administrador');
    }

    // ------------------------------------------------------------------ Apoyo

    private function subir(string $nombre = 'plantilla.csv', ?User $usuario = null): Importacion
    {
        $this->actingAs($usuario ?? $this->admin)->post('/importar/colaboradores', ['archivo' => UploadedFile::fake()->createWithContent($nombre, self::CSV)])->assertRedirect();

        return Importacion::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function guardada(string $nombre = 'plantilla.csv'): Importacion
    {
        $i = $this->subir($nombre);
        $this->actingAs($this->admin)->post(route('importaciones.aplicar', $i), ['existentes' => 'omitir'])->assertSessionHas('ok');

        return $i->refresh();
    }

    private function fresca(Importacion $i): ?Importacion
    {
        return Importacion::withoutGlobalScopes()->find($i->id);
    }

    private function colaboradores(): int
    {
        return app(Tenant::class)->conEmpresa($this->empresa->id, fn () => Colaborador::count());
    }

    /** Un día relativo a HOY (nunca now()->subDays contra la fecha fija). */
    private function irA(int $dias): void
    {
        $this->travelTo(Carbon::parse(self::HOY)->addDays($dias));
        $this->flushSession(); // la sesión de prueba se cerraría por inactividad
    }

    // ------------------------------------------------------------ Dar de baja

    public function test_dar_de_baja_una_importacion_guardada_borra_archivo_y_detalle_y_deja_el_resumen(): void
    {
        $i = $this->guardada();
        Storage::disk('local')->assertExists($i->archivo_ruta);
        $this->assertNotEmpty($i->resultado);
        $this->assertSame(2, $this->colaboradores());

        $this->actingAs($this->admin)->post(route('importaciones.baja', $i))
            ->assertRedirect(route('importaciones.create', 'colaboradores'))
            ->assertSessionHas('ok', fn ($m) => str_contains($m, 'se borró el archivo «plantilla.csv»') && str_contains($m, 'Lo que se importó sigue igual'))
            ->assertSessionHas('siguientes');

        $i = $this->fresca($i);
        Storage::disk('local')->assertMissing($i->archivo_ruta);
        $this->assertNull($i->filas);
        $this->assertNull($i->resultado);
        $this->assertSame(2, (int) $i->resumen['creada'], 'el resumen queda para la auditoría');
        $this->assertSame(['aplicada', 'plantilla.csv', 2, $this->admin->id], [$i->estado, $i->archivo_nombre, $i->total_filas, (int) $i->archivo_borrado_por]);
        $this->assertTrue($i->archivoBorrado());
        $this->assertSame(2, $this->colaboradores(), 'lo importado no se toca');

        $evento = Auditoria::where('evento', 'colaboradores.importacion_baja')->firstOrFail();
        $this->assertSame([$this->empresa->id, $this->admin->id, $i->id], [(int) $evento->empresa_id, (int) $evento->user_id, (int) $evento->auditable_id]);
        $this->assertSame(['plantilla.csv', 2], [$evento->despues['archivo'], $evento->despues['creadas']]);

        // La pantalla lo dice; las descargas regresan con el motivo (no 404 ni 500)
        $this->actingAs($this->admin)->get(route('importaciones.show', $i))->assertOk()
            ->assertSee('El archivo y el detalle de cada fila se borraron')->assertSee('2 nuevos')
            ->assertDontSee(route('importaciones.resultado', $i), false)->assertDontSee(route('importaciones.original', $i), false);
        foreach (['importaciones.resultado', 'importaciones.original'] as $ruta) {
            $this->actingAs($this->admin)->get(route($ruta, $i))->assertRedirect(route('importaciones.show', $i))
                ->assertSessionHas('aviso', fn ($m) => str_contains($m, 'ya se borró'));
        }
        $this->actingAs($this->admin)->get('/importar/colaboradores')->assertOk()->assertSee('Archivo borrado el');

        // Dos veces: lo dice sin tocar nada
        $this->actingAs($this->admin)->post(route('importaciones.baja', $i))->assertSessionHasErrors('archivo');
        $this->assertSame(1, Auditoria::where('evento', 'colaboradores.importacion_baja')->count());
    }

    public function test_dar_de_baja_una_vista_previa_la_descarta_por_completo(): void
    {
        $i = $this->subir('borrador.csv');
        Storage::disk('local')->assertExists($i->archivo_ruta);
        $this->actingAs($this->admin)->get(route('importaciones.show', $i))->assertOk()->assertSee('Dar de baja · descartar este archivo');

        $this->actingAs($this->admin)->post(route('importaciones.baja', $i))
            ->assertRedirect(route('importaciones.create', 'colaboradores'))
            ->assertSessionHas('ok', fn ($m) => str_contains($m, 'se descartó «borrador.csv»'));

        $this->assertNull($this->fresca($i));
        Storage::disk('local')->assertMissing($i->archivo_ruta);
        $this->assertSame(0, $this->colaboradores());
        $this->assertTrue(Auditoria::where('evento', 'colaboradores.importacion_descartada')->where('auditable_id', $i->id)->where('user_id', $this->admin->id)->exists());
        $this->actingAs($this->admin)->get(route('importaciones.show', $i))->assertNotFound();
    }

    // ------------------------------------------------ Limpieza automática

    public function test_la_limpieza_automatica_descarta_vistas_previas_a_los_7_dias_y_borra_archivos_guardados_a_los_90(): void
    {
        $abandonada = $this->subir('abandonada.csv');
        $guardada = $this->guardada('guardada.csv');
        $this->assertSame(2, $this->colaboradores());

        // A los 6 días todo sigue
        $this->irA(6);
        $this->actingAs($this->admin)->get('/importar/colaboradores')->assertOk();
        $this->assertNotNull($this->fresca($abandonada));

        // A los 8 días, al abrir el historial, la vista previa abandonada se descarta; la guardada sigue
        $this->irA(8);
        $this->actingAs($this->admin)->get('/importar/colaboradores')->assertOk()->assertDontSee('abandonada.csv');
        $this->assertNull($this->fresca($abandonada));
        Storage::disk('local')->assertMissing($abandonada->archivo_ruta);
        Storage::disk('local')->assertExists($guardada->archivo_ruta);
        $this->assertFalse($this->fresca($guardada)->archivoBorrado());

        // A los 89 días la guardada sigue; a los 91, al subir otro archivo, se borra su archivo y su detalle
        $this->irA(89);
        $this->actingAs($this->admin)->get('/importar/colaboradores')->assertOk();
        $this->assertFalse($this->fresca($guardada)->archivoBorrado());
        $this->irA(91);
        $nueva = $this->subir('nueva.csv');
        $g = $this->fresca($guardada);
        $this->assertTrue($g->archivoBorrado());
        $this->assertNull($g->archivo_borrado_por, 'se borró sola');
        $this->assertNull($g->resultado);
        $this->assertSame(2, (int) $g->resumen['creada']);
        Storage::disk('local')->assertMissing($guardada->archivo_ruta);
        Storage::disk('local')->assertExists($nueva->archivo_ruta);
        $this->assertSame(2, $this->colaboradores(), 'nunca borra lo importado');

        $eventos = Auditoria::where('evento', 'colaboradores.importacion_limpieza')->where('empresa_id', $this->empresa->id)->whereNull('user_id')->orderBy('id')->get();
        $this->assertCount(2, $eventos);
        $this->assertSame(['abandonada.csv'], $eventos[0]->despues['vistas_previas_descartadas']);
        $this->assertSame(['guardada.csv'], $eventos[1]->despues['archivos_borrados']);

        $this->actingAs($this->admin)->get(route('importaciones.show', $g))->assertOk()->assertSee('se borraron solos a los 90 días');
    }

    public function test_los_dias_de_las_guardadas_se_configuran_por_empresa_en_privacidad(): void
    {
        $guardada = $this->guardada();
        $limpieza = app(LimpiezaImportaciones::class);
        $this->assertSame(90, $limpieza->diasGuardadas($this->empresa->id));

        // Configuración → Privacidad: 30 días (un formulario anterior sin el campo conserva lo guardado)
        $base = ['conservacion_activa' => '1', 'fotos_persona_dias' => 90, 'fotos_identificacion_dias' => 90, 'visitantes_dias' => 365, 'arco_recordar_dias' => 5];
        $this->actingAs($this->admin)->get('/configuracion/seguridad')->assertOk()->assertSee('Importar desde Excel: borrar el archivo subido a los (días)');
        $this->actingAs($this->admin)->put('/configuracion/privacidad', $base + ['importaciones_dias' => 30])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->put('/configuracion/privacidad', $base)->assertSessionHasNoErrors();
        $this->assertSame(30, $limpieza->diasGuardadas($this->empresa->id));
        $this->actingAs($this->admin)->put('/configuracion/privacidad', $base + ['importaciones_dias' => 3])->assertSessionHasErrors('importaciones_dias');

        $this->irA(29);
        $this->assertSame(['descartadas' => 0, 'archivos' => 0], $limpieza->limpiar($this->empresa->id));
        $this->irA(31);
        $this->assertSame(['descartadas' => 0, 'archivos' => 1], $limpieza->limpiar($this->empresa->id));
        $this->assertTrue($this->fresca($guardada)->archivoBorrado());

        // Aunque la conservación de datos personales esté apagada, esta limpieza corre (lo importado no se toca)
        $this->assertSame(30, app(ConservacionDatos::class)->ajustes($this->empresa->refresh())['importaciones_dias']);
    }

    public function test_el_historial_muestra_cuanto_ocupan_los_archivos_de_la_empresa(): void
    {
        $this->guardada();
        $this->subir('otro.csv');
        $espacio = app(LimpiezaImportaciones::class)->espacio($this->empresa->id);
        $this->assertSame(2, $espacio['archivos']);
        $this->assertSame(2 * strlen(self::CSV), $espacio['bytes_archivos']);
        $this->assertGreaterThan(0, $espacio['bytes_detalle']);

        $this->actingAs($this->admin)->get('/importar/colaboradores')->assertOk()
            ->assertSee('ocupan')->assertSee('2 archivos')->assertSee('Se borran solos')->assertSee('Dar de baja');
    }

    // ------------------------------------------------- Otra empresa y permisos

    public function test_otra_empresa_no_da_de_baja_ni_limpia_importaciones_ajenas(): void
    {
        $i = $this->guardada();
        $otra = $this->crearEmpresa('Hotel Dos');
        $this->crearSede($otra, 'DOS');
        $adminOtra = $this->crearUsuario($otra, 'Administrador');

        $this->actingAs($adminOtra)->post(route('importaciones.baja', $i))->assertNotFound();
        $this->irA(200);
        app(LimpiezaImportaciones::class)->limpiar($otra->id);
        $this->actingAs($adminOtra)->get('/importar/colaboradores')->assertOk()->assertDontSee('plantilla.csv');

        $i = $this->fresca($i);
        $this->assertFalse($i->archivoBorrado());
        Storage::disk('local')->assertExists($i->archivo_ruta);
        $this->assertSame(0, app(LimpiezaImportaciones::class)->espacio($otra->id)['archivos']);
    }

    public function test_sin_permiso_de_importar_del_tipo_no_da_de_baja(): void
    {
        $i = $this->guardada();
        $sa = $this->crearSuperadmin();
        $roles = app(AdministradorRoles::class);
        $rol = $roles->crearRol($sa, $this->empresa->id, ['nombre' => 'Padrones', 'nivel_jerarquia' => 45]);
        // Importa vehículos y ve colaboradores, pero no importa colaboradores
        $roles->sincronizarPermisos($sa, $rol, ['vehiculos.ver' => Alcance::Empresa, 'vehiculos.importar' => Alcance::Empresa, 'colaboradores.ver' => Alcance::Empresa]);
        $usuario = $this->crearUsuario($this->empresa, 'Padrones');

        $this->actingAs($usuario)->post(route('importaciones.baja', $i))->assertForbidden();
        $agente = $this->crearUsuario($this->empresa, 'Agente', $this->centro);
        $this->actingAs($agente)->post(route('importaciones.baja', $i))->assertForbidden();

        $this->assertFalse($this->fresca($i)->archivoBorrado());
        Storage::disk('local')->assertExists($i->archivo_ruta);
    }

    // --------------------------------------------------------------- Migración

    public function test_la_migracion_se_revierte_y_se_vuelve_a_aplicar(): void
    {
        $migracion = require database_path('migrations/2026_12_15_000200_archivo_borrado_en_importaciones.php');
        $i = $this->guardada();
        $migracion->down();
        $this->assertFalse(Schema::hasColumn('importaciones', 'archivo_borrado_en'));
        $this->assertFalse(Schema::hasColumn('importaciones', 'archivo_borrado_por'));
        $this->assertNotNull(Importacion::withoutGlobalScopes()->find($i->id), 'las importaciones se conservan');
        $migracion->up();
        $migracion->up(); // dos veces no falla
        $this->assertTrue(Schema::hasColumn('importaciones', 'archivo_borrado_en'));
        $this->assertTrue(Schema::hasColumn('importaciones', 'archivo_borrado_por'));
    }
}
