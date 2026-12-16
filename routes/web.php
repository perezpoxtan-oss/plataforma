<?php

use App\Http\Controllers\Administracion\AjustesCasetaController;
use App\Http\Controllers\Administracion\AjustesCredencialesController;
use App\Http\Controllers\Administracion\AuditoriaController;
use App\Http\Controllers\Administracion\CatalogoComercialController;
use App\Http\Controllers\Administracion\ConfiguracionController;
use App\Http\Controllers\Administracion\EmpresaActivaController;
use App\Http\Controllers\Administracion\EmpresaController;
use App\Http\Controllers\Administracion\EquiposAccesoController;
use App\Http\Controllers\Administracion\IdentidadController;
use App\Http\Controllers\Administracion\PermisoController;
use App\Http\Controllers\Administracion\PrivacidadController;
use App\Http\Controllers\Administracion\RelojesController;
use App\Http\Controllers\Administracion\RolController;
use App\Http\Controllers\Administracion\SedeController;
use App\Http\Controllers\Administracion\SolicitudesArcoController;
use App\Http\Controllers\Administracion\SuperAdministradoresController;
use App\Http\Controllers\Administracion\SuscripcionesController;
use App\Http\Controllers\Administracion\TrasladoController;
use App\Http\Controllers\Administracion\UsuarioController;
use App\Http\Controllers\Auth\DosPasosController;
use App\Http\Controllers\Auth\RecuperacionController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\BajasController;
use App\Http\Controllers\Cuenta\AppMovilController;
use App\Http\Controllers\Cuenta\DosPasosController as CuentaDosPasosController;
use App\Http\Controllers\Cuenta\LectorNfcController;
use App\Http\Controllers\Cuenta\MiCuentaController;
use App\Http\Controllers\Cuenta\MiSuscripcionController;
use App\Http\Controllers\HistorialActivosController;
use App\Http\Controllers\IdentificacionController;
use App\Http\Controllers\Informes\BitacoraDelDiaController;
use App\Http\Controllers\Informes\InformeEjecutivoController;
use App\Http\Controllers\Informes\TableroController;
use App\Http\Controllers\Informes\TendenciasController;
use App\Http\Controllers\LectorController;
use App\Http\Controllers\LugarController;
use App\Http\Controllers\ModuloPendienteController;
use App\Http\Controllers\Operacion\PrestamoLlaveController;
use App\Http\Controllers\Operacion\ReceptorController;
use App\Http\Controllers\Operacion\ResponsivaController;
use App\Http\Controllers\Organizacion\ColaboradorController;
use App\Http\Controllers\Organizacion\DepartamentoController;
use App\Http\Controllers\Organizacion\EspacioController;
use App\Http\Controllers\Organizacion\PuestoController;
use App\Http\Controllers\Organizacion\TurnoController;
use App\Http\Controllers\Padrones\ProveedorController;
use App\Http\Controllers\Padrones\ResidenteController;
use App\Http\Controllers\Padrones\RestriccionController;
use App\Http\Controllers\Padrones\RutaController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\Publico\EmpleosController;
use App\Http\Controllers\Publico\ImagenPublicaController;
use App\Http\Controllers\Publico\PagoWebhookController;
use App\Http\Controllers\Publico\PlanesController;
use App\Http\Controllers\Publico\PrivacidadController as PublicoPrivacidadController;
use App\Http\Controllers\Publico\PwaController;
use App\Http\Controllers\Publico\VerificarCredencialController;
use App\Http\Controllers\RecursosHumanos\AsistenciaController;
use App\Http\Controllers\RecursosHumanos\AutorizacionController;
use App\Http\Controllers\RecursosHumanos\CandidatoController;
use App\Http\Controllers\RecursosHumanos\EntrevistaController;
use App\Http\Controllers\RecursosHumanos\KioscoController;
use App\Http\Controllers\RecursosHumanos\NotificacionController;
use App\Http\Controllers\RecursosHumanos\RecepcionController;
use App\Http\Controllers\RecursosHumanos\VacanteController;
use App\Http\Controllers\Seguridad\AccesoController;
use App\Http\Controllers\Seguridad\EquipoController;
use App\Http\Controllers\Seguridad\EstacionamientoController;
use App\Http\Controllers\Seguridad\GafeteController;
use App\Http\Controllers\Seguridad\LlaveController;
use App\Http\Controllers\Seguridad\NovedadDepartamentoController;
use App\Http\Controllers\Seguridad\PaseSalidaController;
use App\Http\Controllers\Seguridad\PersonaController;
use App\Http\Controllers\Seguridad\ProcedimientoController;
use App\Http\Controllers\Seguridad\TransporteController;
use App\Http\Controllers\Seguridad\VehiculoController;
use App\Http\Controllers\Seguridad\VoucherController;
use App\Http\Middleware\PortadaPublica;
use App\Support\TemasConfiguracion;
use Illuminate\Support\Facades\Route;

// Acceso
Route::middleware('guest')->group(function () {
    Route::get('/login', [SesionController::class, 'mostrar'])->name('login');
    Route::post('/login', [SesionController::class, 'iniciar'])->name('login.iniciar');
    // Olvidé mi contraseña (criterio 6): respuesta uniforme, 5 solicitudes por minuto por equipo, enlace firmado
    Route::get('/olvide-contrasena', [RecuperacionController::class, 'olvide'])->name('contrasena.olvide');
    Route::post('/olvide-contrasena', [RecuperacionController::class, 'solicitar'])->middleware('throttle:contrasena.solicitar')->name('contrasena.solicitar');
    // C-36 (X-07): sin correo, la petición llega a «Cuentas por revisar» de su administrador (respuesta uniforme)
    Route::post('/olvide-contrasena/administrador', [RecuperacionController::class, 'pedirAdministrador'])->middleware('throttle:contrasena.administrador')->name('contrasena.administrador');
    Route::get('/restablecer-contrasena/{token}', [RecuperacionController::class, 'restablecer'])->where('token', '[A-Za-z0-9]+')->name('contrasena.restablecer');
    Route::post('/restablecer-contrasena', [RecuperacionController::class, 'guardar'])->middleware('throttle:contrasena.guardar')->name('contrasena.guardar');
    // Verificación en dos pasos (docs/tecnico/dos-pasos.md): el código después de la contraseña; límite por equipo y por cuenta
    Route::get('/login/verificacion', [DosPasosController::class, 'mostrar'])->name('login.dos-pasos');
    Route::post('/login/verificacion', [DosPasosController::class, 'verificar'])->middleware('throttle:login.dos-pasos.verificar')->name('login.dos-pasos.verificar');
    Route::post('/login/verificacion/cancelar', [DosPasosController::class, 'cancelar'])->name('login.dos-pasos.cancelar');
    // C-36 (E-14): «Perdí mi teléfono y mis códigos» (ya escribió su contraseña): a su administrador o a otro Super Administrador
    Route::post('/login/verificacion/perdi-mi-telefono', [DosPasosController::class, 'pedirAyuda'])->middleware('throttle:login.dos-pasos.ayuda')->name('login.dos-pasos.ayuda');
});

// Seguridad: el cierre por inactividad es POST (con token); el GET solo muestra el aviso
Route::get('/sesion/expirada', [SesionController::class, 'avisoExpirada'])->name('sesion.expirada');
Route::post('/sesion/expirada', [SesionController::class, 'expirada'])->name('sesion.expirada.cerrar');

// Plataforma instalable (PWA): sin el grupo «web» (sin sesión ni cookies), ver docs/tecnico/app-movil.md
Route::withoutMiddleware('web')->controller(PwaController::class)->group(function () {
    Route::get('/manifest.webmanifest', 'manifest')->name('pwa.manifest');
    Route::get('/sw.js', 'trabajador')->name('pwa.trabajador');
    Route::get('/sin-conexion', 'sinConexion')->name('pwa.sin-conexion');
    // App Links de la app de Android: 404 mientras no haya huella de la llave de firma (config/app_movil.php)
    Route::get('/.well-known/assetlinks.json', 'assetlinks')->name('pwa.assetlinks');
});

// Imágenes públicas subidas (logos e identidad): respaldo cuando el hospedaje no entrega /storage por el
// enlace public/storage. Solo los nombres de ImagenSegura en las dos carpetas públicas; sin sesión ni cookies
Route::get('/storage/{ruta}', ImagenPublicaController::class)->withoutMiddleware('web')
    ->where('ruta', '(?:'.ImagenPublicaController::CARPETAS.')/[A-Za-z0-9]{40}\.(?:png|jpg|webp)')
    ->middleware('throttle:imagen-publica')->name('imagen-publica');

// App para tu celular: el enlace firmado del código QR descarga la app en un celular sin sesión.
// Sin el grupo «web» (sin sesión ni cookies); la firma la revisa el controlador (enlace vencido = página clara)
Route::get('/app-movil/descargar', [AppMovilController::class, 'enlace'])->withoutMiddleware('web')
    ->middleware('throttle:app-movil-enlace')->name('app-movil.enlace');

