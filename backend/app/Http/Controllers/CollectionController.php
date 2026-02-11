<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Recipe;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    public function index(Request $request)
    {
        $query = Collection::query()->with(['recipes:id,title']);

        if (!$request->user()->isAdmin()) {
            $query->where('user_id', $request->user()->id);
        }

        $collections = $query->orderBy('created_at', 'desc')->get(['id','name','user_id','created_at']);

        return response()->json(['collections' => $collections]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:255'],
        ]);

        $collection = Collection::create([
            'name' => $data['name'],
            'user_id' => $request->user()->id,
        ]);

        return response()->json(['collection' => $collection], 201);
    }

    public function addRecipe(Request $request, int $id)
    {
        $collection = Collection::findOrFail($id);
        $this->authorize('update', $collection);

        $data = $request->validate([
            'recipe_id' => ['required','integer','exists:recipes,id'],
        ]);

        $collection->recipes()->syncWithoutDetaching([$data['recipe_id']]);

        return response()->json(['message' => 'Recipe added']);
    }

    public function removeRecipe(Request $request, int $id, int $recipeId)
    {
        $collection = Collection::findOrFail($id);
        $this->authorize('update', $collection);

        $collection->recipes()->detach($recipeId);

        return response()->json(['message' => 'Recipe removed']);
    }
}
