<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesEngagement;
use App\Http\Controllers\Controller;
use App\Models\Interview;
use App\Models\InterviewNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InterviewController extends Controller
{
    use ResolvesEngagement;

    public function index(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);

        return response()->json([
            'data' => Interview::query()->with('notes')->where('engagement_id', $eng->id)->latest()->get(),
        ]);
    }

    public function store(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'interviewee_name' => ['nullable', 'string', 'max:255'],
            'interviewee_role' => ['nullable', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:120'],
            'interviewed_at' => ['nullable', 'date'],
            'mode' => ['nullable', 'string', 'in:on_site,remote'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $interview = Interview::query()->create([
            ...$data,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'interviewer_id' => $request->user()->id,
            'mode' => $data['mode'] ?? 'on_site',
            'status' => $data['status'] ?? 'scheduled',
        ]);

        return response()->json(['data' => $interview], 201);
    }

    public function addNote(Request $request, string $engagement, string $interview): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);
        $item = Interview::query()->where('engagement_id', $eng->id)->findOrFail($interview);

        $data = $request->validate(['content' => ['required', 'string']]);

        $note = InterviewNote::query()->create([
            'interview_id' => $item->id,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'content' => $data['content'],
            'author_id' => $request->user()->id,
        ]);

        return response()->json(['data' => $note], 201);
    }
}
