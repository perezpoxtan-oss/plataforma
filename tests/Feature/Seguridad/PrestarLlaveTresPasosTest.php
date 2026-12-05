<?php

namespace Tests\Feature\Seguridad;

use App\Models\Colaborador;
use App\Models\Empresa;
use App\Models\Llave;
use App\Models\Persona;
use App\Models\PrestamoLlave;
use App\Models\Proveedor;
use App\Models\Sede;
use App\Models\User;
use App\Support\AjustesCaseta;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Nucleo\CreaDatosNucleo;
use Tests\TestCase;

/**
 * «Prestar llave» en tres pasos (pedido del dueño, 4 dic 2026): la llave se
 * busca por nombre, ID externo o lo que abre (además de escanearla), quién la
 * recibe sale de un solo buscador (colaborador, persona del padrón o empresa
 * externa) y la garantía se elige con un toque. Lo que llega al servidor es
 * lo mismo de antes.
 */
class PrestarLlaveTresPasosTest extends TestCase
{
    use CreaDatosNucleo, RefreshDatabase;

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

    private function llave(string $nomenclatura, array $extra = [], ?Sede $sede = null, ?Empresa $empresa = null): Llave
    {
        return $this->enEmpresa(function () use ($nomenclatura, $extra, $sede) {
            $l = new Llave(['sede_id' => ($sede ?? $this->centro)->id, 'nomenclatura' => $nomenclatura, 'descripcion' => 'Acceso '.$nomenclatura,
                'tipo_dispositivo' => 'electronica_rfid', 'alcance' => 'global']);
            $l->forceFill($extra)->save();

            return $l;
        }, $empresa);
    }

    private function colaborador(string $num, string $nombre, ?Sede $sede = null, ?Empresa $empresa = null): Colaborador
    {
        return $this->enEmpresa(function () use ($num, $nombre, $sede) {
            [$n, $a] = explode(' ', $nombre, 2);
            $c = new Colaborador(['num_empleado' => $num, 'nombre' => $n, 'apellido_paterno' => $a, 'sede_id' => $sede?->id]);
            $c->save();

            return $c;
        }, $empresa);
    }

    /** @return list<array<string, mixed>> */
    private function buscarLlave(string $entrada, ?User $actor = null, array $extra = []): array
    {
        return $this->actingAs($actor ?? $this->admin)->getJson(route('prestamo_llaves.buscar-llave', ['entrada' => $entrada] + $extra))
            ->assertOk()->json('resultados');
    }

    /** @return list<array<string, mixed>> */
    private function buscarReceptor(string $entrada, ?User $actor = null, array $extra = []): array
    {
        return $this->actingAs($actor ?? $this->admin)->getJson(route('prestamo_llaves.receptores', ['entrada' => $entrada] + $extra))
            ->assertOk()->json('resultados');
    }

    // ------------------------------------------------------------ Paso 1: la llave

    public function test_la_llave_se_busca_por_id_externo_nombre_o_lo_que_abre_y_dice_su_estado(): void
    {
        $vista = $this->llave('HDC-VISTA-MAR', ['id_externo' => 'VC-000187', 'descripcion' => 'Habitaciones con vista al mar']);
        $ama = $this->llave('TJ-AMA-P1', ['id_externo' => 'VC-000192']);
        $prestada = $this->llave('TJ-AMA-P2', ['id_externo' => 'VC-000193']);
        $this->llave('TJ-VIEJA', ['id_externo' => 'VC-000194', 'activo' => false]);
        $juan = $this->colaborador('1001', 'Juan Pérez', $this->centro);
        $this->enEmpresa(function () use ($prestada, $juan) {
            $p = new PrestamoLlave(['sede_id' => $prestada->sede_id, 'llave_id' => $prestada->id, 'colaborador_id' => $juan->id, 'tipo_garantia' => 'ine']);
            $p->forceFill(['estado' => PrestamoLlave::EN_USO, 'prestado_en' => now(), 'entregado_por' => $this->admin->id])->save();
        });

        // Parte del ID externo: las tres activas, sin la dada de baja; la prestada dice quién la tiene y no se puede elegir
        $r = collect($this->buscarLlave('vc-0001'))->keyBy('titulo');
        $this->assertSame(['HDC-VISTA-MAR', 'TJ-AMA-P1', 'TJ-AMA-P2'], $r->keys()->sort()->values()->all());
        $this->assertSame(['disponible', 'Disponible', true], [$r['HDC-VISTA-MAR']['estado'], $r['HDC-VISTA-MAR']['estado_texto'], $r['HDC-VISTA-MAR']['seleccionable']]);
        $this->assertSame('VC-000187', $r['HDC-VISTA-MAR']['id_externo']);
        $this->assertSame('Electrónica · ID externo VC-000187 · Habitaciones con vista al mar', $r['HDC-VISTA-MAR']['detalle']);
        $this->assertSame(['en_uso', 'En uso: Juan Pérez', false], [$r['TJ-AMA-P2']['estado'], $r['TJ-AMA-P2']['estado_texto'], $r['TJ-AMA-P2']['seleccionable']]);
        $this->assertFalse($r['TJ-AMA-P1']['exacto']);

        // El ID externo completo (como lo escanea un lector): exacta, y se elige sola
        $exacta = $this->buscarLlave('VC-000187');
        $this->assertSame([$vista->id, true], [$exacta[0]['id'], $exacta[0]['exacto']]);
        // Escaneada aunque esté de baja: aparece, pero no se puede elegir
        $baja = $this->buscarLlave('VC-000194');
        $this->assertSame(['baja', 'Dada de baja', false], [$baja[0]['estado'], $baja[0]['estado_texto'], $baja[0]['seleccionable']]);

        // Por lo que abre y por el nombre
        $this->assertSame([$vista->id], array_column($this->buscarLlave('vista al mar'), 'id'));
        $this->assertSame([$ama->id], array_column($this->buscarLlave('ama-p1'), 'id'));
        // Por su QR (la dirección que trae la etiqueta)
        $this->assertSame([$vista->id], array_column($this->buscarLlave(route('lector.ir', $vista->codigo_qr)), 'id'));
        // Una letra no busca; los comodines se toman como texto
        $this->assertSame([], $this->buscarLlave('v'));
        $this->assertSame([], $this->buscarLlave('%_'));
    }

