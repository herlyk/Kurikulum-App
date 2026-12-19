<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('menu_documents', function (Blueprint $table) {
            $table->foreignId('agenda_id')->nullable()->after('menu_id')->constrained('agenda')->nullOnDelete();
        });

        Schema::table('exam_records', function (Blueprint $table) {
            $table->foreignId('agenda_id')->nullable()->after('menu_id')->constrained('agenda')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('exam_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('agenda_id');
        });

        Schema::table('menu_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('agenda_id');
        });
    }
};
