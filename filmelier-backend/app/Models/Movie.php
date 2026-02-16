<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Movie extends Model
{
    public $incrementing = false;
    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'title',
        'genre_ids',
        'overview',
        'poster_path',
        'vote_average',
        'release_date'
    ];

    protected $casts = [
        'genre_ids' => 'array',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_movie_library')
                    ->withPivot('comment')
                    ->withTimestamps();
    }
}
