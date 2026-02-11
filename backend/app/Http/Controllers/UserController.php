<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function show(int $id)
    {
        $user = User::findOrFail($id);
        $viewerId = auth('sanctum')->id();

        $stats = User::query()
            ->leftJoin('recipes', 'users.id', '=', 'recipes.user_id')
            ->leftJoin('ratings', 'recipes.id', '=', 'ratings.recipe_id')
            ->where('users.id', $id)
            ->select(
                'users.id',
                DB::raw('COUNT(DISTINCT recipes.id) as recipes_count'),
                DB::raw('COALESCE(AVG(ratings.value), 0) as avg_rating')
            )
            ->groupBy('users.id')
            ->first();

        $followersCount = $user->followers()->count();
        $isFollowing = false;
        if ($viewerId) {
            $isFollowing = $user->followers()->where('follower_id', $viewerId)->exists();
        }

        $recipes = Recipe::listQuery($viewerId)
            ->where('user_id', $id)
            ->orderByDesc('recipes.created_at')
            ->get()
            ->map(function (Recipe $recipe) {
                return $recipe->toListArray();
            });

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'recipes_count' => (int) ($stats->recipes_count ?? 0),
            'average_rating_across_recipes' => (float) ($stats->avg_rating ?? 0),
            'followers_count' => (int) $followersCount,
            'is_following' => (bool) $isFollowing,
            'recipes' => $recipes,
        ]);
    }

    public function follow(int $id)
    {
        $user = User::findOrFail($id);
        $followerId = auth('sanctum')->id();

        if ($followerId === $user->id) {
            return response()->json(['message' => 'You cannot follow yourself.'], 422);
        }

        $user->followers()->syncWithoutDetaching([$followerId]);

        $followersCount = $user->followers()->count();

        return response()->json([
            'is_following' => true,
            'followers_count' => (int) $followersCount,
        ]);
    }

    public function unfollow(int $id)
    {
        $user = User::findOrFail($id);
        $followerId = auth('sanctum')->id();

        if ($followerId === $user->id) {
            return response()->json(['message' => 'You cannot follow yourself.'], 422);
        }

        $user->followers()->detach($followerId);

        $followersCount = $user->followers()->count();

        return response()->json([
            'is_following' => false,
            'followers_count' => (int) $followersCount,
        ]);
    }
}
