@extends('layouts.app')

@section('titulo', 'Préstamo de llaves')

@section('contenido')
<div class="pantalla-prestamo-llaves">
    @include('administracion.partes.avisos')
    @include('administracion.partes.selector-empresa')

    @if ($sinEmpresa)
        <div class="encabezado-pantalla mb-4">
            <div class="icono"><i class="bi bi-key-fill text-warning" aria-hidden="true"></i></div>
            <div><h1>Préstamo de llaves</h1><p>Registro operativo, préstamos y devoluciones.</p></div>
        </div>
        <div class="tarjeta estado-vacio">
            <div class="icono"><i class="bi bi-buildings" aria-hidden="true"></i></div>
            <p class="text-muted small m-0">Elige arriba la <strong>empresa de trabajo</strong> para ver su bitácora de llaves.</p>
        </div>
    @else
        @php
            $variasSedes = $sedesFiltro->count() > 1 || $sedesPrestar->count() > 1;
            $trasError = old('_dialogo') === 'prestar';
        @endphp

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
            <div class="encabezado-pantalla m-0">
                <div class="icono"><i class="bi bi-key-fill text-warning" aria-hidden="true"></i></div>
                <div>
                    <h1>Préstamo de llaves</h1>
                    <p>Registro operativo, préstamos y devoluciones.</p>
                    <p class="texto-padron-de"><i class="bi bi-building-check" aria-hidden="true"></i> Bitácora de: <strong>{{ $empresaNombre }}</strong></p>
                </div>
            </div>
            <div class="acciones-prestamo">
                @if ($puede['exportar'])
                    <a href="{{ route('prestamo_llaves.exportar') }}" class="btn-excel-llaves" data-exportar-prestamos data-base="{{ route('prestamo_llaves.exportar') }}">
                        <i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i>Excel (Auditoría)
                    </a>
                @endif
                @if ($puede['prestar'])
                    <button type="button" class="btn-prestar-llave" data-abrir-dialogo="dialogoPrestarLlave">
                        <i class="bi bi-key me-1" aria-hidden="true"></i>Prestar Llave
                    </button>
                @endif
            </div>
        </div>

        {{-- Mejoras activos (ADR-0014): recibir una llave escaneándola, sin buscar su ficha (como «Dar salida» en accesos) --}}
        @if ($puede['recibir'])
            <form action="{{ route('prestamo_llaves.recibir-escaneada') }}" method="POST" autocomplete="off" class="recibir-llave-escaneo" data-recibir-llave-escaneo>
                @csrf
                <div class="flex-fill">
                    @include('componentes.lector', ['id' => 'recibir_llave', 'modo' => 'capturar', 'nombre' => 'lectura', 'camara' => true,
                        'etiqueta' => 'Recibir: escanea la llave que te devuelven', 'placeholder' => 'Escanea el llavero o escribe su nombre (HDC-101)',
                        'ayuda' => 'Con el QR, la etiqueta NFC o el lector se recibe sola. Si la escribes, toca «Recibir».'])
                </div>
                <button type="submit" class="btn-recibir-llave btn-recibir-escaneo"><i class="bi bi-box-arrow-in-down me-1" aria-hidden="true"></i>Recibir</button>
            </form>
        @endif
        {{-- Fin Mejoras activos --}}

        <div class="pestanas-prestamo" role="tablist" aria-label="Préstamos">
            <button type="button" role="tab" class="activa" aria-selected="true" data-pestana-prestamos="uso">
                Llaves en Uso (<span data-conteo-en-uso>{{ $enUso->count() + $noRegresaron->count() }}</span>)
            </button>
            <button type="button" role="tab" aria-selected="false" data-pestana-prestamos="historial">Historial de Entregas</button>
        </div>

        <div class="filtros-prestamo">
            <div class="buscador">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" placeholder="Buscar por colaborador, nómina o llave..." aria-label="Buscar por colaborador, nómina o llave" autocomplete="off" data-filtro-prestamos="texto">
            </div>
            @if ($sedesFiltro->count() > 1)
                <select class="filtro-select" aria-label="Filtrar por sede" data-filtro-prestamos="sede">
                    <option value="">Todas las sedes</option>
                    @foreach ($sedesFiltro as $s)
                        <option value="{{ $s->id }}">{{ $s->nombre }}</option>
                    @endforeach
                </select>
            @endif
        </div>
        <div class="sin-resultados" data-sin-resultados-prestamos hidden><i class="bi bi-search me-2" aria-hidden="true"></i>Sin resultados para esa búsqueda.</div>

        {{-- ===== Llaves en Uso ===== --}}
        <div class="fichas-grid fichas-prestamo" data-vista-prestamos="uso">
            <div class="estado-vacio-prestamo" data-vacio-en-uso @if ($enUso->isNotEmpty() || $noRegresaron->isNotEmpty()) hidden @endif>
                <i class="bi bi-check2-circle" aria-hidden="true"></i> Todas las llaves están en caseta.
            </div>
            @foreach ($noRegresaron as $p)
                @include('operacion.prestamo-llaves._ficha', [
                    'p' => $p,
                    'puedeRecibir' => $puede['recibir'] && ($recibibles === null || in_array($p->id, $recibibles, true)),
                    'puedeAnular' => false,
                    'semaforoPrestamo' => null,
                ])
            @endforeach
            @foreach ($enUso as $p)
                @include('operacion.prestamo-llaves._ficha', [
                    'p' => $p,
                    'puedeRecibir' => $puede['recibir'] && ($recibibles === null || in_array($p->id, $recibibles, true)),
                    'puedeAnular' => $puede['anular'] && ($anulables === null || in_array($p->id, $anulables, true)),
                    'semaforoPrestamo' => $semaforo[$p->id] ?? null,
                ])
            @endforeach
        </div>

        {{-- ===== Historial de Entregas (devueltas y anuladas) ===== --}}
        <div class="fichas-grid fichas-prestamo" data-vista-prestamos="historial" hidden>
            @forelse ($historial as $p)
                @php
                    $nombre = $p->nombreReceptor();
                    $texto = mb_strtolower(implode(' ', array_filter([$nombre, $p->colaborador?->num_empleado, $p->llave?->nomenclatura, $p->llave?->descripcion, $p->sede?->nombre])));
                    $reactivable = $p->anulado && $puede['anular'] && ($anulables === null || in_array($p->id, $anulables, true));
                @endphp
                <div class="ficha-card ficha-prestamo {{ $p->anulado ? 'anulada' : 'dentro' }}" id="prestamo-{{ $p->id }}" data-ficha-prestamo data-sede="{{ $p->sede_id }}" data-texto="{{ $texto }}">
                    <div>
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            @if ($p->anulado)
                                <span class="badge-prestamo anulada"><i class="bi bi-slash-circle me-1" aria-hidden="true"></i>ANULADO</span>
                            @elseif ($p->estado === \App\Models\PrestamoLlave::NO_REGRESO)
                                <span class="badge-prestamo no-regreso"><i class="bi bi-exclamation-octagon-fill me-1" aria-hidden="true"></i>NO REGRESÓ</span>
                            @else
                                <span class="badge-prestamo dentro"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>EN CASETA</span>
                            @endif
                            <div class="d-flex align-items-center gap-2">
                                <span class="folio-prestamo">{{ $p->folio() }}</span>
                                <button type="button" class="btn-historial-llave suelto" title="Ver historial" aria-label="Ver historial de la llave {{ $p->llave?->nomenclatura }}"
                                        data-historial-llave="{{ route('prestamo_llaves.historial', $p->llave_id) }}">
                                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="prestamo-llave-titulo">{{ $p->llave?->nomenclatura }}</div>
                        <h2 class="prestamo-usada-por">Usada por: {{ $nombre }}</h2>
                        <div class="prestamo-detalle">
                            <div><strong>Garantía:</strong> {{ $p->textoGarantia() }}</div>
                            @if ($p->excepcion_motivo)
                                <div class="prestamo-excepcion"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>Prestada por excepción: {{ $p->excepcion_motivo }}</div>
                            @endif
                            @if ($p->nota_departamento)
                                <div class="nota-departamento-prestamo"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Nota: {{ $p->nota_departamento }}</div>
                            @endif
                            <div><strong>Salió:</strong> @fecha($p->prestado_en) <span class="text-muted">({{ $p->entrego?->name ?? '—' }})</span></div>
                            @if ($p->anulado)
                                <div><strong>Anulado:</strong> @fecha($p->anulado_en) <span class="text-muted">({{ $p->anulo?->name ?? '—' }})</span></div>
                            @elseif ($p->devuelto_en)
                                <div><strong>Regresó:</strong> @fecha($p->devuelto_en) <span class="text-muted">({{ $p->recibio?->name ?? '—' }})</span></div>
                            @endif
                            @if ($variasSedes)
                                <div><i class="bi bi-geo-alt-fill me-1 text-danger" aria-hidden="true"></i>{{ $p->sede?->nombre }}</div>
                            @endif
                        </div>
                    </div>
                    @if ($reactivable)
                        <div class="prestamo-acciones">
                            <form action="{{ route('prestamo_llaves.reactivar', $p->id) }}" method="POST" class="flex-grow-1 m-0" data-confirmar="¿Reactivar este préstamo anulado? Volverá a contar como válido.">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-reactivar-prestamo"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reactivar</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="estado-vacio-prestamo"><i class="bi bi-inbox" aria-hidden="true"></i> Todavía no hay entregas en el historial.</div>
            @endforelse
        </div>

        {{-- ===== Prestar llave en tres pasos (pedido del dueño, 4 dic 2026) =====
             ① Llave (escaneada o buscada por nombre, ID externo o lo que abre) → ② ¿Quién la recibe? (un solo
             buscador) → ③ ¿Qué deja en garantía? (botones de un toque). Mismos campos y reglas que antes:
             sede_id, llave_id, receptor_tipo + colaborador_id | receptor_id, tipo_garantia, folio_garantia y
             excepcion_motivo. La sede va como píldora junto al título. --}}
        @if ($puede['prestar'])
            @php
                $unaSede = $sedesPrestar->count() === 1;
                $receptor = $receptorAnterior ?? null;
                $esColaborador = ($receptor['tipo'] ?? null) === 'colaborador';
                $residencial = \App\Support\Terminos::actual()->esResidencial();
            @endphp
            {{-- 16 dic 2026: en el celular el NFC escucha solo al abrir (data-nfc-auto) y una llave prestada se recibe aquí mismo (modo «Recibir llave») --}}
            <dialog id="dialogoPrestarLlave" class="dialogo dialogo-prestar" aria-labelledby="titulo-prestar-llave" @if ($trasError || $llavePrestar) data-abrir-al-cargar @endif
                    @if ($nfcAutomatico ?? null) data-nfc-auto="{{ $nfcAutomatico }}" @endif>
                <form action="{{ route('prestamo_llaves.store') }}" method="POST" autocomplete="off" data-form-prestamo class="form-prestar"
                      data-llaves-fuera="{{ json_encode($llavesFuera) }}" data-url-revisar="{{ route('prestamo_llaves.revisar') }}"
                      @if ($llavePrestar) data-llave-nombre="{{ $llavePrestar->nomenclatura }}" @endif>
                    @csrf
                    <input type="hidden" name="_dialogo" value="prestar">

                    <div class="dialogo-cabecera cabecera-prestar">
                        <i class="bi bi-key-fill icono-prestar" aria-hidden="true"></i>
                        <h2 id="titulo-prestar-llave" data-titulo-ventana-llave>Prestar llave</h2>
                        <span class="pildora-sede @if ($unaSede) unica @endif" title="{{ $unaSede ? 'Sede' : 'Sede: tócala para cambiarla' }}">
                            @include('operacion.prestamo-llaves._sede-prestar')
                        </span>
                        <span class="badge-escaner" title="El lector está listo: escanea el QR, acerca la etiqueta NFC o usa el lector USB">
                            <span class="punto-escaner" aria-hidden="true"></span><span class="texto-escaner">Lector listo</span>
                        </span>
                        <button type="button" class="btn-cerrar" data-cerrar-dialogo aria-label="Cerrar"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                    </div>

                    <div class="dialogo-cuerpo cuerpo-prestar">
                        <div class="alert alert-success aviso aviso-prestar" role="status" data-errores-prestamo-ok hidden></div>
                        <div class="alert alert-danger aviso aviso-prestar" role="alert" data-errores-prestamo hidden></div>
                        @if ($nfcAutomatico ?? null)
                            {{-- NFC activo de entrada: «NFC listo», el botón «Activar NFC» (solo la primera vez en el navegador) o por qué no hay NFC --}}
                            <div class="nfc-auto" data-nfc-auto-estado role="status" hidden>
                                <span class="punto-nfc" aria-hidden="true"></span>
                                <span class="texto-nfc" data-nfc-auto-texto></span>
                                <button type="button" class="btn-activar-nfc" data-nfc-auto-activar hidden><i class="bi bi-broadcast me-2" aria-hidden="true"></i>Activar NFC</button>
                                <button type="button" class="lector-cambiar" data-nfc-auto-ajustes hidden>Abrir ajustes de NFC</button>
                            </div>
                        @endif

                        {{-- ① Llave --}}
                        <div class="paso-prestar" data-paso="llave">
                            <span class="numero-paso" data-numero-paso="1" aria-hidden="true">1</span>
                            <div class="contenido-paso lector-llave-prestamo">
                                @include('componentes.lector', ['id' => 'prestamo_llave', 'etiqueta' => 'Llave',
                                    'tipos' => 'llave', 'nombre' => 'llave_id', 'requerido' => true,
                                    'url' => route('prestamo_llaves.buscar-llave'), 'listaPropia' => true,
                                    'valor' => $llavePrestar?->id, 'elegido' => $llavePrestar?->nomenclatura, 'detalle' => $llavePrestar?->lineaPrestamo(),
                                    'placeholder' => 'Nombre, ID externo o lo que abre',
                                    'ayuda' => $puede['recibir']
                                        ? 'Escanea, acerca la etiqueta o escribe nombre, ID externo o lo que abre. Si está prestada, la recibes aquí mismo.'
                                        : 'Escanea, acerca la etiqueta o escribe nombre, ID externo o lo que abre.'])
                            </div>
                        </div>

                        @if ($puede['recibir'])
                            {{-- Modo «Recibir llave» (16 dic 2026): la llave escaneada o elegida está prestada. Quién la tiene, desde
                                 cuándo, la garantía que se le regresa y cómo regresa (OK / Dañado / No regresó, como en la ficha).
                                 plataforma.js lo llena con lo que responde la búsqueda y lo envía a prestamo_llaves.recibir. --}}
                            <fieldset class="panel-recibir-ventana" data-panel-recibir hidden disabled>
                                <legend class="visually-hidden">Recibir la llave</legend>
                                <div class="recibir-quien">
                                    <span class="avatar-receptor avatar-recibir" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
                                    <div class="recibir-quien-datos">
                                        <p class="recibir-rotulo">La tiene</p>
                                        <p class="recibir-nombre" data-recibir-quien></p>
                                        <p class="recibir-detalle" data-recibir-quien-detalle></p>
                                    </div>
                                </div>
                                <p class="recibir-desde"><i class="bi bi-clock me-1" aria-hidden="true"></i>Salió <span data-recibir-desde></span> · fuera hace <span data-recibir-hace></span></p>
                                <p class="recibir-garantia" data-recibir-garantia-caja><i class="bi bi-person-vcard me-1" aria-hidden="true"></i><span data-recibir-garantia-texto>Regrésale su garantía:</span> <strong data-recibir-garantia></strong></p>
                                <p class="recibir-no-regreso" data-recibir-no-regreso hidden><i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>Estaba marcada «No regresó»: al recibirla vuelve a quedar disponible.</p>
                                <p class="campo-etiqueta recibir-como">¿Cómo regresa?</p>
                                @include('componentes.recepcion-activo', ['raId' => 'ventana_recibir'])
                                <p class="recibir-ayuda-no-regreso" data-recibir-ayuda-no-regreso hidden>Ya no se podrá prestar. Si aparece, se recibe; si no, se da de baja con voucher.</p>
                            </fieldset>
                        @endif

                        {{-- ② ¿Quién la recibe? Colaborador, persona del padrón o empresa externa en un solo buscador (C-16) --}}
                        <div class="paso-prestar" data-paso="receptor">
                            <span class="numero-paso" data-numero-paso="2" aria-hidden="true">2</span>
                            <div class="contenido-paso receptor-prestar" data-receptor-prestamo>
                                <input type="hidden" name="receptor_tipo" value="{{ $receptor['tipo'] ?? 'colaborador' }}" data-receptor-tipo>
                                <input type="hidden" name="colaborador_id" value="{{ $esColaborador ? $receptor['id'] : '' }}" data-receptor-colaborador @unless ($receptor === null || $esColaborador) disabled @endunless>
                                <input type="hidden" name="receptor_id" value="{{ $receptor !== null && ! $esColaborador ? $receptor['id'] : '' }}" data-receptor-externo @if ($receptor === null || $esColaborador) disabled @endif>
                                @include('componentes.lector', ['id' => 'prestamo_receptor', 'etiqueta' => '¿Quién la recibe?',
                                    'tipos' => 'colaborador,persona,proveedor', 'nombre' => '',
                                    'url' => route('prestamo_llaves.receptores'), 'listaPropia' => true,
                                    'valor' => $receptor['id'] ?? null, 'elegido' => $receptor['titulo'] ?? null, 'detalle' => $receptor['insignia'] ?? null,
                                    'placeholder' => $residencial ? 'Residente o personal: nombre, gafete o empresa' : 'Nombre, núm. de empleado, gafete o empresa',
                                    'ayuda' => $residencial ? 'Escanea su gafete o escribe su nombre: residente o personal.' : null])
                                {{-- Otro departamento o puesto: se presta sin motivo y queda la nota (la llena plataforma.js con lo que responde «revisar») --}}
                                <p class="aviso-nota-departamento" data-nota-departamento role="status" hidden>
                                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i><span data-nota-departamento-texto></span>
                                </p>
                                {{-- C-17 (DD-09): vencida, fuera de horario o con responsable permanente → motivo; queda en el préstamo y en la auditoría --}}
                                <div class="aviso-excepcion-llave" data-excepcion-llave role="alert" hidden>
                                    <p class="titulo-excepcion">Aprobar por excepción</p>
                                    <p class="texto-excepcion" data-excepcion-texto></p>
                                    <label class="campo-etiqueta" for="prestamo_excepcion">Motivo</label>
                                    <textarea id="prestamo_excepcion" name="excepcion_motivo" class="campo" rows="2" maxlength="250" disabled
                                              placeholder="Ej: lo autorizó el gerente de turno"></textarea>
                                </div>
                            </div>
                        </div>

                        {{-- ③ ¿Qué deja en garantía? Un toque; C-45 (DD-19): con garantía obligatoria no se ofrece «Ninguna (Riesgo)» --}}
                        <div class="paso-prestar" data-paso="garantia">
                            <span class="numero-paso" data-numero-paso="3" aria-hidden="true">3</span>
                            <fieldset class="contenido-paso garantia-prestar">
                                <legend class="campo-etiqueta">¿Qué deja en garantía?</legend>
                                <div class="chips-garantia">
                                    @foreach (\App\Models\PrestamoLlave::GARANTIAS_OPCIONES as $clave => $texto)
                                        @continue(($garantiaObligatoria ?? false) && $clave === 'ninguna')
                                        <label class="chip-garantia @if ($clave === 'ninguna') sin-garantia @endif">
                                            <input type="radio" name="tipo_garantia" value="{{ $clave }}" required @checked(old('tipo_garantia', 'gafete_interno') === $clave) @if ($clave === 'gafete_interno') data-por-defecto @endif>
                                            <span>{{ $texto }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                {{-- Computadora: siempre a la vista; celular: detrás de «+ Agregar folio…» (plataforma.js lo pliega) --}}
                                <details class="folio-prestar" data-folio-prestar open>
                                    <summary>+ Agregar folio de la identificación</summary>
                                    <label class="campo-etiqueta" for="prestamo_folio">Folio de la identificación (opcional)</label>
                                    <input type="text" id="prestamo_folio" name="folio_garantia" class="campo" maxlength="80" placeholder="Ej. INE 1234" value="{{ old('folio_garantia') }}" data-folio-garantia>
                                    <p class="campo-ayuda ayuda-folio" data-ayuda-folio-gafete>Con «Credencial de empleado» se llena solo con el número de la credencial que escaneaste.</p>
                                </details>
                            </fieldset>
                        </div>
                    </div>

                    <div class="pie-prestar">
                        <button type="submit" class="btn-registrar-prestamo" data-texto-original="Dar salida"><i class="bi bi-key me-2" aria-hidden="true"></i><span data-texto-dar-salida>Dar salida{{ $llavePrestar ? ' a '.$llavePrestar->nomenclatura : '' }}</span></button>
                        <p class="contador-sesion" data-contador-prestamos role="status" hidden>La ventana sigue abierta para la siguiente llave · llevas <span data-numero-prestamos>0</span> en esta sesión</p>
                    </div>
                </form>
            </dialog>
        @endif

        {{-- ===== Historial de una llave (se llena al tocar el reloj) ===== --}}
        <dialog id="dialogoHistorialLlave" class="dialogo dialogo-historial" aria-label="Historial de movimientos de la llave"
                data-url-historial="{{ route('prestamo_llaves.historial', 0) }}">
            <div data-contenido-historial></div>
        </dialog>
    @endif
</div>
@endsection
