<?php

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Finance\Models\FinanceFiscalSetting;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFinanceFiscalSettingRequest extends FormRequest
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
        $rules = [
            'municipal_service_id' => ['present', 'nullable', 'string', 'max:255'],
            'municipal_service_code' => ['nullable', 'required_without:municipal_service_id', 'string', 'max:255'],
            'municipal_service_name' => ['required', 'string', 'max:255'],
            'service_description' => ['required', 'string', 'max:1000'],
            'observations' => ['nullable', 'string', 'max:1000'],
            'retain_iss' => ['required', 'boolean'],
            'taxes' => ['required', 'array'],
        ];

        foreach (FinanceFiscalSetting::RATES as $rate) {
            $rules["taxes.{$rate}"] = ['required', 'numeric', 'min:0', 'max:100'];
        }

        foreach (FinanceFiscalSetting::CODES as $code) {
            $rules["taxes.{$code}"] = ['nullable', 'string', 'max:60'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'municipal_service_code.required_without' => 'Escolha o serviço ou informe o código do serviço municipal.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'municipal_service_name' => 'nome do serviço',
            'service_description' => 'descrição do serviço',
            'observations' => 'observações',
        ];
    }
}
