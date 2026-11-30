<?php

namespace App\Modules\ServiceOrder\Http\Controllers;

use App\Modules\Client\Models\Client;
use App\Modules\Equipment\Models\Equipment;
use App\Modules\Finance\Http\Resources\FinanceBillingResource;
use App\Modules\ServiceOrder\Enums\ServiceOrderStatus;
use App\Modules\ServiceOrder\Http\Requests\ChangeServiceOrderStatusRequest;
use App\Modules\ServiceOrder\Http\Requests\GenerateServiceOrderBillingRequest;
use App\Modules\ServiceOrder\Http\Requests\StoreServiceOrderAttachmentRequest;
use App\Modules\ServiceOrder\Http\Requests\StoreServiceOrderPhotoRequest;
use App\Modules\ServiceOrder\Http\Requests\StoreServiceOrderRequest;
use App\Modules\ServiceOrder\Http\Requests\UpdateServiceOrderRequest;
use App\Modules\ServiceOrder\Http\Resources\ServiceOrderAttachmentResource;
use App\Modules\ServiceOrder\Http\Resources\ServiceOrderHistoryResource;
use App\Modules\ServiceOrder\Http\Resources\ServiceOrderPhotoResource;
use App\Modules\ServiceOrder\Http\Resources\ServiceOrderResource;
use App\Modules\ServiceOrder\Models\ServiceOrder;
use App\Modules\ServiceOrder\Models\ServiceOrderAttachment;
use App\Modules\ServiceOrder\Models\ServiceOrderPhoto;
use App\Modules\ServiceOrder\Services\ServiceOrderAttachmentService;
use App\Modules\ServiceOrder\Services\ServiceOrderLoanAcceptanceService;
use App\Modules\ServiceOrder\Services\ServiceOrderPdfService;
use App\Modules\ServiceOrder\Services\ServiceOrderService;
use App\Modules\Shared\Http\Controllers\ApiController;
use App\Modules\Shared\Support\PerPage;
use App\Modules\User\Models\User;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceOrderController extends ApiController
{
    public function __construct(
        private readonly ServiceOrderService $service,
        private readonly ServiceOrderAttachmentService $attachments,
        private readonly ServiceOrderPdfService $pdf,
        private readonly ServiceOrderLoanAcceptanceService $loanAcceptance,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', ServiceOrder::class);

        $orders = $this->service->paginate(
            PerPage::fromRequest($request, 15),
            $this->filters($request),
            $request->user(),
        );

        return $this->paginated(ServiceOrderResource::collection($orders));
    }

    public function kanban(Request $request): JsonResponse
    {
        $this->authorize('viewAny', ServiceOrder::class);

        $grouped = $this->service->kanban($this->filters($request), $request->user());

        $data = $grouped->map(fn ($items) => ServiceOrderResource::collection($items)->resolve());

        return $this->success($data);
    }

    public function calendar(Request $request): JsonResponse
    {
        $this->authorize('viewAny', ServiceOrder::class);

        $orders = $this->service->calendar($this->filters($request), $request->user());

        return $this->success(ServiceOrderResource::collection($orders));
    }

    public function show(ServiceOrder $serviceOrder): JsonResponse
    {
        $this->authorize('view', $serviceOrder);

        $serviceOrder->load([
            'client',
            'vehicle',
            'equipment',
            'technician',
            'creator',
            'completer',
            'canceller',
            'frustrator',
            'items.service',
            'photos',
            'attachments.uploader',
            'billings',
            'commission',
            'equipmentTests.user',
            'equipmentTests.equipment',
            'loanTermCollectedBy',
            'histories.user',
            'checklists.completedBy',
            'checklists.questions.options',
            'checklists.questions.answer.selectedOptions',
            'checklists.questions.answer.photos',
        ]);

        return $this->success(ServiceOrderResource::make($serviceOrder));
    }

    public function store(StoreServiceOrderRequest $request): JsonResponse
    {
        $this->authorize('create', ServiceOrder::class);

        $order = DB::transaction(function () use ($request): ServiceOrder {
            $order = $this->service->create(Arr::except($request->validated(), 'attachments'), $request->user());

            foreach ($request->file('attachments', []) as $file) {
                $this->attachments->store($order, $file, $request->user());
            }

            return $order->load('attachments.uploader');
        });

        return $this->created(ServiceOrderResource::make($order), 'Ordem de serviço criada.');
    }

    public function update(UpdateServiceOrderRequest $request, ServiceOrder $serviceOrder): JsonResponse
    {
        $this->authorize('update', $serviceOrder);

        $order = $this->service->update($serviceOrder, $request->validated(), $request->user());

        return $this->success(ServiceOrderResource::make($order), 'Ordem de serviço atualizada.');
    }

    public function destroy(ServiceOrder $serviceOrder): JsonResponse
    {
        $this->authorize('delete', $serviceOrder);

        $this->service->delete($serviceOrder);

        return $this->success(null, 'Ordem de serviço removida.');
    }

    public function changeStatus(ChangeServiceOrderStatusRequest $request, ServiceOrder $serviceOrder): JsonResponse
    {
        $data = $request->validated();
        $next = ServiceOrderStatus::from((string) $data['status']);

        $this->authorize('changeStatus', [$serviceOrder, $next]);

        $order = $this->service->changeStatus(
            $serviceOrder,
            $next,
            $request->user(),
            $next === ServiceOrderStatus::FRUSTRATED
                ? ($data['frustration_reason'] ?? null)
                : ($data['cancellation_reason'] ?? null),
            $data['execution_notes'] ?? null,
        );

        if ($request->hasFile('attachments')) {
            $this->attachments->storeForStatusChange($order, $request->file('attachments'), $request->user());
            $order->load('attachments.uploader');
        }

        return $this->success(ServiceOrderResource::make($order), 'Status atualizado.');
    }

    public function history(ServiceOrder $serviceOrder): JsonResponse
    {
        $this->authorize('view', $serviceOrder);

        $histories = $serviceOrder->histories()->with('user')->limit(100)->get();

        return $this->success(ServiceOrderHistoryResource::collection($histories));
    }

    public function generateBilling(GenerateServiceOrderBillingRequest $request, ServiceOrder $serviceOrder): JsonResponse
    {
        $this->authorize('generateBilling', $serviceOrder);

        $billing = $this->service->generateBilling(
            $serviceOrder,
            $request->user(),
            $request->validated('due_at'),
        );

        return $this->created(FinanceBillingResource::make($billing), 'Cobrança gerada.');
    }

    public function storePhoto(StoreServiceOrderPhotoRequest $request, ServiceOrder $serviceOrder): JsonResponse
    {
        $this->authorize('update', $serviceOrder);

        $photo = $this->service->addPhoto($serviceOrder, $request->validated('path'));

        return $this->created(ServiceOrderPhotoResource::make($photo), 'Foto adicionada.');
    }

    public function destroyPhoto(ServiceOrder $serviceOrder, ServiceOrderPhoto $photo): JsonResponse
    {
        $this->authorize('update', $serviceOrder);

        $this->service->removePhoto($serviceOrder, $photo);

        return $this->success(null, 'Foto removida.');
    }

    public function pdf(ServiceOrder $serviceOrder): StreamedResponse
    {
        $this->authorize('view', $serviceOrder);

        return $this->pdf->download($serviceOrder);
    }

    public function loanAcceptanceSignature(ServiceOrder $serviceOrder): StreamedResponse
    {
        $this->authorize('view', $serviceOrder);

        return $this->loanAcceptance->signature($serviceOrder);
    }

    public function storeAttachment(StoreServiceOrderAttachmentRequest $request, ServiceOrder $serviceOrder): JsonResponse
    {
        $this->authorize('update', $serviceOrder);

        $attachment = $this->attachments->store($serviceOrder, $request->file('file'), $request->user());

        return $this->created(ServiceOrderAttachmentResource::make($attachment), 'Anexo adicionado.');
    }

    public function downloadAttachment(ServiceOrder $serviceOrder, ServiceOrderAttachment $attachment): StreamedResponse
    {
        $this->authorize('view', $serviceOrder);

        return $this->attachments->download($serviceOrder, $attachment);
    }

    public function destroyAttachment(ServiceOrder $serviceOrder, ServiceOrderAttachment $attachment): JsonResponse
    {
        $this->authorize('update', $serviceOrder);

        $this->attachments->delete($serviceOrder, $attachment);

        return $this->success(null, 'Anexo removido.');
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        $filters = [
            'search' => $request->string('search')->toString() ?: null,
            'status' => $request->string('status')->toString() ?: null,
            'priority' => $request->string('priority')->toString() ?: null,
            'from' => $request->string('from')->toString() ?: null,
            'to' => $request->string('to')->toString() ?: null,
        ];

        if ($request->filled('client_id')) {
            $filters['client_id'] = Client::query()->where('uuid', $request->string('client_id')->toString())->value('id');
        }

        if ($request->filled('vehicle_id')) {
            $filters['vehicle_id'] = Vehicle::query()->where('uuid', $request->string('vehicle_id')->toString())->value('id');
        }

        if ($request->filled('technician_id')) {
            $filters['technician_id'] = User::query()->where('uuid', $request->string('technician_id')->toString())->value('id');
        }

        if ($request->filled('equipment_id')) {
            $filters['equipment_id'] = Equipment::query()->where('uuid', $request->string('equipment_id')->toString())->value('id');
        }

        return $filters;
    }
}