    public function test_la_busqueda_de_la_llave_no_sale_de_la_empresa_ni_de_las_sedes_donde_presta(): void
    {
        $otra = $this->crearEmpresa('Otra empresa');
        $sedeOtra = $this->crearSede($otra, 'OTR');
        $this->llave('AJENA-1', ['id_externo' => 'VC-000500'], $sedeOtra, $otra);
        $playa = $this->llave('PLAYA-1', ['id_externo' => 'VC-000501'], $this->playa);
        $centro = $this->llave('CENTRO-1', ['id_externo' => 'VC-000502']);

        $this->assertSame([$playa->id, $centro->id], collect($this->buscarLlave('VC-0005'))->pluck('id')->sort()->values()->all());
        // Con la sede elegida, primero las de esa sede (y con varias sedes, cada una dice la suya)
        $r = $this->buscarLlave('VC-0005', null, ['sede_id' => $this->playa->id]);
        $this->assertSame(['PLAYA-1', 'Sede PLA'], [$r[0]['titulo'], $r[0]['sede']]);

        // Jefe de seguridad del Centro: solo las del Centro
        $jefe = $this->crearUsuario($this->empresa, 'Jefe de seguridad', $this->centro);
        $this->assertSame([$centro->id], array_column($this->buscarLlave('VC-0005', $jefe), 'id'));
        $this->assertSame([], $this->buscarLlave('PLAYA-1', $jefe));
        $this->assertNull($this->buscarLlave('VC-0005', $jefe)[0]['sede']);

        // La otra empresa solo ve la suya
        $ajeno = $this->crearUsuario($otra, 'Administrador');
        $this->assertSame(['AJENA-1'], array_column($this->buscarLlave('VC-0005', $ajeno), 'titulo'));
    }

    public function test_el_lector_universal_tambien_encuentra_la_llave_por_su_id_externo(): void
    {
        $l = $this->llave('HDC-201', ['id_externo' => 'S-4471']);

        $this->actingAs($this->admin)->getJson('/lector/resolver?entrada=S-4471&tipos=llave')->assertOk()->assertJsonPath('resultados.0.id', $l->id);
        $this->actingAs($this->admin)->getJson('/lector/resolver?entrada=s-4471&tipos=llave')->assertJsonPath('resultados.0.id', $l->id);
        $this->actingAs($this->admin)->getJson('/lector/resolver?entrada=S-44&tipos=llave')->assertJsonCount(0, 'resultados');
    }

    // ---------------------------------------------------- Paso 2: quién la recibe

