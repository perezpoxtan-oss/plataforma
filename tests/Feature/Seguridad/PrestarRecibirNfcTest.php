<?php

namespace Tests\Feature\Seguridad;

use App\Models\Auditoria;
use App\Models\Colaborador;
use App\Models\Empresa;
use App\Models\Llave;
use App\Models\MovimientoActivo;
use App\Models\PrestamoLlave;
use App\Models\Rol;
use App\Models\RolPermiso;
use App\Models\Sede;
use App\Models\User;
use App\Services\Permisos\Alcance;
use App\Services\Permisos\Autorizador;
use App\Support\AppMovil;
use App\Support\EstadoActivo;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Nucleo\CreaDatosNucleo;
use Tests\TestCase;

/**
 * Pedido del dueño (16 dic 2026): en el celular el NFC de la ventana
 * «Prestar llave» viene activo de entrada, y una llave prestada se recibe
 * dentro de la misma ventana (modo «Recibir llave») con el mismo servicio,
 * las mismas reglas y la misma auditoría que «Recibir» de la ficha.
 */
class PrestarRecibirNfcTest extends TestCase
{
    use CreaDatosNucleo, RefreshDatabase;

    private const CHROME_ANDROID = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';

    private const COMPUTADORA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';

    private Empresa $empresa;

    private Sede $centro;

