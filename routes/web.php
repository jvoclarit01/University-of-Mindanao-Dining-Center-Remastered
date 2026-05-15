<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthorizationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\ProductAuditLogController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\KitchenProductionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\POSController;

use App\Http\Controllers\ExportController;

// Login Route
Route::get('/', function () {return view('login');})->name('login');
Route::post('/login', [AuthorizationController::class, 'login'])->name('login.submit')->middleware('throttle:5,2');

// Logout — POST only, CSRF-protected, fully invalidates the session.
// Ref: UMDC-ISP-2026-02 §4.10.d.4 (real logout) | UMDC-AUDIT-2026-02 F-02 / RISK-012.
Route::post('/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
})->middleware('auth')->name('logout');

// Password change — authenticated self-service. No anonymous reset by design
// for shared POS terminals (UMDC-ISP-2026-02 §4.10.f, audit recommendation).
Route::middleware('auth')->group(function () {
    Route::get('/password/change',  [\App\Http\Controllers\PasswordController::class, 'edit'])->name('password.edit');
    Route::post('/password/change', [\App\Http\Controllers\PasswordController::class, 'update'])->name('password.update');
});

// Main dashboard route — redirect to role-specific page
Route::get('/main', function () {
    $role = auth()->user()->role;
    return match ($role) {
        'cashier'           => redirect()->route('pos'),
        'kitchen_manager'   => redirect()->route('kp'),
        'inventory_manager' => redirect()->route('im'),
        default             => redirect()->route('reports.dashboard'),
    };
})->middleware('auth');

// ============================================================================
// Per UMDC-ISP-2026-02 §4.11.1 (write-endpoint throttling, RISK-003):
//   - 'throttle:writes' caps a user to 60 state-changing calls per minute
//     (defined in AppServiceProvider). Applied at the group level — GETs in
//     the same group share the bucket but 60/min is far above any UI's
//     natural read pace, so reads are not impacted in practice.
//   - 'throttle:mutations.sensitive' (10/min) is layered on the highest-risk
//     individual routes called out in §4.3.b: price edits, product/ingredient
//     deletion, and manual stock-out.
// ============================================================================

// === Kitchen Production Routes (Admin + Kitchen Manager) ===
Route::middleware(['auth', 'role:admin,kitchen_manager', 'throttle:writes'])->group(function () {
    Route::get('/kitchenproduction', [KitchenProductionController::class, 'index'])->name('kp');
    Route::post('/kitchen/start-production', [KitchenProductionController::class, 'startProduction'])->name('kitchen.startProduction');
    Route::patch('/kitchen/update-status/{id}', [KitchenProductionController::class, 'updateStatus'])->name('kitchen.updateStatus');
    Route::get('/kitchen/recipes/{product}', [KitchenProductionController::class, 'getRecipes'])->name('kitchen.getRecipes');
    Route::get('/kitchenproductionlogs', [KitchenProductionController::class, 'logs'])->name('kitchen.logs');
    Route::post('/kitchen/start-shift', [KitchenProductionController::class, 'startShift'])->name('kitchen.startShift');
    Route::post('/kitchen/end-shift', [KitchenProductionController::class, 'endShift'])->name('kitchen.endShift');
    Route::delete('/kitchen/cancel/{id}', [KitchenProductionController::class, 'cancelProduction'])->name('kitchen.cancel');
});

// === Recipe Management (Admin only) ===
Route::middleware(['auth', 'role:admin', 'throttle:writes'])->group(function () {
    Route::post('/recipes', [RecipeController::class, 'store'])->name('recipes.store');
    Route::put('/recipes/{recipe}', [RecipeController::class, 'update'])->name('recipes.update');
    Route::delete('/recipes/{recipe}', [RecipeController::class, 'destroy'])->name('recipes.destroy');
});
// Read-only recipe + ingredient catalog: restricted per RBAC matrix
// (UMDC-ISP-2026-02 §4.10.c). Cashier role must NOT reach these.
Route::middleware(['auth', 'role:admin,inventory_manager,kitchen_manager'])->group(function () {
    Route::get('/recipes/{product}', [RecipeController::class, 'show'])->name('recipes.show');
    Route::get('/ingredients/all', function () {
        return \App\Models\Ingredient::select('id', 'name', 'unit')->get();
    })->name('ingredients.all');
});

// === Analysis and Reporting (Admin only) ===
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/reports/dashboard', [ReportController::class, 'dashboard'])->name('reports.dashboard');
    Route::get('/reports/cost-variance', [ReportController::class, 'costVariance'])->name('reports.cost-variance');
    Route::get('/reports/yield-forecasting', [ReportController::class, 'yieldForecasting'])->name('reports.yield');
    Route::get('/reports/end-of-day', [ReportController::class, 'endOfDay'])->name('reports.end-of-day');
});
Route::get('/analysisandreporting', function () {return redirect()->route('reports.dashboard');})->name('ar')->middleware(['auth', 'role:admin']);

