<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\GoodsReceivingNoteController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SizeChartController;
use App\Http\Controllers\Api\VendorBillController;
use App\Http\Controllers\Api\VoucherController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Katalog: baca publik (storefront), tulis KHUSUS admin.
Route::prefix('categories')->group(function () {
    Route::get('/', [CategoryController::class, 'index']);
    Route::get('/{idOrSlug}', [CategoryController::class, 'show']);
    Route::middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::post('/', [CategoryController::class, 'store']);
        Route::match(['put', 'patch'], '/{idOrSlug}', [CategoryController::class, 'update']);
        Route::delete('/{idOrSlug}', [CategoryController::class, 'destroy']);
    });
});

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:password');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::get('/menus', [MenuController::class, 'forUser'])->middleware('auth.optional');
    // T41: login sosial Google (OAuth 2.0) — publik.
    Route::get('/config', [\App\Http\Controllers\Api\GoogleAuthController::class, 'config']);
    Route::get('/google/redirect', [\App\Http\Controllers\Api\GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1');
    Route::get('/google/callback', [\App\Http\Controllers\Api\GoogleAuthController::class, 'callback'])->middleware('throttle:30,1');
    Route::post('/google/exchange', [\App\Http\Controllers\Api\GoogleAuthController::class, 'exchange'])->middleware('throttle:20,1');
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/email/resend', [AuthController::class, 'resendVerificationEmail']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::match(['put', 'patch'], '/profile', [AuthController::class, 'updateProfile']);
        Route::post('/password', [AuthController::class, 'updatePassword']);
        Route::get('/sessions', [AuthController::class, 'getActiveSessions']);
        Route::delete('/sessions/other', [AuthController::class, 'revokeOtherSessions']);
        Route::delete('/sessions/{id}', [AuthController::class, 'revokeSession']);
    });
});

Route::prefix('loyalty')->middleware('auth:sanctum')->group(function () {
    Route::get('/ledger', [\App\Http\Controllers\Api\LoyaltyController::class, 'ledger']);
});

Route::prefix('vouchers')->group(function () {
    Route::get('/', [VoucherController::class, 'index'])->middleware('auth.optional');
    Route::post('/validate', [VoucherController::class, 'validateVoucher'])->middleware(['auth.optional', 'throttle:voucher']);
    Route::post('/claim', [VoucherController::class, 'claim'])->middleware(['auth:sanctum', 'throttle:voucher']);
});

// Produk: baca publik (auth.optional agar admin tetap menerima data modal), tulis KHUSUS admin.
Route::prefix('products')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->middleware('auth.optional');
    Route::middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::post('/', [ProductController::class, 'store']);
        Route::post('/upload-image', [ProductController::class, 'uploadImage']);
        Route::match(['put', 'patch'], '/{idOrSlug}', [ProductController::class, 'update']);
        Route::put('/{idOrSlug}/available-stock', [ProductController::class, 'updateAvailableStock']);
        Route::delete('/{idOrSlug}', [ProductController::class, 'destroy']);
        Route::post('/{idOrSlug}/toggle-status', [ProductController::class, 'toggleStatus']);
    });
    Route::get('/{idOrSlug}/reviews', [\App\Http\Controllers\Api\ProductReviewController::class, 'indexForProduct']);
    Route::get('/{idOrSlug}', [ProductController::class, 'show'])->middleware('auth.optional');
});
Route::post('/upload', [ProductController::class, 'uploadImage'])->middleware(['auth:sanctum', 'admin']);
Route::get('/storage/{path}', [\App\Http\Controllers\Api\StorageProxyController::class, 'serve'])->where('path', '.*');

Route::prefix('cart')->middleware('auth.optional')->group(function () {
    Route::get('/', [CartController::class, 'index']);
    Route::post('/items', [CartController::class, 'addItem']);
    Route::put('/items/{id}', [CartController::class, 'updateItem']);
    Route::delete('/items/{id}', [CartController::class, 'removeItem']);
    Route::delete('/clear', [CartController::class, 'clear']);
});

