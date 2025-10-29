<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use App\Exports\BrandExport;
use Maatwebsite\Excel\Facades\Excel;

class BrandController extends Controller
{
    /**
     * Display a listing of the brands.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Inertia\Response
     */
    public function index(Request $request)
    {
        $query = Brand::query();

        // Handle search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Handle status filter
        if ($request->filled('status') && $request->status != 'all') {
            switch ($request->status) {
                case 'active':
                    $query->where('status', true);
                    break;
                case 'inactive':
                    $query->where('status', false);
                    break;
            }
        }

        // Handle sorting
        $sortField = $request->input('sort_field', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortField, $sortOrder);

        $brands = $query->paginate(10)->appends($request->query());

        return Inertia::render('Dashboard/Brands/Index', [
            'brands'    => $brands,
            'filters'   => $request->only(['search', 'status']),
        ]);
    }

    /**
     * Show the form for creating a new brand.
     *
     * @return \Inertia\Response
     */
    public function create()
    {
        return Inertia::render('Dashboard/Brands/Create');
    }

    /**
     * Store a newly created brand in storage.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string'],
            'status'        => ['required', 'boolean'],
            'logo'          => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ]);

        // Generate slug
        $slug           = Str::slug($validated['name']);
        $count          = 1;
        $originalSlug   = $slug;

        // Check if slug exists
        while (Brand::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $count++;
        }

        DB::beginTransaction();

        try {
            // Store the logo
            $logoPath = $request->file('logo')->store('brands', 'public');

            // Create the brand
            Brand::create([
                'name'          => $validated['name'],
                'slug'          => $slug,
                'logo'          => $logoPath,
                'description'   => $validated['description'] ?? null,
                'status'        => $validated['status'],
            ]);

            DB::commit();

            return redirect()->route('dashboard.brands.index')
                ->with('success', 'Brand created successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error creating brand: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified brand.
     *
     * @param  string  $uuid
     * @return \Inertia\Response
     */
    public function show($uuid)
    {
        $brand = Brand::where('uuid', $uuid)->firstOrFail();
        
        // Get products belonging to this brand with pagination
        $products = $brand->products()->with(['category', 'primaryImage'])->paginate(10);

        return Inertia::render('Dashboard/Brands/Show', [
            'brand'     => $brand,
            'products'  => $products,
        ]);
    }

    /**
     * Show the form for editing the specified brand.
     *
     * @param  string  $uuid
     * @return \Inertia\Response
     */
    public function edit($uuid)
    {
        $brand = Brand::where('uuid', $uuid)->firstOrFail();
        
        return Inertia::render('Dashboard/Brands/Edit', [
            'brand' => $brand,
        ]);
    }

    /**
     * Update the specified brand in storage.
     *
     * @param  Request  $request
     * @param  string  $uuid
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $uuid)
    {
        $brand = Brand::where('uuid', $uuid)->firstOrFail();
        
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string'],
            'status'        => ['required', 'boolean'],
            'logo'          => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ]);

        DB::beginTransaction();

        try {
            // Handle logo update if provided
            if ($request->hasFile('logo')) {
                // Delete old logo if exists and not a default logo
                if ($brand->logo && Storage::disk('public')->exists($brand->logo)) {
                    Storage::disk('public')->delete($brand->logo);
                }

                // Store the new logo
                $logoPath = $request->file('logo')->store('brands', 'public');
                $validated['logo'] = $logoPath;
            }

            // Update the brand
            $brand->update($validated);

            DB::commit();

            return redirect()->route('dashboard.brands.index')
                ->with('success', 'Brand updated successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error updating brand: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified brand from storage.
     *
     * @param  string  $uuid
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($uuid)
    {
        $brand = Brand::where('uuid', $uuid)->first();

        if (!$brand) {
            return redirect()->route('dashboard.brands.index')
                ->with('error', 'Brand not found');
        }

        // Check if brand has products
        $productsCount = $brand->products()->count();
        if ($productsCount > 0) {
            return redirect()->back()
                ->with('error', "Cannot delete brand '{$brand->name}' because it has {$productsCount} product(s). Move or delete the products first.");
        }

        DB::beginTransaction();

        try {
            // Delete logo from storage
            if ($brand->logo && Storage::disk('public')->exists($brand->logo)) {
                Storage::disk('public')->delete($brand->logo);
            }

            // Delete the brand
            $brand->delete();

            DB::commit();

            return redirect()->route('dashboard.brands.index')
                ->with('success', "Brand '{$brand->name}' deleted successfully");

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error deleting brand: ' . $e->getMessage());
        }
    }

    /**
     * Export brands to Excel or CSV
     *
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function export(Request $request)
    {
        $format     = $request->format ?? 'xlsx';
        $filename   = 'brands-' . date('Y-m-d') . '.' . $format;

        return Excel::download(new BrandExport, $filename);
    }
}
