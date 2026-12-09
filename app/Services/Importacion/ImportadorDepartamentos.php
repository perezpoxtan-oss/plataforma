<?php

namespace App\Services\Importacion;

use App\Models\Departamento;
use App\Models\Puesto;
use App\Models\Sede;
use App\Models\User;
use App\Services\Organizacion\AdministradorDepartamentos;
use App\Services\Organizacion\AdministradorPuestos;
use App\Services\Permisos\Autorizador;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Departamentos y puestos desde Excel: una fila por puesto («Seguridad ·
 * Agente», «Seguridad · Supervisor»…) o solo el departamento (Puesto vacío).
 * Mismos servicios que las pantallas (AdministradorDepartamentos y
 * AdministradorPuestos): nombre único en la empresa, sedes activas de la
 * empresa, auditoría `departamentos.creado|actualizado` y
 * `puestos.creado|actualizado`.
 *
 *  - El departamento se crea una sola vez aunque venga en varias filas; sus
 *    sedes salen de la primera fila que las escribe (vacío en todas = todas
 *    las sedes). Dos filas del mismo departamento con sedes distintas = error
 *    de la celda. Nunca se crean sedes.
 *  - El puesto se liga a su departamento; si ya existe ligado a otros, se
 *    agrega la liga sin quitar las que tiene.
 *  - «Ya existe» = el departamento existe (mismo nombre sin mayúsculas,
 *    acentos ni espacios, como «Crear los que faltan») y, si la fila trae
 *    puesto, ese puesto ya está ligado a él. Actualizar solo cambia las sedes
 *    del departamento, y solo si el archivo las trae.
 *
 * Son catálogos de toda la empresa: cada alta o cambio pide su permiso con
 * alcance de empresa, como en sus pantallas (departamentos.crear|editar,
 * puestos.crear|editar).
 */
class ImportadorDepartamentos extends Importador
{
    /** Textos que significan «todas las sedes» en la celda de sedes. */
    private const TODAS = ['todas', 'todaslassedes', 'todassedes', 'todas las sedes', 'cualquiera'];

    /**
     * Sedes que el archivo pide para cada departamento (la primera fila que
     * las escribe): nombre normalizado => [firma, renglón, texto, todas, ids].
     *
     * @var array<string, array{firma: string, fila: int, texto: string, todas: bool, ids: list<int>}>
     */
    private array $sedesDelArchivo = [];

    /** «omitir» o «actualizar» al guardar; null en la vista previa. */
    private ?string $existentes = null;

    private string $detalle = '';

    /** @var array<int, true> departamentos cuyas sedes cambió una fila «Ya existe» en esta corrida */
    private array $sedesCambiadas = [];

    private ?string $puestoDeLaFila = null;

    public function __construct(
        private readonly AdministradorDepartamentos $departamentos,
        private readonly AdministradorPuestos $puestos,
        private readonly Autorizador $autorizador,
    ) {}

    public function tipo(): string
    {
        return 'departamentos';
    }

    public function modulo(): string
    {
        return 'departamentos';
    }

    public function titulo(): string
    {
        return 'Departamentos y puestos';
    }

    public function registro(): string
    {
        return 'departamento o puesto';
    }

    public function rutaLista(): string
    {
        return route('departamentos.index');
    }

    public function plantillaXlsx(): bool
    {
        return true;
    }

    public function nombreClave(): string
    {
        return 'Departamento + Puesto (sin importar mayúsculas ni acentos)';
    }

    public function columnas(): array
    {
        return [
            new Columna('departamento', 'Departamento', true, 'Seguridad',
                'El área (Seguridad, Ama de llaves, Mantenimiento). Si ya existe con ese nombre (sin importar mayúsculas ni acentos) se usa el que hay; si no, se da de alta una sola vez aunque venga en varias filas.',
                alias: ['departamento', 'nombre del departamento', 'area', 'depto'], campos: ['nombre']),
            new Columna('puesto', 'Puesto', false, 'Agente de seguridad',
                'Un puesto por fila (Agente, Supervisor, Camarista). Vacío = solo el departamento. Si el puesto ya existe se liga también a este departamento, sin quitarle los que ya tiene.',
                alias: ['puesto', 'nombre del puesto', 'cargo', 'rango'], campos: ['departamentos']),
            new Columna('sede', 'Sedes del departamento', false, 'Sede Centro',
                'Nombres o códigos de las sedes donde aplica, separados por «;» (Sede Centro; Sede Playa). Vacío o «Todas» = todas las sedes. Todas las filas del mismo departamento deben decir las mismas sedes (o dejar la celda vacía). No se crean sedes.',
                alias: ['sedes', 'sede', 'sedes donde aplica', 'aplica en', 'sedes del depto'], campos: ['sedes', 'todas_las_sedes']),
        ];
    }

