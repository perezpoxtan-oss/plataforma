<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Importar desde Excel: borrar los archivos que ya no se ocupan (pedido del
 * dueño, 15 dic 2026; docs/tecnico/importacion.md, «Borrar archivos»).
 *
 * Al dar de baja una importación guardada (o cuando pasa su plazo) se borra
 * el archivo original del disco y el detalle por renglón (filas y resultado);
 * la importación queda con su resumen para la auditoría y con esta marca:
 *  - archivo_borrado_en: cuándo se borró el archivo;
 *  - archivo_borrado_por: quién lo dio de baja (vacío = se borró solo por antigüedad).
 *
 * down() quita las dos columnas (el archivo borrado no regresa).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('importaciones', function (Blueprint $t) {
            if (! Schema::hasColumn('importaciones', 'archivo_borrado_en')) {
                $t->timestamp('archivo_borrado_en')->nullable()->after('aplicada_en');
            }
            if (! Schema::hasColumn('importaciones', 'archivo_borrado_por')) {
                $t->unsignedBigInteger('archivo_borrado_por')->nullable()->after('archivo_borrado_en');
            }
        });
    }

    public function down(): void
    {
        foreach (['archivo_borrado_por', 'archivo_borrado_en'] as $columna) {
            if (Schema::hasColumn('importaciones', $columna)) {
                Schema::table('importaciones', function (Blueprint $t) use ($columna) {
                    $t->dropColumn($columna);
                });
            }
        }
    }
};
