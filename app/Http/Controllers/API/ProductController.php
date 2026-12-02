<?php

namespace App\Http\Controllers\API;

use App\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(private ProductService $productService)
    {
        //
    }

    /**
     * Display all products.
     */
    public function index(): JsonResponse
    {
        $products = $this->productService->getProducts();

        return ProductResource::collection($products)
            ->additional([
                'status' => true,
                'message' => 'Products retrieved successfully.',
            ])
            ->response();
    }

    /**
     * Store a new product.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->createProduct(
            $request->validated(),
            $request->file('image'),
            $request->user(),
        );

        return (new ProductResource($product))
            ->additional([
                'status' => true,
                'message' => 'Product created successfully.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified product.
     */
    public function show(Product $product): JsonResponse
    {
        $product = $this->productService->getProductWithRelations($product);

        return (new ProductResource($product))
            ->additional([
                'status' => true,
                'message' => 'Product retrieved successfully.',
            ])
            ->response();
    }

    /**
     * Update the specified product.
     */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $updatedProduct = $this->productService->updateProduct(
            $product,
            $request->validated(),
            $request->file('image'),
        );

        return (new ProductResource($updatedProduct))
            ->additional([
                'status' => true,
                'message' => 'Product updated successfully.',
            ])
            ->response();
    }

    /**
     * Delete the specified product.
     */
    public function destroy(Product $product): JsonResponse
    {
        $deleted = $this->productService->deleteProduct($product);

        if (! $deleted) {
            return response()->json([
                'status' => false,
                'message' => 'Product could not be deleted.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Product deleted successfully.',
        ]);
    }
}