    public function instrucciones(): array
    {
        $sedes = Sede::where('activo', true)->orderBy('nombre')->limit(60)->get(['nombre', 'codigo'])
            ->map(fn (Sede $s) => $s->nombre.($s->codigo ? ' ('.$s->codigo.')' : ''))->all();
        $renglones = [
            [''],
            ['Ejemplo de cómo se llena', ''],
            ['Seguridad · Agente de seguridad', 'Una fila por puesto: el departamento se repite en cada fila y se da de alta una sola vez.'],
            ['Seguridad · Supervisor de seguridad', 'Mismo departamento, otro puesto.'],
            ['Recepción · (vacío)', 'Solo el departamento, sin puestos.'],
            ['Mantenimiento · Técnico · Sede Playa', 'Departamento que aplica solo en una sede. Si lo repites en otra fila, deja Sedes vacía o escribe las mismas.'],
            [''],
            ['Sedes del departamento', 'Vacío o «Todas» = todas las sedes (también las que se agreguen después). Varias sedes: sepáralas con «;». Sirve el nombre o el código, sin importar mayúsculas ni acentos.'],
            ['Puesto que ya existe', 'Si el puesto ya existe (por ejemplo Supervisor en Seguridad) y lo escribes con otro departamento, se le agrega ese departamento: no pierde los que tiene.'],
            ['Lo que ya existe', 'Una fila ya existe si el departamento existe y, cuando trae puesto, ese puesto ya está ligado a él. Al guardar eliges dejarlo como está o actualizarlo: solo cambian las sedes del departamento y solo si la celda trae algo (una celda vacía no borra nada). Importar nunca da de baja ni reactiva.'],
            ['Permisos', 'Dar de alta departamentos pide «Crear» en Departamentos; dar de alta puestos, «Crear» en Puestos; ligar un puesto que ya existe, «Editar» en Puestos. Son catálogos de toda la empresa: el permiso debe tener alcance de empresa.'],
        ];
        if ($sedes !== []) {
            $renglones[] = ['Sedes que tienes', implode(', ', $sedes)];
        }

        return $renglones;
    }

    /** Altas de departamentos o de puestos (cada fila revisa el que le toca). */
    public function puedeCrear(User $actor): bool
    {
        return $this->puede($actor, 'departamentos.crear') || $this->puede($actor, 'puestos.crear');
    }

    public function preparar(array $filas, ?string $existentes): void
    {
        $this->existentes = $existentes;
        $this->sedesDelArchivo = [];
        $this->sedesCambiadas = [];
        foreach ($filas as $fila) {
            $depto = $this->valor($fila['valores'], 'departamento');
            $texto = $this->valor($fila['valores'], 'sede');
            if ($depto === null || $texto === null || isset($this->sedesDelArchivo[Columna::normalizar($depto)])) {
                continue;
            }
            try {
                $this->sedesDelArchivo[Columna::normalizar($depto)] = ['fila' => (int) $fila['fila'], 'texto' => $texto] + $this->sedes($texto);
            } catch (ValidationException) {
                // Esa fila tendrá su error; manda la siguiente que sí se entienda
            }
        }
    }

    public function clave(array $fila): ?string
    {
        $depto = $this->valor($fila, 'departamento');

        return $depto === null ? null : 'd:'.Columna::normalizar($depto).'|p:'.Columna::normalizar((string) $this->valor($fila, 'puesto'));
    }