// Inicio: con sesión, el panel; sin sesión, la página pública de planes si está publicada (si no, al acceso, como siempre)
Route::get('/', PanelController::class)->middleware([PortadaPublica::class, 'auth'])->name('panel');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SesionController::class, 'cerrar'])->name('logout');
    Route::get('/sesion/latido', [SesionController::class, 'latido'])->name('sesion.latido');

    // Mi cuenta (criterio 6): sin permiso propio; cambiar la propia contraseña
    Route::get('/mi-cuenta', [MiCuentaController::class, 'index'])->name('mi-cuenta.index');
    Route::put('/mi-cuenta/contrasena', [MiCuentaController::class, 'contrasena'])->middleware('throttle:mi-cuenta.contrasena')->name('mi-cuenta.contrasena');
    // Mejoras estructura (ADR-0016): cada persona silencia los avisos que no quiere recibir
    Route::put('/mi-cuenta/avisos', [MiCuentaController::class, 'avisos'])->name('mi-cuenta.avisos');
    // C-12: «Delegar mis aprobaciones» (visitas, pases, reservas, entrevistas)
    Route::post('/mi-cuenta/delegar', [MiCuentaController::class, 'delegar'])->middleware('throttle:delegar-cuenta')->name('mi-cuenta.delegar');
    Route::patch('/mi-cuenta/delegar/{delegacion}/cancelar', [MiCuentaController::class, 'cancelarDelegacion'])->whereNumber('delegacion')->middleware('throttle:delegar-cuenta')->name('mi-cuenta.delegar.cancelar');
    // Verificación en dos pasos (docs/tecnico/dos-pasos.md): activar, códigos de respaldo y quitarla (la propia cuenta, sin permiso)
    Route::get('/mi-cuenta/dos-pasos', [CuentaDosPasosController::class, 'mostrar'])->name('mi-cuenta.dos-pasos');
    Route::post('/mi-cuenta/dos-pasos', [CuentaDosPasosController::class, 'activar'])->middleware('throttle:dos-pasos-cuenta')->name('mi-cuenta.dos-pasos.activar');
    Route::post('/mi-cuenta/dos-pasos/codigos', [CuentaDosPasosController::class, 'codigos'])->middleware('throttle:dos-pasos-cuenta')->name('mi-cuenta.dos-pasos.codigos');
    Route::delete('/mi-cuenta/dos-pasos', [CuentaDosPasosController::class, 'desactivar'])->middleware('throttle:dos-pasos-cuenta')->name('mi-cuenta.dos-pasos.desactivar');
    // App para tu celular (docs/tecnico/app-movil.md): sin permiso propio, la app es de la plataforma
    Route::get('/mi-cuenta/app', [AppMovilController::class, 'mostrar'])->name('mi-cuenta.app');
    Route::get('/mi-cuenta/app/descargar', [AppMovilController::class, 'descargar'])->middleware('throttle:app-movil-descargar')->name('mi-cuenta.app.descargar');
    // Lector NFC para computadora (docs/tecnico/puente-nfc.md): igual que la app, sin permiso propio
    Route::get('/mi-cuenta/lector-nfc/{sistema}', [LectorNfcController::class, 'descargar'])->whereIn('sistema', ['windows', 'mac'])
        ->middleware('throttle:lector-nfc-descargar')->name('mi-cuenta.lector-nfc.descargar');

    // Administración: roles y permisos (cada pantalla exige su "modulo.accion")
    Route::post('/empresa-activa', EmpresaActivaController::class)->name('empresa-activa');
    Route::get('/roles', [RolController::class, 'index'])->name('roles.index');
    Route::post('/roles', [RolController::class, 'store'])->name('roles.store');
    Route::put('/roles/{rol}', [RolController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{rol}', [RolController::class, 'destroy'])->name('roles.destroy');
    Route::get('/permisos', [PermisoController::class, 'index'])->name('permisos.index');
    Route::put('/permisos/{rol}', [PermisoController::class, 'update'])->name('permisos.update');
    // Mejoras estructura (ADR-0016): asistente «¿Qué hace este rol?», módulos contratados y ajustes de la auditoría
    Route::put('/permisos/{rol}/perfil', [PermisoController::class, 'perfil'])->name('permisos.perfil');
    Route::put('/empresas/{empresa}/modulos', [EmpresaController::class, 'modulos'])->name('empresas.modulos');
    Route::put('/configuracion/auditoria', [ConfiguracionController::class, 'auditoria'])->name('configuracion.auditoria');
    // Privacidad (docs/tecnico/privacidad.md): conservación, versiones del aviso y bandeja de solicitudes ARCO
    Route::put('/configuracion/privacidad', [PrivacidadController::class, 'conservacion'])->name('privacidad.conservacion');
    Route::post('/configuracion/privacidad/aviso', [PrivacidadController::class, 'publicarAviso'])->name('privacidad.aviso.publicar');
    Route::get('/configuracion/privacidad/aviso/{version}', [PrivacidadController::class, 'version'])->whereNumber('version')->name('privacidad.aviso.version');
    Route::get('/solicitudes-arco', [SolicitudesArcoController::class, 'index'])->name('arco.index');
    Route::get('/solicitudes-arco/{solicitud}', [SolicitudesArcoController::class, 'show'])->whereNumber('solicitud')->name('arco.show');
    Route::patch('/solicitudes-arco/{solicitud}/verificar', [SolicitudesArcoController::class, 'verificar'])->whereNumber('solicitud')->name('arco.verificar');
    Route::post('/solicitudes-arco/{solicitud}/exportar', [SolicitudesArcoController::class, 'exportar'])->whereNumber('solicitud')->name('arco.exportar');
    Route::get('/solicitudes-arco/{solicitud}/descargar', [SolicitudesArcoController::class, 'descargar'])->whereNumber('solicitud')->name('arco.descargar');
    Route::post('/solicitudes-arco/{solicitud}/eliminar', [SolicitudesArcoController::class, 'eliminar'])->whereNumber('solicitud')->name('arco.eliminar');
    Route::post('/solicitudes-arco/{solicitud}/responder', [SolicitudesArcoController::class, 'responder'])->whereNumber('solicitud')->name('arco.responder');
    Route::patch('/solicitudes-arco/{solicitud}/canalizar', [SolicitudesArcoController::class, 'canalizar'])->whereNumber('solicitud')->name('arco.canalizar');
    // Cuentas y seguridad: a quién se exige la verificación en dos pasos
    Route::put('/configuracion/dos-pasos', [ConfiguracionController::class, 'dosPasos'])->name('configuracion.dos-pasos');
    // C-36 (DD-21, E-14): dos Super Administradores como mínimo; uno restablece la contraseña o los dos pasos del otro
    Route::controller(SuperAdministradoresController::class)->prefix('configuracion/superadmins')->name('superadmins.')->group(function () {
        Route::post('/', 'store')->name('store');
        Route::patch('/{cuenta}/estado', 'estado')->whereNumber('cuenta')->name('estado');
        Route::post('/{cuenta}/contrasena', 'contrasena')->whereNumber('cuenta')->name('contrasena');
        Route::post('/{cuenta}/dos-pasos', 'dosPasos')->whereNumber('cuenta')->name('dos-pasos');
        // A-08: rechazar la petición de ayuda de otro Super Administrador
        Route::patch('/solicitudes/{solicitud}/rechazar', 'rechazarSolicitud')->whereNumber('solicitud')->name('solicitudes.rechazar');
    });
    // C-36: «Rechazar» una petición de «Pedir a mi administrador» (atenderla es restablecer la contraseña o los dos pasos)
    Route::patch('/solicitudes-cuenta/{solicitud}/rechazar', [UsuarioController::class, 'rechazarSolicitud'])->whereNumber('solicitud')->name('solicitudes-cuenta.rechazar');
    // Fin Mejoras estructura
    Route::get('/empresas', [EmpresaController::class, 'index'])->name('empresas.index');
    Route::post('/empresas', [EmpresaController::class, 'store'])->name('empresas.store');
    Route::put('/empresas/{empresa}', [EmpresaController::class, 'update'])->name('empresas.update');
    Route::patch('/empresas/{empresa}/estado', [EmpresaController::class, 'estado'])->name('empresas.estado');
    // Configuración: correo y respaldos (plataforma) y avisos (empresa)
    Route::get('/configuracion', [ConfiguracionController::class, 'index'])->name('configuracion.index');
    // Configuración en mosaico: cada tema abre solo sus secciones (App\Support\TemasConfiguracion)
    Route::get('/configuracion/{tema}', [ConfiguracionController::class, 'tema'])
        ->where('tema', implode('|', array_keys(TemasConfiguracion::TEMAS)))->name('configuracion.tema');
    Route::put('/configuracion/correo', [ConfiguracionController::class, 'correo'])->name('configuracion.correo');
    Route::post('/configuracion/correo/prueba', [ConfiguracionController::class, 'probarCorreo'])->middleware('throttle:configuracion.correo.prueba')->name('configuracion.correo.prueba');
    Route::put('/configuracion/avisos', [ConfiguracionController::class, 'avisos'])->name('configuracion.avisos');
    Route::post('/configuracion/respaldos', [ConfiguracionController::class, 'respaldar'])->middleware('throttle:configuracion.respaldos')->name('configuracion.respaldos');
    Route::get('/configuracion/respaldos/{archivo}', [ConfiguracionController::class, 'descargar'])->where('archivo', '[A-Za-z0-9_.-]+')->name('configuracion.respaldos.descargar');
    // Respaldos y traslado a otro servidor (Super Administrador) y exportación de una empresa (ver docs/tecnico/traslado.md)
    Route::get('/configuracion/traslado', [TrasladoController::class, 'index'])->name('traslado.index');
    Route::post('/configuracion/traslado', [TrasladoController::class, 'generar'])->middleware('throttle:traslado.generar')->name('traslado.generar');
    Route::put('/configuracion/traslado/ajustes', [TrasladoController::class, 'ajustes'])->name('traslado.ajustes');
    Route::post('/configuracion/traslado/verificar', [TrasladoController::class, 'verificar'])->middleware('throttle:traslado.verificar')->name('traslado.verificar');
    Route::post('/configuracion/traslado/trabajos/{id}', [TrasladoController::class, 'continuar'])->where('id', '[a-f0-9]{16}')->middleware('throttle:traslado.continuar')->name('traslado.continuar');
    Route::get('/configuracion/traslado/descargar/{archivo}', [TrasladoController::class, 'descargar'])->where('archivo', '[A-Za-z0-9_.-]+')->name('traslado.descargar'); // enlace firmado: lo revisa el controlador
    Route::delete('/configuracion/traslado/{archivo}', [TrasladoController::class, 'borrar'])->where('archivo', '[A-Za-z0-9_.-]+')->name('traslado.borrar');
    Route::get('/empresas/{empresa}/exportaciones', [TrasladoController::class, 'exportaciones'])->name('empresas.exportaciones');
    Route::post('/empresas/{empresa}/exportar', [TrasladoController::class, 'exportar'])->name('empresas.exportar');
    Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
    Route::get('/auditoria/exportar', [AuditoriaController::class, 'exportar'])->name('auditoria.exportar');
    Route::get('/sedes', [SedeController::class, 'index'])->name('sedes.index');
    Route::post('/sedes', [SedeController::class, 'store'])->name('sedes.store');
    Route::put('/sedes/{sede}', [SedeController::class, 'update'])->whereNumber('sede')->name('sedes.update');
    Route::patch('/sedes/{sede}/estado', [SedeController::class, 'estado'])->whereNumber('sede')->name('sedes.estado');
    // Departamentos y Puestos
    Route::get('/departamentos', [DepartamentoController::class, 'index'])->name('departamentos.index');
    Route::post('/departamentos', [DepartamentoController::class, 'store'])->name('departamentos.store');
    Route::put('/departamentos/{departamento}', [DepartamentoController::class, 'update'])->whereNumber('departamento')->name('departamentos.update');
    Route::patch('/departamentos/{departamento}/estado', [DepartamentoController::class, 'estado'])->whereNumber('departamento')->name('departamentos.estado');
    Route::get('/puestos', [PuestoController::class, 'index'])->name('puestos.index');
    Route::post('/puestos', [PuestoController::class, 'store'])->name('puestos.store');
    Route::put('/puestos/{puesto}', [PuestoController::class, 'update'])->whereNumber('puesto')->name('puestos.update');
    Route::patch('/puestos/{puesto}/estado', [PuestoController::class, 'estado'])->whereNumber('puesto')->name('puestos.estado');
    Route::get('/turnos', [TurnoController::class, 'index'])->name('turnos.index');
    Route::post('/turnos', [TurnoController::class, 'store'])->name('turnos.store');
    Route::put('/turnos/{turno}', [TurnoController::class, 'update'])->whereNumber('turno')->name('turnos.update');
    Route::put('/turnos/{turno}/sedes', [TurnoController::class, 'sedes'])->whereNumber('turno')->name('turnos.sedes');
    Route::patch('/turnos/{turno}/estado', [TurnoController::class, 'estado'])->whereNumber('turno')->name('turnos.estado');
    // C-30: lugares del árbol de Zonas y edificios para los formularios (caseta, incidentes, reservas)
    Route::get('/lugares/buscar', [LugarController::class, 'buscar'])->middleware('throttle:lugares.buscar')->name('lugares.buscar');
    // C-10 (DD-14): Padrones → Residentes, solo en condominio y fraccionamiento (permisos del directorio)
    Route::get('/residentes', [ResidenteController::class, 'index'])->name('residentes.index');
    Route::post('/residentes', [ResidenteController::class, 'store'])->name('residentes.store');
    Route::put('/residentes/{residente}', [ResidenteController::class, 'update'])->whereNumber('residente')->name('residentes.update');
    Route::patch('/residentes/{residente}/estado', [ResidenteController::class, 'estado'])->whereNumber('residente')->name('residentes.estado');
    // Revisión Etapa 5 (A-2): confirmar si es residente o personal (lo que la conversión no supo)
    Route::put('/residentes/por-confirmar/{colaborador}', [ResidenteController::class, 'confirmar'])->whereNumber('colaborador')->name('residentes.confirmar');
    // Colaboradores (y el registro rápido y la búsqueda que usan otros módulos)
    Route::get('/colaboradores', [ColaboradorController::class, 'index'])->name('colaboradores.index');
    Route::post('/colaboradores', [ColaboradorController::class, 'store'])->name('colaboradores.store');
    Route::get('/colaboradores/buscar', [ColaboradorController::class, 'buscar'])->name('colaboradores.buscar');
    Route::get('/colaboradores/exportar', [ColaboradorController::class, 'exportar'])->name('colaboradores.exportar'); // C-43 (E-13)
    Route::post('/colaboradores/rapido', [ColaboradorController::class, 'rapido'])->name('colaboradores.rapido');
    Route::put('/colaboradores/{colaborador}', [ColaboradorController::class, 'update'])->whereNumber('colaborador')->name('colaboradores.update');
    Route::patch('/colaboradores/{colaborador}/estado', [ColaboradorController::class, 'estado'])->whereNumber('colaborador')->name('colaboradores.estado');
    Route::put('/colaboradores/{colaborador}/validar', [ColaboradorController::class, 'validar'])->whereNumber('colaborador')->name('colaboradores.validar');
    Route::put('/colaboradores/{colaborador}/fusionar', [ColaboradorController::class, 'fusionar'])->whereNumber('colaborador')->name('colaboradores.fusionar');
    Route::put('/colaboradores/{colaborador}/rechazar', [ColaboradorController::class, 'rechazar'])->whereNumber('colaborador')->name('colaboradores.rechazar'); // C-27
    Route::put('/colaboradores/{colaborador}/sedes', [ColaboradorController::class, 'sedes'])->whereNumber('colaborador')->name('colaboradores.sedes');
    Route::get('/colaboradores/{colaborador}/datos-personales', [ColaboradorController::class, 'datosPersonales'])->whereNumber('colaborador')->name('colaboradores.datos-personales');

    // Padrones: Proveedores (y la búsqueda y el alta rápida que usan otros módulos)
    Route::get('/proveedores', [ProveedorController::class, 'index'])->name('proveedores.index');
    Route::post('/proveedores', [ProveedorController::class, 'store'])->name('proveedores.store');
    Route::get('/proveedores/buscar', [ProveedorController::class, 'buscar'])->name('proveedores.buscar');
    Route::post('/proveedores/rapido', [ProveedorController::class, 'rapido'])->name('proveedores.rapido');
    Route::get('/proveedores/{proveedor}', [ProveedorController::class, 'show'])->whereNumber('proveedor')->name('proveedores.show');
    Route::put('/proveedores/{proveedor}', [ProveedorController::class, 'update'])->whereNumber('proveedor')->name('proveedores.update');
    Route::put('/proveedores/{proveedor}/sedes', [ProveedorController::class, 'sedes'])->whereNumber('proveedor')->name('proveedores.sedes');
    Route::patch('/proveedores/{proveedor}/estado', [ProveedorController::class, 'estado'])->whereNumber('proveedor')->name('proveedores.estado');
    // Fin Padrones: Proveedores
    // Padrones: Personas (y la búsqueda y el registro rápido de la Bitácora de accesos)
    Route::get('/personas', [PersonaController::class, 'index'])->name('personas.index');
    Route::post('/personas', [PersonaController::class, 'store'])->name('personas.store');
    Route::get('/personas/buscar', [PersonaController::class, 'buscar'])->name('personas.buscar');
    Route::post('/personas/rapido', [PersonaController::class, 'rapido'])->name('personas.rapido');
    Route::put('/personas/{persona}', [PersonaController::class, 'update'])->whereNumber('persona')->name('personas.update');
    Route::patch('/personas/{persona}/estado', [PersonaController::class, 'estado'])->whereNumber('persona')->name('personas.estado');
    // C-13: «Restringir acceso» separado de «Dar de baja» (personas, vehículos y empresas externas)
    Route::patch('/restriccion/{padron}/{id}', [RestriccionController::class, 'guardar'])->whereIn('padron', ['personas', 'vehiculos', 'proveedores'])->whereNumber('id')->name('restriccion.guardar');
    // Padrones: Vehículos (y la búsqueda y el registro rápido que usarán Accesos y Estacionamientos)
    Route::get('/vehiculos', [VehiculoController::class, 'index'])->name('vehiculos.index');
    Route::post('/vehiculos', [VehiculoController::class, 'store'])->name('vehiculos.store');
    Route::get('/vehiculos/buscar', [VehiculoController::class, 'buscar'])->name('vehiculos.buscar');
    Route::post('/vehiculos/rapido', [VehiculoController::class, 'rapido'])->middleware('throttle:vehiculos.rapido')->name('vehiculos.rapido');
    Route::get('/vehiculos/qr/{codigo}', [VehiculoController::class, 'qr'])->where('codigo', '[A-Za-z0-9]{8,32}')->name('vehiculos.qr');
    Route::put('/vehiculos/{vehiculo}', [VehiculoController::class, 'update'])->whereNumber('vehiculo')->name('vehiculos.update');
    Route::patch('/vehiculos/{vehiculo}/estado', [VehiculoController::class, 'estado'])->whereNumber('vehiculo')->name('vehiculos.estado');
    Route::get('/vehiculos/{vehiculo}/calcomania', [VehiculoController::class, 'calcomania'])->whereNumber('vehiculo')->name('vehiculos.calcomania');

    // Zonas y áreas (árbol de espacios)
    Route::get('/espacios', [EspacioController::class, 'index'])->name('espacios.index');
    Route::get('/espacios/sede/{sede}', [EspacioController::class, 'sede'])->whereNumber('sede')->name('espacios.sede');
    Route::post('/espacios', [EspacioController::class, 'store'])->name('espacios.store');
    Route::post('/espacios/tipos', [EspacioController::class, 'tipo'])->name('espacios.tipo');
    Route::post('/espacios/secciones', [EspacioController::class, 'seccion'])->name('espacios.seccion');
    Route::put('/espacios/secciones/{grupo}', [EspacioController::class, 'asignarSeccion'])->whereNumber('grupo')->name('espacios.seccion.asignar');
    Route::get('/espacios/{espacio}', [EspacioController::class, 'show'])->whereNumber('espacio')->name('espacios.show');
    Route::put('/espacios/{espacio}', [EspacioController::class, 'update'])->whereNumber('espacio')->name('espacios.update');
    Route::patch('/espacios/{espacio}/estado', [EspacioController::class, 'estado'])->whereNumber('espacio')->name('espacios.estado');
    Route::post('/espacios/{espacio}/lote', [EspacioController::class, 'lote'])->whereNumber('espacio')->name('espacios.lote');
    Route::post('/espacios/{espacio}/copiar-pisos', [EspacioController::class, 'copiarPisos'])->whereNumber('espacio')->name('espacios.copiar');
    Route::get('/espacios/{espacio}/destinos', [EspacioController::class, 'destinos'])->whereNumber('espacio')->name('espacios.destinos');
    Route::patch('/espacios/{espacio}/mover', [EspacioController::class, 'mover'])->whereNumber('espacio')->name('espacios.mover');
    Route::delete('/espacios/{espacio}/eliminar-varias', [EspacioController::class, 'eliminarVarios'])->whereNumber('espacio')->name('espacios.eliminar_varias');

    Route::get('/identidad', [IdentidadController::class, 'edit'])->name('identidad.edit');
    Route::put('/identidad', [IdentidadController::class, 'update'])->name('identidad.update');
    // Catálogo comercial (solo Super Administrador): productos, planes, paquetes, ajustes y solicitudes de la página pública
    Route::controller(CatalogoComercialController::class)->prefix('catalogo-comercial')->name('catalogo-comercial.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/vista-previa', 'vistaPrevia')->name('vista-previa');
        Route::put('/ajustes', 'ajustes')->name('ajustes');
        Route::get('/solicitudes/{id}', 'solicitud')->whereNumber('id')->name('solicitudes.show');
        Route::put('/solicitudes/{id}', 'atender')->whereNumber('id')->name('solicitudes.atender');
        Route::get('/{tipo}/nuevo', 'crear')->whereIn('tipo', ['productos', 'planes', 'paquetes'])->name('crear');
        Route::post('/{tipo}', 'guardar')->whereIn('tipo', ['productos', 'planes', 'paquetes'])->name('guardar');
        Route::get('/{tipo}/{id}/editar', 'editar')->whereIn('tipo', ['productos', 'planes', 'paquetes'])->whereNumber('id')->name('editar');
        Route::put('/{tipo}/{id}', 'guardar')->whereIn('tipo', ['productos', 'planes', 'paquetes'])->whereNumber('id')->name('actualizar');
        Route::patch('/{tipo}/{id}/estado', 'estado')->whereIn('tipo', ['productos', 'planes', 'paquetes'])->whereNumber('id')->name('estado');
        Route::patch('/{tipo}/{id}/mover', 'mover')->whereIn('tipo', ['productos', 'planes', 'paquetes'])->whereNumber('id')->name('mover');
    });
    // Suscripciones (solo Super Administrador): clientes, por revisar, prueba gratis por aprobar y promociones
    Route::controller(SuscripcionesController::class)->prefix('catalogo-comercial')->name('catalogo-comercial.')->group(function () {
        Route::get('/clientes/{id}', 'show')->whereNumber('id')->name('clientes.show');
        Route::put('/clientes/{id}/plan', 'plan')->whereNumber('id')->name('clientes.plan');
        Route::post('/clientes/{id}/pago', 'pago')->whereNumber('id')->name('clientes.pago');
        Route::put('/clientes/{id}/revision', 'revision')->whereNumber('id')->name('clientes.revision');
        Route::patch('/clientes/{id}/estado', 'estado')->whereNumber('id')->name('clientes.estado');
        Route::post('/clientes/{id}/excepciones', 'excepcion')->whereNumber('id')->name('clientes.excepciones.store');
        Route::patch('/clientes/{id}/excepciones/{excepcion}/baja', 'bajaExcepcion')->whereNumber(['id', 'excepcion'])->name('clientes.excepciones.baja');
        Route::put('/clientes/{id}/promocion', 'promocion')->whereNumber('id')->name('clientes.promocion');
        Route::post('/solicitudes/{id}/aprobar-prueba', 'aprobarPrueba')->whereNumber('id')->name('solicitudes.aprobar-prueba');
        Route::get('/promociones/nueva', 'crearPromocion')->name('promociones.crear');
        Route::post('/promociones', 'guardarPromocion')->name('promociones.guardar');
        Route::get('/promociones/{id}/editar', 'editarPromocion')->whereNumber('id')->name('promociones.editar');
        Route::put('/promociones/{id}', 'guardarPromocion')->whereNumber('id')->name('promociones.actualizar');
        Route::patch('/promociones/{id}/estado', 'estadoPromocion')->whereNumber('id')->name('promociones.estado');
    });
    // Suscripciones: el Administrador del cliente pide ampliar o renovar desde Empresas → Tu suscripción (permitido en solo consulta)
    Route::post('/mi-suscripcion/solicitar', [MiSuscripcionController::class, 'solicitar'])->middleware('throttle:mi-suscripcion.solicitar')->name('mi-suscripcion.solicitar');
    // Encender o apagar lo que el plan incluye apagado de fábrica (Asistencia en Corporativo)
    Route::post('/mi-suscripcion/modulos', [MiSuscripcionController::class, 'modulos'])->name('mi-suscripcion.modulos');
    Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
    Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
    Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'estado'])->name('usuarios.estado');
    Route::patch('/usuarios/{usuario}/desbloquear', [UsuarioController::class, 'desbloquear'])->name('usuarios.desbloquear');
    // Verificación en dos pasos: restablecerla a quien perdió su teléfono (mismo permiso y alcance que desbloquear)
    Route::patch('/usuarios/{usuario}/dos-pasos', [UsuarioController::class, 'restablecerDosPasos'])->name('usuarios.dos-pasos');
    Route::post('/usuarios/{usuario}/restablecer', [UsuarioController::class, 'restablecer'])->name('usuarios.restablecer');

    // Informes (ADR-0017): Tablero, Bitácora general del día, Tendencias e Informe ejecutivo (solo lectura)
    Route::get('/informes/tablero', [TableroController::class, 'index'])->name('tablero.index');
    Route::get('/informes/tablero/detalle', [TableroController::class, 'detalle'])->name('tablero.detalle');
    Route::get('/informes/tablero/imprimir', [TableroController::class, 'imprimir'])->name('tablero.imprimir');
    Route::get('/informes/bitacora-del-dia', [BitacoraDelDiaController::class, 'index'])->name('bitacora_dia.index');
    Route::get('/informes/bitacora-del-dia/imprimir', [BitacoraDelDiaController::class, 'imprimir'])->name('bitacora_dia.imprimir');
    Route::get('/informes/bitacora-del-dia/exportar', [BitacoraDelDiaController::class, 'exportar'])->name('bitacora_dia.exportar');
    Route::get('/informes/tendencias', [TendenciasController::class, 'index'])->name('tendencias.index');
    Route::get('/informes/tendencias/exportar', [TendenciasController::class, 'exportar'])->name('tendencias.exportar');
    Route::get('/informes/tendencias/imprimir', [TendenciasController::class, 'imprimir'])->name('tendencias.imprimir');
    Route::get('/informes/ejecutivo', [InformeEjecutivoController::class, 'index'])->name('informe_ejecutivo.index');
    Route::get('/informes/ejecutivo/imprimir', [InformeEjecutivoController::class, 'imprimir'])->name('informe_ejecutivo.imprimir');
    Route::get('/informes/ejecutivo/exportar', [InformeEjecutivoController::class, 'exportar'])->name('informe_ejecutivo.exportar');
    // Fin Informes

    // Asistencia (ADR-0024): módulo opcional de Recursos Humanos, apagado de fábrica
    Route::get('/asistencia', [AsistenciaController::class, 'index'])->name('asistencia.index');
    Route::get('/asistencia/periodo', [AsistenciaController::class, 'periodo'])->name('asistencia.periodo');
    Route::get('/asistencia/periodo/exportar', [AsistenciaController::class, 'exportar'])->name('asistencia.exportar');
    Route::post('/asistencia/justificar/{colaborador}', [AsistenciaController::class, 'justificar'])->whereNumber('colaborador')->name('asistencia.justificar');
    Route::put('/asistencia/ajustes', [AsistenciaController::class, 'ajustes'])->name('asistencia.ajustes');

    // Modulos del menu que aun no se migran
    Route::get('/modulos/{clave}', ModuloPendienteController::class)
        ->where('clave', '[a-z0-9_]+')
        ->name('modulos.pendiente');

    // Padrones: Llaves (catálogo; el préstamo vive en Operación)
    Route::get('/llaves', [LlaveController::class, 'index'])->name('llaves.index');
    Route::get('/llaves/lugares', [LlaveController::class, 'lugares'])->name('llaves.lugares');
    Route::post('/llaves', [LlaveController::class, 'store'])->name('llaves.store');
    Route::get('/llaves/exportar', [LlaveController::class, 'exportar'])->name('llaves.exportar');
    Route::get('/llaves/etiquetas', [LlaveController::class, 'imprimir'])->name('llaves.imprimir');
    Route::put('/llaves/{llave}', [LlaveController::class, 'update'])->whereNumber('llave')->name('llaves.update');
    Route::post('/llaves/{llave}/baja', [LlaveController::class, 'baja'])->whereNumber('llave')->name('llaves.baja');
    Route::patch('/llaves/{llave}/reactivar', [LlaveController::class, 'reactivar'])->whereNumber('llave')->name('llaves.reactivar');
    // Fin Padrones: Llaves
    // Padrones: Gafetes y Vouchers de reposición
    Route::get('/gafetes', [GafeteController::class, 'index'])->name('gafetes.index');
    Route::post('/gafetes/lote', [GafeteController::class, 'lote'])->name('gafetes.lote');
    Route::match(['get', 'post'], '/gafetes/imprimir', [GafeteController::class, 'imprimir'])->name('gafetes.imprimir');
    Route::put('/gafetes/{gafete}', [GafeteController::class, 'update'])->whereNumber('gafete')->name('gafetes.update');
    Route::post('/gafetes/{gafete}/baja', [GafeteController::class, 'baja'])->whereNumber('gafete')->name('gafetes.baja');
    Route::patch('/gafetes/{gafete}/recibir', [GafeteController::class, 'recibir'])->whereNumber('gafete')->name('gafetes.recibir');
    Route::patch('/gafetes/{gafete}/reactivar', [GafeteController::class, 'reactivar'])->whereNumber('gafete')->name('gafetes.reactivar');
    Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
    Route::get('/vouchers/exportar', [VoucherController::class, 'exportar'])->name('vouchers.exportar'); // C-43 (E-13)
    Route::get('/vouchers/{voucher}/imprimir', [VoucherController::class, 'imprimir'])->whereNumber('voucher')->name('vouchers.imprimir');
    // Fin Padrones: Gafetes y Vouchers de reposición
    // Padrones: Equipos de seguridad y Estacionamientos
    Route::get('/equipos', [EquipoController::class, 'index'])->name('equipos.index');
    Route::post('/equipos', [EquipoController::class, 'store'])->name('equipos.store');
    Route::put('/equipos/{equipo}', [EquipoController::class, 'update'])->whereNumber('equipo')->name('equipos.update');
    Route::post('/equipos/{equipo}/baja', [EquipoController::class, 'baja'])->whereNumber('equipo')->name('equipos.baja');
    Route::patch('/equipos/{equipo}/reactivar', [EquipoController::class, 'reactivar'])->whereNumber('equipo')->name('equipos.reactivar');
    Route::patch('/equipos/{equipo}/recibir', [EquipoController::class, 'recibir'])->whereNumber('equipo')->name('equipos.recibir');
    Route::get('/equipos/{equipo}/etiqueta', [EquipoController::class, 'etiqueta'])->whereNumber('equipo')->name('equipos.etiqueta');
    Route::get('/equipos/{equipo}/qr', [EquipoController::class, 'qr'])->whereNumber('equipo')->name('equipos.qr');
    Route::get('/estacionamientos', [EstacionamientoController::class, 'index'])->name('estacionamientos.index');
    Route::post('/estacionamientos', [EstacionamientoController::class, 'store'])->name('estacionamientos.store');
    Route::put('/estacionamientos/{zona}', [EstacionamientoController::class, 'update'])->whereNumber('zona')->name('estacionamientos.update');
    Route::patch('/estacionamientos/{zona}/estado', [EstacionamientoController::class, 'estado'])->whereNumber('zona')->name('estacionamientos.estado');
    // Mejoras padrones (ADR-0015): dar salida desde la zona a un vehículo que salió sin registrarla
    // C-21: «Liberar lugar» (antes «Dar salida», que cerraba la visita de la persona)
    Route::patch('/estacionamientos/{zona}/liberar/{acceso}', [EstacionamientoController::class, 'liberar'])->whereNumber(['zona', 'acceso'])->name('estacionamientos.liberar');
    // Fin Padrones: Equipos de seguridad y Estacionamientos
    // Padrones: Rutas de transporte (fichas por sede, pestañas Llegadas / Salidas / Paraderos, hoja del día e itinerario)
    Route::get('/rutas', [RutaController::class, 'index'])->name('rutas.index');
    Route::post('/rutas', [RutaController::class, 'store'])->name('rutas.store');
    Route::get('/rutas/sede/{sede}', [RutaController::class, 'sede'])->whereNumber('sede')->name('rutas.sede');
    Route::get('/rutas/sede/{sede}/dia', [RutaController::class, 'dia'])->whereNumber('sede')->name('rutas.dia');
    // Ronda 8 (RT-07/RT-08): hoja de horarios de la semana (consulta de caseta)
    Route::get('/rutas/sede/{sede}/semana', [RutaController::class, 'semana'])->whereNumber('sede')->name('rutas.semana');
    Route::post('/rutas/sede/{sede}/paraderos', [RutaController::class, 'guardarParadero'])->whereNumber('sede')->name('rutas.paraderos.store');
    Route::put('/rutas/paraderos/{paradero}', [RutaController::class, 'actualizarParadero'])->whereNumber('paradero')->name('rutas.paraderos.update');
    Route::patch('/rutas/paraderos/{paradero}/estado', [RutaController::class, 'estadoParadero'])->whereNumber('paradero')->name('rutas.paraderos.estado');
    Route::put('/rutas/{ruta}', [RutaController::class, 'update'])->whereNumber('ruta')->name('rutas.update');
    Route::patch('/rutas/{ruta}/estado', [RutaController::class, 'estado'])->whereNumber('ruta')->name('rutas.estado');
    Route::post('/rutas/{ruta}/clonar', [RutaController::class, 'clonar'])->whereNumber('ruta')->name('rutas.clonar');
    Route::get('/rutas/{ruta}/itinerario', [RutaController::class, 'itinerario'])->whereNumber('ruta')->name('rutas.itinerario');
    // Fin Padrones: Rutas de transporte

    // Padrones: Bitácora de accesos (Gente en Sitio, Pendientes de Autorización, Historial, Registro Inteligente de Ingreso)
    Route::get('/accesos', [AccesoController::class, 'index'])->name('accesos.index');
    Route::post('/accesos', [AccesoController::class, 'store'])->name('accesos.store');
    Route::get('/accesos/exportar', [AccesoController::class, 'exportar'])->name('accesos.exportar');
    Route::get('/accesos/en-sitio', [AccesoController::class, 'enSitio'])->middleware('throttle:accesos.en-sitio')->name('accesos.en-sitio');
    Route::get('/accesos/buscar', [AccesoController::class, 'buscar'])->middleware('throttle:accesos.buscar')->name('accesos.buscar');
    Route::get('/accesos/gafetes', [AccesoController::class, 'gafetes'])->name('accesos.gafetes');
    // C-44 (Etapa 8): «Nuevo ingreso» desde el lector universal con la persona o el vehículo ya elegidos
    Route::get('/accesos/ingreso/{tipo}/{id}', [AccesoController::class, 'ingresoDesdeLector'])->whereIn('tipo', ['colaborador', 'vehiculo', 'persona', 'proveedor'])->whereNumber('id')->name('accesos.ingreso-desde-lector');
    Route::patch('/accesos/{acceso}/autorizar', [AccesoController::class, 'autorizar'])->whereNumber('acceso')->name('accesos.autorizar');
    Route::patch('/accesos/{acceso}/excepcion', [AccesoController::class, 'excepcion'])->whereNumber('acceso')->name('accesos.excepcion');
    // C-25 (DD-13): la caseta de noche
    Route::post('/accesos/{acceso}/pedir-supervisor', [AccesoController::class, 'pedirSupervisor'])->whereNumber('acceso')->name('accesos.pedir-supervisor');
    Route::patch('/accesos/{acceso}/excepcion-agente', [AccesoController::class, 'excepcionAgente'])->whereNumber('acceso')->name('accesos.excepcion-agente');
    Route::patch('/accesos/{acceso}/revisar-excepcion', [AccesoController::class, 'revisarExcepcion'])->whereNumber('acceso')->name('accesos.revisar-excepcion');
    Route::patch('/accesos/{acceso}/revisar-articulos', [AccesoController::class, 'revisarArticulos'])->whereNumber('acceso')->name('accesos.revisar-articulos');
    Route::patch('/accesos/{acceso}/salida', [AccesoController::class, 'salida'])->whereNumber('acceso')->name('accesos.salida');
    Route::patch('/accesos/{acceso}/zona', [AccesoController::class, 'zona'])->whereNumber('acceso')->name('accesos.zona');
    Route::post('/accesos/{acceso}/salida-temporal', [AccesoController::class, 'salidaTemporal'])->whereNumber('acceso')->name('accesos.salida-temporal');
    Route::patch('/accesos/{acceso}/regreso', [AccesoController::class, 'regreso'])->whereNumber('acceso')->name('accesos.regreso');
    Route::patch('/accesos/acompanantes/{acompanante}/salida', [AccesoController::class, 'acompananteSalida'])->whereNumber('acompanante')->name('accesos.acompanantes.salida');
    Route::patch('/accesos/acompanantes/{acompanante}/salida-temporal', [AccesoController::class, 'acompananteSalidaTemporal'])->whereNumber('acompanante')->name('accesos.acompanantes.salida-temporal');
    Route::patch('/accesos/acompanantes/{acompanante}/regreso', [AccesoController::class, 'acompananteRegreso'])->whereNumber('acompanante')->name('accesos.acompanantes.regreso');
    // Fin Padrones: Bitácora de accesos
    // Padrones: Préstamo de llaves y Responsivas (menú Operación; ver docs/tecnico/prestamo-llaves.md y responsivas.md)
    Route::get('/prestamo-llaves', [PrestamoLlaveController::class, 'index'])->name('prestamo_llaves.index');
    // C-16: selector «¿A quién se le entrega?» (personas y empresas externas)
    Route::get('/receptores/buscar', [ReceptorController::class, 'buscar'])->middleware('throttle:receptores.buscar')->name('receptores.buscar');
    Route::post('/prestamo-llaves', [PrestamoLlaveController::class, 'store'])->name('prestamo_llaves.store');
    // 4 dic 2026: «Prestar llave» en tres pasos (la llave por nombre, ID externo o lo que abre; un solo buscador de quién la recibe)
    Route::get('/prestamo-llaves/buscar-llave', [PrestamoLlaveController::class, 'buscarLlave'])->middleware('throttle:prestamo_llaves.buscar-llave')->name('prestamo_llaves.buscar-llave');
    Route::get('/prestamo-llaves/receptores', [PrestamoLlaveController::class, 'receptores'])->middleware('throttle:prestamo_llaves.receptores')->name('prestamo_llaves.receptores');
    Route::get('/prestamo-llaves/revisar', [PrestamoLlaveController::class, 'revisar'])->name('prestamo_llaves.revisar');
    Route::get('/prestamo-llaves/exportar', [PrestamoLlaveController::class, 'exportar'])->name('prestamo_llaves.exportar');
    Route::get('/prestamo-llaves/llaves/{llave}/historial', [PrestamoLlaveController::class, 'historial'])->whereNumber('llave')->name('prestamo_llaves.historial');
    Route::patch('/prestamo-llaves/{prestamo}/recibir', [PrestamoLlaveController::class, 'recibir'])->whereNumber('prestamo')->name('prestamo_llaves.recibir');
    Route::patch('/prestamo-llaves/{prestamo}/no-regreso', [PrestamoLlaveController::class, 'noRegreso'])->whereNumber('prestamo')->name('prestamo_llaves.no-regreso');
    Route::patch('/prestamo-llaves/{prestamo}/anular', [PrestamoLlaveController::class, 'anular'])->whereNumber('prestamo')->name('prestamo_llaves.anular');
    Route::patch('/prestamo-llaves/{prestamo}/reactivar', [PrestamoLlaveController::class, 'reactivar'])->whereNumber('prestamo')->name('prestamo_llaves.reactivar');
    Route::get('/responsivas', [ResponsivaController::class, 'index'])->name('responsivas.index');
    Route::get('/responsivas/exportar', [ResponsivaController::class, 'exportar'])->name('responsivas.exportar'); // C-43 (E-13)
    Route::post('/responsivas', [ResponsivaController::class, 'store'])->name('responsivas.store');
    Route::get('/responsivas/equipos/{equipo}/historial', [ResponsivaController::class, 'historial'])->whereNumber('equipo')->name('responsivas.historial');
    Route::patch('/responsivas/{responsiva}/recibir', [ResponsivaController::class, 'recibir'])->whereNumber('responsiva')->name('responsivas.recibir');
    // Ronda 8 (RS-04): devolución parcial, un equipo a la vez
    Route::patch('/responsivas/{responsiva}/equipos/{equipo}/recibir', [ResponsivaController::class, 'recibirEquipo'])->whereNumber(['responsiva', 'equipo'])->name('responsivas.recibir-equipo');
    Route::get('/responsivas/{responsiva}/firma', [ResponsivaController::class, 'firma'])->whereNumber('responsiva')->name('responsivas.firma');
    Route::get('/responsivas/{responsiva}/hoja', [ResponsivaController::class, 'hoja'])->whereNumber('responsiva')->name('responsivas.hoja');
    // Fin Padrones: Préstamo de llaves y Responsivas
    // Padrones: Bitácora de Novedades (despacho de tickets con expediente por categoría; Lost & Found trabaja solo sus tickets)
    // C-28 (DD-15): tickets canalizados a un departamento (la regla es de cobertura: responsables y delegados)
    Route::controller(NovedadDepartamentoController::class)->group(function () {
        Route::get('/novedades/departamento', 'index')->name('novedades.departamento.index');
        Route::get('/novedades/departamento/{novedad}', 'show')->whereNumber('novedad')->name('novedades.departamento.show');
        Route::post('/novedades/departamento/{novedad}/nota', 'nota')->whereNumber('novedad')->middleware('throttle:novedades.departamento.nota')->name('novedades.departamento.nota');
        Route::post('/novedades/departamento/{novedad}/atender', 'atender')->whereNumber('novedad')->middleware('throttle:novedades.departamento.atender')->name('novedades.departamento.atender');
    });
    Route::controller('App\Http\Controllers\Seguridad\NovedadController')->group(function () {
        Route::get('/novedades', 'index')->name('novedades.index');
        Route::get('/novedades/lost-found', 'index')->name('lost_found.index');
        Route::post('/novedades', 'store')->middleware('throttle:novedades.store')->name('novedades.store');
        Route::get('/novedades/exportar', 'exportar')->name('novedades.exportar');
        Route::get('/novedades/ficha-hechos', 'fichaHechos')->name('novedades.ficha-hechos');
        Route::get('/novedades/coincidencias', 'coincidencias')->middleware('throttle:novedades.coincidencias')->name('novedades.coincidencias');
        Route::post('/novedades/perdidas/{reporte}/vincular', 'vincularPerdida')->whereNumber('reporte')->name('novedades.perdidas.vincular');
        Route::put('/novedades/{novedad}', 'update')->whereNumber('novedad')->name('novedades.update');
        // Ronda 8 (NV-03): con GET la dirección del expediente lo abre (antes: 405)
        Route::get('/novedades/{novedad}', 'mostrar')->whereNumber('novedad')->name('novedades.mostrar');
        Route::post('/novedades/{novedad}/reabrir', 'reabrir')->whereNumber('novedad')->name('novedades.reabrir');
        Route::post('/novedades/{novedad}/vincular-hallazgo', 'vincularRobo')->whereNumber('novedad')->name('novedades.robo.vincular');
        Route::get('/novedades/{novedad}/imprimir', 'imprimir')->whereNumber('novedad')->name('novedades.imprimir');
        Route::get('/novedades/{novedad}/acuse', 'acuse')->whereNumber('novedad')->name('novedades.acuse');
        Route::get('/novedades/{novedad}/firmas/{rol}', 'firma')->whereNumber('novedad')->where('rol', '[a-z]+')->name('novedades.firma');
    });
    // Fin Padrones: Bitácora de Novedades

    // Padrones: Pases de salida (Operación: circuito de aprobación configurable, bandeja de firmas, pasos de caseta, hoja con QR)
    Route::get('/pases-salida', [PaseSalidaController::class, 'index'])->name('pases-salida.index');
    Route::post('/pases-salida', [PaseSalidaController::class, 'store'])->name('pases-salida.store');
    Route::get('/pases-salida/mis-pendientes', [PaseSalidaController::class, 'pendientes'])->name('pases-salida.pendientes');
    Route::get('/pases-salida/exportar', [PaseSalidaController::class, 'exportar'])->name('pases-salida.exportar'); // C-43 (E-13)
    Route::get('/pases-salida/circuito', ['App\Http\Controllers\Seguridad\CircuitoPasesSalidaController', 'edit'])->name('pases-salida.circuito');
    Route::put('/pases-salida/circuito', ['App\Http\Controllers\Seguridad\CircuitoPasesSalidaController', 'update'])->name('pases-salida.circuito.update');
    Route::delete('/pases-salida/circuito', ['App\Http\Controllers\Seguridad\CircuitoPasesSalidaController', 'destroy'])->name('pases-salida.circuito.destroy');
    Route::post('/pases-salida/circuito/paso-jefe', ['App\Http\Controllers\Seguridad\CircuitoPasesSalidaController', 'agregarPasoJefe'])->name('pases-salida.circuito.paso-jefe');
    Route::get('/pases-salida/mi-firma', [PaseSalidaController::class, 'miFirma'])->name('pases-salida.mi-firma');
    Route::delete('/pases-salida/mi-firma', [PaseSalidaController::class, 'borrarMiFirma'])->name('pases-salida.mi-firma.destroy');
    Route::get('/pases-salida/verificar/{codigo}', [PaseSalidaController::class, 'verificar'])->where('codigo', '[A-Za-z0-9]{8,32}')->middleware('throttle:pases-salida.verificar')->name('pases-salida.verificar');
    Route::get('/pases-salida/equipos/{equipo}', [PaseSalidaController::class, 'equipo'])->whereNumber('equipo')->name('pases-salida.equipo');
    Route::get('/pases-salida/{pase}', [PaseSalidaController::class, 'show'])->whereNumber('pase')->name('pases-salida.show');
    Route::put('/pases-salida/{pase}', [PaseSalidaController::class, 'update'])->whereNumber('pase')->name('pases-salida.update');
    Route::post('/pases-salida/{pase}/firmas', [PaseSalidaController::class, 'firmar'])->whereNumber('pase')->middleware('throttle:pases-salida.firmar')->name('pases-salida.firmar');
    Route::get('/pases-salida/{pase}/firmas/{firma}', [PaseSalidaController::class, 'firma'])->whereNumber(['pase', 'firma'])->name('pases-salida.firma');
    Route::post('/pases-salida/{pase}/rechazar', [PaseSalidaController::class, 'rechazar'])->whereNumber('pase')->name('pases-salida.rechazar');
    Route::post('/pases-salida/{pase}/omitir', [PaseSalidaController::class, 'omitir'])->whereNumber('pase')->name('pases-salida.omitir');
    Route::post('/pases-salida/{pase}/cancelar', [PaseSalidaController::class, 'cancelar'])->whereNumber('pase')->name('pases-salida.cancelar');
    Route::get('/pases-salida/{pase}/imprimir', [PaseSalidaController::class, 'imprimir'])->whereNumber('pase')->name('pases-salida.imprimir');
    // Fin Padrones: Pases de salida
    // Padrones: Bitácora de transporte (Operación: llegadas, salidas y vales de taxi)
    Route::get('/transporte', [TransporteController::class, 'index'])->name('transporte.index');
    Route::post('/transporte', [TransporteController::class, 'store'])->name('transporte.store');
    Route::get('/transporte/reportes', [TransporteController::class, 'reportes'])->name('transporte.reportes');
    Route::get('/transporte/exportar', [TransporteController::class, 'exportar'])->name('transporte.exportar');
    Route::get('/transporte/{movimiento}', [TransporteController::class, 'show'])->whereNumber('movimiento')->name('transporte.show');
    Route::put('/transporte/{movimiento}', [TransporteController::class, 'update'])->whereNumber('movimiento')->name('transporte.update');
    Route::patch('/transporte/{movimiento}/anular', [TransporteController::class, 'anular'])->whereNumber('movimiento')->name('transporte.anular');
    Route::patch('/transporte/{movimiento}/reactivar', [TransporteController::class, 'reactivar'])->whereNumber('movimiento')->name('transporte.reactivar');
    Route::patch('/transporte/{movimiento}/autorizar', [TransporteController::class, 'autorizar'])->whereNumber('movimiento')->name('transporte.autorizar');
    Route::patch('/transporte/{movimiento}/rechazar', [TransporteController::class, 'rechazar'])->whereNumber('movimiento')->name('transporte.rechazar'); // C-24
    Route::get('/transporte/{movimiento}/vale', [TransporteController::class, 'vale'])->whereNumber('movimiento')->name('transporte.vale');
    Route::get('/transporte/{movimiento}/firma/{cual}', [TransporteController::class, 'firma'])->whereNumber('movimiento')->whereIn('cual', ['guardia', 'taxista'])->name('transporte.firma');
    // Fin Padrones: Bitácora de transporte

    // Padrones: Lost & Found (archivo) y Robo — Seguimiento (menú Operación; ver docs/tecnico/lost-found-y-robo.md)
    Route::controller('App\Http\Controllers\Seguridad\LostFoundController')->group(function () {
        Route::get('/lost-found', 'index')->name('lost_found.archivo');
        Route::get('/lost-found/auditoria', 'auditoria')->name('lost_found.auditoria');
        // Días de resguardo: se ven en Estructura → Configuración y en el diálogo del archivo; la dirección anterior (GET) redirige (301)
        Route::get('/lost-found/dias-resguardo', 'umbrales')->name('lost_found.umbrales');
        // Decisión del dueño: los días también se guardan desde el archivo (mismo dato que Configuración)
        Route::put('/lost-found/dias-resguardo', 'guardarUmbrales')->middleware('throttle:lost_found.umbrales.guardar')->name('lost_found.umbrales.guardar');
        Route::get('/lost-found/articulos/{articulo}', 'show')->whereNumber('articulo')->name('lost_found.articulos.show');
        Route::post('/lost-found/articulos/{articulo}/cerrar', 'cerrar')->whereNumber('articulo')->middleware('throttle:lost_found.articulos.cerrar')->name('lost_found.articulos.cerrar');
        Route::get('/lost-found/articulos/{articulo}/etiqueta', 'etiqueta')->whereNumber('articulo')->name('lost_found.articulos.etiqueta');
        Route::get('/lost-found/entregas/{entrega}/firma', 'firma')->whereNumber('entrega')->name('lost_found.entregas.firma');
        // Mejoras Incidentes: «Registrar objeto encontrado» (crea el ticket por detrás)
        Route::post('/lost-found/objetos', 'registrarObjeto')->middleware('throttle:lost_found.objetos.store')->name('lost_found.objetos.store');
    });
    Route::get('/robos', ['App\Http\Controllers\Seguridad\RoboController', 'index'])->name('robo.index');
    Route::put('/robos/{novedad}', ['App\Http\Controllers\Seguridad\RoboController', 'update'])->whereNumber('novedad')->name('robo.update');
    // Fin Padrones: Lost & Found (archivo) y Robo — Seguimiento
    // Padrones: Recorridos de Protección Civil (Operación: recorrido en curso un punto a la vez y Reporte de Auditoría)
    Route::controller('App\Http\Controllers\Seguridad\RecorridoPcController')->group(function () {
        Route::get('/recorridos-pc', 'index')->name('recorridos_pc.index');
        Route::post('/recorridos-pc', 'store')->middleware('throttle:recorridos_pc.store')->name('recorridos_pc.store');
        Route::get('/recorridos-pc/reporte', 'reporte')->name('recorridos_pc.reporte');
        Route::get('/recorridos-pc/exportar', 'exportar')->name('recorridos_pc.exportar');
        Route::get('/recorridos-pc/{recorrido}', 'show')->whereNumber('recorrido')->name('recorridos_pc.show');
        Route::put('/recorridos-pc/{recorrido}', 'update')->whereNumber('recorrido')->name('recorridos_pc.update');
        Route::post('/recorridos-pc/{recorrido}/revisiones', 'registrarPunto')->whereNumber('recorrido')->middleware('throttle:recorridos_pc.revisiones.store')->name('recorridos_pc.revisiones.store');
    });
    // Fin Padrones: Recorridos de Protección Civil
    // Padrones: Eliminar definitivamente (borrado físico controlado de catálogos y padrones; ver docs/tecnico/borrado.md)
    // C-20: «Antes de dar de baja» (pantalla común; la baja la sigue haciendo la ruta …/estado de cada padrón)
    Route::get('/antes-de-dar-de-baja/{tipo}/{id}', [BajasController::class, 'revisar'])->where('tipo', '[a-z_]+')->whereNumber('id')->name('bajas.revisar');
    Route::post('/antes-de-dar-de-baja/{tipo}/{id}/no-regreso', [BajasController::class, 'noRegreso'])->where('tipo', '[a-z_]+')->whereNumber('id')->name('bajas.no-regreso');
    Route::controller('App\Http\Controllers\BorradoController')->group(function () {
        // {registro}: clave de App\Services\Borrado\RegistroBorrado (una desconocida responde 404)
        Route::get('/borrar/{registro}/{id}', 'revisar')->where('registro', '[a-z_]+')->whereNumber('id')->name('borrar.revisar');
        Route::delete('/borrar/{registro}/{id}', 'destroy')->where('registro', '[a-z_]+')->whereNumber('id')->middleware('throttle:borrar.destroy')->name('borrar.destroy');
    });
    // Fin Padrones: Eliminar definitivamente

    // Padrones: Equipos de Protección Civil (Padrones → Inventarios de Seguridad; ver docs/tecnico/equipos-pc.md)
    Route::controller('App\Http\Controllers\Seguridad\EquipoPcController')->group(function () {
        Route::get('/equipos-pc', 'index')->name('equipos_pc.index');
        Route::get('/equipos-pc/ubicaciones', 'ubicaciones')->name('equipos_pc.ubicaciones');
        Route::post('/equipos-pc', 'store')->name('equipos_pc.store');
        Route::put('/equipos-pc/{equipo}', 'update')->whereNumber('equipo')->name('equipos_pc.update');
        Route::patch('/equipos-pc/{equipo}/desactivar', 'desactivar')->whereNumber('equipo')->name('equipos_pc.desactivar');
        Route::patch('/equipos-pc/{equipo}/reactivar', 'reactivar')->whereNumber('equipo')->name('equipos_pc.reactivar');
        Route::get('/equipos-pc/{equipo}/etiqueta', 'etiqueta')->whereNumber('equipo')->name('equipos_pc.etiqueta');
        Route::get('/equipos-pc/{equipo}/qr', 'qr')->whereNumber('equipo')->name('equipos_pc.qr');
        Route::get('/equipos-pc/{equipo}/ir', 'ir')->whereNumber('equipo')->name('equipos_pc.ir');
        // Direcciones anteriores (dentro de Recorridos PC): redirección permanente (301) a las nuevas
        Route::get('/recorridos-pc/equipos', 'anterior')->name('equipos_pc.anterior');
        Route::get('/recorridos-pc/equipos/{equipo}/{pantalla}', 'anteriorEquipo')->whereNumber('equipo')->whereIn('pantalla', ['etiqueta', 'qr', 'ir'])->name('equipos_pc.anterior.equipo');
    });
    // Fin Padrones: Equipos de Protección Civil
    // Padrones: Ajustes QA 4 (homónimos en Usuarios y Colaboradores; días de resguardo de Lost & Found en Configuración)
    Route::get('/colaboradores/homonimos', [ColaboradorController::class, 'homonimos'])->middleware('throttle:colaboradores.homonimos')->name('colaboradores.homonimos');
    Route::put('/configuracion/lost-found', [ConfiguracionController::class, 'lostFound'])->name('configuracion.lost_found');
    // Mejoras Incidentes: nombre del menú y categoría del hallazgo de recorrido (Configuración → Bitácora de novedades)
    Route::put('/configuracion/novedades', [ConfiguracionController::class, 'novedades'])->name('configuracion.novedades');
    Route::put('/configuracion/novedades/procedimientos', [ConfiguracionController::class, 'procedimientosVinculados'])->name('configuracion.novedades.procedimientos');
    Route::put('/configuracion/novedades/reclasificar-hallazgos', [ConfiguracionController::class, 'reclasificarHallazgos'])->name('configuracion.novedades.reclasificar');
    Route::put('/configuracion/equipos-pc', [ConfiguracionController::class, 'equiposPc'])->name('configuracion.equipos_pc'); // DD-17
    // Configuración por secciones: nombres del menú (Avanzado) y «Restablecer valor original» de cada tarjeta
    Route::put('/configuracion/menu', [ConfiguracionController::class, 'menu'])->name('configuracion.menu');
    Route::put('/configuracion/restablecer', [ConfiguracionController::class, 'restablecer'])->middleware('throttle:configuracion.restablecer')->name('configuracion.restablecer');
    // Fin Padrones: Ajustes QA 4
    // Padrones: Altas por verificar (vehículos, empresas externas y personas registrados desde Operación; ver docs/tecnico/altas-por-verificar.md)
    Route::controller('App\Http\Controllers\Padrones\AltaPorVerificarController')->group(function () {
        // C-27: una sola bandeja con pestañas Personas, Vehículos, Empresas y Colaboradores
        Route::get('/altas-por-verificar', 'index')->name('altas_por_verificar.index');
        Route::get('/altas-por-verificar/parecidos', 'parecidos')->middleware('throttle:altas_por_verificar.parecidos')->name('altas_por_verificar.parecidos');
        Route::put('/vehiculos/{vehiculo}/aceptar', 'aceptarVehiculo')->whereNumber('vehiculo')->name('vehiculos.aceptar');
        Route::put('/vehiculos/{vehiculo}/rechazar', 'rechazarVehiculo')->whereNumber('vehiculo')->name('vehiculos.rechazar');
        Route::put('/vehiculos/{vehiculo}/unir', 'unirVehiculo')->whereNumber('vehiculo')->name('vehiculos.unir');
        Route::put('/proveedores/{proveedor}/aceptar', 'aceptarProveedor')->whereNumber('proveedor')->name('proveedores.aceptar');
        Route::put('/proveedores/{proveedor}/rechazar', 'rechazarProveedor')->whereNumber('proveedor')->name('proveedores.rechazar');
        Route::put('/proveedores/{proveedor}/unir', 'unirProveedor')->whereNumber('proveedor')->name('proveedores.unir');
        Route::put('/personas/{persona}/aceptar', 'aceptarPersona')->whereNumber('persona')->name('personas.aceptar');
        Route::put('/personas/{persona}/rechazar', 'rechazarPersona')->whereNumber('persona')->name('personas.rechazar');
        Route::put('/personas/{persona}/unir', 'unirPersona')->whereNumber('persona')->name('personas.unir');
        // Mejoras padrones (ADR-0015): unir dos personas verificadas que son la misma
        Route::put('/personas/{persona}/unir-duplicado', 'unirDuplicadoPersona')->whereNumber('persona')->name('personas.unir-duplicado');
    });
    // Fin Padrones: Altas por verificar
    // Padrones: Procedimientos (Operación → Consulta: manual operativo con versiones, aprobación con firma y acuse «Leí y entendí»; ver docs/tecnico/procedimientos.md)
    Route::controller(ProcedimientoController::class)->group(function () {
        Route::get('/procedimientos', 'index')->name('procedimientos.index');
        Route::post('/procedimientos', 'store')->middleware('throttle:procedimientos.store')->name('procedimientos.store');
        Route::get('/procedimientos/por-leer', 'porLeer')->name('procedimientos.por-leer');
        Route::get('/procedimientos/mi-firma', 'miFirma')->name('procedimientos.mi-firma');
        Route::post('/procedimientos/categorias', 'guardarCategoria')->name('procedimientos.categorias.store');
        Route::put('/procedimientos/categorias/{categoria}', 'actualizarCategoria')->whereNumber('categoria')->name('procedimientos.categorias.update');
        Route::get('/procedimientos/{procedimiento}', 'show')->whereNumber('procedimiento')->name('procedimientos.show');
        Route::put('/procedimientos/{procedimiento}', 'update')->whereNumber('procedimiento')->middleware('throttle:procedimientos.update')->name('procedimientos.update');
        Route::get('/procedimientos/{procedimiento}/leer', 'leer')->whereNumber('procedimiento')->name('procedimientos.leer');
        Route::get('/procedimientos/{procedimiento}/imprimir', 'imprimir')->whereNumber('procedimiento')->name('procedimientos.imprimir');
        Route::post('/procedimientos/{procedimiento}/nueva-version', 'nuevaVersion')->whereNumber('procedimiento')->name('procedimientos.nueva-version');
        Route::post('/procedimientos/{procedimiento}/enviar', 'enviar')->whereNumber('procedimiento')->name('procedimientos.enviar');
        Route::post('/procedimientos/{procedimiento}/aprobar', 'aprobar')->whereNumber('procedimiento')->middleware('throttle:procedimientos.aprobar')->name('procedimientos.aprobar');
        Route::post('/procedimientos/{procedimiento}/rechazar', 'rechazar')->whereNumber('procedimiento')->name('procedimientos.rechazar');
        Route::post('/procedimientos/{procedimiento}/descartar', 'descartar')->whereNumber('procedimiento')->name('procedimientos.descartar');
        Route::post('/procedimientos/{procedimiento}/retirar', 'retirar')->whereNumber('procedimiento')->name('procedimientos.retirar');
        Route::post('/procedimientos/{procedimiento}/reactivar', 'reactivar')->whereNumber('procedimiento')->name('procedimientos.reactivar');
        Route::post('/procedimientos/{procedimiento}/acuse', 'acusar')->whereNumber('procedimiento')->middleware('throttle:procedimientos.acuse')->name('procedimientos.acuse');
        Route::get('/procedimientos/{procedimiento}/acuses/exportar', 'exportarAcuses')->whereNumber('procedimiento')->name('procedimientos.acuses.exportar');
        Route::get('/procedimientos/{procedimiento}/acuses/{acuse}/firma', 'firmaAcuse')->whereNumber(['procedimiento', 'acuse'])->name('procedimientos.acuses.firma');
        Route::get('/procedimientos/{procedimiento}/versiones/{version}/firma', 'firmaAprobacion')->whereNumber(['procedimiento', 'version'])->name('procedimientos.versiones.firma');
        Route::get('/procedimientos/{procedimiento}/adjuntos/{adjunto}', 'adjunto')->whereNumber(['procedimiento', 'adjunto'])->name('procedimientos.adjunto');
    });
    // Fin Padrones: Procedimientos

    // Padrones: Ajustes Ronda 5 (código e identificación de las fichas; firmas de vouchers)
    Route::get('/identificacion/{tipo}/{id}/qr', [IdentificacionController::class, 'qr'])
        ->where('tipo', '[a-z_]+')->whereNumber('id')->name('identificacion.qr');
    // C-45 (Etapa 8): «Entregas y recepciones» (historial único de llaves, gafetes, equipos y credenciales)
    Route::get('/activos/{tipo}/{id}/entregas', [HistorialActivosController::class, 'show'])
        ->whereIn('tipo', HistorialActivosController::TIPOS)->whereNumber('id')->name('activos.historial');
    Route::put('/identificacion/{tipo}/{id}/etiqueta', [IdentificacionController::class, 'etiqueta'])
        ->where('tipo', '[a-z_]+')->whereNumber('id')->middleware('throttle:identificacion.etiqueta')->name('identificacion.etiqueta');
    Route::get('/vouchers/{voucher}/firma/{parte}', [VoucherController::class, 'firma'])
        ->whereNumber('voucher')->whereIn('parte', ['seguridad', 'responsable', 'hoja'])->name('vouchers.firma');
    Route::post('/vouchers/{voucher}/papel', [VoucherController::class, 'papel'])->whereNumber('voucher')->name('vouchers.papel');
    // Fin Padrones: Ajustes Ronda 5
    // Padrones: Ajustes Ronda 5 (parte 2): avisos de duplicado en vivo (ver docs/tecnico/avisos-duplicado.md)
    Route::get('/personas/duplicado', [PersonaController::class, 'duplicado'])->middleware('throttle:personas.duplicado')->name('personas.duplicado');
    Route::get('/espacios/duplicado', [EspacioController::class, 'duplicado'])->middleware('throttle:espacios.duplicado')->name('espacios.duplicado');
    // Fin Padrones: Ajustes Ronda 5 (parte 2)
    // Padrones: Ajustes Ronda 6 (avisos de duplicado de los demás padrones y de la etiqueta NFC; Etiquetas QR; voucher recuperado)
    Route::controller('App\Http\Controllers\Padrones\DuplicadoController')->group(function () {
        Route::get('/proveedores/duplicado', 'proveedores')->middleware('throttle:proveedores.duplicado')->name('proveedores.duplicado');
        Route::get('/vehiculos/duplicado', 'vehiculos')->middleware('throttle:vehiculos.duplicado')->name('vehiculos.duplicado');
        Route::get('/colaboradores/duplicado', 'colaboradores')->middleware('throttle:colaboradores.duplicado')->name('colaboradores.duplicado');
        Route::get('/candidatos/duplicado', 'candidatos')->middleware('throttle:candidatos.duplicado')->name('candidatos.duplicado'); // Candidatos fase 1: una ficha por persona
        Route::get('/gafetes/duplicado', 'gafetes')->middleware('throttle:gafetes.duplicado')->name('gafetes.duplicado');
        Route::get('/equipos/duplicado', 'equipos')->middleware('throttle:equipos.duplicado')->name('equipos.duplicado');
        Route::get('/equipos-pc/duplicado', 'equiposPc')->middleware('throttle:equipos_pc.duplicado')->name('equipos_pc.duplicado');
        Route::get('/identificacion/{tipo}/{id}/etiqueta-duplicado', 'etiqueta')->where('tipo', '[a-z_]+')->whereNumber('id')->middleware('throttle:identificacion.etiqueta-duplicado')->name('identificacion.etiqueta-duplicado');
    });
    Route::controller('App\Http\Controllers\Padrones\EtiquetaController')->group(function () {
        Route::get('/etiquetas', 'index')->name('etiquetas.index');
        Route::post('/etiquetas/imprimir', 'imprimir')->name('etiquetas.imprimir'); // Ronda 7: POST (registra la impresión en el historial)
    });
    Route::post('/vouchers/{voucher}/recuperado', [VoucherController::class, 'recuperado'])->whereNumber('voucher')->name('vouchers.recuperado');
    Route::post('/vouchers/{voucher}/reembolso', [VoucherController::class, 'reembolso'])->whereNumber('voucher')->name('vouchers.reembolso');
    // Fin Padrones: Ajustes Ronda 6

    // Padrones: Recepción de candidatos y autorizaciones departamentales (Recursos Humanos; ver docs/tecnico/recepcion-y-autorizaciones.md)
    Route::controller(NotificacionController::class)->group(function () {
        Route::get('/notificaciones', 'index')->name('notificaciones.index');
        Route::get('/notificaciones/resumen', 'resumen')->middleware('throttle:notificaciones.resumen')->name('notificaciones.resumen');
        Route::post('/notificaciones/leer-todas', 'leerTodas')->name('notificaciones.leer-todas');
        Route::post('/notificaciones/{notificacion}/abrir', 'abrir')->whereNumber('notificacion')->name('notificaciones.abrir');
    });
    Route::controller(RecepcionController::class)->group(function () {
        Route::get('/rh/recepcion', 'index')->name('recepcion.index');
        Route::get('/rh/recepcion/datos', 'datos')->middleware('throttle:recepcion.datos')->name('recepcion.datos');
        Route::get('/rh/recepcion/metricas', 'metricas')->name('recepcion.metricas');
        Route::get('/rh/recepcion/kiosco', 'kiosco')->name('recepcion.kiosco');
        Route::post('/rh/recepcion/kiosco/{candidato}', 'generarEnlace')->whereNumber('candidato')->name('recepcion.kiosco.generar');
        Route::get('/rh/recepcion/ajustes', 'ajustes')->name('recepcion.ajustes');
        Route::put('/rh/recepcion/ajustes', 'guardarAjustes')->name('recepcion.ajustes.guardar');
        Route::get('/accesos/{acceso}/foto-persona', 'fotoPersona')->whereNumber('acceso')->name('accesos.foto-persona');
        Route::get('/accesos/{acceso}/foto-identificacion', 'fotoIdentificacion')->whereNumber('acceso')->name('accesos.foto-identificacion');
    });
    Route::controller(CandidatoController::class)->group(function () {
        Route::get('/candidatos', 'index')->name('candidatos.index');
        Route::post('/candidatos', 'store')->name('candidatos.store');
        Route::get('/candidatos/exportar', 'exportar')->name('candidatos.exportar');
        Route::get('/candidatos/criterios', 'criterios')->name('candidatos.criterios'); // Criterios de entrevista (ADR-0010)
        Route::get('/candidatos/{candidato}', 'show')->whereNumber('candidato')->name('candidatos.show');
        Route::put('/candidatos/{candidato}', 'update')->whereNumber('candidato')->name('candidatos.update');
        Route::delete('/candidatos/{candidato}', 'destroy')->whereNumber('candidato')->name('candidatos.destroy');
        Route::patch('/candidatos/{candidato}/etapa', 'etapa')->whereNumber('candidato')->name('candidatos.etapa');
        Route::post('/candidatos/{candidato}/revisado', 'revisado')->whereNumber('candidato')->name('candidatos.revisado');
        Route::post('/candidatos/{candidato}/contratar', 'contratar')->whereNumber('candidato')->name('candidatos.contratar');
        Route::post('/candidatos/{candidato}/enlace/revocar', 'revocarEnlace')->whereNumber('candidato')->name('candidatos.enlace.revocar');
        Route::post('/candidatos/{candidato}/enlace/correo', 'enviarEnlace')->whereNumber('candidato')->middleware('throttle:candidatos.enlace.correo')->name('candidatos.enlace.correo'); // ADR-0010
        Route::post('/candidatos/{candidato}/documentos', 'subirDocumento')->whereNumber('candidato')->name('candidatos.documentos.store');
        Route::get('/candidatos/{candidato}/documentos/{documento}', 'documento')->whereNumber(['candidato', 'documento'])->name('candidatos.documento');
        Route::delete('/candidatos/{candidato}/documentos/{documento}', 'borrarDocumento')->whereNumber(['candidato', 'documento'])->name('candidatos.documentos.destroy');
    });
    Route::controller(AutorizacionController::class)->group(function () {
        Route::get('/autorizaciones', 'index')->name('autorizaciones.index');
        Route::get('/autorizaciones/responsables', 'responsables')->name('autorizaciones.responsables');
        Route::put('/autorizaciones/responsables/{departamento}', 'guardarResponsables')->whereNumber('departamento')->name('autorizaciones.responsables.guardar');
        Route::post('/autorizaciones/delegaciones', 'delegar')->middleware('throttle:delegar-cuenta')->name('autorizaciones.delegar'); // Revisión Etapa 3a: mismo limitador que Mi cuenta
        Route::patch('/autorizaciones/delegaciones/{delegacion}/cancelar', 'cancelarDelegacion')->whereNumber('delegacion')->middleware('throttle:delegar-cuenta')->name('autorizaciones.delegaciones.cancelar');
        Route::get('/autorizaciones/{autorizacion}', 'show')->whereNumber('autorizacion')->name('autorizaciones.show');
        Route::get('/autorizaciones/{autorizacion}/confirmar', 'confirmar')->whereNumber('autorizacion')->name('autorizaciones.confirmar');
        Route::post('/autorizaciones/{autorizacion}/responder', 'responder')->whereNumber('autorizacion')->middleware('throttle:autorizaciones.responder')->name('autorizaciones.responder');
        Route::get('/accesos/autorizaciones-estado', 'estadoCaseta')->middleware('throttle:accesos.autorizaciones-estado')->name('accesos.autorizaciones-estado');
    });
    // Fin Padrones: Recepción de candidatos y autorizaciones departamentales
    // Padrones: Ajustes Ronda 7 (avisos de duplicado de Llaves, catálogos de RH y Usuarios; gestor de impresión QR)
    Route::controller('App\Http\Controllers\Padrones\DuplicadoCatalogosController')->group(function () {
        Route::get('/llaves/duplicado', 'llaves')->middleware('throttle:llaves.duplicado')->name('llaves.duplicado');
        Route::get('/departamentos/duplicado', 'departamentos')->middleware('throttle:departamentos.duplicado')->name('departamentos.duplicado');
        Route::get('/puestos/duplicado', 'puestos')->middleware('throttle:puestos.duplicado')->name('puestos.duplicado');
        Route::get('/turnos/duplicado', 'turnos')->middleware('throttle:turnos.duplicado')->name('turnos.duplicado');
        Route::get('/usuarios/duplicado', 'usuarios')->middleware('throttle:usuarios.duplicado')->name('usuarios.duplicado');
    });
    Route::controller('App\Http\Controllers\Padrones\EtiquetaController')->group(function () {
        Route::get('/etiquetas/historial', 'historial')->name('etiquetas.historial');
        Route::get('/etiquetas/impresiones/{impresion}', 'impresion')->whereNumber('impresion')->name('etiquetas.impresion');
        Route::post('/etiquetas/impresiones/{impresion}/reimprimir', 'reimprimir')->whereNumber('impresion')->name('etiquetas.reimprimir');
    });
    Route::controller('App\Http\Controllers\Padrones\EtiquetaPlantillaController')->group(function () {
        Route::get('/etiquetas/plantillas', 'index')->name('etiquetas.plantillas');
        Route::get('/etiquetas/plantillas/nueva', 'create')->name('etiquetas.plantillas.create');
        Route::post('/etiquetas/plantillas', 'store')->name('etiquetas.plantillas.store');
        Route::get('/etiquetas/plantillas/{plantilla}/editar', 'edit')->whereNumber('plantilla')->name('etiquetas.plantillas.edit');
        Route::put('/etiquetas/plantillas/{plantilla}', 'update')->whereNumber('plantilla')->name('etiquetas.plantillas.update');
        Route::patch('/etiquetas/plantillas/{plantilla}/estado', 'estado')->whereNumber('plantilla')->name('etiquetas.plantillas.estado');
        Route::get('/etiquetas/plantillas/{plantilla}/prueba', 'prueba')->whereNumber('plantilla')->name('etiquetas.plantillas.prueba');
        // Mejoras padrones (ADR-0015): los padrones imprimen su hoja propia o con estas plantillas
        Route::put('/etiquetas/plantillas/impresion-padrones', 'impresionPadrones')->name('etiquetas.plantillas.impresion-padrones');
    });
    // Fin Padrones: Ajustes Ronda 7

    // Padrones: Solicitud de empleo y Vacantes (Recursos Humanos; ver docs/tecnico/vacantes.md)
    Route::controller(CandidatoController::class)->group(function () {
        Route::get('/candidatos/{candidato}/solicitud', 'solicitud')->whereNumber('candidato')->name('candidatos.solicitud');
        Route::get('/candidatos/{candidato}/firma', 'firma')->whereNumber('candidato')->name('candidatos.firma');
    });
    Route::controller(VacanteController::class)->group(function () {
        Route::get('/vacantes', 'index')->name('vacantes.index');
        Route::post('/vacantes', 'store')->name('vacantes.store');
        Route::put('/vacantes/bolsa', 'ajustes')->name('vacantes.bolsa');
        Route::put('/vacantes/{vacante}', 'update')->whereNumber('vacante')->name('vacantes.update');
        Route::patch('/vacantes/{vacante}/estado', 'estado')->whereNumber('vacante')->name('vacantes.estado');
        Route::delete('/vacantes/{vacante}', 'destroy')->whereNumber('vacante')->name('vacantes.destroy');
        Route::get('/vacantes/{vacante}/cartel', 'cartel')->whereNumber('vacante')->name('vacantes.cartel');
    });
    // Fin Padrones: Solicitud de empleo y Vacantes

    // Padrones: Candidatos fase 2 (entrevista de RR. HH., canalizar al departamento, Entrevistar y elegir; ver docs/tecnico/candidatos.md)
    Route::controller(CandidatoController::class)->group(function () {
        Route::post('/candidatos/{candidato}/evaluacion-rh', 'evaluacionRh')->whereNumber('candidato')->name('candidatos.evaluacion-rh');
        Route::post('/candidatos/{candidato}/canalizar', 'canalizar')->whereNumber('candidato')->name('candidatos.canalizar');
        Route::post('/candidatos/{candidato}/no-se-presento', 'noSePresento')->whereNumber('candidato')->name('candidatos.no-se-presento');
    });
    Route::controller(EntrevistaController::class)->group(function () {
        Route::get('/entrevistas', 'index')->name('entrevistas.index');
        Route::get('/entrevistas/{postulacion}', 'show')->whereNumber('postulacion')->name('entrevistas.show');
        Route::post('/entrevistas/{postulacion}', 'evaluar')->whereNumber('postulacion')->middleware('throttle:entrevistas.evaluar')->name('entrevistas.evaluar');
        Route::post('/entrevistas/{postulacion}/no-se-presento', 'noSePresento')->whereNumber('postulacion')->middleware('throttle:entrevistas.no-se-presento')->name('entrevistas.no-se-presento');
        Route::get('/entrevistas/{postulacion}/cv', 'cv')->whereNumber('postulacion')->name('entrevistas.cv');
        Route::get('/entrevistas/{postulacion}/correo', 'correo')->whereNumber('postulacion')->name('entrevistas.correo');
    });
    Route::get('/vacantes/{vacante}/candidatos', [VacanteController::class, 'candidatos'])->whereNumber('vacante')->name('vacantes.candidatos');
    // Fin Padrones: Candidatos fase 2

    // Padrones: Candidatos fase 3 (documentos para contratar, contrato, plazos, caducidad y expediente del colaborador; ver docs/tecnico/candidatos.md)
    Route::controller(CandidatoController::class)->group(function () {
        Route::get('/candidatos/documentos-para-contratar', 'configuracion')->name('candidatos.configuracion');
        Route::put('/candidatos/documentos-para-contratar', 'guardarDocumentos')->name('candidatos.configuracion.documentos');
        Route::put('/candidatos/plazos', 'guardarPlazos')->name('candidatos.configuracion.plazos');
        Route::post('/candidatos/{candidato}/contrato', 'contratoFirmado')->whereNumber('candidato')->name('candidatos.contrato');
        Route::post('/candidatos/{candidato}/documentos/papel', 'documentoEnPapel')->whereNumber('candidato')->name('candidatos.documentos.papel');
        Route::post('/candidatos/{candidato}/conservar', 'conservar')->whereNumber('candidato')->name('candidatos.conservar');
    });
    Route::controller('App\Http\Controllers\RecursosHumanos\ExpedienteController')->group(function () {
        Route::get('/colaboradores/{colaborador}/expediente', 'index')->whereNumber('colaborador')->name('colaboradores.expediente');
        Route::get('/colaboradores/{colaborador}/expediente/{documento}', 'documento')->whereNumber(['colaborador', 'documento'])->name('colaboradores.expediente.documento');
    });
    // Fin Padrones: Candidatos fase 3

    // C-44 (Etapa 8): credencialización desde la ficha del colaborador (ver docs/tecnico/credenciales.md)
    Route::controller('App\Http\Controllers\RecursosHumanos\CredencialController')->group(function () {
        Route::post('/colaboradores/{colaborador}/credencial', 'darSalida')->whereNumber('colaborador')->name('credenciales.salida');
        Route::patch('/credenciales/{credencial}/recibir', 'recibir')->whereNumber('credencial')->name('credenciales.recibir');
        Route::post('/credenciales/{credencial}/baja', 'baja')->whereNumber('credencial')->name('credenciales.baja');
        Route::post('/colaboradores/{colaborador}/credencial/emitir', 'emitir')->whereNumber('colaborador')->name('credenciales.emitir');
        Route::post('/colaboradores/{colaborador}/credencial/foto', 'foto')->whereNumber('colaborador')->middleware('throttle:credenciales.foto')->name('credenciales.foto');
        Route::post('/credenciales/{credencial}/reponer', 'reponer')->whereNumber('credencial')->name('credenciales.reponer');
        Route::get('/credenciales', 'index')->name('credenciales.index');
        Route::get('/credenciales/imprimir', 'hoja')->name('credenciales.imprimir');
        Route::post('/credenciales/imprimir', 'imprimirSeleccion')->name('credenciales.imprimir-seleccion');
    });

    // Padrones: Manual (ayuda dentro de la plataforma: toda sesión entra; cada página se filtra por los módulos que el usuario puede ver; ver docs/tecnico/manual.md)
    Route::controller('App\Http\Controllers\ManualController')->group(function () {
        Route::get('/manual', 'index')->name('manual.index');
        Route::get('/manual/img/{carpeta}/{archivo}', 'imagen')->where(['carpeta' => '[a-z0-9-]+', 'archivo' => '[A-Za-z0-9][A-Za-z0-9._-]*'])
            ->middleware('throttle:manual.imagen')->name('manual.imagen');
        Route::get('/manual/{pagina}', 'ver')->where('pagina', '[a-z0-9-]+')->name('manual.ver');
    });
    // Fin Padrones: Manual

    // Lector universal: QR, NFC, RFID y código de barras (ver docs/tecnico/lector.md)
    Route::get('/lector/resolver', [LectorController::class, 'resolver'])->middleware('throttle:lector.resolver')->name('lector.resolver');
    Route::get('/e/{codigo}', [LectorController::class, 'ir'])->where('codigo', '[A-Za-z0-9]{8,32}')->name('lector.ir');
    // Fin Lector universal

    // Mejoras activos (ADR-0014): ajustes de caseta y recibir una llave escaneándola desde la pantalla principal
    Route::put('/configuracion/caseta', [AjustesCasetaController::class, 'update'])->name('configuracion.caseta');
    // C-44 (Etapa 8): ajustes de credenciales (vigencia, tecnología y reverso)
    Route::put('/configuracion/credenciales', [AjustesCredencialesController::class, 'update'])->name('configuracion.credenciales');
    // Decisión 10: Configuración → Equipos de acceso (ZKTeco, Hikvision). Las llamadas de los equipos están en routes/equipos.php
    Route::controller(EquiposAccesoController::class)->prefix('configuracion/equipos-acceso')->name('equipos-acceso.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/ajustes', 'ajustes')->name('ajustes');
        Route::put('/{equipo}', 'update')->whereNumber('equipo')->name('update');
        Route::patch('/{equipo}/estado', 'estado')->whereNumber('equipo')->name('estado');
        Route::post('/{equipo}/token', 'token')->whereNumber('equipo')->name('token');
        Route::post('/{equipo}/sincronizar', 'sincronizar')->whereNumber('equipo')->name('sincronizar');
    });
    // C-22: «Reloj y suplente» (horas generales, avisos y lo de cada módulo en Avanzado)
    Route::put('/configuracion/relojes', [RelojesController::class, 'update'])->name('configuracion.relojes');
    Route::post('/prestamo-llaves/recibir', [PrestamoLlaveController::class, 'recibirEscaneada'])->middleware('throttle:prestamo_llaves.recibir-escaneada')->name('prestamo_llaves.recibir-escaneada');
    // Fin Mejoras activos

    // Importar desde Excel y «Configura tu empresa» (ver docs/tecnico/importacion.md y docs/tecnico/configura-tu-empresa.md)
    Route::controller('App\Http\Controllers\ImportacionController')->group(function () {
        Route::get('/importar/{tipo}', 'create')->where('tipo', '[a-z0-9_]{1,20}')->name('importaciones.create');
        Route::get('/importar/{tipo}/plantilla', 'plantilla')->where('tipo', '[a-z0-9_]{1,20}')->name('importaciones.plantilla');
        // Importar estructura: la estructura actual en el formato de la plantilla (respaldo)
        Route::get('/importar/{tipo}/exportar', 'exportar')->where('tipo', '[a-z0-9_]{1,20}')->middleware('throttle:importaciones.exportar')->name('importaciones.exportar');
        Route::post('/importar/{tipo}', 'store')->where('tipo', '[a-z0-9_]{1,20}')->middleware('throttle:importaciones.store')->name('importaciones.store');
        Route::get('/importaciones/{importacion}', 'show')->whereNumber('importacion')->name('importaciones.show');
        Route::post('/importaciones/{importacion}/guardar', 'aplicar')->whereNumber('importacion')->middleware('throttle:importaciones.aplicar')->name('importaciones.aplicar');
        // C-43 (A-19): «Crear los que faltan» (departamentos, puestos y turnos que el archivo trae y no existen)
        Route::post('/importaciones/{importacion}/crear-faltantes', 'crearFaltantes')->whereNumber('importacion')->name('importaciones.crear-faltantes');
        Route::get('/importaciones/{importacion}/original', 'original')->whereNumber('importacion')->name('importaciones.original');
        Route::get('/importaciones/{importacion}/resultado', 'resultado')->whereNumber('importacion')->name('importaciones.resultado');
        Route::post('/importaciones/{importacion}/baja', 'darDeBaja')->whereNumber('importacion')->name('importaciones.baja');
    });
    Route::put('/configura-tu-empresa', 'App\Http\Controllers\AsistenteArranqueController')->name('asistente.visibilidad');
    // Fin Importar desde Excel

    // Reservas de áreas (docs/tecnico/reservas.md)
    require __DIR__.'/reservas.php';
});

