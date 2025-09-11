<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Cache::remember('categories', 300, function () {
            return Category::all();
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Categories retrieved successfully',
            'data' => $categories
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:255',
            'slug'       => 'nullable|string|max:255|unique:categories,slug',
            'description'=> 'nullable|string',
            'parent_id'  => 'nullable|exists:categories,id',
            'is_active'  => 'nullable|boolean',
        ]);

        $slug = Str::slug($request->name, '-');
        $count = Category::where('slug', $slug)->count();
        if ($count > 0) {
            $slug = $slug . '-' . ($count + 1);
        }

        $category = Category::create([
            'name'        => $request->name,
            'slug'        => $slug,
            'description' => $request->description,
            'parent_id'   => $request->parent_id,
            'is_active'   => $request->is_active ?? true,
        ]);

        Cache::forget('categories');

        return response()->json([
            'status' => 'success',
            'message' => 'Category created successfully',
            'data' => $category
        ]);
    }

    public function show(Category $category)
    {
        $categoryCached = Cache::remember('category_'.$category->id, 300, function () use ($category) {
            return $category->load(['parent','children']);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Category retrieved successfully',
            'data' => $categoryCached
        ]);
    }

    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name'       => 'sometimes|required|string|max:255',
            'description'=> 'nullable|string',
            'is_active'  => 'sometimes|boolean',
            'parent_id'  => 'nullable|exists:categories,id',
        ]);

        if ($request->has('name') && $request->name != $category->name) {
            $slug = Str::slug($request->name, '-');
            $count = Category::where('slug', $slug)->where('id', '!=', $category->id)->count();
            if ($count > 0) {
                $slug = $slug . '-' . ($count + 1);
            }
            $category->name = $request->name;
            $category->slug = $slug;
        }

        if ($request->has('parent_id')) {
            $category->parent_id = $request->parent_id;
        }

        if ($request->has('description')) {
            $category->description = $request->description;
        }

        if ($request->has('is_active')) {
            $category->is_active = $request->is_active;
        }

        $category->save();

        Cache::forget('category_'.$category->id);
        Cache::forget('categories');

        return response()->json([
            'status' => 'success',
            'message' => 'Category updated successfully',
            'data' => $category
        ]);
    }

    public function destroy(Category $category)
    {
        foreach ($category->children as $child) {
            $child->parent_id = $category->parent_id;
            $child->save();
        }

        Cache::forget('category_'.$category->id);
        Cache::forget('categories');

        $category->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Category deleted successfully',
        ]);
    }

    public function products(Category $category)
    {
        $category->load('products');
        return response()->json([
            'status' => 'success',
            'message' => 'Products of Category retrieved successfully',
            'data' => $category->products  
        ]);
    }
}
