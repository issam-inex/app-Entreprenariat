<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_ratings', function (Blueprint $table): void {
            $table->foreignId('student_id')->constrained('users');
            $table->foreignId('company_id')->constrained('users');
            $table->unsignedTinyInteger('score');
            $table->primary(['student_id', 'company_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_ratings');
    }
};
