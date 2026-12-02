<?php

namespace App\Http\Controllers;

use App\Http\Requests\EditStockMovementRequest;
use App\Http\Requests\IndexStockMovementRequest;
use App\Http\Requests\StoreStockMovementRequest;
use App\Http\Requests\UpdateStockMovementRequest;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function __construct(private StockMovementService $stockMovementService) 
    {
        //
    }

    public function index(IndexStockMovementRequest $request): View
    {
        $filters = $request->validated();

        $movements = $this->stockMovementService->getAllMovements($filters);

        $options = $this->stockMovementService->getMovementFormOptions();

        return view('stock-movements.index')
            ->with('movements', $movements)
            ->with('filters', $filters)
            ->with($options);
    }

    public function store(StoreStockMovementRequest $request): RedirectResponse
    {
        $this->stockMovementService->recordMovement(
            $request->validated(),
            $request->user(),
            $request->file('attachment')
        );

        return back()->with(
            'success',
            'Stock movement recorded successfully.'
        );
    }

    public function edit(EditStockMovementRequest $request, StockMovement $stockMovement): View 
    {
        $options = $this->stockMovementService->getMovementFormOptions();

        return view('stock-movements.edit')
            ->with('movement', $stockMovement->load([
                'product',
                'supplier',
                'creator',
            ]))
            ->with($options);
    }

    public function update(UpdateStockMovementRequest $request, StockMovement $stockMovement): RedirectResponse 
    {
        $this->stockMovementService->updateMovement(
            $stockMovement,
            $request->validated(),
            $request->file('attachment')
        );

        return redirect()
            ->route('stock-movements.index')
            ->with('success', 'Stock movement updated successfully.');
    }
}
