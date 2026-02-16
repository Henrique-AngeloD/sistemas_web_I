<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RecommendationController extends Controller
{
    public function generate(Request $request)
    {
        $genreIds = $request->genre_ids ?? [];
        $excludeIds = $request->exclude_tmdb_ids ?? [];
        $releaseYears = $request->release_years ?? [];

        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        $watchedMovieIds = $user ? $user->libraryMovies()->pluck('movies.id')->toArray() : [];
        $ignoreList = array_merge($excludeIds, $watchedMovieIds);
        $genreList = !empty($genreIds) ? implode(',', array_map('intval', $genreIds)) : '0';

        $targetDecade = null;
        $validYears = array_filter($releaseYears, fn($year) => is_numeric($year) && $year > 0);
        if (count($validYears) >= 2) {
            $decades = array_map(function ($year) {
                return (int) (floor((int)$year / 10) * 10);
            }, $validYears);
            $counts = array_count_values($decades); 
            foreach ($counts as $decade => $count) {
                if ($count >= 2) {
                $targetDecade = $decade;
                break;
                }
            }
        }

        $recommendations = Movie::select('movies.*')
            ->selectRaw("(
                SELECT count(*) 
                FROM jsonb_array_elements_text(movies.genre_ids) as elem 
                WHERE elem::int IN ($genreList)
            ) as relevance_score")
            ->when($targetDecade, function($query) use ($targetDecade) {
                $start = "$targetDecade-01-01";
                $end = ($targetDecade + 9) . "-12-31";
                return $query->selectRaw("(release_date BETWEEN ? AND ?) as same_decade_bonus", [$start, $end]);
            }, function($query) {
                return $query->selectRaw("0 as same_decade_bonus");
            })
            ->where(function ($query) use ($genreIds) {
                foreach ($genreIds as $id) {
                    $query->orWhereJsonContains('movies.genre_ids', (int)$id);
                }
            })
            ->when(!empty($ignoreList), function ($query) use ($ignoreList) {
                return $query->whereNotIn('movies.id', $ignoreList);
            })
            ->where('vote_average', '>=', 6.0)
            ->orderByDesc('same_decade_bonus')
            ->orderByDesc('relevance_score')
            //->orderByDesc('vote_average')
            ->inRandomOrder()
            ->limit(3)
            ->get();

        return response()->json([
            'based_on' => $request->titles ?? [],
            'recommendations' => $recommendations
        ]);
    }
}