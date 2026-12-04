<?php

namespace App\Services\Importacion;

use App\Models\Colaborador;
use App\Models\Departamento;
use App\Models\Espacio;
use App\Models\GrupoEspacio;
use App\Models\Llave;
use App\Models\Puesto;
use App\Models\Sede;
use App\Models\User;
use App\Services\Llaves\AdministradorLlaves;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Catálogo de llaves: mismo servicio que «Nueva Llave» y «Editar Llave»
 * (AdministradorLlaves::crear/actualizar). Una llave se reconoce por su sede
 * y su nombre (nomenclatura, único en su sede).
 *
 * Solo traduce textos: la sede por nombre o código, los lugares que abre por
 * su ruta en Zonas y edificios («Torre A > Piso 1 > 101»), las secciones por
 * su nombre, el responsable por su número de empleado y los horarios
 * («Matutino 07:00-15:00; Vespertino 15:00-23:00»). Nunca crea lugares,
 * secciones, departamentos ni puestos: lo que no existe es error de la celda.
 *
 * Una llave prestada (EN USO) o de baja se puede actualizar, igual que en la
 * pantalla: importar nunca cambia su estado (ni la presta, ni la da de baja,
 * ni la reactiva).
 */
class ImportadorLlaves extends Importador
{
    /** Otros textos aceptados para el tipo de dispositivo => clave. */
    private const TIPOS_EXTRA = [
        'metalica' => 'metalica', 'metalico' => 'metalica', 'llave metalica' => 'metalica', 'tradicional' => 'metalica', 'fisica' => 'metalica', 'llave' => 'metalica',
        'electronica' => 'electronica_rfid', 'electronica (rfid)' => 'electronica_rfid', 'rfid' => 'electronica_rfid', 'tarjeta' => 'electronica_rfid',
        'magnetica' => 'electronica_rfid', 'tarjeta magnetica' => 'electronica_rfid', 'tarjeta rfid' => 'electronica_rfid', 'nfc' => 'electronica_rfid',
        'biometrica' => 'biometrica', 'biometrico' => 'biometrica', 'huella' => 'biometrica', 'huella digital' => 'biometrica', 'facial' => 'biometrica',
        'clave' => 'clave_pin', 'pin' => 'clave_pin', 'clave o pin' => 'clave_pin', 'codigo' => 'clave_pin', 'teclado' => 'clave_pin', 'contrasena' => 'clave_pin',
    ];

    /** Otros textos aceptados para el alcance => clave. */
    private const ALCANCES_EXTRA = [
        'global' => 'global', 'maestra' => 'global', 'llave maestra' => 'global', 'master' => 'global', 'master key' => 'global', 'toda la sede' => 'global',
        'zona' => 'zona', 'edificio' => 'zona', 'edificio o zona' => 'zona', 'zona o edificio' => 'zona', 'zona completa' => 'zona', 'torre' => 'zona',
        'piso' => 'piso', 'pisos' => 'piso', 'nivel' => 'piso',
        'area' => 'area', 'area o cuarto' => 'area', 'area especifica' => 'area', 'cuarto' => 'area', 'cuartos' => 'area', 'habitacion' => 'area', 'habitaciones' => 'area', 'oficina' => 'area',
        'seccion' => 'seccion', 'secciones' => 'seccion', 'grupo' => 'seccion', 'grupo de habitaciones' => 'seccion',
        'otra' => 'otra', 'otro' => 'otra',
    ];

    /** Cómo se llama lo que se escribe en «Lugares que abre» según el alcance. */
    private const LUGARES_DEL_ALCANCE = [
        'zona' => ['zona o edificio', 'zonas o edificios', 'Torre A'],
        'piso' => ['piso', 'pisos', 'Torre A > Piso 1'],
        'area' => ['área específica o cuarto', 'áreas específicas o cuartos', 'Torre A > Piso 1 > 101'],
        'seccion' => ['sección', 'secciones', 'Vista al mar'],
    ];

    /** @var array<string, Sede|null> texto normalizado => sede */
    private array $sedes = [];