// Público: Kiosco de auto-registro de candidatos (SIN sesión; enlace temporal de un solo candidato; ver docs/tecnico/candidatos.md)
Route::controller(KioscoController::class)->group(function () {
    // Limitadores con nombre (AppServiceProvider): en recepción todas las tabletas salen por la misma IP,
    // así que abrir, canjear y guardar llevan contadores separados (guardar, además, por enlace)
    Route::get('/k', 'codigo')->middleware('throttle:kiosco-ver')->name('kiosco.codigo');
    Route::post('/k', 'canjear')->middleware('throttle:kiosco-canjear')->name('kiosco.canjear');
    Route::get('/k/{token}', 'mostrar')->where('token', '[A-Za-z0-9]{1,64}')->middleware('throttle:kiosco-ver')->name('kiosco.mostrar');
    Route::post('/k/{token}', 'guardar')->where('token', '[A-Za-z0-9]{1,64}')->middleware('throttle:kiosco-guardar')->name('kiosco.guardar');
});
// Fin Público: Kiosco de auto-registro de candidatos

// Público: Bolsa de trabajo (SIN sesión; solo empresas que la encienden; ver docs/tecnico/vacantes.md)
// Limitadores con nombre (AppServiceProvider): ver y postular llevan contadores separados por IP
Route::controller(EmpleosController::class)->group(function () {
    Route::get('/empleos/{empresa}', 'index')->where('empresa', '[a-z0-9-]{3,90}')->middleware('throttle:empleos-ver')->name('empleos.index');
    Route::get('/empleos/{empresa}/gracias', 'gracias')->where('empresa', '[a-z0-9-]{3,90}')->middleware('throttle:empleos-ver')->name('empleos.gracias');
    Route::get('/empleos/{empresa}/{vacante}', 'show')->where(['empresa' => '[a-z0-9-]{3,90}', 'vacante' => '[a-z0-9]{10}'])->middleware('throttle:empleos-ver')->name('empleos.show');
    Route::get('/empleos/{empresa}/{vacante}/postular', 'formulario')->where(['empresa' => '[a-z0-9-]{3,90}', 'vacante' => '[a-z0-9]{10}'])->middleware('throttle:empleos-ver')->name('empleos.postular');
    Route::post('/empleos/{empresa}/{vacante}/postular', 'postular')->where(['empresa' => '[a-z0-9-]{3,90}', 'vacante' => '[a-z0-9]{10}'])->middleware('throttle:empleos-postular')->name('empleos.guardar');
});
// Fin Público: Bolsa de trabajo

