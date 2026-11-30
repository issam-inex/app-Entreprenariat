<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendApplicationMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ApplicationMessageController extends Controller
{
    public function index(Request $request, int $mission, int $student): JsonResponse
    {
        $filters = $request->validate(['before' => 'sometimes|integer|min:1']);
        $thread = $this->thread($request, $mission, $student);
        $messages = DB::table('application_messages')->where('company_id', $thread['company_id'])->where('student_id', $student)
            ->when(isset($filters['before']), fn ($query) => $query->where('id', '<', $filters['before']))
            ->orderByDesc('id')->limit(51)->get(['id', 'sender_id', 'body', 'created_at', 'read_at', 'attachment_name']);
        $page = $messages->take(50);

        return response()->json([
            'messages' => $page->map(fn ($message) => [
                'id' => $message->id,
                'mine' => (int) $message->sender_id === $request->user()->id,
                'read' => $message->read_at !== null,
                'body' => $message->body,
                'attachment_name' => $message->attachment_name,
                'created_at' => Carbon::parse($message->created_at, 'UTC')->toISOString(),
            ])->values(),
            'before' => $messages->count() > 50 ? $page->last()->id : null,
            'read_only' => $thread['active_mission'] === null,
            'can_send' => $thread['active_mission'] !== null
                && ($request->user()->role === 'company' || $this->companyHasMessaged((int) $thread['company_id'], $student)),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function unread(Request $request): JsonResponse
    {
        $actor = $request->user();
        $company = $actor->role === 'company';
        abort_unless(in_array($actor->role, ['company', 'student'], true) && $actor->hasVerifiedEmail()
            && (! $company || $actor->status === 'verified'), 403);
        $owner = $company ? 'message.company_id' : 'message.student_id';
        $peer = $company ? 'message.student_id' : 'message.company_id';
        $counts = DB::table('application_messages as message')->join('users as employer', 'employer.id', '=', 'message.company_id')
            ->where('employer.status', 'verified')->whereNull('employer.deleted_at')->whereNotNull('employer.email_verified_at')
            ->where($owner, $actor->id)->where('message.sender_id', '!=', $actor->id)
            ->whereNull('message.read_at')
            ->whereExists(function ($query) use ($company): void {
                $query->from('applications as a')->join('missions as m', 'm.id', '=', 'a.mission_id')
                    ->whereColumn('a.student_id', 'message.student_id')->whereColumn('m.company_id', 'message.company_id')
                    ->when($company, fn ($query) => $query->whereNull('m.archived_at'));
            })
            ->groupBy($peer)->selectRaw("$peer as peer_id, COUNT(*) as unread_count")->get();

        return response()->json([
            'total' => (int) $counts->sum('unread_count'),
            'conversations' => $counts->map(fn ($row) => ['peer_id' => (int) $row->peer_id, 'count' => (int) $row->unread_count]),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function markRead(Request $request, int $mission, int $student): JsonResponse
    {
        $input = $request->validate(['through_id' => 'required|integer|min:1']);
        DB::transaction(function () use ($request, $mission, $student, $input): void {
            $thread = $this->thread($request, $mission, $student, lock: true);
            $incoming = DB::table('application_messages')->where('company_id', $thread['company_id'])
                ->where('student_id', $student)->where('sender_id', '!=', $request->user()->id);
            abort_unless((clone $incoming)->where('id', $input['through_id'])->exists(), 404);
            $incoming->whereNull('read_at')->where('id', '<=', $input['through_id'])
                ->update(['read_at' => now('UTC')->toDateTimeString()]);
        });

        return response()->json((object) []);
    }

    public function store(SendApplicationMessage $request, int $mission, int $student): JsonResponse
    {
        $path = null;
        try {
            DB::transaction(function () use ($request, $mission, $student, &$path): void {
                $thread = $this->thread($request, $mission, $student, lock: true);
                abort_if($thread['active_mission'] === null, 409, 'Cette conversation est en lecture seule.');
                abort_if($request->user()->role === 'student' && ! $this->companyHasMessaged((int) $thread['company_id'], $student),
                    403, 'Vous pourrez répondre après le premier message de l’entreprise.');
                $file = $request->file('attachment');
                if ($file) {
                    $path = $file->store('message-attachments', 'local');
                    abort_unless($path, 503, 'Impossible d’enregistrer la pièce jointe.');
                }
                DB::table('application_messages')->insert([
                    'mission_id' => $thread['active_mission'],
                    'company_id' => $thread['company_id'],
                    'student_id' => $student,
                    'sender_id' => $request->user()->id,
                    'body' => $request->validated('body') ?? '',
                    'attachment_path' => $path,
                    'attachment_name' => $file ? Str::limit($file->getClientOriginalName(), 245) : null,
                    'created_at' => now('UTC')->toDateTimeString(),
                ]);
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return response()->json((object) [], 201);
    }

    public function download(Request $request, int $mission, int $student, int $message): StreamedResponse
    {
        $thread = $this->thread($request, $mission, $student);
        $path = DB::table('application_messages')->where('company_id', $thread['company_id'])
            ->where('student_id', $student)->where('id', $message)->value('attachment_path');
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->download($path, 'message-'.$message.'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function companyHasMessaged(int $company, int $student): bool
    {
        return DB::table('application_messages')->where('company_id', $company)
            ->where('student_id', $student)->where('sender_id', $company)->exists();
    }

    private function thread(Request $request, int $mission, int $student, bool $lock = false): array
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

        $activeMission = $record->archived_at === null ? $mission : DB::table('missions as m')
            ->join('applications as a', 'a.mission_id', '=', 'm.id')
            ->where('m.company_id', $companyId)->where('a.student_id', $student)->whereNull('m.archived_at')
            ->orderByDesc('m.id')->when($lock, fn ($query) => $query->lockForUpdate())->value('m.id');

        return ['company_id' => $companyId, 'active_mission' => $activeMission];
    }
}