    public function existente(array $fila): ?Model
    {
        $this->detalle = '';
        $this->puestoDeLaFila = null;
        $nombre = $this->valor($fila, 'departamento');
        if ($nombre === null) {
            return null;
        }
        $this->exigirMismasSedes($fila);

        $departamento = $this->buscar(Departamento::class, $nombre);
        if ($departamento === null) {
            return null;
        }
        $puestoTexto = $this->valor($fila, 'puesto');
        if ($puestoTexto === null) {
            return $departamento;
        }
        $puesto = $this->buscar(Puesto::class, $puestoTexto);
        if ($puesto === null || ! $puesto->departamentos()->whereKey($departamento->id)->exists()) {
            return null;
        }
        $this->puestoDeLaFila = $puesto->nombre.($puesto->activo ? '' : ' (puesto dado de baja)');

        return $departamento;
    }

    public function describir(Model $registro): string
    {
        /** @var Departamento $registro */
        return $registro->nombre.($registro->activo ? '' : ' (dado de baja)')
            .($this->puestoDeLaFila !== null ? ' · '.$this->puestoDeLaFila : '')
            .' · '.$this->textoSedes($registro);
    }

    public function editable(User $actor, Model $existente): bool
    {
        return $this->puede($actor, 'departamentos.editar');
    }

    public function detalleCreado(): string
    {
        return $this->detalle;
    }

    public function crear(User $actor, int $empresaId, array $fila): Model
    {
        $this->detalle = '';
        $nombre = (string) $this->valor($fila, 'departamento');
        $pedidas = $this->sedesDelArchivo[Columna::normalizar($nombre)] ?? null;
        $partes = [];

        // 1. El departamento: el que ya hay o uno nuevo
        $departamento = $this->buscar(Departamento::class, $nombre);
        if ($departamento === null) {
            if (! $this->puede($actor, 'departamentos.crear')) {
                throw ValidationException::withMessages(['departamento' => "El departamento «{$nombre}» no existe y no tienes permiso para dar de alta departamentos (pide «Crear» en Departamentos con alcance de empresa)."]);
            }
            $departamento = $this->conColumnas(['nombre' => 'departamento', 'sedes' => 'sede', 'todas_las_sedes' => 'sede'],
                fn () => $this->departamentos->crear($actor, $empresaId, $this->entradaDepartamento($nombre, $pedidas)));
            $partes[] = 'Se crea el departamento «'.$departamento->nombre.'» ('.$this->minuscula($this->textoSedes($departamento)).')';
        } else {
            if (! $departamento->activo) {
                throw ValidationException::withMessages(['departamento' => "El departamento «{$departamento->nombre}» está dado de baja: reactívalo en Estructura → Departamentos para agregarle puestos."]);
            }
            $partes[] = $this->sedesDeUnExistente($actor, $empresaId, $departamento, $pedidas);
        }

        // 2. El puesto: nuevo y ligado, o el que ya hay con una liga más
        $puestoTexto = $this->valor($fila, 'puesto');
        if ($puestoTexto !== null) {
            $puesto = $this->buscar(Puesto::class, $puestoTexto);
            if ($puesto === null) {
                if (! $this->puede($actor, 'puestos.crear')) {
                    throw ValidationException::withMessages(['puesto' => "El puesto «{$puestoTexto}» no existe y no tienes permiso para dar de alta puestos (pide «Crear» en Puestos con alcance de empresa)."]);
                }
                $puesto = $this->conColumnas(['nombre' => 'puesto', 'departamentos' => 'puesto'],
                    fn () => $this->puestos->crear($actor, $empresaId, ['nombre' => $puestoTexto, 'departamentos' => [$departamento->id]]));
                $partes[] = 'se crea el puesto «'.$puesto->nombre.'» en «'.$departamento->nombre.'»';
            } else {
                if (! $this->puede($actor, 'puestos.editar')) {
                    throw ValidationException::withMessages(['puesto' => "El puesto «{$puesto->nombre}» ya existe y ligarlo a «{$departamento->nombre}» es editarlo: pide «Editar» en Puestos con alcance de empresa."]);
                }
                $ligados = $puesto->departamentos()->pluck('departamentos.id')->map(fn ($id) => (int) $id)->all();
                $this->conColumnas(['nombre' => 'puesto', 'departamentos' => 'puesto'],
                    fn () => $this->puestos->actualizar($actor, $empresaId, $puesto, ['nombre' => $puesto->nombre, 'departamentos' => [...$ligados, $departamento->id]]));
                $partes[] = 'el puesto «'.$puesto->nombre.'» (ya existe'.($puesto->activo ? '' : ', dado de baja').') se liga también a «'.$departamento->nombre.'»'
                    .($ligados === [] ? '' : ' sin quitarle los que tiene');
            }
        }

        $this->detalle = $this->frase(array_values(array_filter($partes)));

        return $departamento;
    }

