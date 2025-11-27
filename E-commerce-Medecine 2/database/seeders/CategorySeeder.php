<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Prescription Medicines',
                'slug' => 'prescription-medicines',
                'image' => 'categories/prescription-medicines.jpg',
                'status' => true,
                'children' => [
                    ['name' => 'Antibiotics', 'slug' => 'antibiotics'],
                    ['name' => 'Pain Relief', 'slug' => 'pain-relief'],
                    ['name' => 'Cardiovascular', 'slug' => 'cardiovascular'],
                    ['name' => 'Diabetes', 'slug' => 'diabetes'],
                ]
            ],
            [
                'name' => 'Over-the-Counter',
                'slug' => 'over-the-counter',
                'image' => 'categories/over-the-counter.jpg',
                'status' => true,
                'children' => [
                    ['name' => 'Pain & Fever', 'slug' => 'pain-fever'],
                    ['name' => 'Cough & Cold', 'slug' => 'cough-cold'],
                    ['name' => 'Digestive Health', 'slug' => 'digestive-health'],
                    ['name' => 'Allergy Relief', 'slug' => 'allergy-relief'],
                ]
            ],
            [
                'name' => 'Health Supplements',
                'slug' => 'health-supplements',
                'image' => 'categories/health-supplements.jpg',
                'status' => true,
                'children' => [
                    ['name' => 'Vitamins', 'slug' => 'vitamins'],
                    ['name' => 'Minerals', 'slug' => 'minerals'],
                    ['name' => 'Herbal Supplements', 'slug' => 'herbal-supplements'],
                    ['name' => 'Protein Supplements', 'slug' => 'protein-supplements'],
                ]
            ],
            [
                'name' => 'Personal Care',
                'slug' => 'personal-care',
                'image' => 'categories/personal-care.jpg',
                'status' => true,
                'children' => [
                    ['name' => 'Skincare', 'slug' => 'skincare'],
                    ['name' => 'Hair Care', 'slug' => 'hair-care'],
                    ['name' => 'Oral Care', 'slug' => 'oral-care'],
                    ['name' => 'Baby Care', 'slug' => 'baby-care'],
                ]
            ],
            [
                'name' => 'Medical Devices',
                'slug' => 'medical-devices',
                'image' => 'categories/medical-devices.jpg',
                'status' => true,
                'children' => [
                    ['name' => 'Blood Pressure Monitors', 'slug' => 'blood-pressure-monitors'],
                    ['name' => 'Thermometers', 'slug' => 'thermometers'],
                    ['name' => 'First Aid Kits', 'slug' => 'first-aid-kits'],
                    ['name' => 'Mobility Aids', 'slug' => 'mobility-aids'],
                ]
            ],
            [
                'name' => 'Traditional Medicine',
                'slug' => 'traditional-medicine',
                'image' => 'categories/traditional-medicine.jpg',
                'status' => true,
                'children' => [
                    ['name' => 'Herbal Remedies', 'slug' => 'herbal-remedies'],
                    ['name' => 'Ayurvedic', 'slug' => 'ayurvedic'],
                    ['name' => 'Traditional Chinese', 'slug' => 'traditional-chinese'],
                    ['name' => 'Natural Extracts', 'slug' => 'natural-extracts'],
                ]
            ]
        ];

        foreach ($categories as $category) {
            $children = $category['children'] ?? [];
            unset($category['children']);
            $parent = Category::create($category);

            foreach ($children as $child) {
                $child['image']         = 'categories/' . $child['slug'] . '.jpg';
                $child['status']        = true;
                $child['parent_id']     = $parent->id;
                Category::create($child);
            }
        }
    }
}
