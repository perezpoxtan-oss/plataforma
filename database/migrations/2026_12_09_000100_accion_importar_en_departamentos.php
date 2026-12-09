<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Acción «importar» (Importar desde Excel) en Departamentos: importar departamentos y puestos.
 *
 *  - Liga la acción al módulo `departamentos` (el catálogo la vuelve a poner en cada
 *    despliegue; aquí se pone para no depender de él). Si la acción aún no
 *    existe, la crea.
 *  - Para no quitar nada a nadie ni ampliar de más: todo rol (plantillas y
 *    roles de cada empresa) que hoy tiene `departamentos.crear` recibe
 *    `departamentos.importar` con el MISMO alcance (igual que
 *    RolesPlantillaSeeder::importarComoCrear).
 *
 * En una instalación nueva no hace nada (las tablas están vacías; el
 * catálogo y las plantillas los crean los seeders).
 *
 * down(): quita la acción del módulo `departamentos` (los permisos otorgados se
 * borran en cascada: rol_permisos → modulo_acciones) y borra la acción solo
 * si ya no la usa ningún otro módulo (los padrones y las llaves la siguen usando).
 */
return new class extends Migration
{
    private const MODULO = 'departamentos';

    public function up(): void
    {
        $moduloId = DB::table('modulos')->where('clave', self::MODULO)->value('id');
        if ($moduloId === null) {
            return;
        }
        $ahora = now();

        $importar = DB::table('acciones')->where('clave', 'importar')->value('id');
        if ($importar === null) {
            $importar = DB::table('acciones')->insertGetId([
                'clave' => 'importar',
                'nombre' => 'Importar',
                'orden' => (int) DB::table('acciones')->max('orden') + 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
        $crear = DB::table('acciones')->where('clave', 'crear')->value('id');

        DB::table('modulo_acciones')->insertOrIgnore([
            'modulo_id' => $moduloId,
            'accion_id' => $importar,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
        $maImportar = DB::table('modulo_acciones')->where('modulo_id', $moduloId)->where('accion_id', $importar)->value('id');
        $maCrear = DB::table('modulo_acciones')->where('modulo_id', $moduloId)->where('accion_id', $crear)->value('id');
        if ($maImportar === null || $maCrear === null) {
            return;
        }

        foreach (DB::table('rol_permisos')->where('modulo_accion_id', $maCrear)->get(['rol_id', 'alcance']) as $permiso) {
            DB::table('rol_permisos')->insertOrIgnore([
                'rol_id' => $permiso->rol_id,
                'modulo_accion_id' => $maImportar,
                'alcance' => $permiso->alcance,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }

    public function down(): void
    {
        $importar = DB::table('acciones')->where('clave', 'importar')->value('id');
        $moduloId = DB::table('modulos')->where('clave', self::MODULO)->value('id');
        if ($importar === null || $moduloId === null) {
            return;
        }

        // Los permisos de rol se borran en cascada
        DB::table('modulo_acciones')->where('accion_id', $importar)->where('modulo_id', $moduloId)->delete();
        if (! DB::table('modulo_acciones')->where('accion_id', $importar)->exists()) {
            DB::table('acciones')->where('id', $importar)->delete();
        }
    }
};