    /** @var array<int, array<int, array{nombre: string, texto: string, padre: int|null, nivel: string, activo: bool}>> sede => árbol */
    private array $arboles = [];

    /** @var array<int, list<array{id: int, nombre: string, texto: string, activo: bool}>> sede => secciones */
    private array $secciones = [];

    public function __construct(private readonly AdministradorLlaves $llaves) {}

    public function tipo(): string
    {
        return 'llaves';
    }

    public function modulo(): string
    {
        return 'llaves';
    }

    public function titulo(): string
    {
        return 'Catálogo de llaves';
    }

    public function registro(): string
    {
        return 'llave';
    }

    public function rutaLista(): string
    {
        return route('llaves.index');
    }

    public function plantillaXlsx(): bool
    {
        return true;
    }

    public function nombreClave(): string
    {
        return 'Sede + Nombre de la llave';
    }

    public function columnas(): array
    {
        $tipos = implode(', ', Llave::TIPOS_DISPOSITIVO);
        $alcances = implode(', ', Llave::ALCANCES);

        return [
            new Columna('sede', 'Sede', true, 'Sede Centro', 'Nombre o código de la sede, como aparece en Estructura → Sedes.', campos: ['sede_id']),
            new Columna('nomenclatura', 'Nombre de la llave', true, 'LL-SITE-01', 'Único en su sede (se guarda en mayúsculas). Con la sede, es lo que reconoce a una llave que ya existe.',
                alias: ['nombre', 'llave', 'nomenclatura', 'nombre de la llave unico en su sede', 'clave de la llave']),
            new Columna('descripcion', 'Descripción de accesos', true, 'Site central de TI', 'Qué abre la llave.', alias: ['descripcion', 'accesos', 'descripcion de acceso']),
            new Columna('tipo_dispositivo', 'Tipo de dispositivo', false, 'Metálica', $tipos.'. También: metálica, tarjeta, magnética, RFID, huella, PIN. Vacío = Metálica tradicional.',
                alias: ['tipo', 'dispositivo', 'tipo dispositivo']),
            new Columna('alcance', 'Alcance de apertura', false, 'Global', $alcances.'. También: maestra, edificio, piso, cuarto, sección. Vacío = Global (abre toda la sede).',
                alias: ['alcance', 'alcance de la llave']),
            new Columna('lugares', 'Lugares que abre', false, '', 'Solo con alcance Edificio, Piso, Área o Sección. Lugares de Zonas y edificios de ESA sede, varios separados por «;» y cada uno con «>» entre niveles: «Torre A» (edificio), «Torre A > Piso 1» (piso), «Torre A > Piso 1 > 101; Torre A > Piso 1 > 102» (cuartos). Basta el último nivel si no se repite en la sede. Con Sección: los nombres de las secciones. No se crean lugares nuevos.',
                alias: ['abre', 'lugares', 'que abre', 'espacios', 'secciones', 'lugar'], campos: ['espacios', 'grupos']),
            new Columna('alcance_otro', 'Especificar espacio', false, '', 'Solo con alcance «Otra»: el espacio que abre y no está en Zonas y edificios (por ejemplo: Cuarto de máquinas).',
                alias: ['especificar', 'espacio', 'otro espacio', 'espacio no catalogado']),
            new Columna('departamento', 'Departamento', false, '', 'Como aparece en Estructura → Departamentos y que aplique en esa sede. Vacío = Corporativo (todos).', campos: ['departamento_id']),
            new Columna('puesto', 'Puesto objetivo', false, '', 'Como aparece en Estructura → Puestos. Vacío = cualquier puesto.', alias: ['puesto'], campos: ['puesto_id']),
            new Columna('responsable', 'Responsable permanente', false, '', 'Número de empleado del colaborador (excepcional: el préstamo normal va en Préstamo de llaves).',
                alias: ['responsable', 'numero de empleado del responsable', 'num empleado responsable'], campos: ['colaborador_id']),
            new Columna('id_externo', 'ID externo', false, '', 'Solo en Electrónica, Biométrica o Clave / PIN (en las metálicas no se guarda).', alias: ['id externo', 'identificador externo']),
            new Columna('plataforma_externa', 'Plataforma que lo generó', false, '', 'VingCard, Onity, Salto, ZKTeco… (solo si escribiste el ID externo).', alias: ['plataforma', 'plataforma externa']),
            new Columna('fecha_caducidad', 'Fecha de caducidad', false, '', 'Día/mes/año (31/12/2027) o año-mes-día (2027-12-31).', alias: ['caducidad', 'vence', 'vigencia', 'fecha de vencimiento']),
            new Columna('costo_reposicion', 'Costo de reposición', false, '', 'Cantidad en pesos, por ejemplo 350 o 350.50.', alias: ['costo', 'costo reposicion']),
            new Columna('costo_variable', 'Costo variable', false, '', '«Sí» si el monto se captura en cada baja; «No» o vacío si el costo es fijo.', alias: ['variable']),
            new Columna('horarios', 'Horarios de apertura', false, 'Matutino 07:00-15:00', 'Varios separados por «;», cada uno «Nombre HH:MM-HH:MM» (24 horas): «Matutino 07:00-15:00; Vespertino 15:00-23:00». Vacío = 24 horas. Hasta '.AdministradorLlaves::MAX_HORARIOS.'. Si la hora de fin es menor, termina al día siguiente.',
                alias: ['horarios', 'horario', 'horarios de apertura validos'], campos: ['horario_nombre', 'horario_inicio', 'horario_fin']),
            new Columna('etiqueta_nfc', 'Etiqueta NFC / RFID', false, '', 'El código de la tarjeta o llavero que lee el lector (único en la empresa). Escríbelo como texto para no perder ceros a la izquierda.',
                alias: ['etiqueta nfc', 'nfc', 'rfid', 'tarjeta', 'tarjeta nfc', 'tarjeta etiqueta nfc', 'chip']),
        ];
    }

