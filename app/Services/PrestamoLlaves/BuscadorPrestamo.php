<?php

namespace App\Services\PrestamoLlaves;

use App\Models\Colaborador;
use App\Models\Llave;
use App\Models\Persona;
use App\Models\PrestamoLlave;
use App\Models\Proveedor;
use App\Models\Sede;
use App\Models\User;
use App\Support\EstadoActivo;
use App\Support\Lector\Etiqueta;
use App\Support\Receptor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Búsquedas de la ventana «Prestar llave» (4 dic 2026, tres pasos):
 *
 * - llaves(): la llave por lo que entregue el lector (QR, NFC, USB) o por lo
 *   que se teclee: nombre, ID externo o lo que abre (descripción). Solo en las
 *   sedes donde el usuario presta; cada resultado dice si está disponible,
 *   en uso (y por quién), «No regresó» o dada de baja.
 * - receptores(): ¿quién la recibe? en un solo buscador: colaboradores (si el
 *   usuario puede verlos, como el lector de siempre), personas del padrón y
 *   empresas externas (como el selector C-16: solo nombre y empresa).
 *
 * Solo informan: prestar() vuelve a revisar todo al guardar. Todo corre con
 * la empresa de trabajo ya fijada en el Tenant.
 */
class BuscadorPrestamo
{
    /** Resultados que se muestran a la vez. */
    public const LIMITE = 8;

    /** Letras mínimas para buscar por texto (lo escaneado se busca siempre). */
    public const MINIMO = 2;

    public function __construct(private readonly AdministradorPrestamosLlaves $prestamos) {}

    // ------------------------------------------------------------------ Llaves

    /**
     * @return list<array<string, mixed>>
     */
    public function llaves(User $actor, string $entrada, ?int $sedeId = null): array
    {
        [$texto, $codigo, $candidatos] = $this->lectura($entrada);
        $sedes = $this->prestamos->sedesParaPrestar($actor);
        if ($texto === '' || $sedes->isEmpty()) {
            return [];
        }
        $idsSedes = $sedes->pluck('id')->map(fn ($id) => (int) $id)->all();

        $exactas = Llave::query()->whereIn('sede_id', $idsSedes)->coincideConLectura($codigo, $candidatos)
            ->limit(self::LIMITE)->get();
        $parecidas = collect();
        if ($codigo === null && mb_strlen($texto) >= self::MINIMO) {
            $comodin = $this->comodin($texto);
            $parecidas = Llave::query()->whereIn('sede_id', $idsSedes)->where('activo', true)
                ->whereNotIn('id', $exactas->pluck('id'))
                ->where(fn (Builder $q) => $q->whereRaw('LOWER(nomenclatura) LIKE ?', [$comodin])
                    ->orWhereRaw('LOWER(id_externo) LIKE ?', [$comodin])
                    ->orWhereRaw('LOWER(descripcion) LIKE ?', [$comodin]))
                ->orderBy('nomenclatura')->limit(self::LIMITE * 3)->get();
        }

        $buscado = mb_strtolower($texto);
        $parecidas = $parecidas->sortBy(fn (Llave $l) => [
            $sedeId !== null && (int) $l->sede_id !== $sedeId ? 1 : 0, // primero las de la sede elegida
            str_starts_with(mb_strtolower((string) $l->nomenclatura), $buscado) || str_starts_with(mb_strtolower((string) $l->id_externo), $buscado) ? 0 : 1,
            $l->nomenclatura,
        ])->values();
        $llaves = $exactas->concat($parecidas)->take(self::LIMITE);
        if ($llaves->isEmpty()) {
            return [];
        }

        $vigentes = PrestamoLlave::vigentes()->whereIn('llave_id', $llaves->pluck('id'))
            ->with('colaborador:id,nombre,apellido_paterno,apellido_materno')->get()->keyBy('llave_id');
        $nombresSede = $sedes->pluck('nombre', 'id');
        $variasSedes = $sedes->count() > 1;
        $exactasIds = $exactas->pluck('id')->all();

        return $llaves->map(function (Llave $l) use ($vigentes, $nombresSede, $variasSedes, $exactasIds) {
            $vigente = $vigentes->get($l->id);
            [$estado, $texto] = match (true) {
                ! $l->activo => ['baja', 'Dada de baja'],
                $vigente !== null => ['en_uso', 'En uso: '.$vigente->nombreReceptor()],
                $l->estado === EstadoActivo::NO_REGRESO => ['no_regreso', 'No regresó'],
                default => ['disponible', 'Disponible'],
            };
            $caducidad = $l->caducidad();
            $sede = $variasSedes ? ($nombresSede[$l->sede_id] ?? null) : null;

            return [
                'id' => (int) $l->id,
                'titulo' => (string) $l->nomenclatura,
                'detalle' => $l->lineaPrestamo(),
                'tipo' => $l->tipoCorto(),
                'id_externo' => $l->id_externo,
                'descripcion' => $l->descripcion,
                'sede_id' => (int) $l->sede_id,
                'sede' => $sede,
                'estado' => $estado,
                'estado_texto' => $texto,
                'vencida' => ($caducidad['clase'] ?? null) === 'vencida' ? 'Vencida desde el '.$l->fecha_caducidad->format('d/m/Y') : null,
                'activo' => (bool) $l->activo,
                'seleccionable' => $estado === 'disponible',
                'exacto' => in_array($l->id, $exactasIds, true),
            ];
        })->values()->all();
    }

