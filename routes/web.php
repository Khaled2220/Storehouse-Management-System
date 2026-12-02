<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:5,1')
    ->name('register.store');

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login.store');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    Route::resource('products', ProductController::class)
        ->middlewareFor('create', 'can:create,'.Product::class)
        ->middlewareFor('edit', 'can:update,product')
        ->middlewareFor('destroy', 'can:delete,product');

    Route::resource('categories', CategoryController::class)
        ->middlewareFor('create', 'can:create,'.Category::class)
        ->middlewareFor('edit', 'can:update,category')
        ->middlewareFor('destroy', 'can:delete,category');

    Route::resource('users', UserController::class)
        ->middlewareFor('index', 'can:viewAny,'.User::class)
        ->middlewareFor('create', 'can:create,'.User::class)
        ->middlewareFor('show', 'can:view,user')
        ->middlewareFor('edit', 'can:update,user')
        ->middlewareFor('destroy', 'can:delete,user');

    Route::get('/notifications', [NotificationController::class, 'index',
    ])->name('notifications.index');

    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead',
    ])->name('notifications.read');

    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy',
    ])->name('notifications.destroy');

    Route::resource('suppliers', SupplierController::class)
        ->middlewareFor('create', 'can:create,'.Supplier::class)
        ->middlewareFor('edit', 'can:update,supplier')
        ->middlewareFor('destroy', 'can:delete,supplier');

    Route::get('/stock-movements', [StockMovementController::class, 'index'])
        ->name('stock-movements.index');

    Route::post('/stock-movements', [StockMovementController::class, 'store'])
        ->name('stock-movements.store');

    Route::get('/stock-movements/{stockMovement}/edit', [StockMovementController::class, 'edit'])
        ->name('stock-movements.edit');
    
    Route::put('/stock-movements/{stockMovement}', [StockMovementController::class, 'update'])
        ->name('stock-movements.update');
    

    Route::get('/profile', [ProfileController::class, 'index'])
        ->name('profile');

    Route::get('/profile/edit', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});
