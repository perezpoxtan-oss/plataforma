<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Préstamo de llaves: si quien se lleva la llave no es del departamento (o
 * del puesto) al que va dirigida, ya no se pide motivo de excepción; se
 * presta y queda esta nota visible («Mariana López no pertenece al
 * departamento «Ama de Llaves».»). Las demás reglas (vencida, fuera de
 * horario, responsable permanente) siguen pidiendo motivo en
 * excepcion_motivo. down() quita la columna.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('prestamos_llaves', 'nota_departamento')) {
            Schema::table('prestamos_llaves', function (Blueprint $t) {
                $t->string('nota_departamento', 255)->nullable()->after('excepcion_motivo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('prestamos_llaves', 'nota_departamento')) {
            Schema::table('prestamos_llaves', function (Blueprint $t) {
                $t->dropColumn('nota_departamento');
            });
        }
    }
};
