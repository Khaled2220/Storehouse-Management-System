<?php

namespace App\Jobs;

use App\Models\StockMovement;
use App\Models\User;
use App\Mail\StockMovementCreatedMail;
use App\Notifications\StockMovementCreatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessStockMovementCreated implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $id)
    {
        //
    }

    public function handle(): void
    {
        $stockMovement = StockMovement::with('product')
            ->findOrFail($this->id);

        User::admins()->each(function (User $user) use ($stockMovement) {
            $user->notify(
                new StockMovementCreatedNotification(
                    (int) $stockMovement->id,
                    $stockMovement->product->name,
                    $stockMovement->type,
                    (int) $stockMovement->quantity
                )
            );
           
            try {
                Mail::to($user->email)->send(
                    new StockMovementCreatedMail(
                        (int) $stockMovement->id,
                        $stockMovement->product->name,
                        $stockMovement->type,
                        (int) $stockMovement->quantity,
                        $stockMovement->movement_date->format('Y-m-d')
                    )
                );
            } 
            
            catch (Throwable $exception) {
                Log::error('Stock movement creation email could not be sent.', [
                    'user_id' => $user->id,
                    'stock_movement_id' => $stockMovement->id,
                    'error' => $exception->getMessage(),
                ]);
            }

        });
    }
}