    public function actualizar(User $actor, int $empresaId, Model $existente, array $fila): Model
    {
        /** @var Departamento $existente */
        $pedidas = $this->sedesDelArchivo[Columna::normalizar((string) $this->valor($fila, 'departamento'))] ?? null;
        if ($pedidas !== null && ! $this->mismasSedes($existente, $pedidas)) {
            $this->sedesCambiadas[(int) $existente->id] = true;
            $this->conColumnas(['nombre' => 'departamento', 'sedes' => 'sede', 'todas_las_sedes' => 'sede'],
                fn () => $this->departamentos->actualizar($actor, $empresaId, $existente, $this->entradaDepartamento($existente->nombre, $pedidas)));
        }

        return $existente;
    }

    // ------------------------------------------------------------- Traducción

    /**
     * Sedes de un departamento que ya existía, cuando el archivo trae otras:
     * cambian solo si al guardar se eligió «Actualizar» y se tiene «Editar».
     *
     * @param  array{todas: bool, ids: list<int>}|null  $pedidas
     */
    private function sedesDeUnExistente(User $actor, int $empresaId, Departamento $departamento, ?array $pedidas): string
    {
        if ($pedidas === null) {
            return '';
        }
        // Una fila «Ya existe» de este departamento ya las cambió (en la vista previa, a modo de prueba)
        if (isset($this->sedesCambiadas[(int) $departamento->id])) {
            return $this->existentes === 'actualizar' ? '' : 'Las sedes de «'.$departamento->nombre.'» cambian solo si eliges «Actualizar»';
        }
        if ($this->mismasSedes($departamento, $pedidas)) {
            return '';
        }
        if ($this->existentes === 'actualizar' && $this->puede($actor, 'departamentos.editar')) {
            $this->conColumnas(['nombre' => 'departamento', 'sedes' => 'sede', 'todas_las_sedes' => 'sede'],
                fn () => $this->departamentos->actualizar($actor, $empresaId, $departamento, $this->entradaDepartamento($departamento->nombre, $pedidas)));

            return 'Las sedes de «'.$departamento->nombre.'» cambian a: '.$this->minuscula($this->textoSedes($departamento));
        }

        return 'El departamento «'.$departamento->nombre.'» ya existe ('.$this->minuscula($this->textoSedes($departamento)).'): sus sedes cambian solo si eliges «Actualizar»'
            .($this->puede($actor, 'departamentos.editar') ? '' : ' y tienes «Editar» en Departamentos');
    }

    /**
     * @param  array{todas: bool, ids: list<int>}|null  $pedidas
     * @return array<string, mixed> como el formulario de Departamentos
     */
    private function entradaDepartamento(string $nombre, ?array $pedidas): array
    {
        return ['nombre' => $nombre, 'todas_las_sedes' => $pedidas === null || $pedidas['todas'], 'sedes' => $pedidas['ids'] ?? []];
    }

    /** Todas las filas del mismo departamento dicen las mismas sedes (o dejan la celda vacía). */
    private function exigirMismasSedes(array $fila): void
    {
        $texto = $this->valor($fila, 'sede');
        if ($texto === null) {
            return;
        }
        $estas = $this->sedes($texto);
        $nombre = (string) $this->valor($fila, 'departamento');
        $primera = $this->sedesDelArchivo[Columna::normalizar($nombre)] ?? null;
        if ($primera !== null && $primera['firma'] !== $estas['firma']) {
            throw ValidationException::withMessages(['sede' => "«{$nombre}» ya trae otras sedes en la fila {$primera['fila']} («{$primera['texto']}»): todas las filas del mismo departamento deben decir las mismas sedes o dejar la celda vacía."]);
        }
    }

