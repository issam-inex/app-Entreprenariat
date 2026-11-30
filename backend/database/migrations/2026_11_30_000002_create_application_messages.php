<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_messages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('mission_id');
            $table->unsignedBigInteger('student_id');
            $table->foreignId('sender_id')->constrained('users');
            $table->text('body');
            $table->dateTime('created_at');
            $table->foreign(['mission_id', 'student_id'])->references(['mission_id', 'student_id'])->on('applications')->cascadeOnDelete();
            $table->index(['mission_id', 'student_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_messages');
    }
};
