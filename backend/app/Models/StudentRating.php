<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentRating extends Model
{
    public $timestamps = false;

    public static function summary(int $student): array
    {
        $rating = static::where('student_id', $student)->selectRaw('COUNT(*) AS total, AVG(score) AS average')->first();

        return ['count' => (int) $rating->total, 'average' => $rating->average === null ? null : round((float) $rating->average, 1)];
    }
}
