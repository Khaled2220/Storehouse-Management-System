<?php

namespace App\Services;

use App\Events\StockMovementCreated;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class StockMovementService
{
    public function __construct(private StockMovementAttachmentStorage $attachmentStorage) 
    {
        //
    }

    public function recordMovement(array $data, User $user, ?UploadedFile $attachment = null): StockMovement 
    {
        $type = $data['type'] ?? null;
        $quantityValue = $data['quantity'] ?? null;

        if (! in_array($type, ['in', 'out'], true)) {
            throw ValidationException::withMessages([
                'type' => 'Invalid movement type.',
            ]);
        }

        $validQuantity = is_int($quantityValue) || (is_string($quantityValue) && ctype_digit($quantityValue));

        if (! $validQuantity || (int) $quantityValue <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be a positive whole number.',
            ]);
        }

        $quantity = (int) $quantityValue;
        $supplierId = null;

        if ($type === 'in') {
            $supplierIdValue = $data['supplier_id'] ?? null;

            $validSupplierId = is_int($supplierIdValue) || (is_string($supplierIdValue) && ctype_digit($supplierIdValue));

            if (! $validSupplierId || (int) $supplierIdValue <= 0) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'A valid supplier is required for stock in movements.',
                ]);
            }

            $supplierId = (int) $supplierIdValue;
        }

        $storedAttachment = null;

        try {
            if ($attachment !== null) {
                $storedAttachment = $this->attachmentStorage->store(
                    $attachment->getRealPath(),
                    $attachment->extension()
                );
            }

            $movement = DB::transaction(function () use (
                $data,
                $type,
                $quantity,
                $supplierId,
                $storedAttachment,
                $user
            ) {
                $product = Product::query()
                    ->lockForUpdate()
                    ->findOrFail($data['product_id']);

                if ($supplierId !== null) {
                    Supplier::query()->findOrFail($supplierId);
                }

                if ($type === 'in') {
                    $product->quantity += $quantity;
                } 
                
                else {
                    if ($product->quantity < $quantity) {
                        throw ValidationException::withMessages([
                            'quantity' => 'Insufficient stock quantity.',
                        ]);
                    }

                    $product->quantity -= $quantity;
                }

                $product->save();

                return StockMovement::create([
                    'product_id' => $product->id,
                    'supplier_id' => $supplierId,
                    'type' => $type,
                    'quantity' => $quantity,
                    'movement_date' => $data['movement_date'],
                    'note' => $data['note'] ?? null,
                    'attachment' => $storedAttachment,
                    'created_by' => $user->id,
                ]);
            });
        } 
        
        catch (Throwable $exception) {
            if ($storedAttachment !== null) {
                $this->attachmentStorage->delete($storedAttachment);
            }

            throw $exception;
        }

        $movement->load([
            'product',
            'supplier',
            'creator',
        ]);

        event(new StockMovementCreated($movement));

        return $movement;
    }

    public function updateMovement( StockMovement $movement, array $data, ?UploadedFile $attachment = null): StockMovement 
    {
        $type = $data['type'] ?? null;
        $quantityValue = $data['quantity'] ?? null;

        if (! in_array($type, ['in', 'out'], true)) {
            throw ValidationException::withMessages([
                'type' => 'Invalid movement type.',
            ]);
        }

        $validQuantity = is_int($quantityValue) || (is_string($quantityValue) && ctype_digit($quantityValue));

        if (! $validQuantity || (int) $quantityValue <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be a positive whole number.',
            ]);
        }

        $quantity = (int) $quantityValue;
        $supplierId = null;

        if ($type === 'in') {
            $supplierIdValue = $data['supplier_id'] ?? null;

            $validSupplierId = is_int($supplierIdValue) || (is_string($supplierIdValue) && ctype_digit($supplierIdValue));

            if (! $validSupplierId || (int) $supplierIdValue <= 0) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'A valid supplier is required for stock in movements.',
                ]);
            }

            $supplierId = (int) $supplierIdValue;
        }

        $newAttachment = null;
        $oldAttachment = null;

        try {
            if ($attachment !== null) {
                $newAttachment = $this->attachmentStorage->store(
                    $attachment->getRealPath(),
                    $attachment->extension()
                );
            }

            $updatedMovement = DB::transaction(function () use (
                $movement,
                $data,
                $type,
                $quantity,
                $supplierId,
                $newAttachment,
                &$oldAttachment
            ) {
                $currentMovement = StockMovement::query()
                    ->lockForUpdate()
                    ->findOrFail($movement->id);

                $productIds = collect([
                    (int) $currentMovement->product_id,
                    (int) $data['product_id'],
                ])->unique()->sort()->values();

                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $oldProduct = $products->get(
                    (int) $currentMovement->product_id
                );

                $newProduct = $products->get(
                    (int) $data['product_id']
                );

                if (! $oldProduct || ! $newProduct) {
                    throw ValidationException::withMessages([
                        'product_id' => 'The selected product does not exist.',
                    ]);
                }

                if ($supplierId !== null) {
                    Supplier::query()->findOrFail($supplierId);
                }

                if ($currentMovement->type === 'in') {
                    if ($oldProduct->quantity < $currentMovement->quantity) {
                        throw ValidationException::withMessages([
                            'quantity' => 'This movement cannot be edited because the current stock is insufficient to reverse it.',
                        ]);
                    }

                    $oldProduct->quantity -= $currentMovement->quantity;
                } 
                
                else {
                    $oldProduct->quantity += $currentMovement->quantity;
                }

                if ($type === 'in') {
                    $newProduct->quantity += $quantity;
                } 
                
                else {
                    if ($newProduct->quantity < $quantity) {
                        throw ValidationException::withMessages([
                            'quantity' => 'Insufficient stock quantity.',
                        ]);
                    }

                    $newProduct->quantity -= $quantity;
                }

                $oldProduct->save();

                if ($newProduct->isNot($oldProduct)) {
                    $newProduct->save();
                }

                $oldAttachment = $currentMovement->attachment;

                $currentMovement->update([
                    'product_id' => $newProduct->id,
                    'supplier_id' => $supplierId,
                    'type' => $type,
                    'quantity' => $quantity,
                    'movement_date' => $data['movement_date'],
                    'note' => $data['note'] ?? null,
                    'attachment' => $newAttachment ?? $oldAttachment,
                ]);

                return $currentMovement->load([
                    'product',
                    'supplier',
                    'creator',
                ]);
            });
        } 
        
        catch (Throwable $exception) {
            if ($newAttachment !== null) {
                $this->attachmentStorage->delete($newAttachment);
            }

            throw $exception;
        }

        if ($newAttachment !== null && $oldAttachment !== null) {
            $this->attachmentStorage->delete($oldAttachment);
        }

        return $updatedMovement;
    }

    public function getAllMovements(array $filters = []): LengthAwarePaginator 
    {
        return StockMovement::with([
            'product',
            'supplier',
            'creator',
        ])
            ->when(
                $filters['product_id'] ?? null,
                fn ($query, $productId) => $query->where('product_id', $productId)
            )
            ->when(
                $filters['type'] ?? null,
                fn ($query, $type) => $query->where('type', $type)
            )
            ->when(
                $filters['date_from'] ?? null,
                fn ($query, $date) => $query->whereDate('movement_date', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn ($query, $date) => $query->whereDate('movement_date', '<=', $date)
            )
            ->latest('movement_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();
    }

    public function getProductMovements(int $productId): LengthAwarePaginator 
    {
        return StockMovement::with([
            'supplier',
            'creator',
        ])
            ->where('product_id', $productId)
            ->latest('movement_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();
    }

    public function getMovementFormOptions(): array
    {
        return [
            'products' => Product::query()
                ->orderBy('name')
                ->get(['id', 'name', 'quantity']),

            'suppliers' => Supplier::query()
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }

    public function getMovementEditData(StockMovement $movement): array
    {
        return [
            'movement' => $movement->load([
                'product',
                'supplier',
                'creator',
            ]), ...$this->getMovementFormOptions(),
        ];
    }
}