    public function instrucciones(): array
    {
        $sedes = Sede::where('activo', true)->orderBy('nombre')->limit(60)->pluck('nombre')->all();
        $renglones = [
            [''],
            ['Valores que acepta cada lista', ''],
            ['Tipo de dispositivo', implode(' · ', Llave::TIPOS_DISPOSITIVO).'. También sirven: metálica, tarjeta, magnética, RFID, huella, PIN, clave.'],
            ['Alcance de apertura', implode(' · ', Llave::ALCANCES).'. También sirven: maestra, edificio, piso, cuarto, habitación, sección.'],
            ['Costo variable', 'Sí o No.'],
            [''],
            ['Lugares que abre, según el alcance', ''],
            ['Global (Master Key)', 'Deja vacía la columna: abre toda la sede.'],
            ['Edificio / Zona completa', 'Zonas o edificios: «Torre A; Torre B».'],
            ['Piso', 'Pisos con su zona: «Torre A > Piso 1; Torre A > Piso 2».'],
            ['Área específica / Cuarto', 'Cuartos con su ruta: «Torre A > Piso 1 > 101; Torre A > Piso 1 > 102». Si «101» solo existe una vez en la sede, basta «101».'],
            ['Sección (grupo de habitaciones)', 'Nombres de las secciones: «Vista al mar; Villas».'],
            ['Otra', 'Deja vacía la columna y escribe el espacio en «Especificar espacio».'],
            ['Importante', 'Los lugares deben existir en Zonas y edificios de esa sede (no se crean al importar). Puedes separar los niveles con «>» o «›».'],
            [''],
            ['Lo que ya existe', 'Una llave con la misma sede y el mismo nombre ya existe. Al guardar eliges dejarla como está o actualizarla: solo cambian las celdas con valor (una celda vacía no borra nada). En Horarios de apertura, «24 horas» quita los horarios que tenga. Importar nunca presta, da de baja ni reactiva una llave.'],
        ];
        if ($sedes !== []) {
            $renglones[] = ['Sedes que tienes', implode(', ', $sedes)];
        }

        return $renglones;
    }

