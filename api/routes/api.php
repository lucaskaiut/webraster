<?php

use App\Modules\ACL\Http\Controllers\RoleController;
use App\Modules\Alert\Http\Controllers\AlertConfigController;
use App\Modules\Alert\Http\Controllers\AlertConfigPortalController;
use App\Modules\Alert\Http\Controllers\AlertController;
use App\Modules\Alert\Http\Controllers\AlertSoundPreferenceController;
use App\Modules\Alert\Http\Controllers\NotificationController;
use App\Modules\ApiToken\Http\Controllers\ApiTokenController;
use App\Modules\Assistant\Http\Controllers\ChatController;
use App\Modules\Assistant\Http\Controllers\ConversationController;
use App\Modules\Audit\Http\Controllers\AuditLogController;
use App\Modules\Auth\Http\Controllers\AuthController;
use App\Modules\Billing\Http\Controllers\InvoiceController;
use App\Modules\Billing\Http\Controllers\PaymentMethodController;
use App\Modules\Billing\Http\Controllers\PlanController;
use App\Modules\Billing\Http\Controllers\SubscriptionController;
use App\Modules\Chat\Http\Controllers\ChatConversationController;
use App\Modules\Chat\Http\Controllers\ChatMessageController;
use App\Modules\Chat\Http\Controllers\EvolutionWebhookController;
use App\Modules\Chat\Http\Controllers\MessagingConnectionController;
use App\Modules\Checklist\Http\Controllers\ChecklistController;
use App\Modules\Checklist\Http\Controllers\TechnicianChecklistController;
use App\Modules\Client\Http\Controllers\ClientContractController;
use App\Modules\Client\Http\Controllers\ClientController;
use App\Modules\Client\Http\Controllers\ClientOrderController;
use App\Modules\Client\Http\Controllers\ClientUserController;
use App\Modules\Client\Http\Controllers\ClientVehicleShareController;
use App\Modules\Commission\Http\Controllers\CommissionController;
use App\Modules\Contract\Http\Controllers\ContractController;
use App\Modules\ContractEvidence\Http\Controllers\ContractEvidenceController;
use App\Modules\ContractEvidence\Http\Controllers\PortalSigningController;
use App\Modules\ContractEvidence\Http\Controllers\PublicSignatureVerificationController;
use App\Modules\Crm\Http\Controllers\CrmAiConfigurationController;
use App\Modules\Crm\Http\Controllers\LeadController;
use App\Modules\Crm\Http\Controllers\PipelineController;
use App\Modules\Crm\Http\Controllers\PipelineStageController;
use App\Modules\Dashboard\Http\Controllers\MonitoringDashboardController;
use App\Modules\DeviceCommand\Http\Controllers\DeviceCommandController;
use App\Modules\Driver\Http\Controllers\DriverController;
use App\Modules\Equipment\Http\Controllers\EquipmentController;
use App\Modules\ExternalApi\Http\Controllers\ExternalApiController;
use App\Modules\Finance\Http\Controllers\FinanceBillingController;
use App\Modules\Finance\Http\Controllers\FinanceClientOverviewController;
use App\Modules\Finance\Http\Controllers\FinanceCollectionSettingController;
use App\Modules\Finance\Http\Controllers\FinanceDashboardController;
use App\Modules\Finance\Http\Controllers\FinanceFiscalController;
use App\Modules\Finance\Http\Controllers\FinancePaymentGatewayConfigController;
use App\Modules\Finance\Http\Controllers\FinancePlanController;
use App\Modules\Finance\Http\Controllers\FinancePortalController;
use App\Modules\Finance\Http\Controllers\FinanceReportController;
use App\Modules\Finance\Http\Controllers\FinanceSubscriptionController;
use App\Modules\Finance\Http\Controllers\PaymentWebhookController;
use App\Modules\Geofence\Http\Controllers\GeofenceController;
use App\Modules\Geofence\Http\Controllers\GeofenceEventController;
use App\Modules\Notification\Http\Controllers\DeviceTokenController;
use App\Modules\Notification\Http\Controllers\NotificationLogController;
use App\Modules\Notification\Http\Controllers\NotificationSendController;
use App\Modules\Poi\Http\Controllers\PoiController;
use App\Modules\Report\Http\Controllers\ReportController;
use App\Modules\Scheduling\Http\Controllers\AddressSearchController;
use App\Modules\Scheduling\Http\Controllers\ScheduleAgendaSignatureController;
use App\Modules\Scheduling\Http\Controllers\ScheduleEstimateController;
use App\Modules\Scheduling\Http\Controllers\TechnicianWorkDayController;
use App\Modules\Service\Http\Controllers\ServiceController;
use App\Modules\ServiceOrder\Http\Controllers\ServiceOrderController;
use App\Modules\ServiceOrder\Http\Controllers\TechnicianServiceOrderController;
use App\Modules\Shared\Http\Controllers\FileUploadController;
use App\Modules\Stock\Http\Controllers\EquipmentStockMovementController;
use App\Modules\Stock\Http\Controllers\StockController;
use App\Modules\Tenant\Http\Controllers\BuildTenantController;
use App\Modules\Tenant\Http\Controllers\PublicTenantController;
use App\Modules\Tenant\Http\Controllers\TenantController;
use App\Modules\Tenant\Http\Controllers\TenantThemeController;
use App\Modules\Tracking\Http\Controllers\EquipmentRawLogController;
use App\Modules\Tracking\Http\Controllers\PublicTrackingShareController;
use App\Modules\Tracking\Http\Controllers\TraccarWebhookController;
use App\Modules\Tracking\Http\Controllers\TrackingController;
use App\Modules\Tracking\Http\Controllers\TrackingShareLinkController;
use App\Modules\Tracking\Http\Controllers\VehicleAnchorController;
use App\Modules\User\Http\Controllers\UserController;
use App\Modules\Vehicle\Http\Controllers\VehicleController;
use App\Modules\Vehicle\Http\Controllers\VehicleFavoriteController;
use App\Modules\VehicleData\Http\Controllers\VehicleDataConfigController;
use App\Modules\VehicleData\Http\Controllers\VehicleDataController;
use App\Modules\Webhook\Http\Controllers\WebhookController;
use App\Modules\Wiki\Http\Controllers\WikiEquipmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    // Cadastro público fechado: empresas filhas são criadas pelo umbrella (Gestão → Empresas).
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:auth');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:auth');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:auth');

    // Sem resolver o tenant: usuários de empresa inativa ainda conseguem sair.
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

    Route::middleware(['auth:sanctum', 'tenant', 'client.scope'])->group(function (): void {
        Route::post('change-password', [AuthController::class, 'changePassword'])->middleware('throttle:auth');
        Route::get('me', [AuthController::class, 'me']);
        Route::get('signature/image', [AuthController::class, 'signatureImage']);
        Route::post('signature', [AuthController::class, 'storeSignature']);
        Route::delete('signature', [AuthController::class, 'destroySignature']);
        Route::put('service-order-greeting', [AuthController::class, 'updateServiceOrderGreeting']);
        Route::post('select-tenant', [AuthController::class, 'selectTenant']);
    });
});