    public function test_un_solo_buscador_encuentra_colaboradores_personas_y_empresas_con_su_insignia(): void
    {
        $mariana = $this->colaborador('1007', 'Mariana López', $this->centro);
        $corporativo = $this->colaborador('1010', 'Marcos Ruiz');
        $this->colaborador('1011', 'Mario Playa', $this->playa);
        $elevadores = $this->enEmpresa(fn () => Proveedor::create(['nombre' => 'Elevadores Mar Azul', 'categoria' => 'contratista', 'todas_las_sedes' => true]));
        $tecnico = $this->enEmpresa(fn () => Persona::create(['tipo' => 'proveedor', 'nombre_completo' => 'Martín Can', 'proveedor_id' => $elevadores->id]));
        $restringida = $this->enEmpresa(function () {
            $p = Persona::create(['tipo' => 'visitante', 'nombre_completo' => 'Marta Vetada']);
            $p->forceFill(['restringido_en' => now()])->save();

            return $p;
        });

        $r = collect($this->buscarReceptor('mar', null, ['sede_id' => $this->centro->id]));
        // Colaboradores de la sede (o corporativos), personas del padrón y empresas externas; Mario es de Playa
        $this->assertEqualsCanonicalizing(['colaborador:'.$mariana->id, 'colaborador:'.$corporativo->id, 'persona:'.$tecnico->id, 'persona:'.$restringida->id, 'proveedor:'.$elevadores->id],
            $r->map(fn ($x) => $x['tipo'].':'.$x['id'])->all());
        $porId = $r->keyBy(fn ($x) => $x['tipo'].':'.$x['id']);
        $this->assertSame(['Colaborador', 'Núm. 1007', 'ML'], [$porId['colaborador:'.$mariana->id]['insignia'], $porId['colaborador:'.$mariana->id]['detalle'], $porId['colaborador:'.$mariana->id]['iniciales']]);
        $this->assertSame(['Externo', 'Martín Can (Elevadores Mar Azul)'], [$porId['persona:'.$tecnico->id]['insignia'], $porId['persona:'.$tecnico->id]['nombre']]);
        $this->assertSame('Empresa', $porId['proveedor:'.$elevadores->id]['insignia']);
        $this->assertSame([true, false], [$porId['persona:'.$restringida->id]['restringido'], $porId['persona:'.$restringida->id]['seleccionable']]);
        // Lo restringido nunca revela más que el aviso
        $this->assertSame('Acceso restringido: no se le puede entregar nada', $porId['persona:'.$restringida->id]['detalle']);

        // Por número de empleado (exacto, como al escanear el gafete) y por el QR de su credencial
        $num = $this->buscarReceptor('1007');
        $this->assertSame(['colaborador', $mariana->id, true], [$num[0]['tipo'], $num[0]['id'], $num[0]['exacto']]);
        $this->assertSame([$mariana->id], array_column($this->buscarReceptor(route('lector.ir', $mariana->codigo_qr)), 'id'));
        // Por la empresa: la empresa y su personal
        $this->assertEqualsCanonicalizing(['persona', 'proveedor'], array_column($this->buscarReceptor('elevadores'), 'tipo'));
        // Sin sede elegida: los de las sedes donde presta (Mario de Playa también)
        $this->assertContains('Mario Playa', array_column($this->buscarReceptor('mario'), 'titulo'));
    }

    public function test_el_buscador_de_receptores_respeta_permisos_empresa_y_sede(): void
    {
        $otra = $this->crearEmpresa('Otra empresa');
        $sedeOtra = $this->crearSede($otra, 'OTR');
        $this->colaborador('2001', 'Ajeno Uno', $sedeOtra, $otra);
        $this->enEmpresa(fn () => Persona::create(['tipo' => 'visitante', 'nombre_completo' => 'Ajeno Dos']), $otra);
        $this->colaborador('1001', 'Ana Centro', $this->centro);
        $this->colaborador('1002', 'Ana Playa', $this->playa);

        $this->assertSame([], $this->buscarReceptor('ajeno'));

        // Jefe de seguridad del Centro: aunque pida la sede de Playa, solo ve a quien trabaja en el Centro
        $jefe = $this->crearUsuario($this->empresa, 'Jefe de seguridad', $this->centro);
        $this->assertSame(['Ana Centro'], array_column($this->buscarReceptor('ana', $jefe, ['sede_id' => $this->playa->id]), 'titulo'));

        // Sin «prestar llaves»: 403 en las dos búsquedas
        $director = $this->crearUsuario($this->empresa, 'Director');
        $this->actingAs($director)->getJson(route('prestamo_llaves.receptores', ['entrada' => 'ana']))->assertForbidden();
        $this->actingAs($director)->getJson(route('prestamo_llaves.buscar-llave', ['entrada' => 'hdc']))->assertForbidden();
        // Parámetros raros no rompen nada
        $this->actingAs($this->admin)->getJson('/prestamo-llaves/receptores?entrada[]=a&sede_id[]=1')->assertOk()->assertJsonCount(0, 'resultados');
        $this->actingAs($this->admin)->getJson('/prestamo-llaves/buscar-llave?entrada='.str_repeat('a', 300))->assertOk()->assertJsonCount(0, 'resultados');
    }

    // --------------------------------------------- Paso 3 y lo que llega al servidor