    public function clave(array $fila): ?string
    {
        $nombre = $this->nomenclatura($fila);
        $sedeTexto = $this->valor($fila, 'sede');
        if ($nombre === null || $sedeTexto === null) {
            return null;
        }
        $sede = $this->sedeSinError($sedeTexto);

        return ($sede !== null ? 'sede:'.$sede->id : 'texto:'.Columna::normalizar($sedeTexto)).'|'.$nombre;
    }

    public function existente(array $fila): ?Model
    {
        $nombre = $this->nomenclatura($fila);
        $sedeTexto = $this->valor($fila, 'sede');
        $sede = $sedeTexto === null ? null : $this->sedeSinError($sedeTexto);
        if ($nombre === null || $sede === null) {
            return null;
        }

        return Llave::where('sede_id', $sede->id)->where('nomenclatura', $nombre)->withExists(['prestamoAbierto as en_uso'])->first();
    }

    public function describir(Model $registro): string
    {
        /** @var Llave $registro */
        return $registro->nomenclatura.' · '.$registro->descripcion
            .($registro->activo ? '' : ' (dada de baja)')
            .($registro->activo && $registro->enUso() ? ' (EN USO: prestada ahora)' : '');
    }

    public function editable(User $actor, Model $existente): bool
    {
        $ids = $this->llaves->idsEnAlcance($actor, 'llaves.editar');

        return $ids === null || in_array((int) $existente->getKey(), $ids, true);
    }

    public function crear(User $actor, int $empresaId, array $fila): Model
    {
        [$datos, $errores] = $this->datos($fila, null);

        return $this->guardarOReportar($errores, fn () => $this->llaves->crear($actor, $datos));
    }

    public function actualizar(User $actor, int $empresaId, Model $existente, array $fila): Model
    {
        /** @var Llave $existente */
        $horarios = $existente->horarios()->get();
        $actual = $existente->only([
            'sede_id', 'departamento_id', 'puesto_id', 'colaborador_id', 'nomenclatura', 'descripcion', 'tipo_dispositivo',
            'alcance', 'alcance_otro', 'id_externo', 'plataforma_externa', 'etiqueta_nfc',
        ]) + [
            'fecha_caducidad' => $existente->fecha_caducidad?->format('Y-m-d'),
            'costo_reposicion' => $existente->costo_reposicion === null ? null : (string) $existente->costo_reposicion,
            'costo_variable' => (bool) $existente->costo_variable,
            'espacios' => $existente->espacios()->pluck('espacios.id')->map(fn ($id) => (int) $id)->all(),
            'grupos' => $existente->grupos()->pluck('grupos_espacio.id')->map(fn ($id) => (int) $id)->all(),
            'horario_nombre' => $horarios->pluck('nombre')->all(),
            'horario_inicio' => $horarios->map(fn ($h) => $h->inicio())->all(),
            'horario_fin' => $horarios->map(fn ($h) => $h->fin())->all(),
        ];

        [$datos, $errores] = $this->datos($fila, $existente);

        return $this->guardarOReportar($errores, fn () => $this->llaves->actualizar($actor, $existente, $this->encima($actual, $datos)));
    }

    // ------------------------------------------------------------- Traducción

