<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Define the new category slugs
        $newCategorySlugs = [
            'maternity-team',
            'gyneoco-team',
            'general-medicine-team',
            'specialty-medicine-team',
            'pediatric-team'
        ];

        // Deactivate old categories that are not in the new list
        $oldCategories = Category::whereNull('parent_id')
            ->whereNotIn('slug', $newCategorySlugs)
            ->get();
        
        foreach ($oldCategories as $oldCategory) {
            // Deactivate the category so it doesn't show in navigation
            $oldCategory->update(['status' => false]);
            
            // Also deactivate children
            $oldCategory->children()->update(['status' => false]);
            
            // Only delete if no products are associated (safe cleanup)
            if ($oldCategory->products()->count() === 0) {
                // Delete children first
                $oldCategory->children()->delete();
                // Then delete the parent
                $oldCategory->delete();
            }
        }

        $categories = [
            [
                'name' => 'Maternity Team',
                'slug' => 'maternity-team',
                'image' => 'categories/maternity-team.jpg',
                'status' => true,
                'children' => []
            ],
            [
                'name' => 'Gyneoco Team',
                'slug' => 'gyneoco-team',
                'image' => 'categories/gyneoco-team.jpg',
                'status' => true,
                'children' => []
            ],
            [
                'name' => 'General Medicine Team',
                'slug' => 'general-medicine-team',
                'image' => 'categories/general-medicine-team.jpg',
                'status' => true,
                'children' => []
            ],
            [
                'name' => 'Specialty Medicine Team',
                'slug' => 'specialty-medicine-team',
                'image' => 'categories/specialty-medicine-team.jpg',
                'status' => true,
                'children' => []
            ],
            [
                'name' => 'Pediatric Team',
                'slug' => 'pediatric-team',
                'image' => 'categories/pediatric-team.jpg',
                'status' => true,
                'children' => []
            ]
        ];

        foreach ($categories as $category) {
            $children = $category['children'] ?? [];
            unset($category['children']);
            $parent = Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );

            foreach ($children as $child) {
                $child['image']         = 'categories/' . $child['slug'] . '.jpg';
                $child['status']        = true;
                $child['parent_id']     = $parent->id;
                Category::updateOrCreate(
                    ['slug' => $child['slug'], 'parent_id' => $parent->id],
                    $child
                );
            }
        }
    }
}
