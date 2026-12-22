import type { GpsPosition } from '@/shared/types/models'

export const MOVING_KMH = 2
const KNOTS_TO_KMH = 1.852

export function speedKmh(speed: number | null | undefined): number | null {
  if (speed === null || speed === undefined || Number.isNaN(speed)) return null

  return speed * KNOTS_TO_KMH
}

export function haversineMeters(
  from: Pick<GpsPosition, 'latitude' | 'longitude'>,
  to: Pick<GpsPosition, 'latitude' | 'longitude'>,
): number {
  const toRad = (value: number) => (value * Math.PI) / 180
  const earth = 6371000
  const dLat = toRad(to.latitude - from.latitude)
  const dLng = toRad(to.longitude - from.longitude)
  const a =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(toRad(from.latitude)) * Math.cos(toRad(to.latitude)) * Math.sin(dLng / 2) ** 2

  return 2 * earth * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))
}

type RoutePoint = Pick<
  GpsPosition,
  'latitude' | 'longitude' | 'recorded_at' | 'speed' | 'ignition'
>

export interface RouteStats {
  distanceMeters: number
  /** Tempo com a ignição ligada. */
  activeMs: number
  /** Tempo com a ignição desligada. */
  stoppedMs: number
  maxSpeedKmh: number | null
  /** Quantas vezes a ignição foi desligada no período. */
  stops: number
}

/**
 * Resumo do percurso. Só conta como parada quando a ignição é desligada:
 * semáforo e trânsito, com o veículo ligado, não entram. Rastreadores que não
 * informam a ignição usam o movimento no lugar dela.
 */
export function summarizeRoute(route: RoutePoint[]): RouteStats {
  const stats: RouteStats = {
    distanceMeters: 0,
    activeMs: 0,
    stoppedMs: 0,
    maxSpeedKmh: route.length === 0 ? null : 0,
    stops: 0,
  }

  const hasIgnition = route.some((point) => typeof point.ignition === 'boolean')
  let active: boolean | null = null
  let previous: RoutePoint | null = null

  for (const point of route) {
    const kmh = speedKmh(point.speed) ?? 0
    stats.maxSpeedKmh = Math.max(stats.maxSpeedKmh ?? 0, kmh)

    if (previous) {
      stats.distanceMeters += haversineMeters(previous, point)

      const elapsed = Math.max(
        0,
        new Date(point.recorded_at).getTime() - new Date(previous.recorded_at).getTime(),
      )

      if (active === true) stats.activeMs += elapsed
      if (active === false) stats.stoppedMs += elapsed
    }

    // Posição sem ignição mantém o último estado conhecido.
    const next: boolean | null = hasIgnition ? (point.ignition ?? active) : kmh >= MOVING_KMH

    if (active === true && next === false) stats.stops += 1

    active = next
    previous = point
  }

  return stats
}
