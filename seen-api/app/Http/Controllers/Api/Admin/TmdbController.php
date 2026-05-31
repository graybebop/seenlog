<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\TmdbService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TmdbController extends Controller
{
    public function __construct(private TmdbService $tmdb) {}

    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|min:1',
            'type' => 'in:tv,movie',
        ]);

        $results = $this->tmdb->search($request->query, $request->input('type', 'tv'));

        return response()->json($results);
    }
}
