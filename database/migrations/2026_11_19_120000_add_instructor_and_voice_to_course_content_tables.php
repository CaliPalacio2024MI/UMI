
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Temas de los cursos
        Schema::table('topics', function (Blueprint $table) {
            $table->string('instructor', 40)->nullable();
            $table->string('voice', 40)->nullable();
        });

        // Subtemas de los cursos
        Schema::table('subtopics', function (Blueprint $table) {
            $table->string('instructor', 40)->nullable();
            $table->string('voice', 40)->nullable();
        });

        // Biblioteca de plantillas de temas
        Schema::table('topic_templates', function (Blueprint $table) {
            $table->string('instructor', 40)->nullable();
            $table->string('voice', 40)->nullable();
        });

        // Biblioteca de plantillas de subtemas
        Schema::table('subtopic_templates', function (Blueprint $table) {
            $table->string('instructor', 40)->nullable();
            $table->string('voice', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('topics', function (Blueprint $table) {
            $table->dropColumn(['instructor', 'voice']);
        });

        Schema::table('subtopics', function (Blueprint $table) {
            $table->dropColumn(['instructor', 'voice']);
        });

        Schema::table('topic_templates', function (Blueprint $table) {
            $table->dropColumn(['instructor', 'voice']);
        });

        Schema::table('subtopic_templates', function (Blueprint $table) {
            $table->dropColumn(['instructor', 'voice']);
        });
    }
};
