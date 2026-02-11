<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $weight = 0.1;
        $viewerId = auth('sanctum')->id();

        $topRecipes = Recipe::listQuery($viewerId)
            ->orderByRaw('(COALESCE(ratings_avg_value, 0) + (ratings_count * ?)) desc', [$weight])
            ->limit(10)
            ->get()
            ->map(function (Recipe $recipe) {
                return $recipe->toListArray();
            });

        $topAuthorsQuery = User::query()
            ->leftJoin('recipes', 'users.id', '=', 'recipes.user_id')
            ->leftJoin('ratings', 'recipes.id', '=', 'ratings.recipe_id')
            ->select(
                'users.id',
                'users.name',
                DB::raw('COUNT(DISTINCT recipes.id) as recipes_count'),
                DB::raw('COALESCE(AVG(ratings.value), 0) as avg_rating')
            )
            ->selectSub(
                DB::table('user_follows')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('following_id', 'users.id'),
                'followers_count'
            )
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('recipes_count')
            ->orderByDesc('avg_rating')
            ->limit(10);

        if ($viewerId) {
            $topAuthorsQuery->selectSub(
                DB::table('user_follows')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('following_id', 'users.id')
                    ->where('follower_id', $viewerId),
                'is_following'
            );
        }

        $topAuthors = $topAuthorsQuery
            ->get()
            ->map(function ($author) {
                return [
                    'id' => (int) $author->id,
                    'name' => $author->name,
                    'recipes_count' => (int) $author->recipes_count,
                    'avg_rating' => (float) $author->avg_rating,
                    'followers_count' => (int) ($author->followers_count ?? 0),
                    'is_following' => (bool) ($author->is_following ?? false),
                ];
            });

        $perPage = 9;
        $recipesPaginator = Recipe::listQuery($viewerId)
            ->orderByDesc('recipes.created_at')
            ->paginate($perPage);
        $recipesPaginator->getCollection()->transform(function (Recipe $recipe) {
            return $recipe->toListArray();
        });

        return response()->json([
            'top_recipes' => $topRecipes,
            'top_authors' => $topAuthors,
            'recommended_authors' => $topAuthors->take(6)->values(),
            'recipes' => $recipesPaginator->items(),
            'stats' => [
                'recipes_count' => Recipe::count(),
                'authors_count' => User::count(),
                'ratings_count' => Rating::count(),
            ],
        ]);
    }
}
