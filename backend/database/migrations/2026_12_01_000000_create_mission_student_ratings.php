<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mission_student_ratings', function (Blueprint $table): void {
            $table->foreignId('mission_id')->primary()->constrained('missions')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users');
            $table->foreignId('company_id')->constrained('users');
            $table->unsignedTinyInteger('score');
        });

        DB::table('student_ratings')->orderBy('student_id')->orderBy('company_id')->chunk(100, function ($ratings): void {
            foreach ($ratings as $rating) {
                $mission = DB::table('mission_operations as operation')->join('missions as m', 'm.id', '=', 'operation.mission_id')
                    ->where('operation.action', 'student_rated')->where('operation.company_id', $rating->company_id)
                    ->where('m.company_id', $rating->company_id)->where('m.selected_student_id', $rating->student_id)
                    ->whereNotNull('m.completed_at')->orderByDesc('operation.id')->value('m.id');
                if ($mission) {
                    DB::table('mission_student_ratings')->insert([
                        'mission_id' => $mission, 'student_id' => $rating->student_id,
                        'company_id' => $rating->company_id, 'score' => $rating->score,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mission_student_ratings');
    }
};
