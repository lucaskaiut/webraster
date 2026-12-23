import { http } from '@/shared/api/http'
import type { ApiResponse } from '@/shared/types/api'

export interface WikiManufacturer {
  id: string
  name: string
  /** Porta do servidor para os rastreadores da marca. */
  port: number | null
  models: Array<{ id: string; name: string }>
}

export interface WikiEquipmentModel {
  id: string
  name: string
  manufacturer_id: string
  manufacturer_name: string
  content: string | null
  updated_by_name: string | null
  updated_at: string | null
}

export interface WikiModelPayload {
  name: string
  content: string | null
}

export const wikiService = {
  async equipments(): Promise<WikiManufacturer[]> {
    const response = await http.get<ApiResponse<WikiManufacturer[]>>('/wiki/equipments')
    return response.data.data
  },

  async model(id: string): Promise<WikiEquipmentModel> {
    const response = await http.get<ApiResponse<WikiEquipmentModel>>(`/wiki/equipment-models/${id}`)
    return response.data.data
  },

  /** Sem id, cria; com id, altera. Sem `port`, a porta atual é mantida. */
  async saveManufacturer(
    payload: { name: string; port?: number | null },
    id?: string,
  ): Promise<void> {
    if (id) await http.put(`/wiki/manufacturers/${id}`, payload)
    else await http.post('/wiki/manufacturers', payload)
  },

  async deleteManufacturer(id: string): Promise<void> {
    await http.delete(`/wiki/manufacturers/${id}`)
  },

  async createModel(manufacturerId: string, payload: WikiModelPayload): Promise<WikiEquipmentModel> {
    const response = await http.post<ApiResponse<WikiEquipmentModel>>(
      `/wiki/manufacturers/${manufacturerId}/models`,
      payload,
    )
    return response.data.data
  },

  async updateModel(id: string, payload: WikiModelPayload): Promise<WikiEquipmentModel> {
    const response = await http.put<ApiResponse<WikiEquipmentModel>>(
      `/wiki/equipment-models/${id}`,
      payload,
    )
    return response.data.data
  },

  async deleteModel(id: string): Promise<void> {
    await http.delete(`/wiki/equipment-models/${id}`)
  },
}