    /**
     * Lo que recibe el servicio (como el formulario) y los errores al traducir la fila.
     *
     * @return array{0: array<string, mixed>, 1: array<string, list<string>>}
     */
    private function datos(array $fila, ?Llave $actual): array
    {
        $errores = [];
        // (no flecha: $errores va por referencia)
        $intentar = function (\Closure $fn) use (&$errores) {
            return $this->intentar($errores, $fn);
        };

        $sede = $intentar(fn () => $this->sedeDeFila($fila));
        $datos = [
            'sede_id' => $sede?->id,
            'nomenclatura' => $this->valor($fila, 'nomenclatura'),
            'descripcion' => $this->valor($fila, 'descripcion'),
            'tipo_dispositivo' => $intentar(fn () => $this->opcion($this->valor($fila, 'tipo_dispositivo'), Llave::TIPOS_DISPOSITIVO, 'tipo_dispositivo', 'un tipo de dispositivo válido', self::TIPOS_EXTRA)),
            'alcance' => $intentar(fn () => $this->opcion($this->valor($fila, 'alcance'), Llave::ALCANCES, 'alcance', 'un alcance de apertura válido', self::ALCANCES_EXTRA)),
            'alcance_otro' => $this->valor($fila, 'alcance_otro'),
            'departamento_id' => $intentar(fn () => $this->porNombre(Departamento::class, $this->valor($fila, 'departamento'), 'departamento', 'el departamento', 'Estructura → Departamentos')),
            'puesto_id' => $intentar(fn () => $this->porNombre(Puesto::class, $this->valor($fila, 'puesto'), 'puesto', 'el puesto', 'Estructura → Puestos')),
            'colaborador_id' => $intentar(fn () => $this->responsable($this->valor($fila, 'responsable'))),
            'id_externo' => $this->valor($fila, 'id_externo'),
            'plataforma_externa' => $this->valor($fila, 'plataforma_externa'),
            'fecha_caducidad' => $intentar(fn () => $this->caducidad($this->valor($fila, 'fecha_caducidad'))),
            'costo_reposicion' => $this->costo($this->valor($fila, 'costo_reposicion')),
            'costo_variable' => $intentar(fn () => $this->siNo($this->valor($fila, 'costo_variable'), 'costo_variable')),
            'etiqueta_nfc' => $this->valor($fila, 'etiqueta_nfc'),
        ];

        // Alta: lo mismo que deja el formulario sin tocar (Metálica, Global); al actualizar, vacío = se queda como está
        if ($actual === null) {
            $datos['tipo_dispositivo'] ??= isset($errores['tipo_dispositivo']) ? null : 'metalica';
            $datos['alcance'] ??= isset($errores['alcance']) ? null : 'global';
        }

        $horarios = $this->valor($fila, 'horarios');
        if ($horarios !== null) {
            $datos += $intentar(fn () => $this->horarios($horarios)) ?? [];
        }

        // Lugares que abre: se buscan en la sede de la fila con el alcance que quedará
        $alcance = $datos['alcance'] ?? $actual?->alcance;
        $sedeLugares = $sede ?? $actual?->sede;
        $lugares = $this->valor($fila, 'lugares');
        if ($alcance !== null && $sedeLugares !== null && ! isset($errores['alcance'])) {
            if ($lugares !== null) {
                $ids = $intentar(fn () => $this->lugares($lugares, $alcance, $sedeLugares));
                if ($ids !== null) {
                    $datos['espacios'] = $alcance === 'seccion' ? [] : $ids;
                    $datos['grupos'] = $alcance === 'seccion' ? $ids : [];
                }
            } elseif (isset(self::LUGARES_DEL_ALCANCE[$alcance]) && ($actual === null || $actual->alcance !== $alcance)) {
                [, $varios, $ejemplo] = self::LUGARES_DEL_ALCANCE[$alcance];
                $errores['lugares'] = ['Con alcance «'.Llave::ALCANCES[$alcance]."» escribe aquí los {$varios} que abre (por ejemplo: {$ejemplo})."];
            }
        }

        return [$datos, $errores];
    }

    /** Nombre de la llave como lo guarda el servicio: espacios sencillos y mayúsculas. */
    private function nomenclatura(array $fila): ?string
    {
        $nombre = $this->valor($fila, 'nomenclatura');

        return $nombre === null ? null : mb_strtoupper(trim((string) preg_replace('/\s+/u', ' ', $nombre)));
    }

    private function sedeDeFila(array $fila): Sede
    {
        $sede = $this->sede($this->valor($fila, 'sede'));
        if ($sede === null) {
            throw ValidationException::withMessages(['sede' => 'Escribe la sede de la llave (nombre o código).']);
        }

        return $sede;
    }

    /** La sede de la celda, o null si no existe (para reconocer la llave sin reportar). */
    private function sedeSinError(string $texto): ?Sede
    {
        $clave = Columna::normalizar($texto);
        if (! array_key_exists($clave, $this->sedes)) {
            try {
                $this->sedes[$clave] = $this->sede($texto);
            } catch (ValidationException) {
                $this->sedes[$clave] = null;
            }
        }

        return $this->sedes[$clave];
    }

