import { http } from '@/shared/api/http'
import type { ApiResponse, ListParams, PaginatedResponse } from '@/shared/types/api'
import type {
  EquipmentAssignmentEvent,
  Vehicle,
  VehicleImage,
  VehicleTransmission,
} from '@/shared/types/models'

import type { AlertTypeValue } from '@/modules/alerts/lib/alert-types'

export interface VehicleListParams extends Omit<ListParams, 'per_page'> {
  per_page?: number | 'all'
  client_id?: string
  /** Exclui os veículos do cliente informado (busca de candidatos a compartilhamento). */
  exclude_client_id?: string
  /** Filtro de último sinal: online | offline_up_to_24h | offline_24h_to_36h | offline_over_36h. */
  last_signal?: string
}

export interface VehicleAlertConfigPayload {
  type: AlertTypeValue
  alarm_code?: string | null
  is_enabled: boolean
  notify_in_app: boolean
  notify_monitoring: boolean
  notify_push: boolean
  notify_email: boolean
}

export interface VehiclePayload {
  client_id: string
  plate: string
  chassis?: string | null
  renavam?: string | null
  brand?: string | null
  model?: string | null
  color?: string | null
  year?: number | null
  vehicle_type?: number | null
  transmission?: VehicleTransmission | null
  odometer?: number | null
  max_speed_kmh?: number | null
  speed_hysteresis_percent?: number | null
  speed_min_duration_seconds?: number | null
  average_consumption?: number | null
  tank_capacity?: number | null
  crlv_file?: string | null
  fipe_code?: string | null
  fipe_model_year?: string | null
  fipe_fuel?: string | null
  fipe_reference_month?: string | null
  fipe_value?: string | null
  fipe_model?: string | null
  fipe_brand?: string | null
  fipe_score?: number | null
  is_active?: boolean
  alert_configs?: VehicleAlertConfigPayload[]
  equipment_id?: string | null
  equipment_notes?: string | null
  /** Segundo rastreador no mesmo veículo (somente no cadastro). */
  redundancy_equipment_id?: string | null
}

export interface AssignmentPayload {
  equipment_id?: string
  notes?: string | null
  occurred_at?: string | null
}

export interface AssignmentResult {
  vehicle: Vehicle
  event: EquipmentAssignmentEvent
}

export const vehiclesService = {
  async list(params: VehicleListParams): Promise<PaginatedResponse<Vehicle>> {
    const response = await http.get<PaginatedResponse<Vehicle>>('/vehicles', { params })

    return response.data
  },

  /** Exportação XLSX da listagem (respeita busca, filtros e ordenação). */
  async export(
    params: Pick<VehicleListParams, 'search' | 'client_id' | 'sort' | 'last_signal'>,
  ): Promise<Blob> {
    const response = await http.get('/vehicles/export', { params, responseType: 'blob' })

    return response.data as Blob
  },

  async get(id: string): Promise<Vehicle> {
    const response = await http.get<ApiResponse<Vehicle>>(`/vehicles/${id}`)

    return response.data.data
  },

  async create(payload: VehiclePayload): Promise<Vehicle> {
    const response = await http.post<ApiResponse<Vehicle>>('/vehicles', payload)

    return response.data.data
  },

  async update(id: string, payload: VehiclePayload): Promise<Vehicle> {
    const response = await http.put<ApiResponse<Vehicle>>(`/vehicles/${id}`, payload)

    return response.data.data
  },

  async remove(id: string): Promise<void> {
    await http.delete(`/vehicles/${id}`)
  },

  async history(id: string): Promise<EquipmentAssignmentEvent[]> {
    const response = await http.get<ApiResponse<EquipmentAssignmentEvent[]>>(
      `/vehicles/${id}/equipment-history`,
    )

    return response.data.data
  },

  async install(id: string, payload: AssignmentPayload): Promise<AssignmentResult> {
    const response = await http.post<ApiResponse<AssignmentResult>>(
      `/vehicles/${id}/equipment/install`,
      payload,
    )

    return response.data.data
  },

  async removeEquipment(id: string, payload: AssignmentPayload = {}): Promise<AssignmentResult> {
    const response = await http.post<ApiResponse<AssignmentResult>>(
      `/vehicles/${id}/equipment/remove`,
      payload,
    )

    return response.data.data
  },

  async swap(id: string, payload: AssignmentPayload): Promise<AssignmentResult> {
    const response = await http.post<ApiResponse<AssignmentResult>>(
      `/vehicles/${id}/equipment/swap`,
      payload,
    )

    return response.data.data
  },

  /** Cadastra um segundo rastreador no veículo (clone com outro equipamento). */
  async addRedundancy(id: string, payload: AssignmentPayload): Promise<Vehicle> {
    const response = await http.post<ApiResponse<Vehicle>>(`/vehicles/${id}/redundancies`, payload)

    return response.data.data
  },

  async removeRedundancy(id: string, redundancyId: string): Promise<void> {
    await http.delete(`/vehicles/${id}/redundancies/${redundancyId}`)
  },

  async addImage(id: string, path: string): Promise<VehicleImage> {
    const response = await http.post<ApiResponse<VehicleImage>>(`/vehicles/${id}/images`, { path })

    return response.data.data
  },

  async removeImage(id: string, imageId: string): Promise<void> {
    await http.delete(`/vehicles/${id}/images/${imageId}`)
  },
}
