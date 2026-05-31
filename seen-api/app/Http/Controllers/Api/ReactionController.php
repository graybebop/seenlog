<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reaction;
use App\Models\Work;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ReactionController extends Controller
{
    public function toggle(Request $request, Work $work): JsonResponse
    {
        $request->validate([
            'emoji_type' => 'required|string|in:liked,loved,curious,meh',
            'visitor_token' => 'required|string|max:255',
        ]);

        $existing = Reaction::where([
            'work_id' => $work->id,
            'emoji_type' => $request->emoji_type,
            'visitor_token' => $request->visitor_token,
        ])->first();

        if ($existing) {
            $existing->delete();
            $toggled = false;
        } else {
            Reaction::create([
                'work_id' => $work->id,
                'emoji_type' => $request->emoji_type,
                'visitor_token' => $request->visitor_token,
            ]);
            $toggled = true;
        }

        return response()->json([
            'toggled' => $toggled,
            'counts' => $work->reactionCounts(),
        ]);
    }
}