Route::prefix('addresses')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\ShippingAddressController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\ShippingAddressController::class, 'store']);
    Route::put('/{id}', [\App\Http\Controllers\Api\ShippingAddressController::class, 'update']);
    Route::delete('/{id}', [\App\Http\Controllers\Api\ShippingAddressController::class, 'destroy']);
    Route::post('/{id}/set-default', [\App\Http\Controllers\Api\ShippingAddressController::class, 'setDefault']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('expeditions')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\ExpeditionController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\ExpeditionController::class, 'store']);
    Route::get('/categories', [\App\Http\Controllers\Api\ExpeditionController::class, 'categories']);
    Route::get('/{id}', [\App\Http\Controllers\Api\ExpeditionController::class, 'show']);
    Route::match(['put', 'patch'], '/{id}', [\App\Http\Controllers\Api\ExpeditionController::class, 'update']);
    Route::delete('/{id}', [\App\Http\Controllers\Api\ExpeditionController::class, 'destroy']);
    Route::post('/{id}/set-default', [\App\Http\Controllers\Api\ExpeditionController::class, 'setDefault']);
});


Route::post('/checkout', [\App\Http\Controllers\Api\CheckoutController::class, 'checkout'])->middleware(['auth.optional', 'throttle:checkout']);
Route::get('/checkout/config', [\App\Http\Controllers\Api\CheckoutController::class, 'config'])->middleware('auth.optional');
Route::get('/store/profile', [\App\Http\Controllers\Api\StoreProfileController::class, 'show']);
Route::get('/store/size-chart', [SizeChartController::class, 'publicShow']);
Route::get('/storefront/navbar', [\App\Http\Controllers\Api\StorefrontController::class, 'navbar']);
Route::get('/storefront/content', [\App\Http\Controllers\Api\StorefrontController::class, 'content']);
Route::get('/shipping/rates', [\App\Http\Controllers\Api\ShippingRateController::class, 'index'])->middleware('auth.optional');
Route::get('/shipping/services', [\App\Http\Controllers\Api\ShippingRateController::class, 'localServices'])->middleware('auth.optional');
Route::get('/shipping/areas', [\App\Http\Controllers\Api\ShippingRateController::class, 'areas'])->middleware('auth.optional');

Route::prefix('locations')->group(function () {
    Route::get('/provinces', [\App\Http\Controllers\Api\LocationController::class, 'provinces']);
    Route::get('/cities', [\App\Http\Controllers\Api\LocationController::class, 'cities']);
    Route::get('/districts', [\App\Http\Controllers\Api\LocationController::class, 'districts']);
    Route::get('/subdistricts', [\App\Http\Controllers\Api\LocationController::class, 'subdistricts']);
});
Route::prefix('orders')->middleware('auth.optional')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\OrderController::class, 'index']);
    Route::get('/track/{orderNumber}', [\App\Http\Controllers\Api\OrderController::class, 'trackGuestOrder'])->where('orderNumber', '.*');
    Route::get('/{idOrOrderNumber}/tracking', [\App\Http\Controllers\Api\ShipmentController::class, 'tracking'])->where('idOrOrderNumber', '.*');
    Route::get('/{idOrOrderNumber}/receipt', [\App\Http\Controllers\Api\OrderController::class, 'getReceipt'])->where('idOrOrderNumber', '.*');
    // Aksi operasional pesanan (status, pembayaran manual, resi, email) KHUSUS admin.
    Route::middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::post('/{idOrOrderNumber}/generate-receipt', [\App\Http\Controllers\Api\OrderController::class, 'generateReceipt'])->where('idOrOrderNumber', '.*');
        Route::match(['put', 'patch'], '/{idOrOrderNumber}/status', [\App\Http\Controllers\Api\OrderController::class, 'updateStatus'])->where('idOrOrderNumber', '.*');
        Route::post('/{idOrOrderNumber}/approve-payment', [\App\Http\Controllers\Api\ManualPaymentController::class, 'approve'])->where('idOrOrderNumber', '.*');
        Route::post('/{idOrOrderNumber}/reject-payment', [\App\Http\Controllers\Api\ManualPaymentController::class, 'reject'])->where('idOrOrderNumber', '.*');
        Route::post('/{idOrOrderNumber}/send-status-email', [\App\Http\Controllers\Api\OrderController::class, 'sendStatusEmail'])->where('idOrOrderNumber', '.*');
    });
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/{idOrOrderNumber}/cancel', [\App\Http\Controllers\Api\OrderController::class, 'cancel'])->where('idOrOrderNumber', '.*');
        Route::post('/{idOrOrderNumber}/complete', [\App\Http\Controllers\Api\OrderController::class, 'complete'])->where('idOrOrderNumber', '.*');
    });
    Route::post('/{idOrOrderNumber}/snap-token', [\App\Http\Controllers\Api\CheckoutController::class, 'snapToken'])->where('idOrOrderNumber', '.*');
    Route::post('/{idOrOrderNumber}/sync-payment', [\App\Http\Controllers\Api\CheckoutController::class, 'syncPayment'])->where('idOrOrderNumber', '.*');
    Route::post('/{idOrOrderNumber}/confirm-payment', [\App\Http\Controllers\Api\ManualPaymentController::class, 'confirm'])->where('idOrOrderNumber', '.*');
    Route::post('/{idOrOrderNumber}/send-confirmation-email', [\App\Http\Controllers\Api\CheckoutController::class, 'sendConfirmationEmail'])->where('idOrOrderNumber', '.*');
    Route::get('/{idOrOrderNumber}', [\App\Http\Controllers\Api\OrderController::class, 'show'])->where('idOrOrderNumber', '.*');
});