// Público: privacidad (SIN sesión; ver docs/tecnico/privacidad.md): aviso de cada empresa con su versión,
// formulario ARCO con campo trampa y límite por equipo, y confirmación del correo con enlace de un solo uso (72 h)
Route::controller(PublicoPrivacidadController::class)->group(function () {
    Route::get('/privacidad/solicitud', 'formulario')->middleware('throttle:privacidad-ver')->name('privacidad.solicitud');
    Route::post('/privacidad/solicitud', 'guardar')->middleware('throttle:privacidad-enviar')->name('privacidad.solicitud.guardar');
    Route::get('/privacidad/verificar/{token}', 'verificar')->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:privacidad-ver')->name('privacidad.verificar');
    Route::post('/privacidad/verificar/{token}', 'confirmar')->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:privacidad-confirmar')->name('privacidad.verificar.confirmar');
    Route::get('/privacidad/{codigo}', 'aviso')->where('codigo', '[a-z0-9]{12}')->middleware('throttle:privacidad-ver')->name('privacidad.aviso');
    Route::get('/privacidad/{codigo}/solicitud', 'formulario')->where('codigo', '[a-z0-9]{12}')->middleware('throttle:privacidad-ver')->name('privacidad.empresa.solicitud');
    Route::post('/privacidad/{codigo}/solicitud', 'guardar')->where('codigo', '[a-z0-9]{12}')->middleware('throttle:privacidad-enviar')->name('privacidad.empresa.solicitud.guardar');
});
// Fin Público: privacidad

