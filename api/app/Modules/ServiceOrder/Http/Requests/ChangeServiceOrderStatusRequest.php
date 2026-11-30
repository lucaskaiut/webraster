<?php

namespace App\Modules\ServiceOrder\Http\Requests;

use App\Modules\ServiceOrder\Enums\ServiceOrderStatus;
use App\Modules\ServiceOrder\Services\ServiceOrderAttachmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeServiceOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ServiceOrderStatus::class)],
            'cancellation_reason' => ['nullable', 'string', 'max:2000'],
            'frustration_reason' => ['nullable', 'string', 'max:2000'],
            // Comprovantes do cancelamento/frustração (requisição multipart).
            'attachments' => [
                'sometimes',
                'array',
                'max:'.ServiceOrderAttachmentService::MAX_ON_STATUS_CHANGE,
                'prohibited_unless:status,'.ServiceOrderStatus::CANCELLED->value.','.ServiceOrderStatus::FRUSTRATED->value,
            ],
            'attachments.*' => ServiceOrderAttachmentService::fileRules(),
            'execution_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attachments.prohibited_unless' => 'Arquivos só podem acompanhar o cancelamento ou a frustração da OS.',
            'attachments.max' => 'Envie no máximo '.ServiceOrderAttachmentService::MAX_ON_STATUS_CHANGE.' arquivos.',
            ...ServiceOrderAttachmentService::fileMessages('attachments.*'),
        ];
    }
}