    /**
     * «Sede Centro; PLA» o «Todas» → sedes activas de la empresa.
     *
     * @return array{firma: string, todas: bool, ids: list<int>}
     */
    private function sedes(string $texto): array
    {
        $partes = array_values(array_filter(array_map('trim', preg_split('/[;\n]+/u', $texto) ?: []), fn ($p) => $p !== ''));
        $todas = array_filter($partes, fn ($p) => in_array(Columna::normalizar($p), array_map([Columna::class, 'normalizar'], self::TODAS), true));
        if ($todas !== []) {
            if (count($partes) > 1) {
                throw ValidationException::withMessages(['sede' => '«Todas» va sola en la celda: o todas las sedes, o las sedes separadas por «;».']);
            }

            return ['firma' => 'todas', 'todas' => true, 'ids' => []];
        }

        $ids = [];
        $errores = [];
        foreach ($partes as $parte) {
            try {
                $sede = $this->sede($parte);
                if (! $sede->activo) {
                    $errores[] = "La sede «{$sede->nombre}» está dada de baja: quítala de la celda o reactívala en Estructura → Sedes.";
                } else {
                    $ids[] = (int) $sede->id;
                }
            } catch (ValidationException $e) {
                $errores[] = (string) ($e->errors()['sede'][0] ?? '');
            }
        }
        if ($errores !== []) {
            throw ValidationException::withMessages(['sede' => implode(' ', $errores)]);
        }
        $ids = array_values(array_unique($ids));
        sort($ids);

        return ['firma' => implode(',', $ids), 'todas' => false, 'ids' => $ids];
    }

    /**
     * @param  array{todas: bool, ids: list<int>}  $pedidas
     */
    private function mismasSedes(Departamento $departamento, array $pedidas): bool
    {
        if ($pedidas['todas'] || $departamento->todas_las_sedes) {
            return $pedidas['todas'] === (bool) $departamento->todas_las_sedes;
        }
        $actuales = $departamento->sedes()->where('sedes.activo', true)->pluck('sedes.id')->map(fn ($id) => (int) $id)->sort()->values()->all();

        return $actuales === $pedidas['ids'];
    }

    private function textoSedes(Departamento $departamento): string
    {
        return $departamento->todas_las_sedes ? 'Todas las sedes'
            : 'Solo en: '.($departamento->sedes()->orderBy('nombre')->pluck('nombre')->join(', ') ?: 'ninguna sede activa');
    }

    /**
     * Por nombre sin mayúsculas, acentos ni espacios (como «Crear los que
     * faltan»); si hay uno activo y otro de baja con el mismo nombre, el activo.
     *
     * @template T of Departamento|Puesto
     *
     * @param  class-string<T>  $modelo
     * @return T|null
     */
    private function buscar(string $modelo, string $texto): ?Model
    {
        $buscado = Columna::normalizar($texto);

        return $modelo::query()->orderByDesc('activo')->orderBy('id')->get()
            ->first(fn (Model $m) => Columna::normalizar((string) $m->getAttribute('nombre')) === $buscado);
    }

    private function puede(User $actor, string $permiso): bool
    {
        return $actor->can($permiso) && $this->autorizador->alcanceDeEmpresa($actor, $permiso);
    }

    /**
     * Corre el servicio y pasa sus errores a las columnas del archivo
     * (Departamentos y Puestos usan los dos el campo «nombre»).
     *
     * @param  array<string, string>  $columnas  campo del servicio => columna
     */
    private function conColumnas(array $columnas, \Closure $fn): mixed
    {
        try {
            return $fn();
        } catch (ValidationException $e) {
            $errores = [];
            foreach ($e->errors() as $campo => $lista) {
                $columna = $columnas[explode('.', (string) $campo)[0]] ?? 'departamento';
                $errores[$columna] = [...($errores[$columna] ?? []), ...$lista];
            }

            throw ValidationException::withMessages($errores);
        }
    }

    /** «Solo en: Sede Centro» → «solo en: Sede Centro» (los nombres se quedan como están). */
    private function minuscula(string $texto): string
    {
        return mb_strtolower(mb_substr($texto, 0, 1)).mb_substr($texto, 1);
    }

    /** ['Se crea…', 'se crea…'] → «Se crea…; se crea….» */
    private function frase(array $partes): string
    {
        if ($partes === []) {
            return '';
        }
        $ultima = array_pop($partes);
        $texto = $partes === [] ? $ultima : implode('; ', $partes).'; '.$ultima;

        return mb_strtoupper(mb_substr($texto, 0, 1)).mb_substr($texto, 1).'.';
    }
}
