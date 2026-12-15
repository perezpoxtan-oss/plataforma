<?php

namespace App\Services\Importacion;

use App\Models\Auditoria;
use App\Models\Empresa;
use App\Models\Importacion;
use App\Models\User;
use App\Services\Permisos\AdministradorRoles;
use App\Services\Privacidad\ConservacionDatos;
use App\Support\Tenancy\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Borrar los archivos de «Importar desde Excel» que ya no se ocupan (pedido
 * del dueño, 15 dic 2026; docs/tecnico/importacion.md, «Borrar archivos»).
 *
 *  - darDeBaja(): una importación guardada pierde su archivo original y su
 *    detalle por renglón (filas y resultado) y queda marcada con
 *    archivo_borrado_en; se conservan tipo, archivo, quién, cuándo y el
 *    resumen (cuántas creó y actualizó) para la auditoría. Una vista previa
 *    (nada guardado) se descarta por completo: archivo y registro.
 *  - limpiar(): lo mismo por antigüedad: vistas previas abandonadas de más de
 *    DIAS_VISTA_PREVIA días se descartan; de las guardadas se borra el
 *    archivo a los días de la empresa (Configuración → Privacidad,
 *    ConservacionDatos «importaciones_dias», 90 por omisión).
 *
 * Nunca toca lo importado (colaboradores, departamentos, padrones…): solo el
 * archivo y su detalle. Sin cron: limpiarSiToca() corre en la misma petición
 * al abrir «Importar» (historial) o al subir otro archivo, a lo mucho una vez
 * por hora por empresa (como MotorRelojes::correrSiToca).
 */
class LimpiezaImportaciones
{
    /** Días que se guarda una vista previa que nadie guardó. */
    public const DIAS_VISTA_PREVIA = 7;

    /** Importaciones por tipo de limpieza en cada corrida (lo que falte sigue en la siguiente). */
    public const LOTE = 200;

    private const SEGUNDOS_CANDADO = 3600;

    public function __construct(
        private readonly Tenant $tenant,
        private readonly AdministradorRoles $auditoria,
    ) {}

    // ---------------------------------------------------------- Dar de baja

    /**
     * Dar de baja desde el historial o la pantalla de la importación.
     * Devuelve «descartada» (era vista previa) o «archivo_borrado».
     */
    public function darDeBaja(User $actor, Importacion $importacion, Importador $importador): string
    {
        if ($importacion->estado === Importacion::VISTA_PREVIA) {
            // Solo si sigue en vista previa (alguien pudo tocar Guardar al mismo tiempo)
            $borradas = Importacion::whereKey($importacion->id)->where('estado', Importacion::VISTA_PREVIA)->delete();
            if ($borradas !== 1) {
                throw ValidationException::withMessages(['archivo' => 'Este archivo se acaba de guardar: revisa el resultado abajo.']);
            }
            Storage::disk('local')->delete($importacion->archivo_ruta);
            $this->auditoria->auditar($actor, $importador->modulo().'.importacion_descartada', $importacion, null, [
                'archivo' => $importacion->archivo_nombre, 'filas' => $importacion->total_filas,
            ]);

            return 'descartada';
        }

        if ($importacion->archivoBorrado()) {
            throw ValidationException::withMessages(['archivo' => 'El archivo de esta importación ya se había borrado.']);
        }
        if (! $importacion->aplicada()) {
            throw ValidationException::withMessages(['archivo' => 'Este archivo se está guardando: espera a que termine.']);
        }
        $this->borrarArchivo($importacion, $actor);
        $this->auditoria->auditar($actor, $importador->modulo().'.importacion_baja', $importacion, null, $this->resumenAuditoria($importacion));

        return 'archivo_borrado';
    }

    // ------------------------------------------------- Limpieza automática