    /**
     * @param  class-string<Model>  $modelo
     */
    private function porNombre(string $modelo, ?string $texto, string $columna, string $nombre, string $donde): ?int
    {
        if ($texto === null) {
            return null;
        }
        $buscado = Columna::normalizar($texto);
        $encontrado = $modelo::query()->orderByDesc('activo')->orderBy('id')->get(['id', 'nombre', 'activo'])
            ->first(fn ($m) => Columna::normalizar((string) $m->nombre) === $buscado);
        if ($encontrado === null) {
            throw ValidationException::withMessages([$columna => 'No existe '.$nombre." «{$texto}» en esta empresa: escríbelo como aparece en {$donde}."]);
        }

        return (int) $encontrado->id;
    }

    private function responsable(?string $numero): ?int
    {
        if ($numero === null) {
            return null;
        }
        $colaborador = Colaborador::where('num_empleado', mb_strtoupper($numero))->first(['id']);
        if ($colaborador === null) {
            throw ValidationException::withMessages(['responsable' => "No existe un colaborador con el número de empleado «{$numero}»."]);
        }

        return (int) $colaborador->id;
    }

    /** Fecha como los demás importadores, más la serie de Excel (46022 = 31/12/2025). */
    private function caducidad(?string $texto): ?string
    {
        if ($texto !== null && preg_match('/^\d{5}(\.\d+)?$/', trim($texto))) {
            return Carbon::create(1899, 12, 30)->addDays((int) $texto)->format('Y-m-d');
        }

        return $this->fecha($texto, 'fecha_caducidad');
    }

    /** «$1,250.50», «350,50» o «350» → «1250.50», «350.50», «350» (el servicio valida que sea cantidad). */
    private function costo(?string $texto): ?string
    {
        if ($texto === null) {
            return null;
        }
        $texto = str_replace(['$', ' ', 'MXN', 'mxn'], '', $texto);
        if (str_contains($texto, ',') && str_contains($texto, '.')) {
            return str_replace(',', '', $texto);
        }

        return preg_match('/^\d+,\d{1,2}$/', $texto) ? str_replace(',', '.', $texto) : str_replace(',', '', $texto);
    }

    private function siNo(?string $texto, string $columna): ?bool
    {
        if ($texto === null) {
            return null;
        }
        $valor = Columna::normalizar($texto);
        if (in_array($valor, ['si', 's', 'x', '1', 'verdadero', 'true', 'yes', 'variable'], true)) {
            return true;
        }
        if (in_array($valor, ['no', 'n', '0', 'falso', 'false', 'fijo'], true)) {
            return false;
        }

        throw ValidationException::withMessages([$columna => "«{$texto}» no se entiende: escribe Sí o No."]);
    }

    /**
     * «Matutino 07:00-15:00; Vespertino 15:00-23:00» → los tres arreglos del
     * formulario. «24 horas» = sin horarios (al actualizar, los quita).
     *
     * @return array{horario_nombre: list<string>, horario_inicio: list<string>, horario_fin: list<string>}
     */
    private function horarios(string $texto): array
    {
        $vacio = ['horario_nombre' => [], 'horario_inicio' => [], 'horario_fin' => []];
        if (in_array(Columna::normalizar($texto), ['24horas', '24hrs', '24h', 'todoeldia', 'siempre'], true)) {
            return $vacio;
        }
        $partes = array_values(array_filter(array_map('trim', (array) preg_split('/[;\r\n]+/u', $texto)), fn ($p) => $p !== ''));
        if (count($partes) > AdministradorLlaves::MAX_HORARIOS) {
            throw ValidationException::withMessages(['horarios' => 'Una llave puede tener hasta '.AdministradorLlaves::MAX_HORARIOS.' horarios.']);
        }

        $horarios = $vacio;
        foreach ($partes as $parte) {
            if (! preg_match('/^(.*?)\s*(\d{1,2}):(\d{2})\s*(?:-|–|—|a)\s*(\d{1,2}):(\d{2})\s*(?:h|hrs|horas)?$/iu', $parte, $m)) {
                throw ValidationException::withMessages(['horarios' => "No se entiende el horario «{$parte}»: escríbelo como «Matutino 07:00-15:00» (varios separados por «;»)."]);
            }
            $nombre = trim($m[1], " \t:-");
            if ($nombre === '') {
                throw ValidationException::withMessages(['horarios' => "Al horario «{$parte}» le falta el nombre: por ejemplo «Matutino {$m[2]}:{$m[3]}-{$m[4]}:{$m[5]}»."]);
            }
            $horarios['horario_nombre'][] = $nombre;
            $horarios['horario_inicio'][] = sprintf('%02d:%s', (int) $m[2], $m[3]);
            $horarios['horario_fin'][] = sprintf('%02d:%s', (int) $m[4], $m[5]);
        }

        return $horarios;
    }