// Público: verificación de una credencial (C-44, propuesta de credencialización): el QR impreso abre «Vigente» con el
// nombre (sin foto, decisión del dueño 3 nov) o «No vigente», sin datos personales; con sesión iniciada lleva a la acción
// de la caseta. Límite por IP.
Route::get('/credencial/{codigo}', [VerificarCredencialController::class, 'show'])
    ->where('codigo', '[A-Za-z0-9]{8,32}')->middleware('throttle:credenciales.verificar')->name('credenciales.verificar');

// Público: página de planes (SIN sesión; solo si está publicada; ver docs/tecnico/catalogo-comercial.md)
// Limitadores con nombre (AppServiceProvider): consultar y enviar la solicitud llevan contadores separados por IP
Route::controller(PlanesController::class)->middleware('throttle:comercial-ver')->group(function () {
    Route::get('/planes', 'planes')->name('planes.index');
    Route::get('/contratar', 'contratar')->name('planes.contratar');
    Route::get('/contratar/gracias', 'gracias')->name('planes.gracias');
    Route::get('/aviso-de-privacidad', 'privacidad')->name('planes.privacidad');
});
Route::post('/contratar', [PlanesController::class, 'guardar'])->middleware('throttle:comercial-contratar')->name('planes.guardar');
// Reservada para avisos de pago de una pasarela en línea: APAGADA (404) mientras config('comercial.webhooks_habilitados') sea falso
Route::post('/pagos/webhook/{pasarela}', PagoWebhookController::class)->where('pasarela', '[a-z0-9_]{2,30}')->middleware('throttle:pagos.webhook')->name('pagos.webhook');
// Fin Público: página de planes
