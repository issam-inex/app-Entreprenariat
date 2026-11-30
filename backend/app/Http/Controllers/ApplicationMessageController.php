<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendApplicationMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ApplicationMessageController extends Controller
{
    public function index(Request $request, int $mission, int $student): JsonResponse
    {
        $filters = $request->validate(['before' => 'sometimes|integer|min:1']);
        $thread = $this->thread($request, $mission, $student);
        $messages = DB::table('application_messages')->where('mission_id', $mission)->where('student_id', $student)
            ->when(isset($filters['before']), fn ($query) => $query->where('id', '<', $filters['before']))
            ->orderByDesc('id')->limit(51)->get(['id', 'sender_id', 'body', 'created_at']);
        $page = $messages->take(50);

        return response()->json([
            'messages' => $page->map(fn ($message) => [
                'id' => $message->id,
                'mine' => (int) $message->sender_id === $request->user()->id,
                'body' => $message->body,
                'created_at' => Carbon::parse($message->created_at, 'UTC')->toISOString(),
            ])->values(),
            'before' => $messages->count() > 50 ? $page->last()->id : null,
            'read_only' => $thread->archived_at !== null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(SendApplicationMessage $request, int $mission, int $student): JsonResponse
    {
        DB::transaction(function () use ($request, $mission, $student): void {
            $thread = $this->thread($request, $mission, $student, lock: true);
            abort_if($thread->archived_at !== null, 409, 'Cette conversation est en lecture seule.');
            DB::table('application_messages')->insert([
                'mission_id' => $mission,
                'student_id' => $student,
                'sender_id' => $request->user()->id,
                'body' => $request->validated('body'),
                'created_at' => now('UTC')->toDateTimeString(),
            ]);
        });

        return response()->json((object) [], 201);
    }

    private function thread(Request $request, int $mission, int $student, bool $lock = false): object
    {
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['company', 'student'], true) && $actor->hasVerifiedEmail(), 403);
        $companyId = DB::table('missions')->where('id', $mission)->value('company_id');
        abort_unless($companyId && ($actor->role === 'company' ? $actor->id === (int) $companyId : $actor->id === $student), 404);
        $company = DB::table('users')->where('id', $companyId)->where('role', 'company')
            ->where('status', 'verified')->whereNull('deleted_at')->whereNotNull('email_verified_at')
            ->when($lock, fn ($query) => $query->lockForUpdate())->first(['id']);
        abort_unless($company, 403, 'Cette entreprise ne peut pas accéder à la messagerie.');
        $record = DB::table('missions')->where('id', $mission)->where('company_id', $companyId)
            ->when($lock, fn ($query) => $query->lockForUpdate())->first(['archived_at']);
        abort_unless($record && DB::table('applications')->where('mission_id', $mission)->where('student_id', $student)->exists(), 404);

        return $record;
    }
}
