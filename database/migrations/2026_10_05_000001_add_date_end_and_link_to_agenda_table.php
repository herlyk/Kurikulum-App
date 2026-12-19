<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('agenda', function (Blueprint $table) {
            $table->date('date_end')->nullable()->after('date');
            $table->string('link', 255)->nullable()->after('attachment');
        });
    }

    public function down(): void
    {
        Schema::table('agenda', function (Blueprint $table) {
            $table->dropColumn(['date_end', 'link']);
        });
    }
};
