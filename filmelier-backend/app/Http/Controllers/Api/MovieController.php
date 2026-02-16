<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use Illuminate\Http\Request;

class MovieController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->input('q');

        if (!$query) {
            return response()->json([], 200);
        }

        $movies = Movie::where('title', 'ILIKE', "%{$query}%")
            ->orderBy('vote_average', 'desc') 
            ->limit(10)
            ->get();

        return response()->json($movies);
    }
}