<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $page = $request->get('page', 1);
        $perPage = $request->get('per_page', 10);
        $cacheKey = "products_page_{$page}_perpage_{$perPage}";

        $products = Cache::remember($cacheKey, 300, function () use ($perPage) {
            return Product::with('categories')->paginate($perPage);
        });

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data' => $products
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'slug'        => 'required|string|max:255|unique:products,slug',
            'description' => 'nullable|string',
            'price'       => 'required|numeric|min:0',
            'stock'       => 'integer|min:0',
            'sku'         => 'required|string|max:255|unique:products,sku',
            'is_active'   => 'boolean',
            'categories'  => 'array',
            'categories.*'=> 'exists:categories,id',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->storeAs('products', $data['slug'], 'public');
        }

        $product = Product::create($data);

        if ($request->has('categories')) {
            $product->categories()->attach($data['categories']);
        }

        $product->load('categories');

        Cache::flush();

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => $product
        ]);
    }

    public function show(Product $product)
    {
        $cacheKey = 'product_' . $product->id;

        $productCached = Cache::remember($cacheKey, 300, function () use ($product) {
            return $product->load('categories');
        });

        return response()->json([
            'success' => true,
            'message' => 'Product retrieved successfully',
            'data' => $productCached
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'name'        => 'sometimes|required|string|max:255',
            'slug'        => 'sometimes|required|string|max:255|unique:products,slug,' . $product->id,
            'description' => 'sometimes|nullable|string',
            'price'       => 'sometimes|required|numeric|min:0',
            'stock'       => 'sometimes|integer|min:0',
            'sku'         => 'sometimes|required|string|max:255|unique:products,sku,' . $product->id,
            'is_active'   => 'sometimes|boolean',
            'image'       => 'sometimes|nullable|image|mimes:jpeg,png,jpg|max:2048',
            'categories'  => 'array',
            'categories.*'=> 'exists:categories,id'
        ]);

        if ($request->has('name')) {
            $product->name = $request->name;
            $product->slug = Str::slug($request->name, '-');
        }
        if ($request->has('description')) $product->description = $request->description;
        if ($request->has('price')) $product->price = $request->price;
        if ($request->has('stock')) $product->stock = $request->stock;
        if ($request->has('sku')) $product->sku = $request->sku;
        if ($request->has('is_active')) $product->is_active = $request->is_active;

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $product->image = $request->file('image')->storeAs('products', $product->slug, 'public');
        }

        $product->save();

        if ($request->has('categories')) {
            $product->categories()->sync($request->categories);
        }

        $product->load('categories');

        Cache::forget('product_' . $product->id);
        Cache::flush();

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully',
            'data' => $product
        ]);
    }

    public function destroy(Product $product)
    {
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        Cache::forget('product_' . $product->id);
        Cache::flush();

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully',
        ]);
    }

    public function undoDelete(Request $request, Product $product)
    {
        if ($request->user()->hasRole('admin')) {
            $product->restore();
            return response()->json([
                'success' => true,
                'message' => 'Product restored successfully',
            ]);
        }
        return response()->json([
            'success' => false,
            'message' => 'You are not authorized',
        ]);
    }

    public function permanentDelete(Request $request, Product $product)
    {
        if ($request->user()->hasRole('admin')) {
            $product->forceDelete();
            return response()->json([
                'success' => true,
                'message' => 'Product permanently deleted successfully',
            ]);
        }
        return response()->json([
            'success' => false,
            'message' => 'You are not authorized',
        ]);
    }

    public function adminIndex(Request $request)
    {
        if ($request->user()->hasRole('admin')) {
            $products = Product::withTrashed()->paginate(10);
            return response()->json([
                'success' => true,
                'message' => 'Products retrieved successfully',
                'data' => $products
            ]);
        }
        return response()->json([
            'success' => false,
            'message' => 'You are not authorized',
        ]);
    }

    public function filter(Request $request)
    {
        $perPage = $request->get('per_page', 10);

        $products = Product::query()
            ->when($request->price_min, fn($q) =>
                $q->where('price', '>=', $request->price_min))
            ->when($request->price_max, fn($q) =>
                $q->where('price', '<=', $request->price_max))
            ->when($request->q, fn($q) =>
                $q->where(fn($sub) =>
                    $sub->where('name', 'like', "%{$request->q}%")
                        ->orWhere('description', 'like', "%{$request->q}%")
                )
            )
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Products filtered successfully',
            'data' => $products
        ]);
    }
}