Route::get('/payment-methods', [\App\Http\Controllers\Api\PaymentMethodController::class, 'index']);
Route::get('/payment-methods/manual-banks', [\App\Http\Controllers\Api\ManualPaymentController::class, 'bankAccounts']);
Route::post('/webhooks/midtrans', [\App\Http\Controllers\Api\MidtransWebhookController::class, 'handle'])->middleware('throttle:webhook');
Route::post('/webhooks/biteship', [\App\Http\Controllers\Api\BiteshipWebhookController::class, 'handle'])->middleware('throttle:webhook');

// T35.4: health check untuk monitoring/uptime probe.
Route::get('/health', [\App\Http\Controllers\Api\HealthController::class, 'index']);

Route::middleware(['auth:sanctum', 'admin'])->prefix('transactions')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\TransactionController::class, 'index']);
    Route::get('/categories', fn () => response()->json(['data' => \App\Http\Controllers\Api\TransactionController::CATEGORIES]));
    Route::post('/', [\App\Http\Controllers\Api\TransactionController::class, 'store']);
    Route::get('/{idOrTransactionNumber}', [\App\Http\Controllers\Api\TransactionController::class, 'show'])->where('idOrTransactionNumber', '.*');
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('financial-accounts')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\FinancialAccountController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\FinancialAccountController::class, 'store']);
    Route::post('/transfer', [\App\Http\Controllers\Api\FinancialAccountController::class, 'transfer']);
    Route::get('/{id}', [\App\Http\Controllers\Api\FinancialAccountController::class, 'show'])->whereNumber('id');
    Route::match(['put', 'patch'], '/{id}', [\App\Http\Controllers\Api\FinancialAccountController::class, 'update'])->whereNumber('id');
    Route::delete('/{id}', [\App\Http\Controllers\Api\FinancialAccountController::class, 'destroy'])->whereNumber('id');
    Route::post('/{id}/deposit-capital', [\App\Http\Controllers\Api\FinancialAccountController::class, 'depositCapital'])->whereNumber('id');
    Route::post('/{id}/toggle-status', [\App\Http\Controllers\Api\FinancialAccountController::class, 'toggleStatus'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('banks')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\BankController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\BankController::class, 'store']);
    Route::get('/{id}', [\App\Http\Controllers\Api\BankController::class, 'show'])->whereNumber('id');
    Route::match(['put', 'patch'], '/{id}', [\App\Http\Controllers\Api\BankController::class, 'update'])->whereNumber('id');
    Route::delete('/{id}', [\App\Http\Controllers\Api\BankController::class, 'destroy'])->whereNumber('id');
    Route::post('/{id}/toggle-status', [\App\Http\Controllers\Api\BankController::class, 'toggleStatus'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('chart-of-accounts')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\ChartOfAccountController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\ChartOfAccountController::class, 'store']);
    Route::get('/{id}', [\App\Http\Controllers\Api\ChartOfAccountController::class, 'show'])->whereNumber('id');
    Route::match(['put', 'patch'], '/{id}', [\App\Http\Controllers\Api\ChartOfAccountController::class, 'update'])->whereNumber('id');
    Route::delete('/{id}', [\App\Http\Controllers\Api\ChartOfAccountController::class, 'destroy'])->whereNumber('id');
    Route::post('/{id}/toggle-status', [\App\Http\Controllers\Api\ChartOfAccountController::class, 'toggleStatus'])->whereNumber('id');
});

