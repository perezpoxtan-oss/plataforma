@extends('layouts.app')

@section('titulo', ($importacion->aplicada() ? 'Resultado: ' : 'Vista previa: ').$importador->titulo())

@php
    $aplicada = $importacion->aplicada();
    $borrado = $importacion->archivoBorrado();
    $etiquetas = \App\Services\Importacion\AdministradorImportaciones::ETIQUETAS;
    $chips = $aplicada
        ? ['todas' => ['Todas', $importacion->total_filas, ''], 'nuevas' => ['Creadas', $conteo['creada'] ?? 0, 'nueva'], 'existen' => ['Actualizadas u omitidas', ($conteo['actualizada'] ?? 0) + ($conteo['omitida'] ?? 0), 'existe'], 'errores' => ['Con error', $conteo['error'] ?? 0, 'error']]
        : ['todas' => ['Todas', $importacion->total_filas, ''], 'nuevas' => ['Nuevas', $conteo['nueva'] ?? 0, 'nueva'], 'existen' => ['Ya existen', $conteo['existe'] ?? 0, 'existe'], 'errores' => ['Con error', $conteo['error'] ?? 0, 'error']];
    $clasesEstado = ['nueva' => 'nueva', 'creada' => 'nueva', 'existe' => 'existe', 'actualizada' => 'existe', 'omitida' => 'existe', 'error' => 'error'];
    $porGuardar = ($conteo['nueva'] ?? 0);
    $porActualizar = ($conteo['por_actualizar'] ?? 0);
    $ignoradas = $conteo['ignoradas'] ?? [];
@endphp