Route::get('billing/plans/catalog', [PlanController::class, 'catalog']);
Route::get('plans/public', [PlanController::class, 'catalog']);
Route::get('billing/gateways', [SubscriptionController::class, 'gateways']);
Route::get('payment-methods', [PaymentMethodController::class, 'index']);

Route::get('public/tenants/{identifier}', PublicTenantController::class)->middleware('throttle:api');
Route::get('public/domains/{domain}', [PublicTenantController::class, 'byDomain'])->middleware('throttle:api');
Route::get('public/contract-signatures/{code}', PublicSignatureVerificationController::class)->middleware('throttle:30,1');
Route::get('public/tracking/{token}', PublicTrackingShareController::class)->middleware('throttle:60,1');
Route::get('build/tenants', BuildTenantController::class)->middleware('build.token');

Route::post('webhooks/payments/{gateway}/{tenantUuid}', PaymentWebhookController::class)->middleware('throttle:api');

Route::post('webhooks/traccar', TraccarWebhookController::class);

Route::post('webhooks/messaging/evolution/{webhookConnection}', EvolutionWebhookController::class)
    ->middleware('throttle:api');

/*
 * Cobrança do umbrella aos tenants filhos. Desligada por padrão
 * (config billing.enabled): o controle é manual, pela situação e pelos
 * módulos no cadastro da empresa, e nenhuma cobrança é gerada.
 */
Route::middleware(['auth.multi:sanctum', 'tenant', 'client.scope'])->group(function (): void {
    Route::middleware(['billing.enabled', 'tenant.child'])->group(function (): void {
        Route::get('billing/subscription', [SubscriptionController::class, 'show'])->middleware('permission:subscription.read');
        Route::get('billing/invoices', [InvoiceController::class, 'index'])->middleware('permission:invoice.read');
        Route::get('billing/invoices/{invoice}', [InvoiceController::class, 'show'])->middleware('permission:invoice.read');
        Route::post('billing/invoices/{invoice}/pay', [InvoiceController::class, 'pay'])->middleware('permission:invoice.read');
        Route::post('billing/subscription', [SubscriptionController::class, 'store'])->middleware('permission:subscription.update');
        Route::post('billing/subscription/change-plan', [SubscriptionController::class, 'changePlan'])->middleware('permission:subscription.update');
        Route::post('billing/subscription/cancel', [SubscriptionController::class, 'cancel'])->middleware('permission:subscription.update');
        Route::post('billing/subscription/reactivate', [SubscriptionController::class, 'reactivate'])->middleware('permission:subscription.update');
    });

    Route::get('billing/plans', [PlanController::class, 'index'])->middleware('permission:plan.read');
    Route::post('billing/plans', [PlanController::class, 'store'])->middleware('permission:plan.create');
    Route::get('billing/plans/{plan}', [PlanController::class, 'show'])->middleware('permission:plan.read');
    Route::match(['put', 'patch'], 'billing/plans/{plan}', [PlanController::class, 'update'])->middleware('permission:plan.update');
    Route::delete('billing/plans/{plan}', [PlanController::class, 'destroy'])->middleware('permission:plan.delete');
});

