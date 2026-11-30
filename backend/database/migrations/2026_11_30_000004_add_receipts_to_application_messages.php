<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_messages', function (Blueprint $table): void {
            $table->dateTime('read_at')->nullable();
            $table->index(['company_id', 'read_at', 'student_id']);
            $table->index(['student_id', 'read_at', 'company_id']);
        });
    }

    public function down(): void
    {
        Schema::table('application_messages', function (Blueprint $table): void {
            $table->dropIndex(['company_id', 'read_at', 'student_id']);
            $table->dropIndex(['student_id', 'read_at', 'company_id']);
            $table->dropColumn('read_at');
        });
    }
};