    // -------------------------------------------------------------- Receptores

    /**
     * @return list<array<string, mixed>>
     */
    public function receptores(User $actor, string $entrada, ?int $sedeId = null): array
    {
        [$texto, $codigo, $candidatos] = $this->lectura($entrada);
        $sedes = $this->prestamos->sedesParaPrestar($actor);
        if ($texto === '' || $sedes->isEmpty()) {
            return [];
        }
        $sede = $sedeId !== null ? $sedes->firstWhere('id', $sedeId) : null;
        $porTexto = $codigo === null && mb_strlen($texto) >= self::MINIMO;

        $resultados = collect();
        // Colaboradores: como el lector de siempre, solo si su rol puede verlos
        if ($actor->can('colaboradores.ver')) {
            $resultados = $resultados->concat($this->colaboradores($texto, $codigo, $candidatos, $porTexto, $sede, $sedes));
        }
        $resultados = $resultados->concat($this->personas($texto, $codigo, $candidatos, $porTexto))
            ->concat($this->proveedores($texto, $codigo, $candidatos, $porTexto));

        return $resultados->sortBy(fn (array $r) => [$r['exacto'] ? 0 : 1, $r['orden']])
            ->take(self::LIMITE * 2)->map(fn (array $r) => collect($r)->except('orden')->all())->values()->all();
    }

    /**
     * @param  list<string>  $candidatos
     * @param  Collection<int, Sede>  $sedes
     * @return Collection<int, array<string, mixed>>
     */
    private function colaboradores(string $texto, ?string $codigo, array $candidatos, bool $porTexto, ?Sede $sede, Collection $sedes): Collection
    {
        // Que trabaje en la sede elegida (o, sin sede, en alguna donde presta) o sea corporativo: la regla de prestar()
        $ids = $sede !== null ? [(int) $sede->id] : $sedes->pluck('id')->map(fn ($id) => (int) $id)->all();
        $base = fn () => Colaborador::query()->with(['departamento:id,nombre', 'puesto:id,nombre'])
            ->where('activo', true)->whereNull('fusionado_en_id')
            ->where(fn (Builder $q) => $q->whereNull('colaboradores.sede_id')->orWhere(fn (Builder $s) => $s->enSedes($ids)));

        $exactos = $base()->coincideConLectura($codigo, $candidatos)->limit(self::LIMITE)->get();
        $parecidos = collect();
        if ($porTexto) {
            $parecidos = $base()->whereNotIn('id', $exactos->pluck('id'))->where(function (Builder $q) use ($texto) {
                $q->whereRaw('LOWER(num_empleado) LIKE ?', [$this->comodin($texto, false)])
                    ->orWhere(function (Builder $nombre) use ($texto) {
                        foreach (explode(' ', $texto) as $palabra) {
                            $c = $this->comodin($palabra);
                            $nombre->where(fn (Builder $p) => $p->whereRaw('LOWER(nombre) LIKE ?', [$c])
                                ->orWhereRaw('LOWER(apellido_paterno) LIKE ?', [$c])->orWhereRaw('LOWER(apellido_materno) LIKE ?', [$c]));
                        }
                    });
            })->orderBy('nombre')->orderBy('apellido_paterno')->limit(self::LIMITE)->get();
        }
        $exactosIds = $exactos->pluck('id')->all();

        return $exactos->concat($parecidos)->map(fn (Colaborador $c) => [
            'tipo' => Receptor::COLABORADOR,
            'id' => (int) $c->id,
            'titulo' => $c->nombreCompleto(),
            'nombre' => $c->nombreCompleto(),
            'insignia' => $c->esResidente() ? 'Residente' : 'Colaborador',
            // «Núm. …»: con «Credencial de empleado» el folio de la garantía se llena solo
            'detalle' => implode(' · ', array_filter([
                $c->esResidente() ? null : 'Núm. '.$c->num_empleado,
                $c->departamento?->nombre ?? $c->puesto?->nombre,
            ])),
            'iniciales' => $c->iniciales(),
            'restringido' => false,
            'seleccionable' => true,
            'activo' => true,
            'sede_id' => null,
            'exacto' => in_array($c->id, $exactosIds, true),
            'orden' => 0,
        ]);
    }

