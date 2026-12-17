<?php

namespace Tests\Feature\Nucleo;

use App\Models\User;
use App\Services\AppMovil\LectorNfcInstalado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mi cuenta → Lector NFC para computadora (docs/tecnico/puente-nfc.md): con y sin
 * programa instalado, descarga de Windows y Mac con sesión (tipo, nombre, huella),
 * sin sesión, límite por cuenta, JSON alterado o archivo faltante y que dentro de
 * la app de Android no se ofrece.
 */
class LectorNfcDescargaTest extends TestCase
{
    use CreaDatosNucleo, RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carpeta = sys_get_temp_dir().'/lector-nfc-prueba-'.bin2hex(random_bytes(5));
        mkdir($this->carpeta, 0700, true);
        config(['app_movil.lector_nfc_carpeta' => $this->carpeta]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->carpeta.'/{,.}*', GLOB_BRACE) ?: [] as $f) {
            if (is_file($f)) {
                unlink($f);
            }
        }
        @rmdir($this->carpeta);
        parent::tearDown();
    }

    private function agente(): User
    {
        $this->sembrarCatalogo();
        $empresa = $this->crearEmpresa();

        return $this->crearUsuario($empresa, 'Agente', $this->crearSede($empresa, 'CEN'));
    }

    /** Lo que deja desplegar.sh: cada archivo con su sha256 en el nombre y lector-nfc.json. */
    private function instalar(array $contenidos = ['windows' => 'EXE-DE-PRUEBA', 'mac' => 'ZIP-DE-PRUEBA'], string $version = 'v1.2.3'): array
    {
        $archivos = [];
        foreach ($contenidos as $sistema => $contenido) {
            $sha = hash('sha256', $contenido);
            $ext = LectorNfcInstalado::SISTEMAS[$sistema][0];
            file_put_contents("{$this->carpeta}/lector-nfc-{$sistema}-{$sha}.{$ext}", $contenido);
            $archivos[$sistema] = ['archivo' => "smart-centinel-lector-nfc-{$sistema}.{$ext}", 'sha256' => $sha, 'tamano' => strlen($contenido)];
        }
        $datos = ['version' => $version, 'servidor' => 'produccion', 'commit' => str_repeat('a', 40), 'fecha' => '2026-12-16T15:00:00Z',
            'instalado_en' => '2026-12-16T16:00:00Z', 'archivos' => $archivos];
        file_put_contents($this->carpeta.'/lector-nfc.json', json_encode($datos));

        return $datos;
    }

    public function test_sin_programa_mi_cuenta_lo_dice_sin_error(): void
    {
        $this->actingAs($this->agente());

        $this->get(route('mi-cuenta.index'))->assertOk()
            ->assertSee('Lector NFC para computadora')
            ->assertSee('El lector NFC para computadora todavía no está disponible en esta versión.')
            ->assertDontSee('Descargar para Windows');
        $this->get(route('mi-cuenta.lector-nfc.descargar', 'windows'))->assertNotFound();
        $this->get(route('mi-cuenta.lector-nfc.descargar', 'mac'))->assertNotFound();
    }

    public function test_con_programa_muestra_botones_version_tamano_y_huellas(): void
    {
        $datos = $this->instalar();
        $this->actingAs($this->agente());

        $r = $this->get(route('mi-cuenta.index'))->assertOk()
            ->assertSee('Lector NFC para computadora')
            ->assertSee('Versión v1.2.3 del 16/12/2026', false)
            ->assertSee('Descargar para Windows')
            ->assertSee('Descargar para Mac')
            ->assertSee(route('mi-cuenta.lector-nfc.descargar', 'windows'), false)
            ->assertSee(route('mi-cuenta.lector-nfc.descargar', 'mac'), false)
            ->assertSee(route('manual.ver', 'lector-nfc-computadora'), false)
            ->assertSee('(0.0 MB)')
            ->assertSee($datos['archivos']['windows']['sha256'])
            ->assertSee($datos['archivos']['mac']['sha256']);
        $this->assertStringNotContainsString('<script>', $r->getContent());
    }

    public function test_descarga_windows_y_mac_con_su_tipo_nombre_y_huella(): void
    {
        $datos = $this->instalar();
        $this->actingAs($this->agente());

        foreach (['windows' => ['application/vnd.microsoft.portable-executable', 'smart-centinel-lector-nfc-windows-v1.2.3.exe', 'EXE-DE-PRUEBA'],
            'mac' => ['application/zip', 'smart-centinel-lector-nfc-mac-v1.2.3.zip', 'ZIP-DE-PRUEBA']] as $sistema => [$tipo, $nombre, $contenido]) {
            $r = $this->get(route('mi-cuenta.lector-nfc.descargar', $sistema))->assertOk();
            $this->assertSame($tipo, $r->headers->get('Content-Type'));
            $this->assertStringContainsString('attachment', (string) $r->headers->get('Content-Disposition'));
            $this->assertStringContainsString($nombre, (string) $r->headers->get('Content-Disposition'));
            $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
            $this->assertStringContainsString('private', (string) $r->headers->get('Cache-Control'));
            $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
            $this->assertSame('sha-256=:'.base64_encode(hex2bin($datos['archivos'][$sistema]['sha256'])).':', $r->headers->get('Repr-Digest'));
            $this->assertSame($contenido, file_get_contents($r->baseResponse->getFile()->getPathname()));
        }
        // Solo windows y mac
        $this->get('/mi-cuenta/lector-nfc/linux')->assertNotFound();
        $this->get('/mi-cuenta/lector-nfc/..%2F..%2F.env')->assertNotFound();
    }

    public function test_si_falta_un_sistema_se_ofrece_solo_el_otro(): void
    {
        $this->instalar(['windows' => 'EXE-SOLO']);
        $this->actingAs($this->agente());

        $this->get(route('mi-cuenta.index'))->assertOk()
            ->assertSee('Descargar para Windows')
            ->assertDontSee('Descargar para Mac')
            ->assertSee('Mac: todavía no disponible en esta versión.');
        $this->get(route('mi-cuenta.lector-nfc.descargar', 'windows'))->assertOk();
        $this->get(route('mi-cuenta.lector-nfc.descargar', 'mac'))->assertNotFound();
    }

    public function test_sin_sesion_no_se_descarga(): void
    {
        $this->instalar();

        $this->get(route('mi-cuenta.lector-nfc.descargar', 'windows'))->assertRedirect(route('login'));
        $this->get(route('mi-cuenta.lector-nfc.descargar', 'mac'))->assertRedirect(route('login'));
    }

    public function test_limite_de_descargas_por_cuenta(): void
    {
        $this->instalar();
        $this->actingAs($this->agente());
        for ($i = 0; $i < 5; $i++) {
            $this->get(route('mi-cuenta.lector-nfc.descargar', $i % 2 ? 'mac' : 'windows'))->assertOk();
        }
        $this->get(route('mi-cuenta.lector-nfc.descargar', 'windows'))->assertStatus(429);
    }

    public function test_json_alterado_o_archivo_faltante_cuenta_como_no_disponible(): void
    {
        $datos = $this->instalar();
        $this->actingAs($this->agente());

        // Archivo de otro tamaño (a medias): ese sistema no se ofrece
        file_put_contents($this->carpeta.'/lector-nfc-windows-'.$datos['archivos']['windows']['sha256'].'.exe', 'EXE');
        $this->get(route('mi-cuenta.lector-nfc.descargar', 'windows'))->assertNotFound();
        $this->get(route('mi-cuenta.lector-nfc.descargar', 'mac'))->assertOk();

        // Versión o sha256 inválidos, tamaño como texto
        foreach ([['version' => '../../.env'], ['archivos' => ['mac' => ['sha256' => '../x', 'tamano' => 13]]],
            ['archivos' => ['mac' => ['sha256' => $datos['archivos']['mac']['sha256'], 'tamano' => '13']]]] as $malo) {
            file_put_contents($this->carpeta.'/lector-nfc.json', json_encode($malo + $datos));
            $this->get(route('mi-cuenta.lector-nfc.descargar', 'mac'))->assertNotFound();
        }
        file_put_contents($this->carpeta.'/lector-nfc.json', '{roto');
        $this->get(route('mi-cuenta.index'))->assertOk()->assertSee('El lector NFC para computadora todavía no está disponible en esta versión.');
    }

    public function test_dentro_de_la_app_de_android_no_se_ofrece(): void
    {
        $this->instalar();
        $this->actingAs($this->agente());

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14) Chrome/131 Mobile SmartCentinelApp/1')
            ->get(route('mi-cuenta.index'))->assertOk()
            ->assertDontSee('Lector NFC para computadora')
            ->assertSee('App para tu celular');
    }
}
