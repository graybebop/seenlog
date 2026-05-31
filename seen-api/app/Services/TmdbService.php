<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TmdbService
{
    private string $apiKey;
    private string $imageBase;
    private string $baseUrl = 'https://api.themoviedb.org/3';

    public function __construct()
    {
        $this->apiKey = config('services.tmdb.key');
        $this->imageBase = config('services.tmdb.image_base_url', 'https://image.tmdb.org/t/p/');
    }

    public function search(string $query, string $type = 'tv'): array
    {
        $endpoint = $type === 'movie' ? '/search/movie' : '/search/tv';

        $response = Http::get($this->baseUrl . $endpoint, [
            'api_key' => $this->apiKey,
            'query' => $query,
            'language' => 'ko-KR',
        ]);

        $results = $response->json('results', []);

        return array_map(fn($item) => $this->formatSearchResult($item, $type), $results);
    }

    public function fetchDetail(int $tmdbId, string $type = 'tv'): array
    {
        return Cache::remember("tmdb_{$type}_{$tmdbId}", 3600, function () use ($tmdbId, $type) {
            $endpoint = $type === 'movie' ? "/movie/{$tmdbId}" : "/tv/{$tmdbId}";

            $response = Http::get($this->baseUrl . $endpoint, [
                'api_key' => $this->apiKey,
                'language' => 'ko-KR',
            ]);

            $data = $response->json();

            // fallback to en-US if Korean data is sparse
            if (empty($data['overview']) || empty($data['name'] ?? $data['title'] ?? '')) {
                $enResponse = Http::get($this->baseUrl . $endpoint, [
                    'api_key' => $this->apiKey,
                    'language' => 'en-US',
                ]);
                $enData = $enResponse->json();
                $data['overview'] = $data['overview'] ?: ($enData['overview'] ?? null);
                $data['name'] = ($data['name'] ?? null) ?: ($enData['name'] ?? $enData['title'] ?? null);
            }

            return $this->formatDetail($data, $type);
        });
    }

    private function formatSearchResult(array $item, string $type): array
    {
        $title = $item['name'] ?? $item['title'] ?? '';
        $originalTitle = $item['original_name'] ?? $item['original_title'] ?? null;
        $date = $item['first_air_date'] ?? $item['release_date'] ?? null;
        $poster = $item['poster_path'] ? $this->imageBase . 'w300' . $item['poster_path'] : null;

        return [
            'tmdb_id' => $item['id'],
            'media_type' => $type,
            'title' => $title,
            'original_title' => $originalTitle,
            'overview' => $item['overview'] ?? null,
            'poster_url' => $poster,
            'first_air_date' => $date,
        ];
    }

    private function formatDetail(array $data, string $type): array
    {
        $title = $data['name'] ?? $data['title'] ?? '';
        $originalTitle = $data['original_name'] ?? $data['original_title'] ?? null;
        $date = $data['first_air_date'] ?? $data['release_date'] ?? null;

        $poster = $data['poster_path']
            ? $this->imageBase . 'w500' . $data['poster_path']
            : null;

        $backdrop = $data['backdrop_path']
            ? $this->imageBase . 'w780' . $data['backdrop_path']
            : null;

        $genres = array_map(
            fn($g) => ['id' => $g['id'], 'name' => $g['name']],
            $data['genres'] ?? []
        );

        return [
            'tmdb_id' => $data['id'],
            'media_type' => $type,
            'title' => $title,
            'original_title' => $originalTitle,
            'overview' => $data['overview'] ?? null,
            'poster_url' => $poster,
            'backdrop_url' => $backdrop,
            'genres' => $genres ?: null,
            'first_air_date' => $date,
            'number_of_seasons' => $data['number_of_seasons'] ?? null,
            'number_of_episodes' => $data['number_of_episodes'] ?? null,
            'status' => $data['status'] ?? null,
        ];
    }
}
