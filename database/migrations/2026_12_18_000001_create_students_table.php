<?php

use App\Models\Student;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();

            foreach (Student::fieldKeys() as $field) {
                if ($field === 'nama') {
                    $table->string($field, 191)->nullable()->index();
                } elseif (in_array($field, ['nipd', 'nisn'], true)) {
                    $table->string($field, 32)->nullable()->unique();
                } else {
                    $table->text($field)->nullable();
                }
            }

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
