<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guarda las respuestas del examen final, para que el participante
 * pueda consultarlas al terminar el curso (revisión del 2 de diciembre).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('completions', 'answers')) {
            Schema::table('completions', function (Blueprint $table) {
                $table->json('answers')->nullable()->after('score');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('completions', 'answers')) {
            Schema::table('completions', function (Blueprint $table) {
                $table->dropColumn('answers');
            });
        }
    }
};
