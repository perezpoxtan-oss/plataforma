@extends('layouts.app')

@section('titulo', 'Mi cuenta')

@section('contenido')
<div class="tema-azul">
    @include('administracion.partes.avisos')

    <div class="encabezado-pantalla mb-4">
        <div class="icono"><i class="bi bi-person-circle text-primary" aria-hidden="true"></i></div>
        <div><h1>Mi cuenta</h1><p>Tus datos de acceso. Tu contraseña es solo tuya: nadie más la conoce.</p></div>
    </div>

    @if ($debeCambiar)
        <div class="tarjeta p-4 mb-4 cuenta-primer-acceso" role="alert">
            <h2 class="h6 fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill text-warning me-2" aria-hidden="true"></i>Crea tu propia contraseña para continuar</h2>
            <p class="small text-muted m-0">La contraseña con la que entraste la escribió quien te dio de alta. Cámbiala abajo; después podrás usar el resto de la plataforma.</p>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-5">
            <section class="tarjeta p-4 h-100" aria-labelledby="t-datos">
                <h2 id="t-datos" class="h5 fw-bold mb-3"><i class="bi bi-person-vcard me-2 text-primary" aria-hidden="true"></i>Mis datos</h2>
                <dl class="mi-cuenta-datos">
                    <div><dt>Nombre</dt><dd>{{ $cuenta->name }}</dd></div>
                    <div><dt>Usuario</dt><dd>{{ '@'.$cuenta->username }}</dd></div>
                    {{-- C-36 (A-05): una cuenta de caseta puede no tener correo --}}
                    @if (filled($cuenta->email))
                        <div><dt>Correo</dt><dd>{{ $cuenta->email }}<small>Aquí llegan los enlaces para recuperar tu contraseña. Para cambiarlo, pide a tu administrador.</small></dd></div>
                    @else
                        <div><dt>Correo</dt><dd>Sin correo: si olvidas tu contraseña, pide ayuda a tu administrador.</dd></div>
                    @endif
                    <div><dt>Rol</dt><dd>{{ $rolNombreCuenta }}</dd></div>
                    @if ($empresaNombre)
                        <div><dt>Empresa</dt><dd>{{ $empresaNombre }}</dd></div>
                        <div><dt>{{ str_contains((string) $sedeNombre, ',') ? 'Sedes' : 'Sede' }}</dt><dd>{{ $sedeNombre ?? ($todasLasSedes ? ($sedesEmpresa === 1 ? 'Tu sede' : 'Todas las sedes de la empresa') : 'Sin sede asignada') }}</dd></div>
                    @endif
                    @if ($cuenta->ultimo_acceso_en)
                        <div><dt>Último acceso</dt><dd>@fecha($cuenta->ultimo_acceso_en)</dd></div>
                    @endif
                </dl>
                <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>El nombre, el rol, la sede y el correo los administra quien da de alta usuarios.</p>
            </section>
        </div>

        <div class="col-lg-7">
            <section class="tarjeta p-4 h-100" aria-labelledby="t-contrasena">
                <h2 id="t-contrasena" class="h5 fw-bold mb-1"><i class="bi bi-key-fill me-2 text-primary" aria-hidden="true"></i>Cambiar mi contraseña</h2>
                <p class="small text-muted mb-3">Mínimo 8 caracteres, con letras y números; sin tu usuario ni tu correo. Al cambiarla se cierran tus otras sesiones.</p>

                <form action="{{ route('mi-cuenta.contrasena') }}" method="POST" autocomplete="off">
                    @csrf
                    @method('PUT')

                    <label class="campo-etiqueta" for="contrasena_actual">Contraseña actual</label>
                    <div class="acceso-entrada sin-icono mb-3">
                        <input type="password" id="contrasena_actual" name="contrasena_actual" class="campo con-boton m-0" required autocomplete="current-password" @if ($debeCambiar) autofocus @endif>
                        <button type="button" class="acceso-ver-contrasena" data-accion="ver-contrasena" data-objetivo="contrasena_actual" aria-label="Mostrar u ocultar contraseña" tabindex="-1"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>

                    <label class="campo-etiqueta" for="password">Contraseña nueva</label>
                    <div class="acceso-entrada sin-icono mb-3">
                        <input type="password" id="password" name="password" class="campo con-boton m-0" required autocomplete="new-password" placeholder="Mínimo 8, con letras y números">
                        <button type="button" class="acceso-ver-contrasena" data-accion="ver-contrasena" data-objetivo="password" aria-label="Mostrar u ocultar contraseña" tabindex="-1"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>

                    <label class="campo-etiqueta" for="password_confirmation">Repite la contraseña nueva</label>
                    <div class="acceso-entrada sin-icono mb-4">
                        <input type="password" id="password_confirmation" name="password_confirmation" class="campo con-boton m-0" required autocomplete="new-password" placeholder="Igual que arriba">
                        <button type="button" class="acceso-ver-contrasena" data-accion="ver-contrasena" data-objetivo="password_confirmation" aria-label="Mostrar u ocultar contraseña" tabindex="-1"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>

                    <button type="submit" class="btn-azul" style="min-height:44px;border-radius:10px;padding:0 1.25rem;"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Guardar</button>
                </form>
            </section>
        </div>
    </div>

    {{-- App para tu celular (docs/tecnico/app-movil.md): la app de Android de esta versión de la plataforma --}}
    <section class="tarjeta p-4 mt-4" id="app-celular" aria-labelledby="t-app-celular">
        <h2 id="t-app-celular" class="h5 fw-bold mb-1"><i class="bi bi-phone me-2 text-primary" aria-hidden="true"></i>App para tu celular</h2>
        @if ($appMovil)
            <p class="small text-muted mb-3">App para Android, versión {{ $appMovil['version'] }}@if ($appMovil['fecha']) del @fecha($appMovil['fecha'], 'd/m/Y')@endif. Entras con tu mismo usuario y contraseña. En iPhone, próximamente.</p>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <a href="{{ route('mi-cuenta.app.descargar') }}" class="btn-azul d-inline-flex align-items-center" style="min-height:44px;border-radius:10px;padding:0 1.25rem;text-decoration:none;"><i class="bi bi-download me-2" aria-hidden="true"></i>Descargar app</a>
                <a href="{{ route('mi-cuenta.app') }}" class="small">Código QR e instrucciones</a>
            </div>
        @else
            <p class="small text-muted mb-2">La app todavía no está disponible en esta versión. En iPhone, próximamente.</p>
            <a href="{{ route('mi-cuenta.app') }}" class="small">Ver más</a>
        @endif
    </section>

    {{-- Lector NFC para computadora (docs/tecnico/puente-nfc.md): programa de Windows y Mac para lectores NFC USB; no se ofrece dentro de la app --}}
    @if ($verLectorNfc)
        <section class="tarjeta p-4 mt-4" id="lector-nfc" aria-labelledby="t-lector-nfc">
            <h2 id="t-lector-nfc" class="h5 fw-bold mb-1"><i class="bi bi-broadcast-pin me-2 text-primary" aria-hidden="true"></i>Lector NFC para computadora</h2>
            @if ($lectorNfc)
                <p class="small text-muted mb-3">Si en esta computadora tienes un lector NFC USB (por ejemplo ACS ACR1252U), instala este programa: al acercar una llave o una credencial escribe su número donde esté el cursor, sin teclear nada. Versión {{ $lectorNfc['version'] }}@if ($lectorNfc['fecha']) del @fecha($lectorNfc['fecha'], 'd/m/Y')@endif.</p>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    @foreach (['windows' => ['Windows', 'bi-windows'], 'mac' => ['Mac', 'bi-apple']] as $sistemaNfc => [$nombreNfc, $iconoNfc])
                        @if (isset($lectorNfc['sistemas'][$sistemaNfc]))
                            <a href="{{ route('mi-cuenta.lector-nfc.descargar', $sistemaNfc) }}" class="btn-azul d-inline-flex align-items-center" style="min-height:44px;border-radius:10px;padding:0 1.25rem;text-decoration:none;"><i class="bi {{ $iconoNfc }} me-2" aria-hidden="true"></i>Descargar para {{ $nombreNfc }}<span class="ms-2 fw-normal small">({{ number_format($lectorNfc['sistemas'][$sistemaNfc]['tamano'] / 1048576, 1) }} MB)</span></a>
                        @else
                            <span class="small text-muted">{{ $nombreNfc }}: todavía no disponible en esta versión.</span>
                        @endif
                    @endforeach
                    <a href="{{ route('manual.ver', 'lector-nfc-computadora') }}" class="small">Cómo instalarlo y usarlo</a>
                </div>
                <details class="small text-muted mt-3">
                    <summary>Huella de los archivos (SHA-256)</summary>
                    <ul class="list-unstyled mb-0 mt-2">
                        @foreach ($lectorNfc['sistemas'] as $sistemaNfc => $archivoNfc)
                            <li>{{ $sistemaNfc === 'mac' ? 'Mac' : 'Windows' }}: <code class="text-break">{{ $archivoNfc['sha256'] }}</code></li>
                        @endforeach
                    </ul>
                </details>
            @else
                <p class="small text-muted mb-0">El lector NFC para computadora todavía no está disponible en esta versión.</p>
            @endif
        </section>
    @endif

    {{-- C-12: «Delegar mis aprobaciones» («No molestar»): a quién y hasta cuándo --}}
    @if ($delegar)
        @php
            $reabrirDel = old('_dialogo') === 'delegar-mi-cuenta';
            $zonaDel = app(\App\Support\HoraLocal::class);
            $activaDel = $delegar['vigentes']->first(fn ($d) => $d->estado() === 'activa');
        @endphp
        <section class="tarjeta p-4 mt-4" id="delegar" aria-labelledby="t-delegar">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                <h2 id="t-delegar" class="h5 fw-bold m-0"><i class="bi bi-moon-stars me-2 text-primary" aria-hidden="true"></i>Delegar mis aprobaciones</h2>
                <span class="estado-dos-pasos {{ $activaDel ? 'activa' : 'inactiva' }}"><i class="bi {{ $activaDel ? 'bi-moon-stars-fill' : 'bi-bell' }}" aria-hidden="true"></i>{{ $activaDel ? 'No molestar' : 'Recibes tus avisos' }}</span>
            </div>
            <p class="small text-muted mb-3">Si vas a estar fuera, elige a quién le llegan tus aprobaciones ({{ implode(', ', $delegar['que']) }}) y hasta cuándo. Mientras dure, tus avisos, tu campana y tus pendientes le llegan a esa persona; tú todavía puedes responder si entras.</p>
            @foreach ($delegar['vigentes'] as $dv)
                <div class="fila-delegacion estado-{{ $dv->estado() }} mb-2">
                    <div class="flex-grow-1 min-w-0">
                        <strong>{{ $dv->estado() === 'activa' ? 'Hoy tus aprobaciones van a' : 'Programada para' }} {{ $dv->delegado?->name }}</strong>
                        <span class="d-block small">Del @fecha($dv->desde) al @fecha($dv->hasta){{ $dv->motivo ? ' · '.$dv->motivo : '' }}</span>
                    </div>
                    <form action="{{ route('mi-cuenta.delegar.cancelar', $dv->id) }}" method="POST" class="m-0" data-confirmar="¿Cancelar la delegación? Lo que te toque aprobar volverá a llegarte a ti.">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-secundario-rh">Cancelar</button>
                    </form>
                </div>
            @endforeach
            <form action="{{ route('mi-cuenta.delegar') }}" method="POST" autocomplete="off" class="m-0">
                @csrf
                <input type="hidden" name="_dialogo" value="delegar-mi-cuenta">
                @if ($reabrirDel && $errors->any())
                    <div class="alert alert-danger small py-2 px-3" role="alert"><ul class="mb-0 ps-3">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>
                @endif
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="campo-etiqueta" for="del_mc_delegado">¿A quién? *</label>
                        <select id="del_mc_delegado" name="delegado_id" class="campo" required data-select-buscable="Escribe un nombre…">
                            <option value="">-- Elegir --</option>
                            @foreach ($delegar['candidatos'] as $u)
                                <option value="{{ $u->id }}" @selected($reabrirDel && (string) old('delegado_id') === (string) $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="campo-etiqueta" for="del_mc_hasta">¿Hasta cuándo? *</label>
                        <input type="datetime-local" id="del_mc_hasta" name="hasta" class="campo" required value="{{ $reabrirDel ? old('hasta') : $zonaDel->formatear(now()->addDay(), 'Y-m-d\TH:i') }}">
                    </div>
                </div>
                <details class="mt-2">
                    <summary class="small">Avanzado: empezar después y motivo</summary>
                    <div class="row g-2 mt-1">
                        <div class="col-md-6">
                            <label class="campo-etiqueta" for="del_mc_desde">Desde <span class="text-lowercase fw-normal">(si lo dejas vacío, desde ahora)</span></label>
                            <input type="datetime-local" id="del_mc_desde" name="desde" class="campo" value="{{ $reabrirDel ? old('desde') : '' }}">
                        </div>
                        <div class="col-md-6">
                            <label class="campo-etiqueta" for="del_mc_motivo">Motivo <span class="text-lowercase fw-normal">(opcional)</span></label>
                            <input type="text" id="del_mc_motivo" name="motivo" class="campo" maxlength="255" value="{{ $reabrirDel ? old('motivo') : '' }}" placeholder="Ej. Vacaciones, junta fuera">
                        </div>
                    </div>
                </details>
                <button type="submit" class="btn-azul mt-3">Guardar</button>
            </form>
        </section>
    @endif

    {{-- Verificación en dos pasos (docs/tecnico/dos-pasos.md) --}}
    <section class="tarjeta p-4 mt-4" id="dos-pasos" aria-labelledby="t-dos-pasos">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
            <h2 id="t-dos-pasos" class="h5 fw-bold m-0"><i class="bi bi-phone-vibrate me-2 text-primary" aria-hidden="true"></i>Verificación en dos pasos</h2>
            <span class="estado-dos-pasos {{ $dosPasos['activa'] ? 'activa' : 'inactiva' }}"><i class="bi {{ $dosPasos['activa'] ? 'bi-shield-check' : 'bi-shield' }}" aria-hidden="true"></i>{{ $dosPasos['activa'] ? 'Activa' : 'Sin activar' }}</span>
        </div>
        @if (! $dosPasos['activa'])
            <p class="small text-muted mb-3">Además de tu contraseña, al entrar te pediremos un código de tu teléfono (Google Authenticator, Microsoft Authenticator u otra app compatible). Así nadie entra a tu cuenta aunque conozca tu contraseña.@if ($dosPasos['exigida']) <strong>Tu cuenta la necesita.</strong>@endif</p>
            <a href="{{ route('mi-cuenta.dos-pasos') }}" class="btn-azul d-inline-flex align-items-center" style="min-height:44px;border-radius:10px;padding:0 1.25rem;text-decoration:none;"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Activar la verificación en dos pasos</a>
        @else
            <p class="small text-muted mb-3">Activa desde el @fecha($dosPasos['desde'], 'd/m/Y'). Te quedan <strong>{{ $dosPasos['restantes'] }}</strong> código(s) de respaldo.@if ($dosPasos['restantes'] <= 3) Crea códigos nuevos para no quedarte sin forma de entrar si pierdes tu teléfono.@endif</p>
            <div class="row g-4">
                <div class="col-lg-6">
                    <h3 class="h6 fw-bold">Códigos de respaldo nuevos</h3>
                    <p class="small text-muted">Los anteriores dejan de servir. Escribe tu contraseña para confirmar.</p>
                    <form action="{{ route('mi-cuenta.dos-pasos.codigos') }}" method="POST" autocomplete="off">
                        @csrf
                        <label class="campo-etiqueta" for="codigos_contrasena">Tu contraseña</label>
                        <input type="password" id="codigos_contrasena" name="contrasena_actual" class="campo" required autocomplete="current-password">
                        <button type="submit" class="btn btn-outline-primary mt-2" style="min-height:44px;border-radius:10px;"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Restablecer códigos de respaldo</button>
                    </form>
                </div>
                <div class="col-lg-6">
                    @if ($dosPasos['exigida'])
                        <h3 class="h6 fw-bold">Quitar la verificación</h3>
                        <p class="small text-muted mb-0"><i class="bi bi-lock-fill me-1" aria-hidden="true"></i>{{ $cuenta->es_superadmin ? 'El Super Administrador siempre la necesita.' : 'Tu empresa la exige para tu cuenta.' }} Si cambiaste de teléfono, entra con un código de respaldo y vuelve a activarla, o pide a tu administrador que la restablezca.</p>
                    @else
                        <h3 class="h6 fw-bold">Quitar la verificación</h3>
                        <p class="small text-muted">Al entrar ya solo se pedirá tu contraseña. Confirma con tu contraseña y un código de la app.</p>
                        <form action="{{ route('mi-cuenta.dos-pasos.desactivar') }}" method="POST" autocomplete="off" data-confirmar="¿Quitar la verificación en dos pasos? Tu cuenta quedará protegida solo con tu contraseña.">
                            @csrf
                            @method('DELETE')
                            <label class="campo-etiqueta" for="quitar_contrasena">Tu contraseña</label>
                            <input type="password" id="quitar_contrasena" name="contrasena_actual" class="campo mb-2" required autocomplete="current-password">
                            <label class="campo-etiqueta" for="quitar_codigo">Código de la app (o uno de respaldo)</label>
                            <input type="text" id="quitar_codigo" name="codigo" class="campo" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required>
                            <button type="submit" class="btn btn-outline-danger mt-2" style="min-height:44px;border-radius:10px;"><i class="bi bi-shield-x me-1" aria-hidden="true"></i>Dar de baja la verificación</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    </section>

    {{-- Avisos del navegador: avisos del sistema aunque la pestaña esté en segundo plano (no aplica dentro de la app de Android) --}}
    @unless (\App\Support\AppMovil::es())
    <section class="tarjeta p-4 mt-4" id="avisos-navegador" aria-labelledby="t-avisos-navegador">
        <h2 id="t-avisos-navegador" class="h5 fw-bold mb-1"><i class="bi bi-window-stack me-2 text-primary" aria-hidden="true"></i>Avisos en este navegador</h2>
        <p class="small text-muted mb-3">Con la plataforma abierta en una pestaña (aunque estés en otra pestaña u otro programa), tu computadora te muestra un aviso cuando llega una notificación nueva. Se activa en cada navegador por separado.</p>
        @include('componentes.avisos-navegador')
    </section>
    @endunless

    {{-- Mejoras estructura (ADR-0016): cada persona elige qué avisos recibe --}}
    @if ($opcionesAvisos['campana'] !== [] || $opcionesAvisos['correo'] !== [])
        <section class="tarjeta p-4 mt-4" id="mis-avisos" aria-labelledby="t-mis-avisos">
            <h2 id="t-mis-avisos" class="h5 fw-bold mb-1"><i class="bi bi-bell me-2 text-primary" aria-hidden="true"></i>Mis avisos</h2>
            <p class="small text-muted mb-3">Quita la marca de lo que no quieres recibir. Lo que espera tu respuesta sigue apareciendo en «Mis pendientes» aunque lo silencies aquí; lo que dice «siempre llega» no se puede silenciar.</p>
            <form action="{{ route('mi-cuenta.avisos') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-4">
                    @foreach (['campana' => ['En la campana', 'bi-bell-fill'], 'correo' => ['Por correo', 'bi-envelope-fill']] as $canal => [$titulo, $icono])
                        @continue ($opcionesAvisos[$canal] === [])
                        <div class="col-lg-6">
                            <h3 class="h6 fw-bold"><i class="bi {{ $icono }} me-1 text-primary" aria-hidden="true"></i>{{ $titulo }}</h3>
                            @foreach ($opcionesAvisos[$canal] as $grupo => $avisosGrupo)
                                <fieldset class="mis-avisos-grupo">
                                    <legend class="small fw-bold text-muted mb-1">{{ $grupo }}</legend>
                                    @foreach ($avisosGrupo as $clave => $etiqueta)
                                        {{-- C-22: lo que espera una acción y no tiene renglón en Mis pendientes no se puede silenciar --}}
                                        @php $fijo = $canal === 'campana' && \App\Services\Notificaciones\PreferenciasAvisos::noSilenciable($clave); @endphp
                                        <label class="fila-check mb-1">
                                            <input type="checkbox" name="{{ $canal }}[{{ $clave }}]" value="1" @checked($fijo || ! in_array($clave, $silenciados[$canal], true)) @disabled($fijo)>
                                            <span class="small">{{ $etiqueta }}@if ($fijo) <span class="text-muted">(siempre llega)</span>@endif</span>
                                        </label>
                                    @endforeach
                                </fieldset>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="btn-azul mt-3" style="min-height:44px;border-radius:10px;padding:0 1.25rem;"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Guardar</button>
            </form>
        </section>
    @endif
</div>
@endsection
