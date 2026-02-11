<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recipe extends Model
{
    protected $fillable = [
        'title',
        'description',
        'category_id',
        'user_id',
        'prep_time_minutes',
        'difficulty',
    ];

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function collections()
    {
        return $this->belongsToMany(Collection::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class)->latest();
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    public function favorites()
    {
        return $this->belongsToMany(User::class, 'recipe_favorites')->withTimestamps();
    }

    public static function listQuery(?int $viewerId = null)
    {
        $query = static::query()
            ->with(['category:id,name', 'author:id,name'])
            ->withAvg('ratings', 'value')
            ->withCount('ratings')
            ->withCount('favorites');

        if ($viewerId) {
            $query->withExists(['favorites as is_favorited_by_me' => function ($inner) use ($viewerId) {
                $inner->where('user_id', $viewerId);
            }]);
        }

        return $query;
    }

    public function toListArray(): array
    {
        return [
            'id' => (int) $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category ? [
                'id' => (int) $this->category->id,
                'name' => $this->category->name,
            ] : null,
            'author' => $this->author ? [
                'id' => (int) $this->author->id,
                'name' => $this->author->name,
            ] : null,
            'avg_rating' => (float) ($this->ratings_avg_value ?? 0),
            'ratings_count' => (int) ($this->ratings_count ?? 0),
            'prep_time_minutes' => $this->prep_time_minutes !== null ? (int) $this->prep_time_minutes : null,
            'difficulty' => $this->difficulty,
            'favorites_count' => (int) ($this->favorites_count ?? 0),
            'is_favorited_by_me' => (bool) ($this->is_favorited_by_me ?? false),
        ];
    }
}
