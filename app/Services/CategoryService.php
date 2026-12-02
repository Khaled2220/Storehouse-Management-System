<?php

namespace App\Services;

use App\Events\CategoryCreated;
use App\Models\Category;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function getCategoryIndexData(): array
    {
        return ['categories' => Category::all(),];
    }

    public function createCategory(array $data): Category
    {
        $category = Category::create($data);

        event(new CategoryCreated($category));

        return $category;
    }

    public function getCategoryEditData(Category $category): array
    {
        return ['category' => $category,];
    }

    public function getCategoryShowData(Category $category): array
    {
        return ['category' => $category->load('products'),];
    }

    public function updateCategory(Category $category, array $data): Category
    {
        $category->update($data);

        return $category->refresh();
    }

    public function deleteCategory(Category $category): void
    {
        if ($category->products()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Category cannot be deleted because it has linked products.',
        ]);
        }

        $category->delete();
    }
}
