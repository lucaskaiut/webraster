<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Client\Models\Client;
use App\Modules\Finance\Enums\PaymentMethod;
use App\Modules\Finance\Http\Requests\ChargeFinanceBillingRequest;
use App\Modules\Finance\Http\Requests\GenerateFinanceBillingRequest;
use App\Modules\Finance\Http\Requests\UpdateFinanceBillingRequest;
use App\Modules\Finance\Http\Resources\FinanceBillingResource;
use App\Modules\Finance\Models\FinanceBilling;
use App\Modules\Finance\Models\FinanceSubscription;
use App\Modules\Finance\Services\BillingChargeService;
use App\Modules\Finance\Services\FinanceBillingService;
use App\Modules\Finance\Services\LateFeeService;
use App\Modules\Shared\Http\Controllers\ApiController;
use App\Modules\Shared\Support\PerPage;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceBillingController extends ApiController
{
    public function __construct(
        private readonly FinanceBillingService $service,
        private readonly BillingChargeService $chargeService,
        private readonly LateFeeService $lateFees,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', FinanceBilling::class);

        $billings = $this->service->paginate(
            PerPage::fromRequest($request, 15),
            [
                'search' => $request->string('search')->toString() ?: null,
                'status' => $request->string('status')->toString() ?: null,
                'client_id' => $request->string('client_id')->toString() ?: null,
                'subscription_id' => $request->string('subscription_id')->toString() ?: null,
                'due_from' => $request->string('due_from')->toString() ?: null,
                'due_to' => $request->string('due_to')->toString() ?: null,
            ],
        );

        return $this->paginated(FinanceBillingResource::collection($billings));
    }

    public function show(FinanceBilling $financeBilling): JsonResponse
    {
        $this->authorize('view', $financeBilling);

        $this->lateFees->sync($financeBilling);

        $financeBilling->load(['client', 'subscription.plan', 'serviceOrder', 'events']);

        return $this->success(FinanceBillingResource::make($financeBilling));
    }

    public function store(GenerateFinanceBillingRequest $request): JsonResponse
    {
        $this->authorize('create', FinanceBilling::class);

        $data = $request->validated();

        if (empty($data['subscription_id'])) {
            $client = Client::query()->findOrFail($data['client_id']);
            $this->authorize('view', $client);

            $billing = $this->service->generateStandalone(
                $client,
                (int) $data['amount_cents'],
                (string) $data['due_at'],
                (string) $data['description'],
                (int) ($data['discount_cents'] ?? 0),
                $request->user(),
            );

            return $this->created(FinanceBillingResource::make($billing), 'Cobrança gerada.');
        }

        $subscription = FinanceSubscription::query()->findOrFail($data['subscription_id']);
        $due = isset($data['due_at']) ? Carbon::parse($data['due_at']) : null;

        $billing = $this->service->generateForSubscription($subscription, $due);

        return $this->created(FinanceBillingResource::make($billing), 'Cobrança gerada.');
    }

    public function charge(ChargeFinanceBillingRequest $request, FinanceBilling $financeBilling): JsonResponse
    {
        $this->authorize('charge', $financeBilling);

        $data = $request->validated();
        $billing = $this->chargeService->charge(
            $financeBilling,
            PaymentMethod::from((string) $data['payment_method']),
            $data,
            $request->user(),
        );

        return $this->success(FinanceBillingResource::make($billing), 'Cobrança enviada ao gateway.');
    }

    public function update(UpdateFinanceBillingRequest $request, FinanceBilling $financeBilling): JsonResponse
    {
        $this->authorize('update', $financeBilling);

        $billing = $this->service->update($financeBilling, $request->validated(), $request->user());

        return $this->success(FinanceBillingResource::make($billing), 'Cobrança atualizada.');
    }

    public function cancel(FinanceBilling $financeBilling): JsonResponse
    {
        $this->authorize('cancel', $financeBilling);

        $billing = $this->service->cancel($financeBilling, request()->user());

        return $this->success(FinanceBillingResource::make($billing), 'Cobrança cancelada.');
    }

    public function destroy(FinanceBilling $financeBilling): JsonResponse
    {
        $this->authorize('delete', $financeBilling);

        $this->service->delete($financeBilling, request()->user());

        return $this->success(null, 'Cobrança excluída.');
    }

    public function markPaid(Request $request, FinanceBilling $financeBilling): JsonResponse
    {
        $this->authorize('update', $financeBilling);

        $paidAmount = $request->filled('paid_amount_cents')
            ? (int) $request->integer('paid_amount_cents')
            : null;

        $billing = $this->service->markPaid($financeBilling, $paidAmount);

        return $this->success(FinanceBillingResource::make($billing), 'Cobrança liquidada.');
    }
}
