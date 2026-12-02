<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private ProductService $productService)
    {
        //
    }

    /**
     * Display all products.
     */
    public function index(Request $request): View
    {
        return view('products.index', $this->productService->getProductIndexData(
                $request->input('category_id'),
                $request->user()
            )
        );
    }

    /**
     * Show create product page.
     */
    public function create(Request $request): View
    {
        return view('products.create', $this->productService->getProductCreateData($request->user()));
    }

    /**
     * Store a new product.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->productService->createProduct($request->validated(), $request->file('image'), $request->user());

        return redirect()->route('products.index')
            ->with('success', 'Product Added Successfully');
    }

    /**
     * Display a specific product.
     */
    public function show(Request $request, Product $product): View
    {
        return view('products.show', $this->productService->getProductShowData($product, $request->user()));
    }

    /**
     * Show edit product page.
     */
    public function edit(Request $request, Product $product): View
    {
        return view('products.edit', $this->productService->getProductEditData($product, $request->user()));
    }

    /**
     * Update an existing product.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->productService->updateProduct($product, $request->validated(), $request->file('image'));

        return redirect()->route('products.index')
            ->with('success', 'Product Updated Successfully');
    }

    /**
     * Delete a product.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $deleted = $this->productService->deleteProduct($product);

        if (! $deleted) {
            return redirect()->route('products.index')
                ->with('error', 'Product Could Not be Deleted');
        }

        return redirect()->route('products.index')
            ->with('success', 'Product Deleted Successfully');
    }
}
