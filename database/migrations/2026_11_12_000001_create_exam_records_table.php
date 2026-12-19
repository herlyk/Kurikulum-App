<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->string('content_type', 20)->default('link')->change();
        });

        Schema::create('exam_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->date('exam_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('room', 100);
            $table->unsignedInteger('expected_participants');
            $table->unsignedInteger('present_count');
            $table->unsignedInteger('absent_count');
            $table->text('absent_names')->nullable();
            $table->text('test_notes')->nullable();
            $table->foreignId('supervisor1_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('supervisor1_name', 100);
            $table->string('supervisor1_nip', 20);
            $table->string('supervisor1_signature_path')->nullable();
            $table->foreignId('supervisor2_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('supervisor2_name', 100);
            $table->string('supervisor2_nip', 20);
            $table->string('supervisor2_signature_path')->nullable();
            $table->timestamp('supervisor2_signed_at')->nullable();
            $table->timestamps();

            $table->index(['menu_id', 'exam_date']);
            $table->index(['supervisor2_user_id', 'supervisor2_signed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_records');
        DB::table('menus')->where('content_type', 'exam_minutes')->update([
            'content_type' => 'none',
            'url' => null,
        ]);
        Schema::table('menus', function (Blueprint $table) {
            $table->string('content_type', 10)->default('link')->change();
        });
    }
};
