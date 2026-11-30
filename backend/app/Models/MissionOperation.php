<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MissionOperation extends Model
{
    public $timestamps = false;

    public static function record(Mission $mission, string $action, User $actor): void
    {
        static::query()->insert([
            'company_id' => $mission->company_id,
            'mission_id' => $mission->id,
            'mission_title' => $mission->title,
            'action' => $action,
            'actor_role' => $actor->role,
            'created_at' => now('UTC')->toDateTimeString(),
        ]);
    }
}
