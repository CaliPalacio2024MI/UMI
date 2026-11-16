<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topic_templates', function (Blueprint $table) {
            $table->tinyInteger('turtle_voice')->default(2)->after('file_path');
        });

        Schema::table('subtopic_templates', function (Blueprint $table) {
            $table->tinyInteger('turtle_voice')->default(2)->after('file_path');
        });
    }

    public function down(): void
    {
        Schema::table('topic_templates', function (Blueprint $table) {
            $table->dropColumn('turtle_voice');
        });

        Schema::table('subtopic_templates', function (Blueprint $table) {
            $table->dropColumn('turtle_voice');
        });
    }
};