Route::get('/journal-entries', [\App\Http\Controllers\Api\JournalEntryController::class, 'index'])->middleware(['auth:sanctum', 'admin']);

Route::get('/reports/profit', [\App\Http\Controllers\Api\ReportController::class, 'profit'])->middleware(['auth:sanctum', 'admin']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/reviews', [\App\Http\Controllers\Api\ProductReviewController::class, 'store']);

    Route::prefix('returns')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\ReturnController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Api\ReturnController::class, 'store']);
        Route::get('/{idOrNumber}', [\App\Http\Controllers\Api\ReturnController::class, 'show'])->where('idOrNumber', '.*');
    });
});

Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/reports/income-statement', [\App\Http\Controllers\Api\ReportController::class, 'incomeStatement']);
    Route::get('/reports/trial-balance', [\App\Http\Controllers\Api\ReportController::class, 'trialBalance']);
    Route::get('/reports/vendor-aging', [\App\Http\Controllers\Api\ReportController::class, 'vendorAging']);

    Route::get('/dashboard/summary', [\App\Http\Controllers\Api\DashboardController::class, 'summary']);

    Route::post('/admin/expeditions/sync', [\App\Http\Controllers\Api\ExpeditionController::class, 'sync']);

    Route::prefix('admin/size-charts')->group(function () {
        Route::get('/', [SizeChartController::class, 'index']);
        Route::post('/', [SizeChartController::class, 'store']);
        Route::get('/{id}', [SizeChartController::class, 'show'])->whereNumber('id');
        Route::match(['put', 'patch'], '/{id}', [SizeChartController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [SizeChartController::class, 'destroy'])->whereNumber('id');
    });

    Route::post('/admin/storefront/image', [\App\Http\Controllers\Api\StorefrontController::class, 'uploadImage']);
    Route::get('/admin/email-logs', [\App\Http\Controllers\Api\EmailLogController::class, 'index']);

    Route::post('/admin/orders/{idOrOrderNumber}/shipment', [\App\Http\Controllers\Api\ShipmentController::class, 'store'])->where('idOrOrderNumber', '.*');
    Route::match(['put', 'patch'], '/admin/orders/{idOrOrderNumber}/shipment', [\App\Http\Controllers\Api\ShipmentController::class, 'update'])->where('idOrOrderNumber', '.*');

    Route::prefix('admin/reviews')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\ProductReviewController::class, 'adminIndex']);
        Route::match(['put', 'patch'], '/{review}/moderate', [\App\Http\Controllers\Api\ProductReviewController::class, 'moderate']);
        Route::delete('/{review}', [\App\Http\Controllers\Api\ProductReviewController::class, 'destroy']);
    });

    Route::post('/returns/{idOrNumber}/approve', [\App\Http\Controllers\Api\ReturnController::class, 'approve'])->where('idOrNumber', '.*');
    Route::post('/returns/{idOrNumber}/reject', [\App\Http\Controllers\Api\ReturnController::class, 'reject'])->where('idOrNumber', '.*');
    Route::post('/returns/{idOrNumber}/refund', [\App\Http\Controllers\Api\ReturnController::class, 'refund'])->where('idOrNumber', '.*');
});

Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/integrations', [\App\Http\Controllers\Api\IntegrationController::class, 'index']);
    Route::put('/integrations', [\App\Http\Controllers\Api\IntegrationController::class, 'update']);

    Route::prefix('admin/vouchers')->group(function () {
        Route::get('/', [VoucherController::class, 'adminIndex']);
        Route::post('/', [VoucherController::class, 'store']);
        Route::get('/{id}', [VoucherController::class, 'show'])->whereNumber('id');
        Route::match(['put', 'patch'], '/{id}', [VoucherController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [VoucherController::class, 'destroy'])->whereNumber('id');
    });

    Route::middleware(['menu.access:/admin/settings', 'throttle:120,1'])->group(function () {
        Route::get('/admin/settings', [\App\Http\Controllers\Api\SettingsController::class, 'index']);
        Route::get('/admin/settings/{group}', [\App\Http\Controllers\Api\SettingsController::class, 'show']);
        Route::put('/admin/settings/{group}', [\App\Http\Controllers\Api\SettingsController::class, 'update']);
        Route::post('/admin/settings/{group}/test-connection', [\App\Http\Controllers\Api\SettingsController::class, 'testConnection']);
    });

    // Kelola master menu & akses role (T37.6) — superuser `admin`.
    Route::prefix('admin/menus')->group(function () {
        Route::get('/role-options', [MenuController::class, 'roleOptions']);
        Route::get('/', [MenuController::class, 'index']);
        Route::post('/', [MenuController::class, 'store']);
        Route::get('/{menu}', [MenuController::class, 'show']);
        Route::match(['put', 'patch'], '/{menu}', [MenuController::class, 'update']);
        Route::delete('/{menu}', [MenuController::class, 'destroy']);
        Route::post('/{menu}/toggle-status', [MenuController::class, 'toggleStatus']);
    });

    // Kelola akun pengguna (T38.1) — superuser `admin`.
    Route::prefix('admin/users')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\UserController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Api\UserController::class, 'store']);
        Route::get('/{user}', [\App\Http\Controllers\Api\UserController::class, 'show']);
        Route::match(['put', 'patch'], '/{user}', [\App\Http\Controllers\Api\UserController::class, 'update']);
        Route::delete('/{user}', [\App\Http\Controllers\Api\UserController::class, 'destroy']);
        Route::post('/{user}/roles', [\App\Http\Controllers\Api\UserController::class, 'syncRoles']);
    });

    // Master Role (T24.3) — superuser `admin`.
    Route::prefix('admin/roles')->group(function () {
        Route::get('/', [RoleController::class, 'index']);
        Route::post('/', [RoleController::class, 'store']);
        Route::get('/{role}', [RoleController::class, 'show']);
        Route::match(['put', 'patch'], '/{role}', [RoleController::class, 'update']);
        Route::delete('/{role}', [RoleController::class, 'destroy']);
        Route::get('/{role}/menus', [RoleController::class, 'menus']);
        Route::put('/{role}/menus', [RoleController::class, 'syncMenus']);
    });
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('inventory')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\InventoryController::class, 'index']);
    Route::get('/low-stock', [\App\Http\Controllers\Api\InventoryController::class, 'lowStockAlerts']);
    Route::get('/mutations', [\App\Http\Controllers\Api\InventoryController::class, 'mutations']);
    Route::post('/add-stock', [\App\Http\Controllers\Api\InventoryController::class, 'addStock']);
    Route::post('/{idOrSku}/add-stock', [\App\Http\Controllers\Api\InventoryController::class, 'addStock']);
    Route::post('/reduce-stock', [\App\Http\Controllers\Api\InventoryController::class, 'reduceStock']);
    Route::post('/{idOrSku}/reduce-stock', [\App\Http\Controllers\Api\InventoryController::class, 'reduceStock']);
    Route::get('/{idOrSku}/mutations', [\App\Http\Controllers\Api\InventoryController::class, 'mutations']);
    Route::get('/{idOrSku}', [\App\Http\Controllers\Api\InventoryController::class, 'show']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('stock-transfers')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\StockTransferController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\StockTransferController::class, 'store']);
    Route::get('/{idOrNumber}', [\App\Http\Controllers\Api\StockTransferController::class, 'show'])->where('idOrNumber', '.*');
    Route::post('/{idOrNumber}/approve', [\App\Http\Controllers\Api\StockTransferController::class, 'approve'])->where('idOrNumber', '.*');
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('stock-opnames')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\StockOpnameController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\StockOpnameController::class, 'store']);
    Route::get('/candidates', [\App\Http\Controllers\Api\StockOpnameController::class, 'candidates']);
    Route::get('/{idOrNumber}', [\App\Http\Controllers\Api\StockOpnameController::class, 'show'])->where('idOrNumber', '.*');
    Route::post('/{idOrNumber}/submit', [\App\Http\Controllers\Api\StockOpnameController::class, 'submit'])->where('idOrNumber', '.*');
    Route::post('/{idOrNumber}/approve', [\App\Http\Controllers\Api\StockOpnameController::class, 'approve'])->where('idOrNumber', '.*');
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('templates/emails')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\EmailTemplateController::class, 'index']);
    Route::post('/reset', [\App\Http\Controllers\Api\EmailTemplateController::class, 'reset']);
    Route::post('/', [\App\Http\Controllers\Api\EmailTemplateController::class, 'store']);
    Route::get('/{idOrKey}', [\App\Http\Controllers\Api\EmailTemplateController::class, 'show']);
    Route::match(['put', 'patch'], '/{idOrKey}', [\App\Http\Controllers\Api\EmailTemplateController::class, 'update']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('templates/receipt')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\ReceiptTemplateController::class, 'show']);
    Route::post('/', [\App\Http\Controllers\Api\ReceiptTemplateController::class, 'store']);
    Route::post('/reset', [\App\Http\Controllers\Api\ReceiptTemplateController::class, 'reset']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('vendors')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\VendorController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\VendorController::class, 'store']);
    Route::get('/{id}', [\App\Http\Controllers\Api\VendorController::class, 'show']);
    Route::match(['put', 'patch'], '/{id}', [\App\Http\Controllers\Api\VendorController::class, 'update']);
    Route::delete('/{id}', [\App\Http\Controllers\Api\VendorController::class, 'destroy']);
    Route::post('/{id}/toggle-status', [\App\Http\Controllers\Api\VendorController::class, 'toggleStatus']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('purchase-orders')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\PurchaseOrderController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\PurchaseOrderController::class, 'store']);
    Route::get('/{idOrPoNumber}', [\App\Http\Controllers\Api\PurchaseOrderController::class, 'show']);
    Route::post('/{idOrPoNumber}/approve', [\App\Http\Controllers\Api\PurchaseOrderController::class, 'approve']);
    Route::post('/{idOrPoNumber}/receive', [\App\Http\Controllers\Api\PurchaseOrderController::class, 'receive']);
    Route::post('/{idOrPoNumber}/cancel', [\App\Http\Controllers\Api\PurchaseOrderController::class, 'cancel']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('goods-receiving-notes')->group(function () {
    Route::get('/', [GoodsReceivingNoteController::class, 'index']);
    Route::get('/next-number', [GoodsReceivingNoteController::class, 'nextDeliveryOrderNumber']);
    Route::get('/{id}', [GoodsReceivingNoteController::class, 'show']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('vendor-bills')->group(function () {
    Route::get('/', [VendorBillController::class, 'index']);
    Route::get('/{id}', [VendorBillController::class, 'show']);
    Route::get('/{id}/payments', [VendorBillController::class, 'payments']);
    Route::get('/{id}/invoice-url', [VendorBillController::class, 'invoiceUrl']);
    Route::post('/{id}/payments', [VendorBillController::class, 'storePayment']);
    Route::delete('/{id}/payments/{paymentId}', [VendorBillController::class, 'destroyPayment']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('warehouses')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\WarehouseController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\WarehouseController::class, 'store']);
    Route::get('/{id}', [\App\Http\Controllers\Api\WarehouseController::class, 'show']);
    Route::match(['put', 'patch'], '/{id}', [\App\Http\Controllers\Api\WarehouseController::class, 'update']);
    Route::delete('/{id}', [\App\Http\Controllers\Api\WarehouseController::class, 'destroy']);
    Route::post('/{id}/toggle-status', [\App\Http\Controllers\Api\WarehouseController::class, 'toggleStatus']);
    Route::get('/{idOrCode}/bins', [\App\Http\Controllers\Api\WarehouseBinController::class, 'index']);
    Route::post('/{idOrCode}/bins', [\App\Http\Controllers\Api\WarehouseBinController::class, 'store']);
    Route::match(['put', 'patch'], '/{idOrCode}/bins/{binId}', [\App\Http\Controllers\Api\WarehouseBinController::class, 'update']);
    Route::delete('/{idOrCode}/bins/{binId}', [\App\Http\Controllers\Api\WarehouseBinController::class, 'destroy']);
});

