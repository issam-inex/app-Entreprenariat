<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentRating extends Model
{
    protected $table = 'mission_student_ratings';

    protected $primaryKey = 'mission_id';

    public $incrementing = false;

    public $timestamps = false;

    public static function summary(int $student): array
    {
        $rating = static::where('student_id', $student)
            ->selectRaw('COUNT(*) AS total, COUNT(DISTINCT company_id) AS companies, AVG(score) AS average')->first();

        return [
            'count' => (int) $rating->total,
            'company_count' => (int) $rating->companies,
            'average' => $rating->average === null ? null : round((float) $rating->average, 1),
        ];
    }
}
