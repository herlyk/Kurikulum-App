<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_records', function (Blueprint $table) {
            $table->foreignId('last_admin_edited_by_user_id')
                ->nullable()
                ->after('supervisor2_signed_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('last_admin_edited_at')->nullable()->after('last_admin_edited_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('exam_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('last_admin_edited_by_user_id');
            $table->dropColumn('last_admin_edited_at');
        });
    }
};