    private Sede $playa;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sembrarCatalogo();
        $this->empresa = $this->crearEmpresa();
        $this->centro = $this->crearSede($this->empresa, 'CEN');
        $this->playa = $this->crearSede($this->empresa, 'PLA');
        $this->admin = $this->crearUsuario($this->empresa, 'Administrador');
    }

    private function enEmpresa(callable $fn, ?Empresa $empresa = null): mixed
    {
        return app(Tenant::class)->conEmpresa(($empresa ?? $this->empresa)->id, $fn);
    }

    private function llave(string $nomenclatura, ?Sede $sede = null, ?Empresa $empresa = null): Llave
    {
        return $this->enEmpresa(fn () => Llave::create(['sede_id' => ($sede ?? $this->centro)->id, 'nomenclatura' => $nomenclatura,
            'descripcion' => 'Acceso '.$nomenclatura, 'tipo_dispositivo' => 'metalica', 'alcance' => 'global']), $empresa);
    }

    private function prestada(string $nomenclatura, ?Sede $sede = null, string $garantia = 'ine', ?string $folio = 'INE 4455'): PrestamoLlave
    {
        $sede ??= $this->centro;
        $llave = $this->llave($nomenclatura, $sede);
        $c = $this->enEmpresa(fn () => Colaborador::firstOrCreate(['num_empleado' => '950'], ['nombre' => 'Iris', 'apellido_paterno' => 'Luna']));
        $this->actingAs($this->admin)->postJson('/prestamo-llaves', ['sede_id' => $sede->id, 'llave_id' => $llave->id, 'tipo_garantia' => $garantia,
            'folio_garantia' => $folio, 'colaborador_id' => $c->id])->assertCreated();
        $this->flushSession();

        return $this->enEmpresa(fn () => PrestamoLlave::where('llave_id', $llave->id)->latest('id')->firstOrFail());
    }

    /** Rol propio con acciones de Préstamo de llaves y su alcance. */
    private function rol(string $nombre, array $acciones): Rol
    {
        $rol = $this->enEmpresa(fn () => Rol::create(['empresa_id' => $this->empresa->id, 'nombre' => $nombre, 'nivel_jerarquia' => 70]));
        foreach ($acciones as $accion => $alcance) {
            $id = DB::table('modulo_acciones as ma')->join('modulos as m', 'm.id', '=', 'ma.modulo_id')->join('acciones as a', 'a.id', '=', 'ma.accion_id')
                ->where('m.clave', 'prestamo_llaves')->where('a.clave', $accion)->value('ma.id');
            RolPermiso::create(['rol_id' => $rol->id, 'modulo_accion_id' => $id, 'alcance' => $alcance]);
        }
        app(Autorizador::class)->olvidar();

        return $rol;
    }

    /** @return array<string, mixed> */
    private function resultado(string $entrada, ?User $actor = null): array
    {
        $r = $this->actingAs($actor ?? $this->admin)->getJson(route('prestamo_llaves.buscar-llave', ['entrada' => $entrada]))->assertOk()->json('resultados');
        $this->assertNotEmpty($r, "Sin resultados para {$entrada}");

        return $r[0];
    }

    private function ultimoMovimiento(int $llaveId): string
    {
        $m = $this->enEmpresa(fn () => MovimientoActivo::where('activo_tipo', 'llave')->where('activo_id', $llaveId)->latest('id')->firstOrFail());

        return $m->accion.($m->resultado ? '/'.$m->resultado : '');
    }

    // ------------------------------------------------------------ NFC activo de entrada

    public function test_la_vista_activa_el_nfc_solo_en_el_celular_y_en_la_app(): void
    {
        $this->actingAs($this->admin);
        $computadora = $this->withHeader('User-Agent', self::COMPUTADORA)->get('/prestamo-llaves')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-nfc-auto', $computadora);
        $this->assertStringNotContainsString('Activar NFC', $computadora);

        $iphone = $this->withHeader('User-Agent', self::IPHONE)->get('/prestamo-llaves')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-nfc-auto', $iphone);

        $chrome = $this->withHeader('User-Agent', self::CHROME_ANDROID)->get('/prestamo-llaves')->assertOk()->getContent();
        $this->assertStringContainsString('data-nfc-auto="web"', $chrome);
        $this->assertStringContainsString('data-nfc-auto-estado', $chrome);
        $this->assertStringContainsString('Activar NFC', $chrome);

        $app = $this->withHeader('User-Agent', self::CHROME_ANDROID.' '.AppMovil::MARCA_AGENTE.'1.4.0')->get('/prestamo-llaves')->assertOk()->getContent();
        $this->assertStringContainsString('data-nfc-auto="app"', $app);

        // El resto de la ventana es el mismo en todos: los tres pasos, la búsqueda y el lector del campo
        foreach ([$computadora, $chrome, $app] as $pagina) {
            $this->assertStringContainsString('data-paso="llave"', $pagina);
            $this->assertStringContainsString('data-paso="garantia"', $pagina);
            $this->assertStringContainsString('data-lector-nfc', $pagina);
            $this->assertStringContainsString(route('prestamo_llaves.buscar-llave'), $pagina);
        }
        // El JavaScript que escucha solo y el que recibe en la ventana
        $js = (string) file_get_contents(public_path('js/plataforma.js'));
        foreach (["navigator.permissions.query({ name: 'nfc' })", "'NFC listo · acerca la llave o el gafete'", 'dialog[data-nfc-auto]', 'function recibirEnVentana', "'Recibir llave'"] as $pieza) {
            $this->assertStringContainsString($pieza, $js);
        }
    }

    // ------------------------------------------------------------ La búsqueda trae el préstamo

    public function test_la_llave_prestada_trae_quien_la_tiene_desde_cuando_y_su_garantia_solo_con_permiso_de_recibir(): void
    {
        $p = $this->prestada('HDC-201');
        $this->llave('HDC-202');

        $r = $this->resultado('HDC-201');
        $this->assertSame(['en_uso', false], [$r['estado'], $r['seleccionable']]);
        $this->assertSame($p->id, $r['recibir']['id']);
        $this->assertSame(route('prestamo_llaves.recibir', $p->id), $r['recibir']['url']);
        $this->assertSame('Iris Luna', $r['recibir']['quien']);
        $this->assertSame('Colaborador · Núm. 950', $r['recibir']['quien_detalle']);
        $this->assertStringStartsWith('hoy a las ', $r['recibir']['desde']);
        $this->assertSame('INE (INE 4455)', $r['recibir']['garantia']);
        $this->assertFalse($r['recibir']['sin_garantia']);
        $this->assertFalse($r['recibir']['no_regreso']);
        $this->assertNotSame('', $r['recibir']['hace']);

        // Disponible: nada que recibir
        $this->assertNull($this->resultado('HDC-202')['recibir']);

        // Puede prestar pero no recibir: la ve en uso, deshabilitada, sin datos del préstamo
        $rol = $this->rol('Presta sin recibir', ['ver' => Alcance::Empresa, 'crear' => Alcance::Empresa]);
        $presta = $this->crearUsuario($this->empresa, $rol->nombre);
        $sin = $this->resultado('HDC-201', $presta);
        $this->assertSame(['en_uso', false, null], [$sin['estado'], $sin['seleccionable'], $sin['recibir']]);
        // …y en su ventana no está el modo «Recibir llave»
        $this->flushSession();
        $this->actingAs($presta)->withHeader('User-Agent', self::CHROME_ANDROID)->get('/prestamo-llaves')->assertOk()
            ->assertSee('data-nfc-auto="web"', false)->assertDontSee('data-panel-recibir', false)
            ->assertDontSee('Si está prestada, la recibes aquí mismo.');
        $this->flushSession();
        $this->actingAs($this->admin)->get('/prestamo-llaves')->assertOk()
            ->assertSee('data-panel-recibir', false)->assertSee('Si está prestada, la recibes aquí mismo.')
            ->assertSee('¿Cómo regresa?')->assertSee('id="ventana_recibir_ok"', false);
    }

    public function test_sin_garantia_y_no_regreso_tambien_se_reciben_desde_la_ventana(): void
    {
        $p = $this->prestada('HDC-301', null, 'ninguna', null);
        $r = $this->resultado('HDC-301');
        $this->assertTrue($r['recibir']['sin_garantia']);

        // Marcada «No regresó»: aparece para recibirla si aparece
        $this->actingAs($this->admin)->patch(route('prestamo_llaves.no-regreso', $p->id));
        $this->flushSession();
        $r = $this->resultado('HDC-301');
        $this->assertSame('no_regreso', $r['estado']);
        $this->assertTrue($r['recibir']['no_regreso']);
        $this->actingAs($this->admin)->patchJson($r['recibir']['url'], ['resultado' => 'ok'])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(PrestamoLlave::DEVUELTA, $p->fresh()->estado);
        $this->assertSame(EstadoActivo::DISPONIBLE, Llave::withoutGlobalScopes()->find($p->llave_id)->estado);
    }

    // ------------------------------------------------------------ Recibir desde la ventana

    public function test_recibir_desde_la_ventana_usa_el_mismo_servicio_estados_y_auditoria(): void
    {
        // OK: misma acción que la ficha, responde JSON y la ventana sigue abierta
        $p1 = $this->prestada('HDC-401');
        $this->actingAs($this->admin)->patchJson(route('prestamo_llaves.recibir', $p1->id), ['resultado' => 'ok'])->assertOk()
            ->assertJson(['ok' => true, 'tipo' => 'ok', 'prestamo_id' => $p1->id, 'llave_id' => $p1->llave_id, 'siguientes' => [],
                'mensaje' => 'Llave «HDC-401» recibida de Iris Luna. Devuelve su garantía: INE (INE 4455).']);
        $p1->refresh();
        $this->assertSame([PrestamoLlave::DEVUELTA, $this->admin->id], [$p1->estado, (int) $p1->recibido_por]);
        $this->assertNotNull($p1->devuelto_en);
        $this->assertTrue(Auditoria::where('evento', 'prestamo_llaves.recibido')->where('auditable_id', $p1->id)->exists());
        $this->assertSame('recepcion/ok', $this->ultimoMovimiento($p1->llave_id));

        // Recibirla otra vez: no cambia la hora (mismas reglas), con el motivo en JSON
        $this->actingAs($this->admin)->patchJson(route('prestamo_llaves.recibir', $p1->id))->assertStatus(422)
            ->assertJson(['ok' => false, 'mensaje' => 'Esta llave ya se había recibido en caseta.']);
        // Y la búsqueda ya la da disponible, sin nada que recibir
        $this->assertSame(['disponible', null], [$this->resultado('HDC-401')['estado'], $this->resultado('HDC-401')['recibir']]);

        // Dañada: se recibe igual y se ofrece la baja a quien puede
        $p2 = $this->prestada('HDC-402');
        $this->actingAs($this->admin)->patchJson(route('prestamo_llaves.recibir', $p2->id), ['resultado' => 'danado'])->assertOk()
            ->assertJson(['ok' => true, 'siguientes' => [['texto' => 'Dar de baja la llave', 'url' => route('llaves.index', ['baja' => $p2->llave_id]).'#llave-'.$p2->llave_id]]])
            ->assertJsonPath('mensaje', 'Llave «HDC-402» recibida dañada. Devuelve su garantía: INE (INE 4455). Si ya no sirve, dala de baja con su voucher.');
        $this->assertSame(PrestamoLlave::DEVUELTA, $p2->fresh()->estado);
        $this->assertSame('recepcion/danado', $this->ultimoMovimiento($p2->llave_id));

        // No regresó: como su botón (la llave queda «No regresó» y no se presta)
        $p3 = $this->prestada('HDC-403');
        $this->actingAs($this->admin)->patchJson(route('prestamo_llaves.recibir', $p3->id), ['resultado' => 'no_regreso'])->assertOk()
            ->assertJson(['ok' => true, 'tipo' => 'aviso'])->assertJsonPath('siguientes.0.texto', 'Dar de baja la llave');
        $this->assertSame([PrestamoLlave::NO_REGRESO, EstadoActivo::NO_REGRESO], [$p3->fresh()->estado, Llave::withoutGlobalScopes()->find($p3->llave_id)->estado]);
        $this->assertTrue(Auditoria::where('evento', 'prestamo_llaves.no_regreso')->where('auditable_id', $p3->id)->exists());

        // Sin JavaScript (desde la ficha) todo sigue igual: redirige con su aviso
        $p4 = $this->prestada('HDC-404');
        $this->actingAs($this->admin)->patch(route('prestamo_llaves.recibir', $p4->id))
            ->assertRedirect(route('prestamo_llaves.index'))->assertSessionHas('ok', 'Llave «HDC-404» recibida de vuelta correctamente. Devuelve la identificación en garantía.');
    }

    public function test_sin_permiso_de_recibir_otra_empresa_y_otra_sede_no_reciben(): void
    {
        $p = $this->prestada('HDC-501');

        // Presta pero no recibe: 403
        $rol = $this->rol('Solo presta', ['ver' => Alcance::Empresa, 'crear' => Alcance::Empresa]);
        $presta = $this->crearUsuario($this->empresa, $rol->nombre);
        $this->actingAs($presta)->patchJson(route('prestamo_llaves.recibir', $p->id), ['resultado' => 'ok'])->assertForbidden();
        $this->assertSame(PrestamoLlave::EN_USO, $p->fresh()->estado);

        // Otra empresa: no existe para ella
        $otra = $this->crearEmpresa('Hotel Otro');
        $this->crearSede($otra, 'OTR');
        $ajeno = $this->crearUsuario($otra, 'Administrador');
        $this->flushSession();
        $this->actingAs($ajeno)->patchJson(route('prestamo_llaves.recibir', $p->id), ['resultado' => 'ok'])->assertNotFound();
        $this->assertSame([], $this->actingAs($ajeno)->getJson(route('prestamo_llaves.buscar-llave', ['entrada' => 'HDC-501']))->assertOk()->json('resultados'));
        $this->assertSame(PrestamoLlave::EN_USO, $p->fresh()->estado);

        // Presta en toda la empresa pero recibe solo en Centro: la de Playa se ve en uso, sin «recibir», y no se recibe
        $deLaPlaya = $this->prestada('PLA-601', $this->playa);
        $rolSede = $this->rol('Recibe en su sede', ['ver' => Alcance::Empresa, 'crear' => Alcance::Empresa, 'editar' => Alcance::Sede]);
        $guardia = $this->crearUsuario($this->empresa, $rolSede->nombre, $this->centro);
        $this->flushSession();
        $playa = $this->resultado('PLA-601', $guardia);
        $this->assertSame(['en_uso', null], [$playa['estado'], $playa['recibir']]);
        $this->assertSame($p->id, $this->resultado('HDC-501', $guardia)['recibir']['id']);
        $this->actingAs($guardia)->patchJson(route('prestamo_llaves.recibir', $deLaPlaya->id), ['resultado' => 'ok'])->assertNotFound();
        $this->assertSame(PrestamoLlave::EN_USO, $deLaPlaya->fresh()->estado);
        $this->actingAs($guardia)->patchJson(route('prestamo_llaves.recibir', $p->id), ['resultado' => 'ok'])->assertOk();
        $this->assertSame(PrestamoLlave::DEVUELTA, $p->fresh()->estado);
    }
}
