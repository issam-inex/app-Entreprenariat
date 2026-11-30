<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('missions', fn (Blueprint $table) => $table->dateTime('archived_at')->nullable());
        Schema::create('mission_operations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('users');
            $table->unsignedBigInteger('mission_id');
            $table->string('mission_title', 180);
            $table->string('action', 40);
            $table->string('actor_role', 16);
            $table->dateTime('created_at');
            $table->index(['company_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mission_operations');
        Schema::table('missions', fn (Blueprint $table) => $table->dropColumn('archived_at'));
    }
};