    // ---------------------------------------------------------------- Lugares

    /**
     * Ids de los lugares (o secciones) que abre, buscados en la sede.
     *
     * @return list<int>
     */
    private function lugares(string $texto, string $alcance, Sede $sede): array
    {
        if (! isset(self::LUGARES_DEL_ALCANCE[$alcance])) {
            throw ValidationException::withMessages(['lugares' => 'Con alcance «'.Llave::ALCANCES[$alcance].'» no se escriben lugares: deja vacía esta columna'
                .($alcance === 'otra' ? ' y escribe el espacio en «Especificar espacio».' : ' o cambia el alcance.')]);
        }
        $partes = array_values(array_filter(array_map('trim', (array) preg_split('/[;\r\n]+/u', $texto)), fn ($p) => $p !== ''));

        $ids = [];
        $mensajes = [];
        foreach ($partes as $parte) {
            try {
                $ids[] = $alcance === 'seccion' ? $this->seccion($parte, $sede) : $this->lugar($parte, $alcance, $sede);
            } catch (ValidationException $e) {
                $mensajes[] = (string) collect($e->errors())->flatten()->first();
            }
        }
        if ($mensajes !== []) {
            throw ValidationException::withMessages(['lugares' => implode(' ', array_unique($mensajes))]);
        }

        return array_values(array_unique($ids));
    }

    /**
     * Un lugar por su ruta («Torre A > Piso 1 > 101») o solo por su último
     * nivel; los niveles de arriba que se escriban deben ser sus ancestros,
     * en ese orden.
     */
    private function lugar(string $ruta, string $alcance, Sede $sede): int
    {
        $niveles = array_values(array_filter(array_map(fn ($n) => self::comparable($n), (array) preg_split('/\s*(?:>|›|»)\s*/u', $ruta)), fn ($n) => $n !== ''));
        $nivel = Llave::NIVEL_DEL_ALCANCE[$alcance];
        $arbol = $this->arbol($sede);
        $ultimo = array_pop($niveles);

        $candidatos = array_filter($arbol, fn ($n) => $n['nivel'] === $nivel && $n['nombre'] === $ultimo);
        $candidatos = array_filter($candidatos, function ($n) use ($niveles, $arbol) {
            $padre = $n['padre'];
            foreach (array_reverse($niveles) as $nombre) {
                while ($padre !== null && isset($arbol[$padre]) && $arbol[$padre]['nombre'] !== $nombre) {
                    $padre = $arbol[$padre]['padre'];
                }
                if ($padre === null || ! isset($arbol[$padre])) {
                    return false;
                }
                $padre = $arbol[$padre]['padre'];
            }

            return true;
        });
        $activos = array_filter($candidatos, fn ($n) => $n['activo']);
        if (count($candidatos) > 1 && $activos !== []) {
            $candidatos = $activos;
        }

        $varios = self::LUGARES_DEL_ALCANCE[$alcance][1];
        if (count($candidatos) === 1) {
            $id = (int) array_key_first($candidatos);
            if (! $arbol[$id]['activo']) {
                throw ValidationException::withMessages(['lugares' => "«{$ruta}» está desactivado en Zonas y edificios de la sede «{$sede->nombre}»."]);
            }

            return $id;
        }
        if ($candidatos === []) {
            $otroNivel = collect($arbol)->first(fn ($n) => $n['nombre'] === $ultimo);

            throw ValidationException::withMessages(['lugares' => $otroNivel !== null
                ? "«{$ruta}» no es del nivel que pide el alcance «".Llave::ALCANCES[$alcance]."»: escribe {$varios} (por ejemplo: ".self::LUGARES_DEL_ALCANCE[$alcance][2].').'
                : "No existe «{$ruta}» en Zonas y edificios de la sede «{$sede->nombre}» (no se crean lugares al importar)."]);
        }

        $rutas = collect(array_keys($candidatos))->take(3)->map(fn ($id) => $this->rutaTexto($arbol, (int) $id))->implode('; ');

        throw ValidationException::withMessages(['lugares' => "«{$ruta}» está en varios lugares de la sede «{$sede->nombre}» ({$rutas}): escribe la ruta completa con «>», por ejemplo «"
            .$this->rutaTexto($arbol, (int) array_key_first($candidatos), ' > ').'».']);
    }

