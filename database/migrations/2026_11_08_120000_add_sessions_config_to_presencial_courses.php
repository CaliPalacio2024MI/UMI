<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cursos presenciales por sesiones (reunión 2):
 *  - courses: número de sesiones, mínimo de sesiones aprobadas y calificación mínima por sesión
 *  - course_sessions: número de sesión (null = horario extra) y fecha/horas opcionales
 *    (las sesiones se crean vacías y se llenan al editarlas)
 *  - course_session_attendances: calificación de cada persona en la sesión (0 a 100)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'sessions_count')) {
                $table->unsignedSmallInteger('sessions_count')->nullable()->after('hours');
            }
            if (! Schema::hasColumn('courses', 'min_sessions')) {
                $table->unsignedSmallInteger('min_sessions')->nullable()->after('sessions_count');
            }
            if (! Schema::hasColumn('courses', 'min_grade')) {
                $table->unsignedTinyInteger('min_grade')->nullable()->after('min_sessions');
            }
        });

        Schema::table('course_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('course_sessions', 'session_number')) {
                $table->unsignedSmallInteger('session_number')->nullable()->after('course_id');
            }
            $table->date('date')->nullable()->change();
            $table->time('start_time')->nullable()->change();
            $table->time('end_time')->nullable()->change();
        });

        Schema::table('course_session_attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('course_session_attendances', 'grade')) {
                $table->decimal('grade', 5, 2)->nullable()->after('attended_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('course_session_attendances', function (Blueprint $table) {
            if (Schema::hasColumn('course_session_attendances', 'grade')) {
                $table->dropColumn('grade');
            }
        });

        Schema::table('course_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('course_sessions', 'session_number')) {
                $table->dropColumn('session_number');
            }
        });

        Schema::table('courses', function (Blueprint $table) {
            foreach (['min_grade', 'min_sessions', 'sessions_count'] as $col) {
                if (Schema::hasColumn('courses', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
