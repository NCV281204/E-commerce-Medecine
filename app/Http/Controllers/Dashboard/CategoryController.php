<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use App\Exports\CategoryExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Log;

class CategoryController extends Controller
{
    /**
     * Display a listing of the categories.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Inertia\Response
     */
    public function index(Request $request)
    {
        $query = Category::with(['parent']);

        // Handle search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Handle parent filter
        if ($request->filled('parent') && $request->parent != 'null') {
            if ($request->parent == 'root') {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $request->parent);
            }
        }

        // Handle status filter
        if ($request->filled('status') && $request->status != 'all') {
            $status = $request->status === 'active';
            $query->where('status', $status);
        }

        // Handle sorting
        $sortField = $request->input('sort_field', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortField, $sortOrder);

        $categories = $query->paginate(10)->appends($request->query());

        // Get parent categories for filter dropdown
        $parentCategories = Category::whereNull('parent_id')->get();

        return Inertia::render('Dashboard/Categories/Index', [
            'categories'        => $categories,
            'filters'           => $request->only(['search', 'parent', 'status']),
            'parentCategories'  => $parentCategories,
        ]);
    }

    /**
     * Show the form for creating a new category.
     *
     * @return \Inertia\Response
     */
    public function create()
    {
        $parentCategories = Category::whereNull('parent_id')->where('status', true)->get();

        return Inertia::render('Dashboard/Categories/Create', [
            'parentCategories' => $parentCategories,
        ]);
    }

    /**
     * Store a newly created category in storage.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'              => 'required|string|max:255',
            'parent_id'         => 'nullable|exists:categories,id',
            'description'       => 'nullable|string',
            'status'            => 'required|boolean',
            'image'             => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        // Generate slug
        $slug           = Str::slug($validated['name']);
        $count          = 1;
        $originalSlug   = $slug;

        // Check if slug exists
        while (Category::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $count++;
        }

        DB::beginTransaction();

        try {
            // Store the image
            $imagePath = $request->file('image')->store('categories', 'public');

            // Create the category
            Category::create([
                'name'          => $validated['name'],
                'slug'          => $slug,
                'parent_id'     => $validated['parent_id'] ?? null,
                'image'         => $imagePath,
                'description'   => $validated['description'] ?? null,
                'status'        => $validated['status'],
            ]);

            DB::commit();

            return redirect()->route('dashboard.categories.index')
                ->with('success', 'Category created successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error creating category: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified category.
     *
     * @param  string  $uuid
     * @return \Inertia\Response
     */
    public function show($uuid)
    {
        $category = Category::where('uuid', $uuid)->firstOrFail();
        $category->load(['parent', 'children']);

        // Get products belonging to this category
        $products = $category->products()->with(['brand', 'primaryImage'])->paginate(10);

        return Inertia::render('Dashboard/Categories/Show', [
            'category' => $category,
            'products' => $products,
        ]);
    }

    /**
     * Show the form for editing the specified category.
     *
     * @param  string  $uuid
     * @return \Inertia\Response
     */
    public function edit($uuid)
    {
        $category = Category::where('uuid', $uuid)->firstOrFail();
        $parentCategories = Category::whereNull('parent_id')->where('status', true)->get();

        return Inertia::render('Dashboard/Categories/Edit', [
            'category'          => $category,
            'parentCategories'  => $parentCategories,
        ]);
    }

    /**
     * Update the specified category in storage.
     *
     * @param  Request  $request
     * @param  string  $uuid
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $uuid)
    {
        $category = Category::where('uuid', $uuid)->firstOrFail();
        
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'parent_id'     => 'nullable|exists:categories,id',
            'description'   => 'nullable|string',
            'status'        => 'required|boolean',
            'image'         => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        // Make sure category is not set as its own parent
        // if ($validated['parent_id'] == $category->id) {
        //     return redirect()->back()
        //         ->withInput()
        //         ->with('error', 'A category cannot be its own parent.');
        // }

        DB::beginTransaction();

        try {
            // Handle image update if provided
            if ($request->hasFile('image')) {
                // Delete old image if exists and not a default image
                if ($category->image && Storage::disk('public')->exists($category->image)) {
                    Storage::disk('public')->delete($category->image);
                }

                // Store the new image
                $imagePath = $request->file('image')->store('categories', 'public');
                $validated['image'] = $imagePath;
            }

            // Regenerate slug if category name has changed
            if ($category->name !== $validated['name']) {
                $slug = Str::slug($validated['name']);
                $count = 1;
                $originalSlug = $slug;

                // Check if slug exists (excluding current category)
                while (Category::where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
                    $slug = $originalSlug . '-' . $count++;
                }

                $validated['slug'] = $slug;
            }

            // Update the category
            $category->update($validated);

            DB::commit();

            return redirect()->route('dashboard.categories.index')
                ->with('success', 'Category updated successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error updating category: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified category from storage.
     *
     * @param  string  $uuid
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($uuid)
    {
        Log::info('CategoryController@destroy called', ['uuid' => $uuid]);
        $category = Category::where('uuid', $uuid)->first();

        if (!$category) {
            Log::error('Category not found', ['uuid' => $uuid]);
            return redirect()->route('dashboard.categories.index')
                ->with('error', 'Category not found');
        }

        Log::info('Category found', ['category' => $category->name, 'id' => $category->id]);

        // Check if category has products
        $productsCount = $category->products()->count();
        if ($productsCount > 0) {
            return redirect()->back()
                ->with('error', "Cannot delete category '{$category->name}' because it has {$productsCount} product(s). Move or delete the products first.");
        }

        // Check if category has children categories
        $childrenCount = $category->children()->count();
        if ($childrenCount > 0) {
            $childrenNames = $category->children()->pluck('name')->join(', ');
            return redirect()->back()
                ->with('error', "Cannot delete category '{$category->name}' because it has {$childrenCount} sub-category(ies): {$childrenNames}. Delete the sub-categories first.");
        }

        DB::beginTransaction();

        try {
            // Delete image from storage
            if ($category->image && Storage::disk('public')->exists($category->image)) {
                Storage::disk('public')->delete($category->image);
            }

            // Delete the category
            $category->delete();

            DB::commit();

            return redirect()->route('dashboard.categories.index')
                ->with('success', "Category '{$category->name}' deleted successfully");

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error deleting category: ' . $e->getMessage());
        }
    }

    /**
     * Export categories to Excel or CSV
     *
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function export(Request $request)
    {
        $format     = $request->format ?? 'xlsx';
        $filename   = 'categories-' . date('Y-m-d') . '.' . $format;

        return Excel::download(new CategoryExport, $filename);
    }
}
