<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_messages', fn (Blueprint $table) => $table->foreignId('company_id')->nullable()->constrained('users'));
        DB::table('application_messages')->update([
            'company_id' => DB::table('missions')->select('company_id')->whereColumn('missions.id', 'application_messages.mission_id'),
        ]);
        Schema::table('application_messages', function (Blueprint $table): void {
            $table->dropForeign(['mission_id', 'student_id']);
            $table->foreign('student_id')->references('id')->on('users');
            $table->foreignId('company_id')->nullable(false)->change();
            $table->index(['company_id', 'student_id', 'id']);
        });
    }

    public function down(): void
    {
        if (DB::table('application_messages as message')->whereNotExists(
            fn ($query) => $query->from('applications')->whereColumn('mission_id', 'message.mission_id')
                ->whereColumn('student_id', 'message.student_id')->selectRaw('1')
        )->exists()) {
            throw new RuntimeException('Le retour arrière supprimerait des messages dont la candidature a été retirée.');
        }
        Schema::table('application_messages', function (Blueprint $table): void {
            $table->dropForeign(['student_id']);
            $table->foreign(['mission_id', 'student_id'])->references(['mission_id', 'student_id'])->on('applications')->cascadeOnDelete();
            $table->dropForeign(['company_id']);
            $table->dropIndex(['company_id', 'student_id', 'id']);
            $table->dropColumn('company_id');
        });
    }
};
