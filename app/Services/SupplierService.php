<?php

namespace App\Services;

use App\Events\SupplierCreated;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupplierService
{
    public function __construct(private SupplierLogoStorage $logoStorage, private NotificationService $notificationService)
    {
        //
    }

    /**
     * Create a supplier and optionally store its logo.
     */
    public function createSupplier(array $data, ?UploadedFile $logo = null): Supplier
    {
        $storedLogo = null;

        try {
            if ($logo !== null) {
                $storedLogo = $this->logoStorage->store(
                    $logo->getRealPath(),
                    $logo->extension(),
                );

                $data['logo'] = $storedLogo;
            }

            $supplier = DB::transaction(function () use ($data) {
                return Supplier::create($data);
            });
        } 
        
        catch (Throwable $exception) {
            if ($storedLogo !== null) {
                $this->logoStorage->delete($storedLogo);
            }

            throw $exception;
        }

        event(new SupplierCreated($supplier));

        return $supplier;
    }

    /**
     * Update a supplier and optionally replace its logo.
     */
    public function updateSupplier(Supplier $supplier, array $data, ?UploadedFile $logo = null): Supplier
    {
        $oldLogo = $supplier->logo;
        $newLogo = null;

        try {
            if ($logo !== null) {
                $newLogo = $this->logoStorage->store(
                    $logo->getRealPath(),
                    $logo->extension(),
                );

                $data['logo'] = $newLogo;
            }

            $updatedSupplier = DB::transaction(function () use (
                $supplier,
                $data
            ) {
                $supplier->update($data);

                return $supplier->refresh();
            });
        }
        
        catch (Throwable $exception) {
            if ($newLogo !== null) {
                $this->logoStorage->delete($newLogo);
            }

            throw $exception;
        }

        if ($newLogo !== null) {
            $this->logoStorage->delete($oldLogo);
        }

        return $updatedSupplier;
    }

    /**
     * Delete a supplier only when it has no products.
     */
    public function deleteSupplier(Supplier $supplier): void
    {
        $logo = DB::transaction(function () use ($supplier) {
            $lockedSupplier = Supplier::query()
                ->lockForUpdate()
                ->findOrFail($supplier->id);

            if ($lockedSupplier->products()->exists()) {
                throw ValidationException::withMessages([
                    'supplier' => 'Cannot delete supplier because it has products.',
                ]);
            }

            $logo = $lockedSupplier->logo;

            $lockedSupplier->delete();

            return $logo ;
        });

        $this->logoStorage->delete($logo);
    }

    public function getAllSuppliers(): LengthAwarePaginator
    {
        return Supplier::withCount('products')
            ->orderBy('name')
            ->paginate(50);
    }

    public function getSupplierById(int $id): Supplier
    {
        return Supplier::with([
            'products.categories',
        ])->findOrFail($id);
    }

    public function getSupplierIndexData(User $user): array
    {
        return [
            'suppliers' => $this->getAllSuppliers(),
            'unreadNotificationsCount' => $this->notificationService->getUnreadCount($user),
        ];
    }

    public function getSupplierCreateData(User $user): array
    {
        return [
            'unreadNotificationsCount' => $this->notificationService->getUnreadCount($user),
        ];
    }

    public function getSupplierShowData(Supplier $supplier, User $user): array
    {
        $supplier = $this->getSupplierById($supplier->id);

        return [
            'supplier' => $supplier,
            'products' => $supplier->products,
            'unreadNotificationsCount' => $this->notificationService->getUnreadCount($user),
        ];
    }

    public function getSupplierEditData(Supplier $supplier, User $user): array
    {
        return [
            'supplier' => $supplier,
            'unreadNotificationsCount' => $this->notificationService->getUnreadCount($user),
        ];
    }
}
