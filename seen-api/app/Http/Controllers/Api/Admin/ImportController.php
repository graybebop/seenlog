<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\TmdbService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ImportController extends Controller
{
    public function __construct(private TmdbService $tmdb) {}

    public function netflix(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt',
        ]);

        $path = $request->file('file')->getRealPath();
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        // skip header row
        array_shift($lines);

        $seriesMap = [];
        foreach ($lines as $line) {
            $cols = str_getcsv($line);
            $rawTitle = trim($cols[0] ?? '');
            if (!$rawTitle) {
                continue;
            }

            // extract series name before first colon
            $seriesName = strpos($rawTitle, ':') !== false
                ? trim(explode(':', $rawTitle)[0])
                : $rawTitle;

            $seriesMap[$seriesName] = true;
        }

        $candidates = [];
        foreach (array_keys($seriesMap) as $name) {
            $results = $this->tmdb->search($name, 'tv');
            $candidates[] = [
                'query' => $name,
                'results' => array_slice($results, 0, 3),
            ];
        }

        return response()->json(['candidates' => $candidates]);
    }
}