    public function test_la_ventana_tiene_tres_pasos_garantia_de_un_toque_y_manda_los_mismos_campos(): void
    {
        $pagina = $this->actingAs($this->admin)->get('/prestamo-llaves')->assertOk()
            ->assertSee('Prestar llave')->assertSee('¿Quién la recibe?')->assertSee('¿Qué deja en garantía?')
            ->assertSee('Escanea, acerca la etiqueta o escribe nombre, ID externo o lo que abre.')
            ->assertSee('+ Agregar folio de la identificación')->assertSee('Folio de la identificación (opcional)')
            ->assertSee('La ventana sigue abierta para el siguiente préstamo')
            ->assertDontSee('Más datos')->assertDontSee('btn-cerrar-prestamo', false)->getContent();

        // Los mismos campos de antes
        foreach (['name="sede_id"', 'name="llave_id"', 'name="receptor_tipo"', 'name="colaborador_id"', 'name="receptor_id"', 'name="folio_garantia"', 'name="excepcion_motivo"'] as $campo) {
            $this->assertStringContainsString($campo, $pagina);
        }
        // Garantía: un botón por cada opción de siempre, con su valor real; la credencial viene elegida
        foreach (PrestamoLlave::GARANTIAS_OPCIONES as $clave => $texto) {
            $this->assertMatchesRegularExpression('/<input type="radio" name="tipo_garantia" value="'.$clave.'"/', $pagina);
            $this->assertStringContainsString('<span>'.e($texto).'</span>', $pagina);
        }
        $this->assertMatchesRegularExpression('/value="gafete_interno" required\s+checked/', $pagina);
    }

    public function test_con_garantia_obligatoria_no_aparece_ninguna(): void
    {
        $this->actingAs($this->admin)->put('/configuracion/caseta', ['_tarjeta' => 'llaves'] + array_merge(AjustesCaseta::OMISION, ['llaves_garantia' => 'obligatoria']))->assertSessionHasNoErrors();

        $pagina = $this->actingAs($this->admin)->get('/prestamo-llaves')->assertOk()->getContent();
        $this->assertStringNotContainsString('value="ninguna"', $pagina);
        $this->assertStringNotContainsString('Ninguna (Riesgo)', $pagina);
        $this->assertStringContainsString('value="pasaporte"', $pagina);
    }

    public function test_la_garantia_elegida_y_el_receptor_llegan_igual_que_antes(): void
    {
        $mariana = $this->colaborador('1007', 'Mariana López', $this->centro);
        $l1 = $this->llave('HDC-1');
        $l2 = $this->llave('HDC-2');
        $empresaExterna = $this->enEmpresa(fn () => Proveedor::create(['nombre' => 'Elevadores del Sur', 'categoria' => 'contratista', 'todas_las_sedes' => true]));

        // Colaborador: receptor_tipo=colaborador + colaborador_id (receptor_id deshabilitado no viaja)
        $this->actingAs($this->admin)->postJson('/prestamo-llaves', ['sede_id' => $this->centro->id, 'llave_id' => $l1->id, 'receptor_tipo' => 'colaborador',
            'colaborador_id' => $mariana->id, 'tipo_garantia' => 'pasaporte', 'folio_garantia' => 'g123'])->assertCreated();
        // Empresa externa: receptor_tipo=proveedor + receptor_id (colaborador_id deshabilitado no viaja)
        $this->actingAs($this->admin)->postJson('/prestamo-llaves', ['sede_id' => $this->centro->id, 'llave_id' => $l2->id, 'receptor_tipo' => 'proveedor',
            'receptor_id' => $empresaExterna->id, 'tipo_garantia' => 'ninguna'])->assertCreated();

        $p1 = $this->enEmpresa(fn () => PrestamoLlave::where('llave_id', $l1->id)->firstOrFail());
        $p2 = $this->enEmpresa(fn () => PrestamoLlave::where('llave_id', $l2->id)->firstOrFail());
        $this->assertSame(['colaborador', $mariana->id, $mariana->id, 'pasaporte', 'G123'], [$p1->receptor_tipo, $p1->receptor_id, $p1->colaborador_id, $p1->tipo_garantia, $p1->folio_garantia]);
        $this->assertSame(['proveedor', $empresaExterna->id, null, 'ninguna'], [$p2->receptor_tipo, $p2->receptor_id, $p2->colaborador_id, $p2->tipo_garantia]);
    }

    public function test_abrir_desde_una_llave_escaneada_trae_la_tarjeta_y_el_boton_con_su_nombre(): void
    {
        $l = $this->llave('HDC-VISTA-MAR', ['id_externo' => 'VC-000187', 'descripcion' => 'Habitaciones con vista al mar']);

        $this->actingAs($this->admin)->get('/prestamo-llaves?prestar='.$l->id)->assertOk()
            ->assertSee('name="llave_id" value="'.$l->id.'"', false)
            ->assertSee('<strong>HDC-VISTA-MAR</strong><small>Electrónica · ID externo VC-000187 · Habitaciones con vista al mar</small>', false)
            ->assertSee('Dar salida a HDC-VISTA-MAR');
    }
}
