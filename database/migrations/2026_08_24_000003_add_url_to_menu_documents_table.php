<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('menu_documents', function (Blueprint $table) {
            $table->enum('content_type', ['file', 'link'])->default('file')->after('title');
            $table->string('file_path')->nullable()->change();
            $table->string('original_name')->nullable()->change();
            $table->string('url', 500)->nullable()->after('original_name');
        });
    }

    public function down(): void
    {
        Schema::table('menu_documents', function (Blueprint $table) {
            $table->dropColumn(['content_type', 'url']);
            $table->string('file_path')->nullable(false)->change();
            $table->string('original_name')->nullable(false)->change();
        });
    }
};