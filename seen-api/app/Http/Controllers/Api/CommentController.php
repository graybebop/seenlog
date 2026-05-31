<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Work;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CommentController extends Controller
{
    public function index(Work $work): JsonResponse
    {
        $comments = $work->comments()
            ->where('is_visible', true)
            ->latest()
            ->get();

        return response()->json($comments);
    }

    public function store(Request $request, Work $work): JsonResponse
    {
        $request->validate([
            'nickname' => 'required|string|max:50',
            'body' => 'required|string|max:1000',
            'visitor_token' => 'required|string|max:255',
        ]);

        $comment = $work->comments()->create([
            'nickname' => $request->nickname,
            'body' => $request->body,
            'visitor_token' => $request->visitor_token,
        ]);

        return response()->json($comment, 201);
    }
}