// === Point of Sales Routes (Admin + Cashier) ===
Route::middleware(['auth', 'role:admin,cashier', 'throttle:writes'])->group(function () {
    Route::get('/pointofsales', [POSController::class, 'index'])->name('pos');
    Route::post('/pos/checkout', [POSController::class, 'checkout'])->name('pos.checkout');
    Route::get('/transactionhistory', [POSController::class, 'history'])->name('POShistory');
});

// === Inventory Management (Admin + Inventory Manager) ===
Route::middleware(['auth', 'role:admin,inventory_manager', 'throttle:writes'])->group(function () {
    Route::get('/stockhistory', [IngredientController::class, 'auditLog'])->name('stock-history');
    Route::get('/inventorymanagement', [IngredientController::class, 'index'])->name('im');
    Route::post('/ingredients', [IngredientController::class, 'store'])->name('ingredients.store');
    Route::put('/ingredients/{ingredient}', [IngredientController::class, 'update'])->name('ingredients.update');
    Route::post('/ingredients/stock-in', [IngredientController::class, 'stockIn'])->name('ingredients.stockIn');
    Route::post('/ingredients/stock-out', [IngredientController::class, 'stockOut'])
        ->middleware('throttle:mutations.sensitive')
        ->name('ingredients.stockOut');
    Route::get('/ingredient-history', [IngredientController::class, 'ingredientHistory'])->name('ingredient-history');
    Route::post('/products/stock-in', [IngredientController::class, 'stockInProduct'])->name('products.stockIn');
});

// Delete ingredients — Admin only (sensitive mutation)
Route::delete('/ingredients/{ingredients}', [IngredientController::class, 'destroy'])
    ->middleware(['auth', 'role:admin', 'throttle:writes', 'throttle:mutations.sensitive'])
    ->name('ingredients.destroy');

// Stock Reconciliation (Admin only)
Route::get('/ingredients/reconcile', [IngredientController::class, 'reconcile'])->name('ingredients.reconcile')->middleware(['auth', 'role:admin']);

// === Menu & Pricing Routes (Admin) ===
Route::middleware(['auth', 'role:admin', 'throttle:writes'])->group(function () {
    Route::get('/menuandpricing', [ProductController::class, 'index'])->name('mp');
    Route::get('/menuandpricing/{product}/edit', [ProductController::class, 'edit'])->name('editMP');
    // Price modifications and product deletion are §4.3.b sensitive mutations.
    Route::put('/products/{product}', [ProductController::class, 'update'])
        ->middleware('throttle:mutations.sensitive')
        ->name('products.update');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::post('/products/{product}/waste', [ProductController::class, 'waste'])->name('products.waste');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])
        ->middleware('throttle:mutations.sensitive')
        ->name('products.destroy');
    Route::get('/pricinghistory', [ProductAuditLogController::class, 'index'])->name('pricing-history');
    Route::get('/wastelogs', [ProductAuditLogController::class, 'wasteLogs'])->name('waste.logs');
});

// === Export Routes — RBAC mirrors the source view's role gate ===
// Each export must inherit the role policy of the in-app view it shadows,
// otherwise a lower-privilege session can exfiltrate restricted data via
// the export endpoint (audit finding 2026-05-15-V1, broken access control).
Route::middleware('auth')->prefix('export')->group(function () {
    // Admin-only reports (CVAM + pricing + waste).
    Route::middleware('role:admin')->group(function () {
        Route::get('/pricing-history',   [ExportController::class, 'pricingHistory'])->name('export.pricing-history');
        Route::get('/waste-logs',        [ExportController::class, 'wasteLogs'])->name('export.waste-logs');
        Route::get('/cost-variance',     [ExportController::class, 'costVariance'])->name('export.cost-variance');
        Route::get('/yield-forecasting', [ExportController::class, 'yieldForecasting'])->name('export.yield-forecasting');
    });

    // Inventory scope (ISMS).
    Route::middleware('role:admin,inventory_manager')->group(function () {
        Route::get('/stock-history',      [ExportController::class, 'stockHistory'])->name('export.stock-history');
        Route::get('/ingredient-history', [ExportController::class, 'ingredientHistory'])->name('export.ingredient-history');
    });

    // Kitchen scope (KPMS).
    Route::middleware('role:admin,kitchen_manager')->group(function () {
        Route::get('/kitchen-logs', [ExportController::class, 'kitchenLogs'])->name('export.kitchen-logs');
    });

    // POS scope (POSOTS).
    Route::middleware('role:admin,cashier')->group(function () {
        Route::get('/pos-history', [ExportController::class, 'posHistory'])->name('export.pos-history');
    });
});