    /**
     * Al abrir el historial o subir un archivo: a lo mucho una vez por hora
     * por empresa y sin que un error tire la pantalla.
     *
     * @return array{descartadas: int, archivos: int}|null null si no tocaba o falló
     */
    public function limpiarSiToca(int $empresaId): ?array
    {
        if (! Cache::add('importaciones:limpieza:'.$empresaId, 1, self::SEGUNDOS_CANDADO)) {
            return null;
        }
        try {
            return $this->limpiar($empresaId);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Descarta las vistas previas abandonadas y borra el archivo de las
     * importaciones guardadas que pasaron su plazo. Un evento por tipo en la
     * Bitácora de auditoría (sin usuario: lo hizo la plataforma).
     *
     * @return array{descartadas: int, archivos: int}
     */
    public function limpiar(int $empresaId): array
    {
        $dias = $this->diasGuardadas($empresaId);

        return $this->tenant->conEmpresa($empresaId, function () use ($empresaId, $dias) {
            $porTipo = [];
            $total = ['descartadas' => 0, 'archivos' => 0];

            $abandonadas = Importacion::query()->where('estado', Importacion::VISTA_PREVIA)
                ->where('created_at', '<=', now()->subDays(self::DIAS_VISTA_PREVIA))
                ->orderBy('id')->limit(self::LOTE)->get();
            foreach ($abandonadas as $importacion) {
                if (Importacion::whereKey($importacion->id)->where('estado', Importacion::VISTA_PREVIA)->delete() !== 1) {
                    continue;
                }
                Storage::disk('local')->delete($importacion->archivo_ruta);
                $porTipo[$importacion->tipo]['descartadas'][] = $importacion->archivo_nombre;
                $total['descartadas']++;
            }

            $vencidas = Importacion::query()->where('estado', Importacion::APLICADA)->whereNull('archivo_borrado_en')
                ->where(fn ($q) => $q->where('aplicada_en', '<=', now()->subDays($dias))
                    ->orWhere(fn ($w) => $w->whereNull('aplicada_en')->where('created_at', '<=', now()->subDays($dias))))
                ->orderBy('id')->limit(self::LOTE)->get();
            foreach ($vencidas as $importacion) {
                $this->borrarArchivo($importacion, null);
                $porTipo[$importacion->tipo]['archivos'][] = $importacion->archivo_nombre;
                $total['archivos']++;
            }

            foreach ($porTipo as $tipo => $hecho) {
                $modulo = app(AdministradorImportaciones::class)->importador($tipo)?->modulo() ?? $tipo;
                Auditoria::create([
                    'empresa_id' => $empresaId, 'user_id' => null, 'evento' => $modulo.'.importacion_limpieza',
                    'auditable_type' => Empresa::class, 'auditable_id' => $empresaId,
                    'antes' => ['dias_vista_previa' => self::DIAS_VISTA_PREVIA, 'dias_guardadas' => $dias],
                    'despues' => ['vistas_previas_descartadas' => $hecho['descartadas'] ?? [], 'archivos_borrados' => $hecho['archivos'] ?? []],
                    'ip' => null,
                ]);
            }

            return $total;
        });
    }

    /** Días que se guarda el archivo de una importación guardada (Configuración → Privacidad). */
    public function diasGuardadas(int $empresaId): int
    {
        $empresa = Empresa::find($empresaId);

        return $empresa !== null
            ? (int) app(ConservacionDatos::class)->ajustes($empresa)['importaciones_dias']
            : ConservacionDatos::DIAS['importaciones_dias'][1];
    }

    // ------------------------------------------------------------- Espacio

    /**
     * Cuánto ocupan hoy las importaciones de la empresa: los archivos en el
     * disco y el detalle por renglón en la base.
     *
     * @return array{archivos: int, bytes_archivos: int, bytes_detalle: int}
     */
    public function espacio(int $empresaId): array
    {
        $disco = Storage::disk('local');
        $archivos = 0;
        $bytes = 0;
        foreach ($disco->files('importaciones/'.$empresaId) as $ruta) {
            $archivos++;
            $bytes += (int) $disco->size($ruta);
        }
        $detalle = (int) $this->tenant->conEmpresa($empresaId, fn () => Importacion::query()
            ->selectRaw('COALESCE(SUM(LENGTH(filas)), 0) + COALESCE(SUM(LENGTH(resultado)), 0) AS bytes')->value('bytes'));

        return ['archivos' => $archivos, 'bytes_archivos' => $bytes, 'bytes_detalle' => $detalle];
    }

    // --------------------------------------------------------------- Apoyo

    private function borrarArchivo(Importacion $importacion, ?User $actor): void
    {
        Storage::disk('local')->delete($importacion->archivo_ruta);
        $importacion->forceFill([
            'filas' => null,
            'resultado' => null,
            'archivo_borrado_en' => now(),
            'archivo_borrado_por' => $actor?->id,
        ])->save();
    }

    /** @return array<string, mixed> */
    private function resumenAuditoria(Importacion $importacion): array
    {
        $r = $importacion->resumen ?? [];

        return [
            'archivo' => $importacion->archivo_nombre,
            'filas' => $importacion->total_filas,
            'creadas' => (int) ($r['creada'] ?? 0),
            'actualizadas' => (int) ($r['actualizada'] ?? 0),
            'guardada_el' => $importacion->aplicada_en?->toDateTimeString(),
        ];
    }
}
