<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Rating;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RecipeController extends Controller
{
    public function index(Request $request)
    {
        $userId = auth('sanctum')->id();
        $perPage = (int) $request->query('per_page', 9);
        $page = (int) $request->query('page', 1);
        $perPage = max(1, min(50, $perPage));
        $page = max(1, $page);

        $query = Recipe::listQuery($userId);

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $query->where(function ($inner) use ($q) {
                $inner->where('title', 'like', '%'.$q.'%')
                    ->orWhere('description', 'like', '%'.$q.'%')
                    ->orWhereHas('author', function ($authorQuery) use ($q) {
                        $authorQuery->where('name', 'like', '%'.$q.'%');
                    });
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->query('category_id'));
        }

        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->query('difficulty'));
        }

        $sort = $request->query('sort', 'newest');
        if ($sort === 'rating') {
            $query->orderByDesc(DB::raw('COALESCE(ratings_avg_value, 0)'));
        } elseif ($sort === 'top') {
            $weight = 0.1;
            $query->orderByRaw('(COALESCE(ratings_avg_value, 0) + (ratings_count * ?)) desc', [$weight]);
        } else {
            $query->orderByDesc('recipes.created_at');
        }

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);
        $paginator->getCollection()->transform(function (Recipe $recipe) {
            return $recipe->toListArray();
        });

        return response()->json($paginator);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'prep_time_minutes' => ['nullable', 'integer', 'min:0'],
            'difficulty' => ['nullable', 'string', Rule::in(['Easy', 'Medium', 'Hard'])],
        ]);

        $recipe = Recipe::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'category_id' => $data['category_id'],
            'user_id' => $request->user()->id,
            'prep_time_minutes' => $data['prep_time_minutes'] ?? 0,
            'difficulty' => $data['difficulty'] ?? null,
        ]);

        return response()->json(['recipe' => $recipe], 201);
    }

    public function show(Request $request, int $id)
    {
        $recipe = Recipe::with(['author:id,name', 'category:id,name'])
            ->withCount('favorites')
            ->findOrFail($id);

        $ratingAgg = Rating::where('recipe_id', $recipe->id)
            ->selectRaw('COALESCE(AVG(value),0) as avg_rating, COUNT(*) as ratings_count')
            ->first();

        $comments = Comment::where('recipe_id', $recipe->id)
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->get(['id', 'user_id', 'recipe_id', 'text', 'created_at']);

        $user = auth('sanctum')->user();
        $myRating = null;
        $isFavorited = false;
        if ($user) {
            $myRating = Rating::where('recipe_id', $recipe->id)
                ->where('user_id', $user->id)
                ->value('value');
            $isFavorited = $recipe->favorites()
                ->where('user_id', $user->id)
                ->exists();
        }

        return response()->json([
            'recipe' => [
                'id' => $recipe->id,
                'title' => $recipe->title,
                'description' => $recipe->description,
                'category' => $recipe->category?->name,
                'author' => $recipe->author?->name,
                'author_id' => $recipe->user_id,
                'avg_rating' => (float) ($ratingAgg->avg_rating ?? 0),
                'ratings_count' => (int) ($ratingAgg->ratings_count ?? 0),
                'my_rating' => $myRating,
                'prep_time_minutes' => $recipe->prep_time_minutes !== null ? (int) $recipe->prep_time_minutes : null,
                'difficulty' => $recipe->difficulty,
                'favorites_count' => (int) ($recipe->favorites_count ?? 0),
                'is_favorited_by_me' => $isFavorited,
            ],
            'comments' => $comments,
        ]);
    }

    public function rate(Request $request, int $id)
    {
        $recipe = Recipe::findOrFail($id);

        $data = $request->validate([
            'value' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        Rating::updateOrCreate(
            ['user_id' => $request->user()->id, 'recipe_id' => $recipe->id],
            ['value' => $data['value']]
        );

        $ratingAgg = Rating::where('recipe_id', $recipe->id)
            ->selectRaw('COALESCE(AVG(value),0) as avg_rating, COUNT(*) as ratings_count')
            ->first();

        return response()->json([
            'avg_rating' => (float) ($ratingAgg->avg_rating ?? 0),
            'ratings_count' => (int) ($ratingAgg->ratings_count ?? 0),
        ]);
    }

    public function comment(Request $request, int $id)
    {
        $recipe = Recipe::findOrFail($id);

        $data = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
        ]);

        $comment = Comment::create([
            'user_id' => $request->user()->id,
            'recipe_id' => $recipe->id,
            'text' => $data['text'],
        ]);

        $comment->load('user:id,name');

        return response()->json(['comment' => $comment], 201);
    }

    public function favorite(Request $request, int $id)
    {
        $recipe = Recipe::findOrFail($id);
        $userId = $request->user()->id;

        $recipe->favorites()->syncWithoutDetaching([$userId]);

        $favoritesCount = $recipe->favorites()->count();

        return response()->json([
            'is_favorited_by_me' => true,
            'favorites_count' => (int) $favoritesCount,
        ]);
    }

    public function unfavorite(Request $request, int $id)
    {
        $recipe = Recipe::findOrFail($id);
        $userId = $request->user()->id;

        $recipe->favorites()->detach($userId);

        $favoritesCount = $recipe->favorites()->count();

        return response()->json([
            'is_favorited_by_me' => false,
            'favorites_count' => (int) $favoritesCount,
        ]);
    }
}