@section('contenido')
<div class="tema-azul pantalla-importar">
    @include('administracion.partes.avisos')

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
        <div class="encabezado-pantalla m-0">
            <div class="icono"><i class="bi {{ $aplicada ? 'bi-check2-circle text-success' : 'bi-eye text-primary' }}" aria-hidden="true"></i></div>
            <div>
                <h1>{{ $aplicada ? 'Resultado' : 'Vista previa' }}: {{ $importador->titulo() }}</h1>
                <p class="text-break">Archivo <strong>{{ $importacion->archivo_nombre }}</strong> · {{ number_format($importacion->total_filas) }} {{ $importacion->total_filas === 1 ? 'fila' : 'filas' }}
                    · subido el @fecha($importacion->created_at)@if ($aplicada) · guardado el @fecha($importacion->aplicada_en)@endif</p>
            </div>
        </div>
        <a href="{{ route('importaciones.create', $importador->tipo()) }}" class="enlace-volver"><i class="bi bi-arrow-left" aria-hidden="true"></i> Importar otro archivo</a>
    </div>

    @include('importaciones._pasos', ['actual' => $aplicada ? 4 : 2])

    @if ($ignoradas !== [])
        <div class="alert alert-secondary small" role="status"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>
            {{ count($ignoradas) === 1 ? 'Esta columna no es de la plantilla y no se toma en cuenta' : 'Estas columnas no son de la plantilla y no se toman en cuenta' }}:
            {{ collect($ignoradas)->map(fn ($c) => '«'.$c.'»')->join(', ') }}.
        </div>
    @endif
    @if ($ocultasPersonales)
        <div class="alert alert-secondary small" role="status"><i class="bi bi-lock me-1" aria-hidden="true"></i>Tu rol no ve datos personales (CURP, RFC, NSS…): esas columnas no se muestran ni se guardan con tu usuario.</div>
    @endif

    {{-- Conteos: cada uno filtra la tabla --}}
    <nav class="importar-conteos mb-3" aria-label="Filtrar filas">
        @foreach ($chips as $clave => [$texto, $numero, $clase])
            <a href="{{ route('importaciones.show', ['importacion' => $importacion, 'ver' => $clave === 'todas' ? null : $clave]) }}"
               class="conteo-importar {{ $clase }} {{ $ver === $clave ? 'activo' : '' }}" @if ($ver === $clave) aria-current="true" @endif>
                <strong>{{ number_format($numero) }}</strong> {{ $texto }}
            </a>
        @endforeach
    </nav>

    {{-- C-43 (A-19): «Crear los que faltan» --}}
    @if (! $aplicada && ($faltantes ?? []) !== [])
        @php $etiquetas = ['departamento' => 'Departamentos', 'puesto' => 'Puestos', 'turno' => 'Turnos']; @endphp
        <section class="tarjeta p-4 mb-4" aria-labelledby="t-faltantes">
            <h2 id="t-faltantes" class="h6 fw-bold mb-2"><i class="bi bi-diagram-2 me-1 text-warning" aria-hidden="true"></i>Faltan en tus catálogos</h2>
            <ul class="small mb-2">
                @foreach ($faltantes as $columna => $nombres)
                    <li><strong>{{ $etiquetas[$columna] }}:</strong> {{ implode(', ', $nombres) }}@unless ($puedeFaltantes[$columna] ?? false) <span class="text-muted">(tu rol no puede crearlos)</span>@endunless</li>
                @endforeach
            </ul>
            <p class="small text-muted mb-2">Los departamentos se crean para todas las sedes y el puesto se liga a su departamento; un turno se crea solo si su nombre trae el horario (por ejemplo «Matutino 07:00-15:00»). Todavía no se guarda ningún colaborador: después de crearlos revisamos el archivo otra vez.</p>
            @if (collect($puedeFaltantes ?? [])->contains(true))
                <form action="{{ route('importaciones.crear-faltantes', $importacion) }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn-azul" style="min-height:44px;border-radius:10px;padding:0 1.25rem;"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Guardar · crear los que faltan</button>
                </form>
            @endif
        </section>
    @endif

    @if (! $aplicada && $importador->todoONada())
        {{-- Importar estructura: todo o nada --}}
        @php $loQueSeCrea = \App\Http\Controllers\ImportacionController::loQueSeCrea($importador, $conteo['crea'] ?? []); @endphp
        <section class="tarjeta p-4 mb-4" aria-labelledby="t-guardar">
            <h2 id="t-guardar" class="h5 fw-bold mb-2"><span class="numero-paso">3</span>Guarda la estructura</h2>
            @if (($conteo['error'] ?? 0) > 0)
                <p class="small fw-bold mb-1"><i class="bi bi-exclamation-circle me-1 text-danger" aria-hidden="true"></i>No se puede guardar: {{ $conteo['error'] }} {{ $conteo['error'] === 1 ? 'fila tiene' : 'filas tienen' }} error.</p>
                <p class="small text-muted mb-0">Para no dejar la estructura a medias, se guarda todo o nada. Toca <strong>Con error</strong> arriba para verlas, corrígelas en tu archivo y súbelo de nuevo.</p>
            @elseif ($porGuardar > 0)
                <p class="small mb-3">Todavía no se ha guardado nada. Al guardar se crea: <strong>{{ $loQueSeCrea }}</strong>.
                    @if (($conteo['existe'] ?? 0) > 0) Las {{ $conteo['existe'] }} filas que ya existen se dejan igual. @endif</p>
                <form action="{{ route('importaciones.aplicar', $importacion) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-azul boton-importar"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Guardar</button>
                </form>
            @else
                <p class="small fw-bold mb-0"><i class="bi bi-check2-circle me-1 text-success" aria-hidden="true"></i>Todo lo del archivo ya existe: no hay nada nuevo que guardar.</p>
            @endif
        </section>
    @elseif (! $aplicada)
        <section class="tarjeta p-4 mb-4" aria-labelledby="t-guardar">
            <h2 id="t-guardar" class="h5 fw-bold mb-2"><span class="numero-paso">3</span>Guarda lo que está bien</h2>
            <p class="small text-muted mb-3">Todavía no se ha guardado nada.
                @if (($conteo['error'] ?? 0) > 0)
                    Las <strong>{{ $conteo['error'] }}</strong> {{ $conteo['error'] === 1 ? 'fila con error no se guarda' : 'filas con error no se guardan' }}: corrígelas en tu archivo y súbelo otra vez (las que ya se guardaron saldrán como «Ya existe»), o guarda ahora las demás.
                @endif
            </p>
            <form action="{{ route('importaciones.aplicar', $importacion) }}" method="POST">
                @csrf
                @if (($conteo['existe'] ?? 0) > 0 && $importador->actualizable())
                    <fieldset class="mb-3">
                        <legend class="small fw-bold mb-1">¿Qué hacemos con los {{ $conteo['existe'] }} que ya existen?</legend>
                        <label class="fila-check mb-1"><input type="radio" name="existentes" value="omitir" checked> <span class="small">Dejarlos como están (se omiten)</span></label>
                        <label class="fila-check mb-1 {{ $puedeEditar ? '' : 'text-muted' }}"><input type="radio" name="existentes" value="actualizar" @disabled(! $puedeEditar)>
                            <span class="small">Actualizar sus datos con los del archivo ({{ $porActualizar }} se pueden actualizar; una celda vacía no borra el dato que ya tienen)@unless ($puedeEditar) — tu rol no puede editar @endunless</span></label>
                    </fieldset>
                @elseif (($conteo['existe'] ?? 0) > 0)
                    <p class="small text-muted">Los {{ $conteo['existe'] }} que ya existen se dejan como están.</p>
                @endif
                @if ($porGuardar > 0 || ($puedeEditar && $porActualizar > 0))
                    <button type="submit" class="btn-azul boton-importar"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Guardar</button>
                    <span class="small text-muted ms-2">{{ $porGuardar }} {{ $porGuardar === 1 ? 'nuevo' : 'nuevos' }} se darán de alta.</span>
                @else
                    <p class="small fw-bold mb-0"><i class="bi bi-exclamation-circle me-1 text-warning" aria-hidden="true"></i>No hay nada nuevo que guardar: corrige las filas con error en tu archivo y súbelo de nuevo.</p>
                @endif
            </form>
        </section>
    @else
        <section class="tarjeta p-4 mb-4" aria-labelledby="t-resultado">
            <h2 id="t-resultado" class="h5 fw-bold mb-2"><i class="bi bi-check2-circle me-2 text-success" aria-hidden="true"></i>Así quedó</h2>
            @if ($importador->todoONada())
                <p class="small mb-3">Se creó: <strong>{{ \App\Http\Controllers\ImportacionController::loQueSeCrea($importador, $conteo['crea'] ?? []) }}</strong> · {{ $conteo['omitida'] ?? 0 }} {{ ($conteo['omitida'] ?? 0) === 1 ? 'fila ya existía' : 'filas ya existían' }} y se dejaron igual.</p>
            @else
            <p class="small mb-3">{{ $conteo['creada'] ?? 0 }} nuevos · {{ $conteo['actualizada'] ?? 0 }} actualizados · {{ $conteo['omitida'] ?? 0 }} sin cambios (ya existían) · {{ $conteo['error'] ?? 0 }} con error.</p>
            @endif
            @if ($borrado)
                <p class="small mb-3" role="status" id="archivo-borrado"><i class="bi bi-trash3 me-1 text-muted" aria-hidden="true"></i><strong>El archivo y el detalle de cada fila se borraron</strong> el @fecha($importacion->archivo_borrado_en){{ $importacion->borradoPor ? ' (lo dio de baja '.$importacion->borradoPor->name.')' : ' (se borraron solos a los '.$diasGuardadas.' días)' }}.
                    Ya no se pueden descargar el resultado ni el archivo original; aquí queda el resumen. Lo que se importó sigue igual.</p>
            @endif
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <a href="{{ $importador->rutaLista() }}" class="btn-importar-descarga"><i class="bi bi-arrow-right" aria-hidden="true"></i> Ir a {{ $importador->todoONada() ? 'Zonas y edificios' : $importador->titulo() }}</a>
                @unless ($borrado)
                    <a href="{{ route('importaciones.resultado', $importacion) }}" class="btn-importar-descarga secundario"><i class="bi bi-download" aria-hidden="true"></i> Descargar resultado</a>
                    @if ($puedeOriginal)
                        <a href="{{ route('importaciones.original', $importacion) }}" class="btn-importar-descarga secundario"><i class="bi bi-file-earmark" aria-hidden="true"></i> Descargar archivo original</a>
                    @endif
                    <form action="{{ route('importaciones.baja', $importacion) }}" method="POST" class="m-0 ms-md-auto"
                          data-confirmar="¿Dar de baja el archivo «{{ $importacion->archivo_nombre }}»? Se borran el archivo que subiste y el detalle de cada fila: ya no podrás descargar el resultado ni el original. Lo que se importó no cambia y queda el resumen. No se puede deshacer.">
                        @csrf
                        <button type="submit" class="btn btn-link btn-sm text-danger"><i class="bi bi-trash3 me-1" aria-hidden="true"></i>Dar de baja el archivo</button>
                    </form>
                @endunless
            </div>
            @unless ($borrado)
                <p class="small text-muted mt-2 mb-0">El archivo y el detalle de cada fila se borran solos a los {{ $diasGuardadas }} días de guardarlo; el resumen se queda.</p>
            @endunless
        </section>
    @endif

    @if (! $aplicada)
        {{-- Pedido del dueño (15 dic 2026): una vista previa que no se va a guardar se descarta --}}
        <form action="{{ route('importaciones.baja', $importacion) }}" method="POST" class="mb-3 text-end"
              data-confirmar="¿Dar de baja la vista previa de «{{ $importacion->archivo_nombre }}»? No se guardó nada: se descarta el archivo. No se puede deshacer.">
            @csrf
            <span class="small text-muted me-2">¿No lo vas a guardar? Se descarta solo a los {{ \App\Services\Importacion\LimpiezaImportaciones::DIAS_VISTA_PREVIA }} días, o ahora:</span>
            <button type="submit" class="btn btn-link btn-sm text-danger p-0 align-baseline"><i class="bi bi-trash3 me-1" aria-hidden="true"></i>Dar de baja · descartar este archivo</button>
        </form>
    @endif

    <section class="tarjeta p-0 mb-4" aria-label="Filas del archivo">
        @if ($borrado)
            <p class="text-muted small p-4 m-0">El detalle de cada fila ya no está: se borró junto con el archivo.</p>
        @elseif ($filas->isEmpty())
            <p class="text-muted small p-4 m-0">No hay filas con este filtro.</p>
        @else
            <div class="table-responsive tabla-importar-contenedor">
                <table class="table table-sm small align-middle mb-0 tabla-importar">
                    <thead>
                        <tr>
                            <th scope="col">Fila</th>
                            <th scope="col">Estado</th>
                            @foreach ($columnas as $columna)
                                <th scope="col" class="text-nowrap">{{ $columna->titulo }}</th>
                            @endforeach
                            <th scope="col">Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($filas as $r)
                            @php $celdas = $valores[$r['fila']] ?? []; $errores = $r['errores'] ?? []; @endphp
                            <tr class="fila-{{ $clasesEstado[$r['estado']] ?? 'error' }}">
                                <td>{{ $r['fila'] }}</td>
                                <td><span class="estado-importar {{ $clasesEstado[$r['estado']] ?? 'error' }}">{{ $etiquetas[$r['estado']] ?? $r['estado'] }}</span></td>
                                @foreach ($columnas as $columna)
                                    @php $error = $errores[$columna->clave] ?? null; @endphp
                                    <td class="{{ $error ? 'celda-error' : '' }}">
                                        {{ $celdas[$columna->clave] ?? '' }}
                                        @if ($error)<small class="d-block motivo-error"><i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>{{ $error }}</small>@endif
                                    </td>
                                @endforeach
                                <td class="detalle-importar">
                                    {{ $r['mensaje'] ?? '' }}
                                    @if (! empty($r['no_actualiza']))<span class="d-block text-muted">{{ $r['no_actualiza'] }}</span>@endif
                                    @if (! empty($errores['general']))<span class="d-block motivo-error">{{ $errores['general'] }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($paginas > 1)
        <nav class="d-flex flex-wrap gap-2 align-items-center mb-4" aria-label="Páginas">
            <span class="small text-muted">Página {{ $pagina }} de {{ $paginas }}:</span>
            @for ($p = 1; $p <= $paginas; $p++)
                <a href="{{ route('importaciones.show', ['importacion' => $importacion, 'ver' => $ver === 'todas' ? null : $ver, 'pagina' => $p]) }}" class="conteo-importar {{ $p === $pagina ? 'activo' : '' }}">{{ $p }}</a>
            @endfor
        </nav>
    @endif
</div>
@endsection