    private function seccion(string $nombre, Sede $sede): int
    {
        $buscado = self::comparable($nombre);
        $candidatos = array_values(array_filter($this->seccionesDe($sede), fn ($s) => $s['nombre'] === $buscado));
        $activos = array_values(array_filter($candidatos, fn ($s) => $s['activo']));
        if (count($candidatos) > 1 && $activos !== []) {
            $candidatos = $activos;
        }
        if ($candidatos === []) {
            throw ValidationException::withMessages(['lugares' => "No existe la sección «{$nombre}» en la sede «{$sede->nombre}» (no se crean secciones al importar)."]);
        }
        if (count($candidatos) > 1) {
            throw ValidationException::withMessages(['lugares' => "Hay varias secciones «{$nombre}» en la sede «{$sede->nombre}»: cambia el nombre de una en Zonas y edificios."]);
        }
        if (! $candidatos[0]['activo']) {
            throw ValidationException::withMessages(['lugares' => "La sección «{$nombre}» está desactivada en la sede «{$sede->nombre}»."]);
        }

        return $candidatos[0]['id'];
    }

    /**
     * Edificios, pisos y áreas específicas de la sede (una consulta por sede y archivo).
     *
     * @return array<int, array{nombre: string, texto: string, padre: int|null, nivel: string, activo: bool}>
     */
    private function arbol(Sede $sede): array
    {
        return $this->arboles[$sede->id] ??= Espacio::where('sede_id', $sede->id)
            ->whereIn('nivel', [Espacio::EDIFICIO, Espacio::AREA, Espacio::AREA_ESPECIFICA])
            ->orderBy('id')->get(['id', 'padre_id', 'nivel', 'nombre', 'activo'])
            ->mapWithKeys(fn (Espacio $e) => [(int) $e->id => [
                'nombre' => self::comparable((string) $e->nombre), 'texto' => (string) $e->nombre,
                'padre' => $e->padre_id === null ? null : (int) $e->padre_id, 'nivel' => (string) $e->nivel, 'activo' => (bool) $e->activo,
            ]])->all();
    }

    /**
     * @return list<array{id: int, nombre: string, texto: string, activo: bool}>
     */
    private function seccionesDe(Sede $sede): array
    {
        return $this->secciones[$sede->id] ??= GrupoEspacio::where('sede_id', $sede->id)->orderBy('id')->get(['id', 'nombre', 'activo'])
            ->map(fn (GrupoEspacio $g) => ['id' => (int) $g->id, 'nombre' => self::comparable((string) $g->nombre), 'texto' => (string) $g->nombre, 'activo' => (bool) $g->activo])
            ->all();
    }

    /** «Torre A › Piso 1 › 101» */
    private function rutaTexto(array $arbol, int $id, string $separador = ' › '): string
    {
        $nombres = [];
        for ($actual = $id; $actual !== null && isset($arbol[$actual]); $actual = $arbol[$actual]['padre']) {
            array_unshift($nombres, $arbol[$actual]['texto']);
        }

        return implode($separador, $nombres);
    }

    /** Para comparar nombres de lugares: sin mayúsculas, acentos ni espacios de más. */
    private static function comparable(string $texto): string
    {
        $texto = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $texto)));

        return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }
}
