<?php

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Client\Models\Client;
use App\Modules\Finance\Models\FinanceSubscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateFinanceBillingRequest extends FormRequest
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
            'subscription_id' => ['required_without:client_id', 'nullable', 'integer', Rule::exists('finance_subscriptions', 'id')->whereNull('deleted_at')],
            'due_at' => ['nullable', 'date', 'required_with:client_id'],

            // Cobrança avulsa: cliente, valor e descrição em vez da assinatura.
            'client_id' => ['required_without:subscription_id', 'nullable', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'amount_cents' => ['required_with:client_id', 'nullable', 'integer', 'min:1'],
            'discount_cents' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'description' => ['required_with:client_id', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.required_without' => 'Selecione o cliente.',
            'amount_cents.required_with' => 'Informe o valor.',
            'amount_cents.min' => 'Informe um valor maior que zero.',
            'due_at.required_with' => 'Informe o vencimento.',
            'description.required_with' => 'Informe a descrição.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('client_id') && ! is_numeric($this->input('client_id'))) {
            $this->merge([
                'client_id' => Client::query()->where('uuid', $this->input('client_id'))->value('id'),
            ]);
        }

        if ($this->filled('subscription_id') && ! is_numeric($this->input('subscription_id'))) {
            $this->merge([
                'subscription_id' => FinanceSubscription::query()
                    ->where('uuid', $this->input('subscription_id'))
                    ->value('id'),
            ]);
        }
    }
}
