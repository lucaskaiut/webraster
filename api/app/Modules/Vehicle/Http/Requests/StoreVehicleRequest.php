<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Alert\Enums\AlertType;
use App\Modules\Client\Models\Client;
use App\Modules\Equipment\Models\Equipment;
use App\Modules\Tenant\Support\Facades\TenantContext;
use App\Modules\Vehicle\Enums\VehicleTransmission;
use App\Modules\Vehicle\Enums\VehicleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreVehicleRequest extends FormRequest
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
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'plate' => [
                'required',
                'string',
                'max:10',
                // Redundâncias repetem a placa do veículo principal.
                Rule::unique('vehicles', 'plate')->where(
                    fn ($query) => $query->where('tenant_id', TenantContext::tenantId())
                        ->whereNull('deleted_at')
                        ->whereNull('primary_vehicle_id'),
                ),
            ],
            'chassis' => ['nullable', 'string', 'max:30'],
            'renavam' => ['nullable', 'string', 'max:20'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.((int) date('Y') + 1)],
            'vehicle_type' => ['nullable', Rule::enum(VehicleType::class)],
            'transmission' => ['nullable', Rule::enum(VehicleTransmission::class)],
            'odometer' => ['nullable', 'integer', 'min:0'],
            'max_speed_kmh' => ['nullable', 'integer', 'min:1', 'max:300'],
            'speed_hysteresis_percent' => ['nullable', 'integer', 'min:1', 'max:20'],
            'speed_min_duration_seconds' => ['nullable', 'integer', 'min:1', 'max:3600'],
            'average_consumption' => ['nullable', 'numeric', 'min:0'],
            'tank_capacity' => ['nullable', 'numeric', 'min:0'],
            'crlv_file' => ['nullable', 'string', 'max:255'],
            'fipe_code' => ['nullable', 'string', 'max:20'],
            'fipe_model_year' => ['nullable', 'string', 'max:10'],
            'fipe_fuel' => ['nullable', 'string', 'max:50'],
            'fipe_reference_month' => ['nullable', 'string', 'max:50'],
            'fipe_value' => ['nullable', 'string', 'max:50'],
            'fipe_model' => ['nullable', 'string', 'max:255'],
            'fipe_brand' => ['nullable', 'string', 'max:100'],
            'fipe_score' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'alert_configs' => ['sometimes', 'array'],
            'alert_configs.*.type' => [
                'required',
                'string',
                Rule::in(array_map(fn (AlertType $type) => $type->value, AlertType::configurable())),
            ],
            'alert_configs.*.is_enabled' => ['sometimes', 'boolean'],
            'alert_configs.*.notify_in_app' => ['sometimes', 'boolean'],
            'alert_configs.*.notify_monitoring' => ['sometimes', 'boolean'],
            'alert_configs.*.notify_push' => ['sometimes', 'boolean'],
            'alert_configs.*.notify_email' => ['sometimes', 'boolean'],
            'alert_configs.*.alarm_code' => ['sometimes', 'nullable', 'string', 'max:40'],
            'equipment_id' => ['nullable', 'integer', Rule::exists('equipments', 'id')->whereNull('deleted_at')],
            'equipment_notes' => ['nullable', 'string', 'max:5000'],
            'redundancy_equipment_id' => [
                'nullable',
                'integer',
                'different:equipment_id',
                Rule::exists('equipments', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $configs = $this->input('alert_configs');

            if (! is_array($configs)) {
                return;
            }

            $seen = [];

            foreach ($configs as $index => $config) {
                if (! is_array($config) || ! is_string($config['type'] ?? null)) {
                    continue;
                }

                $key = $config['type'] === AlertType::DEVICE_ALARM->value
                    ? $config['type'].'|'.strtolower(trim((string) ($config['alarm_code'] ?? '')))
                    : $config['type'];

                $attribute = "alert_configs.{$index}.type";

                if (isset($seen[$key])) {
                    $validator->errors()->add(
                        $attribute,
                        __('validation.distinct', ['attribute' => $attribute]),
                    );

                    continue;
                }

                $seen[$key] = true;
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $input = [];

        if ($this->filled('plate')) {
            $input['plate'] = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $this->input('plate')));
        }

        if ($this->filled('chassis')) {
            $input['chassis'] = strtoupper((string) $this->input('chassis'));
        }

        if ($this->filled('client_id') && ! is_numeric($this->input('client_id'))) {
            $client = Client::query()->where('uuid', $this->input('client_id'))->first();
            $input['client_id'] = $client?->getKey();
        }

        if ($this->filled('equipment_id') && ! is_numeric($this->input('equipment_id'))) {
            $equipment = Equipment::query()->where('uuid', $this->input('equipment_id'))->first();
            $input['equipment_id'] = $equipment?->getKey();
        }

        if ($this->filled('redundancy_equipment_id') && ! is_numeric($this->input('redundancy_equipment_id'))) {
            $equipment = Equipment::query()->where('uuid', $this->input('redundancy_equipment_id'))->first();
            $input['redundancy_equipment_id'] = $equipment?->getKey();
        }

        if ($input !== []) {
            $this->merge($input);
        }
    }
}
