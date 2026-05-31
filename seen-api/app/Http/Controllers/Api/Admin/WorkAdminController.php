<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Work;
use App\Services\TmdbService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class WorkAdminController extends Controller
{
    public function __construct(private TmdbService $tmdb) {}

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'tmdb_id' => 'required|integer',
            'media_type' => 'required|in:tv,movie',
        ]);

        if (Work::where('tmdb_id', $request->tmdb_id)->exists()) {
            return response()->json(['message' => '이미 등록된 작품입니다.'], 409);
        }

        $data = $this->tmdb->fetchDetail($request->tmdb_id, $request->media_type);
        $work = Work::create($data);

        return response()->json($work, 201);
    }

    public function upsertReview(Request $request, Work $work): JsonResponse
    {
        $request->validate([
            'rating' => 'nullable|integer|min:1|max:10',
            'comment' => 'nullable|string',
            'watched_at' => 'nullable|date',
            'is_public' => 'boolean',
        ]);

        $review = $work->review()->updateOrCreate(
            ['work_id' => $work->id],
            $request->only(['rating', 'comment', 'watched_at', 'is_public'])
        );

        return response()->json($review);
    }

    public function index(): JsonResponse
    {
        $works = Work::with('review')->latest()->paginate(50);

        return response()->json($works);
    }

    public function destroy(Work $work): JsonResponse
    {
        $work->delete();

        return response()->json(null, 204);
    }
}
