<?php

namespace App\Http\Controllers;

use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductImageController extends Controller
{
    /**
     * Display a listing of the product images.
     */
    public function index()
    {
        $images = ProductImage::with('product')->get();
        return response()->json($images);
    }

    /**
     * Store a newly created product image.
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'image' => 'required|image|max:10240',
            'is_primary' => 'sometimes|boolean',
        ]);

        $path = $request->file('image')->store('product_images', 'public');

        $image = ProductImage::create([
            'uuid' => (string) Str::uuid(),
            'product_id' => $request->product_id,
            'image' => $path,
            'is_primary' => $request->get('is_primary', false),
        ]);

        return response()->json($image, 201);
    }

    /**
     * Display the specified product image.
     */
    public function show(string $id)
    {
        $image = ProductImage::with('product')->findOrFail($id);
        return response()->json($image);
    }

    /**
     * Update the specified product image.
     */
    public function update(Request $request, string $id)
    {
        $image = ProductImage::findOrFail($id);

        $request->validate([
            'product_id' => 'sometimes|exists:products,id',
            'image' => 'sometimes|image|max:10240',
            'is_primary' => 'sometimes|boolean',
        ]);

        if ($request->hasFile('image')) {
            // Delete old image
            if ($image->image && Storage::disk('public')->exists($image->image)) {
                Storage::disk('public')->delete($image->image);
            }

            $path = $request->file('image')->store('product_images', 'public');
            $image->image = $path;
        }

        $image->product_id = $request->get('product_id', $image->product_id);
        $image->is_primary = $request->get('is_primary', $image->is_primary);
        $image->save();

        return response()->json($image);
    }

    /**
     * Remove the specified product image (soft delete).
     */
    public function destroy(string $id)
    {
        $image = ProductImage::findOrFail($id);
        $image->delete();

        return response()->json(['message' => 'Product image deleted successfully.']);
    }
}
