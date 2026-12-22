import type { Vehicle } from '@/shared/types/models'

/**
 * Nome do veículo em filtros e seletores: placa, detalhes e o aviso de
 * redundância, que tem a mesma placa e o mesmo modelo do veículo principal.
 */
export function vehicleOptionLabel(
  vehicle: Pick<Vehicle, 'plate' | 'is_redundancy'>,
  ...details: Array<string | null | undefined>
): string {
  return [vehicle.plate, ...details, vehicle.is_redundancy ? 'Redundância' : null]
    .filter(Boolean)
    .join(' · ')
}
