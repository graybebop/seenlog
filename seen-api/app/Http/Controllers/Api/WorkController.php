<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Work;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class WorkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Work::with('review')
            ->whereHas('review', fn($q) => $q->where('is_public', true));

        if ($request->genre) {
            $query->whereJsonContains('genres', ['name' => $request->genre]);
        }

        if ($request->year) {
            $query->whereYear('first_air_date', $request->year);
        }

        if ($request->type) {
            $query->where('media_type', $request->type);
        }

        $works = $query->latest()->paginate(24);

        return response()->json($works);
    }

    public function show(Work $work): JsonResponse
    {
        $work->load('review');

        if (!$work->review || !$work->review->is_public) {
            abort(404);
        }

        return response()->json([
            'work' => $work,
            'reaction_counts' => $work->reactionCounts(),
        ]);
    }
}
