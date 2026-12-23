<?php

namespace App\Modules\Wiki\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveWikiManufacturerRequest extends FormRequest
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
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('wiki_manufacturers', 'name')->ignore($this->route('wikiManufacturer')),
            ],
            // A wiki só renomeia: sem o campo, a porta continua como está.
            'port' => ['sometimes', 'nullable', 'integer', 'between:1,65535'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome do fabricante.',
            'name.unique' => 'Este fabricante já existe.',
            'port.integer' => 'Informe a porta só com números.',
            'port.between' => 'A porta deve estar entre 1 e 65535.',
        ];
    }
}
