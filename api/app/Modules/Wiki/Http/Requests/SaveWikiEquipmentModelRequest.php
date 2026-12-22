<?php

namespace App\Modules\Wiki\Http\Requests;

use App\Modules\Wiki\Models\WikiEquipmentModel;
use App\Modules\Wiki\Models\WikiManufacturer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveWikiEquipmentModelRequest extends FormRequest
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
        $manufacturer = $this->route('wikiManufacturer');
        $model = $this->route('wikiModel');
        $manufacturerId = $manufacturer instanceof WikiManufacturer
            ? $manufacturer->getKey()
            : ($model instanceof WikiEquipmentModel ? $model->wiki_manufacturer_id : null);

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('wiki_equipment_models', 'name')
                    ->where('wiki_manufacturer_id', $manufacturerId)
                    ->ignore($model),
            ],
            'content' => ['nullable', 'string', 'max:200000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome do modelo.',
            'name.unique' => 'Este fabricante já tem um modelo com esse nome.',
            'content.max' => 'O texto está muito grande.',
        ];
    }
}
