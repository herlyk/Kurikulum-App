<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->string('content_type', 10)->default('link')->after('url');
            $table->string('file_path')->nullable()->after('content_type');
            $table->string('original_name')->nullable()->after('file_path');
        });

        DB::table('menus')->whereNull('url')->update(['content_type' => 'none']);
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn(['content_type', 'file_path', 'original_name']);
        });
    }
};