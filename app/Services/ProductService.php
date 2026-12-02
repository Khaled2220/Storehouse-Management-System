<?php

namespace App\Services;

use App\Events\ProductCreated;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductService
{
    public function __construct(private ProductImageStorage $imageStorage, private NotificationService $notificationService, private StockMovementService $stockMovementService)
    {
        //
    }

    public function createProduct(array $data, ?UploadedFile $image, User $user): Product
    {
        $categoryIds = $data['categories'] ?? [];

        unset($data['categories']);

        $data['user_id'] = $user->id;

        $this->prepareImage($data, $image);

        $newImage = $data['image'] ?? null;

        try {
            $product = DB::transaction(function () use ($data, $categoryIds) {
                $product = Product::create($data);

                $product->categories()->sync($categoryIds);

                return $product;
            });
        } 

        catch (Throwable $exception) {
            if ($newImage !== null) {
                $this->imageStorage->delete($newImage);
            }

            throw $exception;
        }

        event(new ProductCreated($product));

        return $product->load(['categories', 'user', 'supplier']);
    }

    public function updateProduct(Product $product, array $data, ?UploadedFile $image = null): Product
    {
        $oldImage = $product->image;

        $categoryIds = $data['categories'] ?? [];
        $hasCategories = array_key_exists('categories', $data);

        unset($data['categories']);

        $this->prepareImage($data, $image);

        $newImage = $data['image'] ?? null;

        try {
            $updatedProduct = DB::transaction(function () use (
                $product,
                $data,
                $categoryIds,
                $hasCategories
            ) {
                $product->update($data);

                if ($hasCategories) {
                    $product->categories()->sync($categoryIds);
                }

                return $product->refresh();
            });
        } 
        
        catch (Throwable $exception) {
            if ($newImage !== null) {
                $this->imageStorage->delete($newImage);
            }

            throw $exception;
        }

        if ($image !== null) {
            $this->imageStorage->delete($oldImage);
        }

        return $updatedProduct->load(['categories', 'user', 'supplier']);
    }

    public function deleteProduct(Product $product): void
    {
        if ($product->stockMovements()->exists()) {
            throw ValidationException::withMessages([
                'product' => 'Product cannot be deleted because it has stock movements.',
        ]);
    }

        $image = $product->image;

        $product->delete();

        $this->imageStorage->delete($image);

    }

    public function getProducts(?int $categoryId = null): LengthAwarePaginator
    {
        return Product::with(['categories', 'user', 'supplier'])
            ->when($categoryId !== null, function ($query) use ($categoryId) {
                $query->whereHas('categories', function ($query) use ($categoryId) {
                    $query->where('categories.id', $categoryId);
                });
            })
            ->latest()
            ->paginate(50);
    }

    private function prepareImage(array &$data, ?UploadedFile $image): void
    {
        if ($image === null) {
            unset($data['image']);

            return;
        }

        $data['image'] = $this->imageStorage->store(
            $image->getRealPath(),
            $image->extension()
        );
    }

    public function getCategories(): Collection
    {
        return Category::all();
    }

    public function getSuppliers(): Collection
    {
        return Supplier::orderBy('name')->get();
    }

    public function getProductWithRelations(Product $product): Product
    {
        return $product->load(['categories', 'user', 'supplier']);
    }

    public function getProductIndexData(mixed $categoryId, User $user): array
    {
        $categoryId = filter_var($categoryId, FILTER_VALIDATE_INT);

        return [
            'products' => $this->getProducts($categoryId === false ? null : $categoryId),
            'unreadNotificationsCount' => $this->notificationService->getUnreadCount($user),
        ];
    }

    public function getProductCreateData(User $user): array
    {
        return [
            'categories' => $this->getCategories(),
            'suppliers' => $this->getSuppliers(),
            'unreadNotificationsCount' => $this->notificationService->getUnreadCount($user),
        ];
    }

    public function getProductShowData(Product $product, User $user): array
    {
        $product = $this->getProductWithRelations($product);

        return [
            'product' => $product,
            'movements' => $this->stockMovementService->getProductMovements($product->id),
            'unreadNotificationsCount' => $this->notificationService->getUnreadCount($user),
        ];
    }

    public function getProductEditData(Product $product, User $user): array
    {
        return [
            'product' => $this->getProductWithRelations($product),
            'categories' => $this->getCategories(),
            'suppliers' => $this->getSuppliers(),
            'unreadNotificationsCount' => $this->notificationService->getUnreadCount($user),
        ];
    }
}
