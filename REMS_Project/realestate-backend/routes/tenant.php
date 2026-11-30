<?php
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\MobileController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Api\ErpController;
use App\Http\Controllers\Api\AnalyticsReportController;
use App\Http\Controllers\Api\AccountingController;
use App\Http\Middleware\ApiRateLimiter;
use App\Http\Middleware\VerifyMpesaSourceIp;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByRequestData;

// 1. M-Pesa Webhook Group
Route::middleware([
    'api',
    VerifyMpesaSourceIp::class,
    'throttle:240,1',
    InitializeTenancyByRequestData::class,
])->group(function () {
    Route::post('/api/webhooks/mpesa', [WebhookController::class, 'receiveMpesa']);
});

// 2. Main Tenant API Group
Route::middleware([
    'api',
    ApiRateLimiter::class,
    InitializeTenancyByRequestData::class,
])->group(function () {

    Route::get('/api/whoami', function () {
        return response()->json([
            'tenant_id' => tenant() ? tenant('id') : 'Central (No Tenant)',
            'database_name' => DB::connection()->getDatabaseName(),
            'user_count' => User::count(),
        ]);
    });

    // LOGIN
    Route::post('/api/login', function (Request $request) {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'required|string|max:255',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken($request->device_name)->plainTextToken;

        return response()->json([
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'token' => $token,
            'tenant_id' => tenant('id') ?? 'acme_agency',
        ]);
    })->middleware('throttle:10,1');

    // Authenticated Routes
    Route::middleware(['auth:sanctum'])->group(function () {
        
        Route::get('/api/tenant/lease', function (Request $request) {
            $lease = Lease::with(['unit.property'])->where('tenant_id', $request->user()->id)->first();
            return response()->json(['lease' => $lease]);
        });

        Route::get('/api/tenant/invoices', function (Request $request) {
            $lease = Lease::where('tenant_id', $request->user()->id)->first();
            if (! $lease) return response()->json(['invoices' => []]);
            $invoices = Invoice::where('lease_id', $lease->id)->orderBy('due_date', 'desc')->get();
            return response()->json(['invoices' => $invoices]);
        });

        // Mobile Routes
        Route::get('/api/mobile/properties', [MobileController::class, 'properties']);
                Route::get('/api/properties', [PropertyController::class, 'index']);
        Route::post('/api/properties', [PropertyController::class, 'store']);
        Route::put('/api/properties/{ulid}', [PropertyController::class, 'update']);
        Route::patch('/api/properties/{ulid}', [PropertyController::class, 'update']);
        Route::delete('/api/properties/{ulid}', [PropertyController::class, 'destroy']);
        Route::post('/api/properties/{ulid}/units', [PropertyController::class, 'storeUnit']);
        Route::patch('/api/units/{unitUlid}', [PropertyController::class, 'updateUnit']);
        Route::post('/api/mobile/properties', [MobileController::class, 'storeProperty']);
        Route::get('/api/mobile/leases', [MobileController::class, 'leases']);
        Route::get('/api/mobile/invoices', [MobileController::class, 'invoices']);

        // Analytics Routes
        Route::get('/api/analytics/custom', [AnalyticsReportController::class, 'show']);
        Route::get('/api/analytics/custom/export', [AnalyticsReportController::class, 'export']);

        // ERP Routes
        Route::get('/api/erp/work-orders', [ErpController::class, 'getWorkOrders']);
        Route::post('/api/erp/work-orders', [ErpController::class, 'createWorkOrder']);
        Route::put('/api/erp/work-orders/{ulid}', [ErpController::class, 'updateWorkOrder']);
        Route::delete('/api/erp/work-orders/{ulid}', [ErpController::class, 'deleteWorkOrder']);
        Route::get('/api/erp/work-orders/{ulid}/invoice', [ErpController::class, 'generateInvoice']);
        Route::get('/api/erp/vendors', [ErpController::class, 'getVendors']);
        Route::post('/api/erp/vendors', [ErpController::class, 'createVendor']);

        // Accounting Routes
        Route::get('/api/accounting/invoices', [AccountingController::class, 'getInvoices']);
        Route::get('/api/accounting/payments', [AccountingController::class, 'getPayments']);
        Route::get('/api/accounting/statements', [AccountingController::class, 'statements']);
        Route::get('/api/accounting/invoices/{ulid}/statement', [AccountingController::class, 'generateStatement']);

        // Logout
        Route::post('/api/logout', [MobileController::class, 'logout']);
    });

});








