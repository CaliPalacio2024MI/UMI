<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cursos híbridos: guardar la ponderación (virtual % y presencial %).
 * Antes se validaba en el formulario pero no se guardaba.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'virtual_percentage')) {
                $table->unsignedTinyInteger('virtual_percentage')->nullable()->after('hours');
            }
            if (! Schema::hasColumn('courses', 'presencial_percentage')) {
                $table->unsignedTinyInteger('presencial_percentage')->nullable()->after('virtual_percentage');
            }
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            foreach (['presencial_percentage', 'virtual_percentage'] as $col) {
                if (Schema::hasColumn('courses', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
