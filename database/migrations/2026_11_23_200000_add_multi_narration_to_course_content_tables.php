<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['topics', 'subtopics', 'topic_templates', 'subtopic_templates'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->json('instructors')->nullable();
                $table->json('voices')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['topics', 'subtopics', 'topic_templates', 'subtopic_templates'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn(['instructors', 'voices']);
            });
        }
    }
};