Route::prefix('api/crm')->group(function () {
    Route::post('/email/direct', [\App\Http\Controllers\Api\CrmCommunicationsController::class, 'sendDirectEmail']);
    Route::post('/campaigns/mass', [\App\Http\Controllers\Api\CrmCommunicationsController::class, 'sendMassCampaign']);
    Route::get('/search/batch', [\App\Http\Controllers\Api\CrmCommunicationsController::class, 'batchSearch']);
    Route::get('/contacts/{ulid}/dossier', [\App\Http\Controllers\Api\CrmCommunicationsController::class, 'clientDossier']);
    Route::get('/contacts/{ulid}/history.pdf', [\App\Http\Controllers\Api\CrmCommunicationsController::class, 'downloadClientHistoryPdf']);
    Route::post('/contacts/{ulid}/cases', [\App\Http\Controllers\Api\CrmCommunicationsController::class, 'storeCase']);
    Route::put('/contacts/{ulid}/lease-reminder', [\App\Http\Controllers\Api\CrmCommunicationsController::class, 'updateLeaseReminderConfig']);
    Route::post('/reminders/whatsapp/run', [\App\Http\Controllers\Api\CrmCommunicationsController::class, 'runLeaseReminders']);
});

Route::prefix('api/crm')->group(function () {
    Route::post('/leads/capture', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'captureLead']);
    Route::post('/drip/run', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'runDripCampaigns']);
    Route::get('/screenings', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'screeningsIndex']);
    Route::post('/screenings', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'storeScreening']);
    Route::get('/portals', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'portalHub']);
    Route::post('/portals/requests', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'storePortalRequest']);
    Route::put('/portals/requests/{ulid}/status', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'updatePortalRequestStatus']);
    Route::get('/lifecycle', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'lifecycleOverview']);
    Route::post('/lifecycle/checklists', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'storeChecklist']);
    Route::put('/lifecycle/checklists/{ulid}/toggle', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'toggleChecklistItem']);
    Route::post('/lifecycle/renewals', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'storeRenewal']);
    Route::post('/lifecycle/renewals/{ulid}/remind', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'sendRenewalReminder']);
    Route::post('/lifecycle/vacancies/promote', [\App\Http\Controllers\Api\CrmLifecycleAndScreeningController::class, 'promoteVacancy']);
});
Route::prefix('cms')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\Api\CmsMarketingController::class, 'overview']);
    Route::put('/site-config', [\App\Http\Controllers\Api\CmsMarketingController::class, 'updateSiteConfig']);
    Route::post('/listings', [\App\Http\Controllers\Api\CmsMarketingController::class, 'storeListingMedia']);
    Route::post('/syndication/sync', [\App\Http\Controllers\Api\CmsMarketingController::class, 'syncSyndication']);
    Route::get('/syndication/feed', [\App\Http\Controllers\Api\CmsMarketingController::class, 'syndicationFeed']);
    Route::get('/sitemap.xml', [\App\Http\Controllers\Api\CmsMarketingController::class, 'sitemap']);
    Route::post('/blog', [\App\Http\Controllers\Api\CmsMarketingController::class, 'storeBlogPost']);
    Route::post('/domains', [\App\Http\Controllers\Api\CmsMarketingController::class, 'storeDomain']);
    Route::post('/email-campaigns/trigger', [\App\Http\Controllers\Api\CmsMarketingController::class, 'triggerEmailCampaign']);
    Route::post('/applications', [\App\Http\Controllers\Api\CmsMarketingController::class, 'submitOnlineApplication']);
});