// client.finance-access: cliente inadimplente (régua de cobrança) só usa o financeiro.
Route::middleware(['auth.multi:sanctum', 'tenant', 'client.scope', 'client.finance-access'])->group(function (): void {
    Route::get('tenant', [TenantController::class, 'show'])->middleware('permission:tenant.read');
    Route::match(['put', 'patch'], 'tenant', [TenantController::class, 'update'])->middleware('permission:tenant.update');
    Route::get('tenant/theme', [TenantThemeController::class, 'show'])->middleware('permission:theme.manage');
    Route::put('tenant/theme', [TenantThemeController::class, 'update'])->middleware('permission:theme.manage');

    Route::get('tenant/children', [TenantController::class, 'index'])->middleware('permission:tenant.read');
    Route::post('tenant/children', [TenantController::class, 'store'])->middleware('permission:tenant.create');
    Route::get('tenant/modules', [TenantController::class, 'modules'])->middleware('permission:tenant.read');
    Route::get('tenant/overview', [TenantController::class, 'overview'])->middleware('permission:tenant.read');
    Route::get('tenant/children/{child}', [TenantController::class, 'showChild'])->middleware('permission:tenant.read');
    Route::match(['put', 'patch'], 'tenant/children/{child}', [TenantController::class, 'updateChild'])->middleware('permission:tenant.update');

    Route::get('users', [UserController::class, 'index'])->middleware('permission:user.read');
    Route::post('users', [UserController::class, 'store'])->middleware('permission:user.create');
    Route::get('users/{user}', [UserController::class, 'show'])->middleware('permission:user.read');
    Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update'])->middleware('permission:user.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('permission:user.delete');

    Route::get('clients', [ClientController::class, 'index'])->middleware('permission:client.read');
    Route::post('clients', [ClientController::class, 'store'])->middleware('permission:client.create');
    Route::get('clients/{client}', [ClientController::class, 'show'])->middleware('permission:client.read');
    Route::match(['put', 'patch'], 'clients/{client}', [ClientController::class, 'update'])->middleware('permission:client.update');
    Route::delete('clients/{client}', [ClientController::class, 'destroy'])->middleware('permission:client.delete');

    Route::get('clients/{client}/users', [ClientUserController::class, 'index'])->middleware('permission:client.read');
    Route::post('clients/{client}/users', [ClientUserController::class, 'store'])->middleware('permission:client.update');
    Route::match(['put', 'patch'], 'clients/{client}/users/{user}', [ClientUserController::class, 'update'])->middleware('permission:client.update');
    Route::delete('clients/{client}/users/{user}', [ClientUserController::class, 'destroy'])->middleware('permission:client.update');

    Route::get('clients/{client}/shared-vehicles', [ClientVehicleShareController::class, 'index'])->middleware(['module:tracking', 'permission:client.read']);
    Route::post('clients/{client}/shared-vehicles', [ClientVehicleShareController::class, 'store'])->middleware(['module:tracking', 'permission:client.update']);
    Route::delete('clients/{client}/shared-vehicles/{share}', [ClientVehicleShareController::class, 'destroy'])->middleware(['module:tracking', 'permission:client.update']);

    Route::get('clients/{client}/order', [ClientOrderController::class, 'show'])->middleware(['module:finance', 'permission:client.read']);
    Route::match(['put', 'patch'], 'clients/{client}/order', [ClientOrderController::class, 'upsert'])->middleware(['module:finance', 'permission:finance-subscription.create']);

    Route::get('clients/{client}/contract', [ClientContractController::class, 'show'])->middleware(['module:contracts', 'permission:client.read']);
    Route::get('clients/{client}/contract/pdf', [ClientContractController::class, 'pdf'])->middleware(['module:contracts', 'permission:client.read']);
    Route::match(['put', 'patch'], 'clients/{client}/contract', [ClientContractController::class, 'upsert'])->middleware(['module:contracts', 'permission:client.update']);
    Route::match(['put', 'patch'], 'clients/{client}/contract/signature', [ClientContractController::class, 'updateSignature'])->middleware(['module:contracts', 'permission:client.update']);
    Route::post('clients/{client}/contract/document', [ClientContractController::class, 'uploadDocument'])->middleware(['module:contracts', 'permission:client.update']);
    Route::post('clients/{client}/contract/signature', [ClientContractController::class, 'sign'])->middleware('permission:contract.sign');
    Route::get('contract/portal', [ClientContractController::class, 'portal'])->middleware('permission:contract.sign');
    Route::post('contract/portal/signing-sessions', [PortalSigningController::class, 'start'])->middleware(['permission:contract.sign', 'throttle:20,1']);
    Route::post('contract/portal/signing-sessions/{session}/complete', [PortalSigningController::class, 'complete'])->middleware(['permission:contract.sign', 'throttle:20,1']);
    Route::get('contract/portal/document', [PortalSigningController::class, 'document'])->middleware('permission:contract.sign');

    Route::get('clients/{client}/contract/evidence', [ContractEvidenceController::class, 'index'])->middleware(['module:contracts', 'permission:client.read']);
    Route::get('clients/{client}/contract/evidence/{signature}/verify', [ContractEvidenceController::class, 'verify'])->middleware(['module:contracts', 'permission:client.read']);
    Route::get('clients/{client}/contract/evidence/{signature}/export', [ContractEvidenceController::class, 'export'])->middleware(['module:contracts', 'permission:client.read']);

    Route::get('drivers', [DriverController::class, 'index'])->middleware('permission:driver.read');
    Route::post('drivers', [DriverController::class, 'store'])->middleware('permission:driver.create');
    Route::get('drivers/{driver}', [DriverController::class, 'show'])->middleware('permission:driver.read');
    Route::match(['put', 'patch'], 'drivers/{driver}', [DriverController::class, 'update'])->middleware('permission:driver.update');
    Route::delete('drivers/{driver}', [DriverController::class, 'destroy'])->middleware('permission:driver.delete');

    Route::get('services', [ServiceController::class, 'index'])->middleware('permission:service.read');
    Route::post('services', [ServiceController::class, 'store'])->middleware('permission:service.create');
    Route::get('services/{service}', [ServiceController::class, 'show'])->middleware('permission:service.read');
    Route::match(['put', 'patch'], 'services/{service}', [ServiceController::class, 'update'])->middleware('permission:service.update');
    Route::delete('services/{service}', [ServiceController::class, 'destroy'])->middleware('permission:service.delete');

    Route::get('contracts', [ContractController::class, 'index'])->middleware('permission:contract.read');
    Route::post('contracts', [ContractController::class, 'store'])->middleware('permission:contract.create');
    Route::get('contracts/{contract}', [ContractController::class, 'show'])->middleware('permission:contract.read');
    Route::match(['put', 'patch'], 'contracts/{contract}', [ContractController::class, 'update'])->middleware('permission:contract.update');
    Route::delete('contracts/{contract}', [ContractController::class, 'destroy'])->middleware('permission:contract.delete');

    Route::get('vehicles/favorites', [VehicleFavoriteController::class, 'index'])->middleware('permission:vehicle.read');
    Route::put('vehicles/{vehicle}/favorite', [VehicleFavoriteController::class, 'store'])->middleware('permission:vehicle.read');
    Route::delete('vehicles/{vehicle}/favorite', [VehicleFavoriteController::class, 'destroy'])->middleware('permission:vehicle.read');
    Route::get('vehicles', [VehicleController::class, 'index'])->middleware('permission:vehicle.read');
    Route::get('vehicles/export', [VehicleController::class, 'export'])->middleware('permission:vehicle.read');
    Route::post('vehicles', [VehicleController::class, 'store'])->middleware('permission:vehicle.create');
    Route::get('vehicles/{vehicle}', [VehicleController::class, 'show'])->middleware('permission:vehicle.read');
    Route::match(['put', 'patch'], 'vehicles/{vehicle}', [VehicleController::class, 'update'])->middleware('permission:vehicle.update');
    Route::delete('vehicles/{vehicle}', [VehicleController::class, 'destroy'])->middleware('permission:vehicle.delete');
    Route::get('vehicles/{vehicle}/equipment-history', [VehicleController::class, 'assignmentHistory'])->middleware('permission:vehicle.read');
    Route::post('vehicles/{vehicle}/equipment/install', [VehicleController::class, 'installEquipment'])->middleware('permission:vehicle.update');
    Route::post('vehicles/{vehicle}/equipment/remove', [VehicleController::class, 'removeEquipment'])->middleware('permission:vehicle.update');
    Route::post('vehicles/{vehicle}/equipment/swap', [VehicleController::class, 'swapEquipment'])->middleware('permission:vehicle.update');
    Route::post('vehicles/{vehicle}/images', [VehicleController::class, 'storeImage'])->middleware('permission:vehicle.update');
    Route::delete('vehicles/{vehicle}/images/{image}', [VehicleController::class, 'destroyImage'])->middleware('permission:vehicle.update');
    Route::post('vehicles/{vehicle}/redundancies', [VehicleController::class, 'storeRedundancy'])->middleware('permission:vehicle.update');
    Route::delete('vehicles/{vehicle}/redundancies/{redundancy}', [VehicleController::class, 'destroyRedundancy'])->middleware('permission:vehicle.update');

    Route::get('vehicle-data/lookup', [VehicleDataController::class, 'lookup'])->middleware('permission:vehicle.read');

    Route::get('vehicle-data/config', [VehicleDataConfigController::class, 'show'])->middleware('permission:vehicle-data-config.read');
    Route::match(['put', 'patch'], 'vehicle-data/config', [VehicleDataConfigController::class, 'update'])->middleware('permission:vehicle-data-config.update');

    Route::get('stocks', [StockController::class, 'index'])->middleware('permission:stock.read');
    Route::post('stocks', [StockController::class, 'store'])->middleware('permission:stock.create');
    Route::get('stocks/{stock}', [StockController::class, 'show'])->middleware('permission:stock.read');
    Route::match(['put', 'patch'], 'stocks/{stock}', [StockController::class, 'update'])->middleware('permission:stock.update');
    Route::delete('stocks/{stock}', [StockController::class, 'destroy'])->middleware('permission:stock.delete');

    Route::get('equipments', [EquipmentController::class, 'index'])->middleware('permission:equipment.read');
    Route::post('equipments', [EquipmentController::class, 'store'])->middleware('permission:equipment.create');
    Route::get('equipments/{equipment}', [EquipmentController::class, 'show'])->middleware('permission:equipment.read');
    Route::match(['put', 'patch'], 'equipments/{equipment}', [EquipmentController::class, 'update'])->middleware('permission:equipment.update');
    Route::delete('equipments/{equipment}', [EquipmentController::class, 'destroy'])->middleware('permission:equipment.delete');
    Route::get('equipments/{equipment}/assignment-history', [EquipmentController::class, 'assignmentHistory'])->middleware('permission:equipment.read');
    Route::get('equipments/{equipment}/stock-movements', [EquipmentStockMovementController::class, 'index'])->middleware('permission:equipment.read');
    Route::get('equipments/{equipment}/raw-logs', EquipmentRawLogController::class)->middleware('permission:equipment.details.read');

    Route::get('devices/{device}/commands', [DeviceCommandController::class, 'index'])->middleware('permission:device.commands.send');
    Route::get('devices/{device}/commands/history', [DeviceCommandController::class, 'history'])->middleware('permission:device.commands.send');
    Route::post('devices/{device}/commands', [DeviceCommandController::class, 'store'])->middleware('permission:device.commands.send');

    Route::get('reports/commands', [ReportController::class, 'commands'])->middleware('permission:report.view');
    Route::get('reports/commands/export', [ReportController::class, 'commandsExport'])->middleware('permission:report.export');
    Route::get('reports/positions', [ReportController::class, 'positions'])->middleware('permission:report.view');
    Route::get('reports/positions/export', [ReportController::class, 'positionsExport'])->middleware('permission:report.export');
    Route::get('reports/stops', [ReportController::class, 'stops'])->middleware('permission:report.view');
    Route::get('reports/stops/export', [ReportController::class, 'stopsExport'])->middleware('permission:report.export');
    Route::get('reports/trips', [ReportController::class, 'trips'])->middleware('permission:report.view');
    Route::get('reports/events', [ReportController::class, 'events'])->middleware('permission:report.view');

    Route::get('checklists', [ChecklistController::class, 'index'])->middleware('permission:checklist.read');
    Route::post('checklists', [ChecklistController::class, 'store'])->middleware('permission:checklist.create');
    Route::get('checklists/{checklist}', [ChecklistController::class, 'show'])->middleware('permission:checklist.read');
    Route::match(['put', 'patch'], 'checklists/{checklist}', [ChecklistController::class, 'update'])->middleware('permission:checklist.update');
    Route::delete('checklists/{checklist}', [ChecklistController::class, 'destroy'])->middleware('permission:checklist.delete');

    Route::get('commissions', [CommissionController::class, 'index'])->middleware('permission:commission.read');

    Route::get('service-orders', [ServiceOrderController::class, 'index'])->middleware('permission:service-order.read');
    Route::get('service-orders/kanban', [ServiceOrderController::class, 'kanban'])->middleware('permission:service-order.read');
    Route::get('service-orders/calendar', [ServiceOrderController::class, 'calendar'])->middleware('permission:service-order.read');
    Route::post('service-orders', [ServiceOrderController::class, 'store'])->middleware('permission:service-order.create');
    Route::get('service-orders/{serviceOrder}', [ServiceOrderController::class, 'show'])->middleware('permission:service-order.read');
    Route::match(['put', 'patch'], 'service-orders/{serviceOrder}', [ServiceOrderController::class, 'update'])->middleware('permission:service-order.update');
    Route::delete('service-orders/{serviceOrder}', [ServiceOrderController::class, 'destroy'])->middleware('permission:service-order.delete');
    Route::patch('service-orders/{serviceOrder}/status', [ServiceOrderController::class, 'changeStatus'])->middleware('permission:service-order.change-status|service-order.cancel');
    Route::post('service-orders/{serviceOrder}/billing', [ServiceOrderController::class, 'generateBilling'])->middleware('permission:finance-billing.create');
    Route::post('service-orders/{serviceOrder}/photos', [ServiceOrderController::class, 'storePhoto'])->middleware('permission:service-order.update');
    Route::delete('service-orders/{serviceOrder}/photos/{photo}', [ServiceOrderController::class, 'destroyPhoto'])->middleware('permission:service-order.update');
    Route::get('service-orders/{serviceOrder}/history', [ServiceOrderController::class, 'history'])->middleware('permission:service-order.read');
    Route::get('service-orders/{serviceOrder}/pdf', [ServiceOrderController::class, 'pdf'])->middleware('permission:service-order.read');
    Route::get('service-orders/{serviceOrder}/loan-acceptance/signature', [ServiceOrderController::class, 'loanAcceptanceSignature'])->middleware('permission:service-order.read');
    Route::post('service-orders/{serviceOrder}/attachments', [ServiceOrderController::class, 'storeAttachment'])->middleware('permission:service-order.update');
    Route::get('service-orders/{serviceOrder}/attachments/{attachment}', [ServiceOrderController::class, 'downloadAttachment'])->middleware('permission:service-order.read');
    Route::get('service-orders/{serviceOrder}/checklists/{checklist}/questions/{question}/photos/{photo}', [ChecklistController::class, 'downloadPhoto'])->middleware('permission:service-order.read');
    Route::delete('service-orders/{serviceOrder}/attachments/{attachment}', [ServiceOrderController::class, 'destroyAttachment'])->middleware('permission:service-order.update');

    Route::post('scheduling/estimate', ScheduleEstimateController::class)->middleware('permission:service-order.read');
    Route::get('scheduling/agenda-signature', ScheduleAgendaSignatureController::class)->middleware('permission:service-order.read');
    Route::get('scheduling/address-search', AddressSearchController::class)->middleware('permission:service-order.read');

    Route::prefix('technician/service-orders')->middleware('permission:service-order.execute')->group(function (): void {
        Route::get('/', [TechnicianServiceOrderController::class, 'index']);
        Route::get('dashboard', [TechnicianServiceOrderController::class, 'dashboard']);
        Route::get('day', [TechnicianServiceOrderController::class, 'day']);
        Route::get('{serviceOrder}', [TechnicianServiceOrderController::class, 'show']);
        Route::patch('{serviceOrder}/status', [TechnicianServiceOrderController::class, 'changeStatus']);
        Route::get('{serviceOrder}/available-equipments', [TechnicianServiceOrderController::class, 'availableEquipments']);
        Route::put('{serviceOrder}/equipment', [TechnicianServiceOrderController::class, 'updateEquipment']);
        Route::post('{serviceOrder}/equipment-tests', [TechnicianServiceOrderController::class, 'storeEquipmentTest']);
        Route::get('{serviceOrder}/equipment-location', [TechnicianServiceOrderController::class, 'equipmentLocation']);
        Route::post('{serviceOrder}/loan-acceptance', [TechnicianServiceOrderController::class, 'storeLoanAcceptance']);
        Route::get('{serviceOrder}/loan-acceptance/signature', [TechnicianServiceOrderController::class, 'loanAcceptanceSignature']);
        Route::put('{serviceOrder}/installation-location', [TechnicianServiceOrderController::class, 'updateInstallationLocation']);
        Route::put('{serviceOrder}/checklists/{checklist}/answers', [TechnicianChecklistController::class, 'submit']);
        Route::post('{serviceOrder}/checklists/{checklist}/questions/{question}/photos', [TechnicianChecklistController::class, 'storePhoto']);
        Route::delete('{serviceOrder}/checklists/{checklist}/questions/{question}/photos/{photo}', [TechnicianChecklistController::class, 'destroyPhoto']);
        Route::get('{serviceOrder}/pdf', [TechnicianServiceOrderController::class, 'pdf']);
        Route::post('{serviceOrder}/attachments', [TechnicianServiceOrderController::class, 'storeAttachment']);
        Route::get('{serviceOrder}/attachments/{attachment}', [TechnicianServiceOrderController::class, 'downloadAttachment']);
    });

    Route::get('technician/work-day', [TechnicianWorkDayController::class, 'show'])
        ->middleware('permission:service-order.execute');
    Route::put('technician/work-day', [TechnicianWorkDayController::class, 'update'])
        ->middleware('permission:service-order.execute');

    Route::get('technician/checklist-photos/{photo}', [TechnicianChecklistController::class, 'downloadPhoto'])
        ->middleware('permission:service-order.execute');

    Route::get('finance/plans', [FinancePlanController::class, 'index'])->middleware('permission:finance-plan.read');
    Route::post('finance/plans', [FinancePlanController::class, 'store'])->middleware('permission:finance-plan.create');
    Route::get('finance/plans/{financePlan}', [FinancePlanController::class, 'show'])->middleware('permission:finance-plan.read');
    Route::match(['put', 'patch'], 'finance/plans/{financePlan}', [FinancePlanController::class, 'update'])->middleware('permission:finance-plan.update');
    Route::delete('finance/plans/{financePlan}', [FinancePlanController::class, 'destroy'])->middleware('permission:finance-plan.delete');

    Route::get('finance/subscriptions', [FinanceSubscriptionController::class, 'index'])->middleware('permission:finance-subscription.read');
    Route::post('finance/subscriptions/assign', [FinanceSubscriptionController::class, 'assign'])->middleware('permission:finance-subscription.create');
    Route::get('finance/subscriptions/{financeSubscription}', [FinanceSubscriptionController::class, 'show'])->middleware('permission:finance-subscription.read');
    Route::match(['put', 'patch'], 'finance/subscriptions/{financeSubscription}', [FinanceSubscriptionController::class, 'update'])->middleware('permission:finance-subscription.update');
    Route::post('finance/subscriptions/{financeSubscription}/cancel', [FinanceSubscriptionController::class, 'cancel'])->middleware('permission:finance-subscription.update');
    Route::post('finance/subscriptions/{financeSubscription}/reactivate', [FinanceSubscriptionController::class, 'reactivate'])->middleware('permission:finance-subscription.update');
    Route::post('finance/subscriptions/{financeSubscription}/next-billing', [FinanceSubscriptionController::class, 'nextBilling'])->middleware('permission:finance-billing.create');
    Route::patch('clients/{client}/plan', [FinanceSubscriptionController::class, 'updateClientPlan'])->middleware('permission:finance-subscription.create');

    Route::get('finance/clients/{client}/overview', FinanceClientOverviewController::class)->middleware('permission:finance-subscription.read');

    Route::get('finance/billings', [FinanceBillingController::class, 'index'])->middleware('permission:finance-billing.read');
    Route::post('finance/billings', [FinanceBillingController::class, 'store'])->middleware('permission:finance-billing.create');
    Route::get('finance/billings/{financeBilling}', [FinanceBillingController::class, 'show'])->middleware('permission:finance-billing.read');
    Route::match(['put', 'patch'], 'finance/billings/{financeBilling}', [FinanceBillingController::class, 'update'])->middleware('permission:finance-billing.update');
    Route::delete('finance/billings/{financeBilling}', [FinanceBillingController::class, 'destroy'])->middleware('permission:finance-billing.delete');
    Route::post('finance/billings/{financeBilling}/charge', [FinanceBillingController::class, 'charge'])->middleware('permission:finance-billing.charge');
    Route::post('finance/billings/{financeBilling}/cancel', [FinanceBillingController::class, 'cancel'])->middleware('permission:finance-billing.update');
    Route::post('finance/billings/{financeBilling}/mark-paid', [FinanceBillingController::class, 'markPaid'])->middleware('permission:finance-billing.update');

    Route::get('finance/payment-gateway-config', [FinancePaymentGatewayConfigController::class, 'show'])->middleware('permission:finance-gateway-config.read');
    Route::match(['put', 'patch'], 'finance/payment-gateway-config', [FinancePaymentGatewayConfigController::class, 'update'])->middleware('permission:finance-gateway-config.update');

    Route::get('finance/fiscal-settings', [FinanceFiscalController::class, 'show'])->middleware('permission:finance-gateway-config.read');
    Route::match(['put', 'patch'], 'finance/fiscal-settings', [FinanceFiscalController::class, 'update'])->middleware('permission:finance-gateway-config.update');
    Route::get('finance/fiscal-settings/services', [FinanceFiscalController::class, 'services'])->middleware('permission:finance-gateway-config.read');
    Route::get('finance/clients/{client}/fiscal-invoices', [FinanceFiscalController::class, 'index'])->middleware('permission:finance-billing.read');
    Route::post('finance/fiscal-invoices/{fiscalInvoice}/retry', [FinanceFiscalController::class, 'retry'])->middleware('permission:finance-billing.update');
    Route::post('finance/fiscal-invoices/{fiscalInvoice}/resend', [FinanceFiscalController::class, 'resend'])->middleware('permission:finance-billing.update');

    Route::get('finance/collection-settings', [FinanceCollectionSettingController::class, 'show'])->middleware('permission:finance-collection-config.read');
    Route::match(['put', 'patch'], 'finance/collection-settings', [FinanceCollectionSettingController::class, 'update'])->middleware('permission:finance-collection-config.update');

    Route::get('finance/dashboard', [FinanceDashboardController::class, 'index'])->middleware('permission:finance-dashboard.read');
    Route::get('finance/reports', [FinanceReportController::class, 'index'])->middleware('permission:finance-report.read');

    Route::get('finance/portal/access', [FinancePortalController::class, 'access'])->middleware('permission:finance-portal.view');
    Route::get('finance/portal/subscription', [FinancePortalController::class, 'subscription'])->middleware('permission:finance-portal.view');
    Route::get('finance/portal/billings', [FinancePortalController::class, 'billings'])->middleware('permission:finance-portal.view');
    Route::get('finance/portal/billings/{financeBilling}', [FinancePortalController::class, 'showBilling'])->middleware('permission:finance-portal.view');
    Route::post('finance/portal/billings/{financeBilling}/pay', [FinancePortalController::class, 'pay'])->middleware('permission:finance-portal.view');

    Route::get('tracking/status', [TrackingController::class, 'status'])->middleware('permission:tracking.read');
    Route::get('tracking/live', [TrackingController::class, 'live'])->middleware('permission:tracking.read');
    Route::get('tracking/equipments/live', [TrackingController::class, 'liveEquipments'])->middleware('permission:tracking.read');
    Route::get('tracking/vehicles/{vehicle}/history', [TrackingController::class, 'history'])->middleware('permission:tracking.read');
    Route::get('tracking/vehicles/{vehicle}/daily-summary', [TrackingController::class, 'dailySummary'])->middleware('permission:tracking.read');
    Route::get('tracking/vehicles/{vehicle}/anchor', [VehicleAnchorController::class, 'show'])->middleware('permission:tracking.read');
    Route::post('tracking/vehicles/{vehicle}/anchor', [VehicleAnchorController::class, 'store'])->middleware('permission:tracking.read');
    Route::delete('tracking/vehicles/{vehicle}/anchor', [VehicleAnchorController::class, 'destroy'])->middleware('permission:tracking.read');
    Route::post('tracking/share-links', [TrackingShareLinkController::class, 'store'])->middleware('permission:tracking.share');

    Route::get('dashboard/monitoring', [MonitoringDashboardController::class, 'index']);

    Route::get('geofences', [GeofenceController::class, 'index'])->middleware('permission:geofence.read');
    Route::get('geofences/map', [GeofenceController::class, 'map'])->middleware('permission:geofence.read');
    Route::post('geofences', [GeofenceController::class, 'store'])->middleware('permission:geofence.create');
    Route::get('geofences/{geofence}', [GeofenceController::class, 'show'])->middleware('permission:geofence.read');
    Route::match(['put', 'patch'], 'geofences/{geofence}', [GeofenceController::class, 'update'])->middleware('permission:geofence.update');
    Route::delete('geofences/{geofence}', [GeofenceController::class, 'destroy'])->middleware('permission:geofence.delete');

    Route::get('geofence-events', [GeofenceEventController::class, 'index'])->middleware('permission:geofence.read');

    Route::get('pois', [PoiController::class, 'index'])->middleware('permission:poi.read');
    Route::get('pois/map', [PoiController::class, 'map'])->middleware('permission:poi.read');
    Route::get('poi-categories', [PoiController::class, 'categories'])->middleware('permission:poi.read');
    Route::post('pois', [PoiController::class, 'store'])->middleware('permission:poi.create');
    Route::get('pois/{poi}', [PoiController::class, 'show'])->middleware('permission:poi.read');
    Route::match(['put', 'patch'], 'pois/{poi}', [PoiController::class, 'update'])->middleware('permission:poi.update');
    Route::delete('pois/{poi}', [PoiController::class, 'destroy'])->middleware('permission:poi.delete');

    Route::get('alerts', [AlertController::class, 'index'])->middleware('permission:alert.read');
    Route::get('alerts/map', [AlertController::class, 'map'])->middleware('permission:alert.read');
    Route::get('alerts/dashboard', [AlertController::class, 'dashboard'])->middleware('permission:alert.read');
    Route::get('alerts/{alert}', [AlertController::class, 'show'])->middleware('permission:alert.read');
    Route::post('alerts/{alert}/acknowledge', [AlertController::class, 'acknowledge'])->middleware('permission:alert.manage');
    Route::post('alerts/{alert}/resolve', [AlertController::class, 'resolve'])->middleware('permission:alert.manage');

    Route::get('alert-configs/portal', [AlertConfigPortalController::class, 'index'])->middleware('module:alerts');
    Route::put('alert-configs/portal/{type}', [AlertConfigPortalController::class, 'update'])->middleware('module:alerts');
    Route::get('alert-configs/client/{client}', [AlertConfigController::class, 'clientConfigs'])->middleware('permission:alert-config.read');

    Route::get('alert-sound-preferences', [AlertSoundPreferenceController::class, 'index'])->middleware('module:alerts');
    Route::put('alert-sound-preferences/{type}', [AlertSoundPreferenceController::class, 'update'])->middleware('module:alerts');

    Route::get('alert-configs', [AlertConfigController::class, 'index'])->middleware('permission:alert-config.read');
    Route::get('alert-configs/defaults', [AlertConfigController::class, 'defaults'])->middleware('module:alerts');
    Route::post('alert-configs', [AlertConfigController::class, 'store'])->middleware('permission:alert-config.update');
    Route::match(['put', 'patch'], 'alert-configs/{alertConfig}', [AlertConfigController::class, 'update'])->middleware('permission:alert-config.update');
    Route::delete('alert-configs/{alertConfig}', [AlertConfigController::class, 'destroy'])->middleware('permission:alert-config.update');

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read');
    Route::post('notifications/{notification}/click', [NotificationLogController::class, 'click'])
        ->name('notifications.click');

    Route::post('notifications/devices', [DeviceTokenController::class, 'store']);
    Route::delete('notifications/devices/{deviceToken}', [DeviceTokenController::class, 'destroy']);

    Route::get('notifications/sent', [NotificationLogController::class, 'index'])
        ->middleware('permission:notification.send');
    Route::post('notifications/send', [NotificationSendController::class, 'store'])
        ->middleware('permission:notification.send');

    Route::get('roles', [RoleController::class, 'index'])->middleware('permission:role.read');
    Route::post('roles', [RoleController::class, 'store'])->middleware('permission:role.create');
    Route::get('roles/{role}', [RoleController::class, 'show'])->middleware('permission:role.read');
    Route::match(['put', 'patch'], 'roles/{role}', [RoleController::class, 'update'])->middleware('permission:role.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:role.delete');

    Route::get('api-tokens', [ApiTokenController::class, 'index'])->middleware('permission:api-token.read');
    Route::post('api-tokens', [ApiTokenController::class, 'store'])->middleware('permission:api-token.create');
    Route::delete('api-tokens/{apiToken}', [ApiTokenController::class, 'destroy'])->middleware('permission:api-token.delete');

    Route::get('webhooks', [WebhookController::class, 'index'])->middleware('permission:webhook.read');
    Route::get('webhooks/events', [WebhookController::class, 'events'])->middleware('permission:webhook.read');
    Route::post('webhooks', [WebhookController::class, 'store'])->middleware('permission:webhook.create');
    Route::get('webhooks/{webhook}', [WebhookController::class, 'show'])->middleware('permission:webhook.read');
    Route::match(['put', 'patch'], 'webhooks/{webhook}', [WebhookController::class, 'update'])->middleware('permission:webhook.update');
    Route::delete('webhooks/{webhook}', [WebhookController::class, 'destroy'])->middleware('permission:webhook.delete');
    Route::get('webhooks/{webhook}/logs', [WebhookController::class, 'logs'])->middleware('permission:webhook.read');

    Route::get('audit', [AuditLogController::class, 'index'])->middleware('permission:audit.view');

    // Wiki de equipamentos: todas as empresas leem; só o umbrella edita.
    Route::get('wiki/equipments', [WikiEquipmentController::class, 'index']);
    Route::get('wiki/equipment-models/{wikiModel}', [WikiEquipmentController::class, 'show']);
    Route::middleware(['tenant.umbrella', 'permission:tenant.update'])->prefix('wiki')->group(function (): void {
        Route::post('manufacturers', [WikiEquipmentController::class, 'storeManufacturer']);
        Route::put('manufacturers/{wikiManufacturer}', [WikiEquipmentController::class, 'updateManufacturer']);
        Route::delete('manufacturers/{wikiManufacturer}', [WikiEquipmentController::class, 'destroyManufacturer']);
        Route::post('manufacturers/{wikiManufacturer}/models', [WikiEquipmentController::class, 'storeModel']);
        Route::put('equipment-models/{wikiModel}', [WikiEquipmentController::class, 'updateModel']);
        Route::delete('equipment-models/{wikiModel}', [WikiEquipmentController::class, 'destroyModel']);
    });

    // Consumo de APIs externas (Google, ...): dado de plataforma, só no umbrella.
    Route::middleware(['tenant.umbrella', 'permission:external-api.view'])->prefix('external-apis')->group(function (): void {
        Route::get('services', [ExternalApiController::class, 'services']);
        Route::get('metrics', [ExternalApiController::class, 'metrics']);
        Route::get('requests', [ExternalApiController::class, 'index']);
        Route::get('requests/{externalApiRequest}', [ExternalApiController::class, 'show']);
    });

    Route::post('uploads', FileUploadController::class);

    // Assistente de IA
    Route::get('assistant/conversations', [ConversationController::class, 'index'])->middleware('permission:assistant.view');
    Route::post('assistant/conversations', [ConversationController::class, 'store'])->middleware('permission:assistant.view');
    Route::get('assistant/conversations/{conversation}', [ConversationController::class, 'show'])->middleware('permission:assistant.view');
    Route::match(['put', 'patch'], 'assistant/conversations/{conversation}', [ConversationController::class, 'update'])->middleware('permission:assistant.view');
    Route::delete('assistant/conversations/{conversation}', [ConversationController::class, 'destroy'])->middleware('permission:assistant.view');
    Route::post('assistant/conversations/{conversation}/messages', [ChatController::class, 'send'])->middleware('permission:assistant.view');

    Route::get('crm/pipelines', [PipelineController::class, 'index'])->middleware('permission:crm-pipeline.view');
    Route::post('crm/pipelines', [PipelineController::class, 'store'])->middleware('permission:crm-pipeline.manage');
    Route::match(['put', 'patch'], 'crm/pipelines/{pipeline}', [PipelineController::class, 'update'])->middleware('permission:crm-pipeline.manage');
    Route::post('crm/pipelines/{pipeline}/stages', [PipelineStageController::class, 'store'])->middleware('permission:crm-pipeline.manage');
    Route::match(['put', 'patch'], 'crm/pipelines/{pipeline}/stages/{pipelineStage}', [PipelineStageController::class, 'update'])->middleware('permission:crm-pipeline.manage');
    Route::post('crm/pipelines/{pipeline}/stages/reorder', [PipelineStageController::class, 'reorder'])->middleware('permission:crm-pipeline.manage');

    Route::get('crm/leads', [LeadController::class, 'index'])->middleware('permission:crm-lead.view');
    Route::get('crm/leads/kanban', [LeadController::class, 'kanban'])->middleware('permission:crm-lead.view');
    Route::get('crm/leads/{lead}', [LeadController::class, 'show'])->middleware('permission:crm-lead.view');
    Route::match(['put', 'patch'], 'crm/leads/{lead}', [LeadController::class, 'update'])->middleware('permission:crm-lead.update');
    Route::patch('crm/leads/{lead}/stage', [LeadController::class, 'moveStage'])->middleware('permission:crm-lead.update');

    Route::get('crm/conversations', [ChatConversationController::class, 'index'])->middleware('permission:crm-conversation.view');
    Route::get('crm/conversations/{chatConversation}', [ChatConversationController::class, 'show'])->middleware('permission:crm-conversation.view');
    Route::get('crm/conversations/{chatConversation}/messages', [ChatConversationController::class, 'messages'])->middleware('permission:crm-conversation.view');
    Route::post('crm/conversations/{chatConversation}/messages', [ChatMessageController::class, 'store'])->middleware('permission:crm-conversation.reply');
    Route::post('crm/conversations/{chatConversation}/read', [ChatConversationController::class, 'markRead'])->middleware('permission:crm-conversation.view');
    Route::patch('crm/conversations/{chatConversation}/ai-mode', [ChatConversationController::class, 'aiMode'])->middleware('permission:crm-conversation.reply');

    Route::get('crm/messaging/providers', [MessagingConnectionController::class, 'providers'])->middleware('permission:crm-gateway.manage');
    Route::get('crm/messaging/connections', [MessagingConnectionController::class, 'index'])->middleware('permission:crm-gateway.manage');
    Route::post('crm/messaging/connections', [MessagingConnectionController::class, 'store'])->middleware('permission:crm-gateway.manage');
    Route::post('crm/messaging/evolution/bootstrap', [MessagingConnectionController::class, 'evolutionBootstrap'])->middleware('permission:crm-gateway.manage');
    Route::post('crm/messaging/connections/{messagingConnection}/evolution/connect', [MessagingConnectionController::class, 'evolutionConnect'])->middleware('permission:crm-gateway.manage');
    Route::get('crm/messaging/connections/{messagingConnection}/evolution/state', [MessagingConnectionController::class, 'evolutionState'])->middleware('permission:crm-gateway.manage');
    Route::match(['put', 'patch'], 'crm/messaging/connections/{messagingConnection}', [MessagingConnectionController::class, 'update'])->middleware('permission:crm-gateway.manage');

    Route::get('crm/ai/configuration', [CrmAiConfigurationController::class, 'show'])->middleware('permission:crm-ai.view');
    Route::match(['put', 'patch'], 'crm/ai/configuration', [CrmAiConfigurationController::class, 'update'])->middleware('permission:crm-ai.manage');
    Route::match(['put', 'patch'], 'crm/ai/stages/{pipelineStage}', [CrmAiConfigurationController::class, 'updateStage'])->middleware('permission:crm-ai.manage');
});