    /**
     * @param  list<string>  $candidatos
     * @return Collection<int, array<string, mixed>>
     */
    private function personas(string $texto, ?string $codigo, array $candidatos, bool $porTexto): Collection
    {
        $base = fn () => Persona::query()->with('proveedor:id,nombre')->where('activo', true)->whereNull('fusionado_en_id');
        $exactas = $base()->coincideConLectura($codigo, $candidatos)->limit(self::LIMITE)->get();
        $parecidas = collect();
        if ($porTexto) {
            $parecidas = $base()->whereNotIn('id', $exactas->pluck('id'))->where(function (Builder $q) use ($texto) {
                $q->where(function (Builder $nombre) use ($texto) {
                    foreach (explode(' ', $texto) as $palabra) {
                        $nombre->whereRaw('LOWER(nombre_completo) LIKE ?', [$this->comodin($palabra)]);
                    }
                })->orWhereHas('proveedor', fn (Builder $p) => $p->whereRaw('LOWER(nombre) LIKE ?', [$this->comodin($texto)]))
                    ->orWhereRaw('LOWER(empresa_procedencia) LIKE ?', [$this->comodin($texto)]);
            })->orderBy('nombre_completo')->limit(self::LIMITE)->get();
        }
        $exactasIds = $exactas->pluck('id')->all();

        return $exactas->concat($parecidas)->map(function (Persona $p) use ($exactasIds) {
            $restringido = $p->restringido();

            return [
                'tipo' => Receptor::PERSONA,
                'id' => (int) $p->id,
                'titulo' => (string) $p->nombre_completo,
                'nombre' => Receptor::nombreDe($p),
                'insignia' => 'Externo',
                'detalle' => $restringido ? 'Acceso restringido: no se le puede entregar nada'
                    : implode(' · ', array_filter([Persona::TIPOS[$p->tipo] ?? null, $p->empresaQueRepresenta()])),
                'iniciales' => $this->iniciales((string) $p->nombre_completo),
                'restringido' => $restringido,
                'seleccionable' => ! $restringido,
                'activo' => true,
                'sede_id' => null,
                'exacto' => in_array($p->id, $exactasIds, true),
                'orden' => 1,
            ];
        });
    }

    /**
     * @param  list<string>  $candidatos
     * @return Collection<int, array<string, mixed>>
     */
    private function proveedores(string $texto, ?string $codigo, array $candidatos, bool $porTexto): Collection
    {
        $base = fn () => Proveedor::query()->where('activo', true)->whereNull('fusionado_en_id');
        $exactas = $base()->coincideConLectura($codigo, $candidatos)->limit(self::LIMITE)->get();
        $parecidas = $porTexto
            ? $base()->whereNotIn('id', $exactas->pluck('id'))->whereRaw('LOWER(nombre) LIKE ?', [$this->comodin($texto)])->orderBy('nombre')->limit(self::LIMITE)->get()
            : collect();
        $exactasIds = $exactas->pluck('id')->all();

        return $exactas->concat($parecidas)->map(function (Proveedor $p) use ($exactasIds) {
            $restringido = $p->restringido();

            return [
                'tipo' => Receptor::PROVEEDOR,
                'id' => (int) $p->id,
                'titulo' => (string) $p->nombre,
                'nombre' => Receptor::nombreDe($p),
                'insignia' => 'Empresa',
                'detalle' => $restringido ? 'Acceso restringido: no se le puede entregar nada' : (Proveedor::CATEGORIAS[$p->categoria] ?? null),
                'iniciales' => $this->iniciales((string) $p->nombre),
                'restringido' => $restringido,
                'seleccionable' => ! $restringido,
                'activo' => true,
                'sede_id' => null,
                'exacto' => in_array($p->id, $exactasIds, true),
                'orden' => 2,
            ];
        });
    }

    // ------------------------------------------------------------------ Apoyo

    /**
     * Lo leído limpio: [texto, código de la plataforma (QR/URL) o null, formas del chip].
     *
     * @return array{0: string, 1: ?string, 2: list<string>}
     */
    private function lectura(string $entrada): array
    {
        $texto = trim((string) preg_replace('/\s+/u', ' ', $entrada));
        if ($texto === '' || mb_strlen($texto) > Etiqueta::MAXIMO) {
            return ['', null, []];
        }
        $codigo = Etiqueta::codigoDeUrl($texto);
        $candidatos = $codigo !== null ? [] : array_values(array_unique([...Etiqueta::candidatos($texto), mb_strtoupper($texto)]));

        return [$texto, $codigo, $candidatos];
    }

    private function comodin(string $texto, bool $enMedio = true): string
    {
        return ($enMedio ? '%' : '').addcslashes(mb_strtolower(mb_substr($texto, 0, 100)), '%_\\').'%';
    }

    private function iniciales(string $nombre): string
    {
        $palabras = array_values(array_filter(explode(' ', trim($nombre))));

        return mb_strtoupper(mb_substr($palabras[0] ?? '', 0, 1).mb_substr($palabras[1] ?? '', 0, 1));
    }
}
