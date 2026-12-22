import { APIProvider, Map, AdvancedMarker, useMap } from '@vis.gl/react-google-maps'
import { useEffect, useMemo, useRef, type ReactNode } from 'react'
import { Crosshair, Locate } from 'lucide-react'
import type { Geofence, GpsPosition, Poi, TrackingLiveVehicle } from '@/shared/types/models'
import { cn } from '@/shared/utils/cn'
import { connectionStatus, hasActiveAlarm, motionStatus, vehicleLabel } from '../lib/tracking'
import { vehicleTypeIcon } from '@/modules/vehicles/lib/vehicle-types'
import { MapLayerToggles, MapLayersOverlay } from './MapLayers'

export type MarkerInfoOptions = {
  plate: boolean
  vehicle: boolean
  driver: boolean
}

const DEFAULT_CENTER = { lat: -15.78, lng: -47.93 }
const DEFAULT_ZOOM = 4
const MAP_ID = 'dcf6e3453c5e5331850f50ef'

function toLatLng(point: { latitude: number; longitude: number }): google.maps.LatLngLiteral {
  return { lat: point.latitude, lng: point.longitude }
}

function CameraController({
  vehicles,
  selectedId,
  route,
  follow,
  fitRequest,
}: {
  vehicles: TrackingLiveVehicle[]
  selectedId: string | null
  route: GpsPosition[]
  follow: boolean
  fitRequest: { id: number; target: 'fleet' | 'vehicle' | 'route' } | null
}) {
  const map = useMap()
  const lastFitId = useRef<number | null>(null)
  const didInitialFit = useRef(false)

  useEffect(() => {
    if (!map) return

    const fit = (points: google.maps.LatLngLiteral[], padding = 72) => {
      if (points.length === 0) return
      if (points.length === 1) {
        map.setCenter(points[0])
        map.setZoom(16)
        return
      }
      const bounds = new google.maps.LatLngBounds()
      points.forEach((point) => bounds.extend(point))
      map.fitBounds(bounds, padding)
    }

    if (fitRequest && lastFitId.current !== fitRequest.id) {
      lastFitId.current = fitRequest.id
      if (fitRequest.target === 'route' && route.length > 0) {
        fit(route.map(toLatLng))
        return
      }
      if (fitRequest.target === 'vehicle') {
        const selected = vehicles.find((item) => item.id === selectedId && item.position)
        if (selected?.position) fit([toLatLng(selected.position)])
        return
      }
      const fleet = vehicles.filter((item) => item.position).map((item) => toLatLng(item.position!))
      fit(fleet.length > 0 ? fleet : [DEFAULT_CENTER])
      if (fleet.length === 0) map.setZoom(DEFAULT_ZOOM)
      return
    }

    if (!didInitialFit.current) {
      const fleet = vehicles.filter((item) => item.position).map((item) => toLatLng(item.position!))
      if (fleet.length === 0) return
      didInitialFit.current = true
      fit(fleet)
    }
  }, [map, vehicles, selectedId, route, fitRequest])

  useEffect(() => {
    if (!map || !follow) return
    const selected = vehicles.find((item) => item.id === selectedId && item.position)
    if (!selected?.position) return
    map.panTo(toLatLng(selected.position))
  }, [map, follow, selectedId, vehicles])

  return null
}

function RouteLayer({ route }: { route: GpsPosition[] }) {
  const map = useMap()

  useEffect(() => {
    if (!map || route.length < 2) return

    const polyline = new google.maps.Polyline({
      path: route.map(toLatLng),
      geodesic: true,
      strokeColor: '#0f766e',
      strokeOpacity: 1,
      strokeWeight: 5,
      zIndex: 2,
      map,
      icons: [
        {
          icon: {
            path: google.maps.SymbolPath.FORWARD_CLOSED_ARROW,
            scale: 3,
            fillColor: '#0f766e',
            fillOpacity: 1,
            strokeColor: '#ffffff',
            strokeWeight: 1,
          },
          offset: '40px',
          repeat: '72px',
        },
      ],
    })

    return () => polyline.setMap(null)
  }, [map, route])

  if (route.length === 0) return null

  const start = route[0]
  const end = route[route.length - 1]

  return (
    <>
      {start && (
        <AdvancedMarker position={toLatLng(start)} zIndex={5}>
          <div className="rounded-full bg-emerald-600 px-2 py-0.5 text-[11px] font-semibold text-white">Início</div>
        </AdvancedMarker>
      )}
      {end && end.id !== start?.id && (
        <AdvancedMarker position={toLatLng(end)} zIndex={5}>
          <div className="rounded-full bg-rose-600 px-2 py-0.5 text-[11px] font-semibold text-white">Fim</div>
        </AdvancedMarker>
      )}
    </>
  )
}

function VehicleMarker({
  vehicle,
  selected,
  info,
  onSelect,
}: {
  vehicle: TrackingLiveVehicle
  selected: boolean
  info: MarkerInfoOptions
  onSelect: (id: string) => void
}) {
  if (!vehicle.position) return null

  const status = connectionStatus(vehicle)
  const alarm = hasActiveAlarm(vehicle)
  const motion = motionStatus(vehicle)
  const ignition = vehicle.position?.ignition ?? null
  const statusRing =
    motion === 'moving'
      ? 'ring-blue-500'
      : ignition === true
        ? 'ring-success'
        : ignition === false
          ? 'ring-danger'
          : null
  const TypeIcon = vehicleTypeIcon(vehicle.vehicle_type)
  const label = vehicleLabel(vehicle)
  const driverName = vehicle.driver?.name ?? null

  return (
    <AdvancedMarker
      position={toLatLng(vehicle.position)}
      onClick={() => onSelect(vehicle.id)}
      title={vehicle.is_redundancy ? `${vehicle.plate} · Redundância` : vehicle.plate}
      zIndex={selected ? 5 : alarm ? 4 : vehicle.is_redundancy ? 1 : 2}
    >
      {/* Redundância: marcador quadrado com "R", erguido por uma haste até o ponto
          exato, para não ficar escondido sob o veículo principal no mesmo lugar. */}
      <div
        className={cn(
          'flex items-center',
          vehicle.is_redundancy ? 'flex-col-reverse' : 'flex-col',
        )}
      >
        {vehicle.is_redundancy && (
          <span className="h-12 w-0.5 rounded-full bg-violet-600" aria-hidden="true" />
        )}
        <div
          className={cn(
            'relative flex size-7 items-center justify-center border-2 border-white shadow',
            vehicle.is_redundancy ? 'rounded-md' : 'rounded-full',
            alarm && 'bg-danger',
            !alarm && status === 'online' && 'bg-primary',
            !alarm && status === 'offline' && 'bg-muted',
            !alarm && status === 'no_position' && 'bg-warning',
            selected && 'ring-2 ring-primary ring-offset-1 ring-offset-white',
            !selected && alarm && 'ring-2 ring-danger/40 ring-offset-1 ring-offset-white',
            !selected &&
              !alarm &&
              statusRing &&
              cn('ring-2 ring-offset-1 ring-offset-white', statusRing),
          )}
        >
          <TypeIcon className="size-4 text-white" aria-hidden="true" />
          {vehicle.is_redundancy && (
            <span
              className="absolute -right-2 -bottom-1.5 flex size-4 items-center justify-center rounded-full bg-violet-600 text-[9px] font-bold text-white shadow"
              aria-hidden="true"
            >
              R
            </span>
          )}
        </div>
        {info.plate && (
          <span
            className={cn(
              'my-0.5 rounded px-1.5 py-0.5 text-[10px] font-semibold whitespace-nowrap shadow',
              selected ? 'bg-primary text-primary-foreground' : 'bg-surface text-foreground',
            )}
          >
            {vehicle.plate}
            {vehicle.is_redundancy && ' · Redundância'}
          </span>
        )}
        {info.vehicle && label && (
          <span className="mt-0.5 max-w-32 truncate rounded bg-surface/90 px-1 py-px text-[9px] text-muted shadow">
            {label}
          </span>
        )}
        {info.driver && driverName && (
          <span className="mt-0.5 max-w-32 truncate rounded bg-surface/90 px-1 py-px text-[9px] text-muted shadow">
            {driverName}
          </span>
        )}
      </div>
    </AdvancedMarker>
  )
}

export function TrackingMap({
  vehicles,
  selectedId,
  onSelect,
  route,
  playbackPosition,
  follow,
  fitRequest,
  onFitFleet,
  onFitSelected,
  showVehicles = true,
  showGeofences = true,
  showPois = true,
  onToggleVehicles,
  onToggleGeofences,
  onTogglePois,
  markerInfo,
  onToggleMarkerInfo,
  geofences = [],
  pois = [],
  selectedGeofenceId = null,
  selectedPoiId = null,
  onSelectGeofence,
  onSelectPoi,
  layersAction,
  sidePanel,
}: {
  vehicles: TrackingLiveVehicle[]
  selectedId: string | null
  onSelect: (id: string) => void
  route: GpsPosition[]
  playbackPosition: GpsPosition | null
  follow: boolean
  fitRequest: { id: number; target: 'fleet' | 'vehicle' | 'route' } | null
  onFitFleet: () => void
  onFitSelected: () => void
  showVehicles?: boolean
  showGeofences?: boolean
  showPois?: boolean
  onToggleVehicles?: (value: boolean) => void
  onToggleGeofences?: (value: boolean) => void
  onTogglePois?: (value: boolean) => void
  markerInfo: MarkerInfoOptions
  onToggleMarkerInfo?: (key: keyof MarkerInfoOptions, value: boolean) => void
  geofences?: Geofence[]
  pois?: Poi[]
  selectedGeofenceId?: string | null
  selectedPoiId?: string | null
  onSelectGeofence?: (id: string) => void
  onSelectPoi?: (id: string) => void
  layersAction?: ReactNode
  /** Painel fixo no canto direito do mapa (abaixo dos botões de centralizar); não bloqueia zoom nem arrasto. */
  sidePanel?: ReactNode
}) {
  const apiKey = import.meta.env.VITE_GOOGLE_MAPS_API_KEY as string | undefined

  const center = useMemo(() => {
    const selected = vehicles.find((item) => item.id === selectedId && item.position)
    if (selected?.position) return toLatLng(selected.position)
    const first = vehicles.find((item) => item.position)
    if (first?.position) return toLatLng(first.position)
    return DEFAULT_CENTER
  }, [vehicles, selectedId])

  if (!apiKey) {
    return (
      <div className="flex h-full items-center justify-center rounded-xl bg-surface-2 px-6 text-center text-sm text-muted">
        Defina <code className="mx-1">VITE_GOOGLE_MAPS_API_KEY</code> para exibir o mapa.
      </div>
    )
  }

  return (
    <div className="relative h-full min-h-[360px] overflow-hidden rounded-xl">
      <APIProvider apiKey={apiKey}>
        <Map
          className="h-full w-full"
          defaultCenter={center}
          defaultZoom={DEFAULT_ZOOM}
          mapId={MAP_ID}
          gestureHandling="greedy"
          disableDefaultUI={false}
          fullscreenControl
          mapTypeControl
          streetViewControl={false}
        >
          <CameraController
            vehicles={vehicles}
            selectedId={selectedId}
            route={route}
            follow={follow}
            fitRequest={fitRequest}
          />
          <RouteLayer route={route} />
          <MapLayersOverlay
            showGeofences={showGeofences}
            showPois={showPois}
            geofences={geofences}
            pois={pois}
            selectedGeofenceId={selectedGeofenceId}
            selectedPoiId={selectedPoiId}
            onSelectGeofence={onSelectGeofence ?? (() => undefined)}
            onSelectPoi={onSelectPoi ?? (() => undefined)}
          />
          {showVehicles &&
            vehicles.map((vehicle) => (
              <VehicleMarker
                key={vehicle.id}
                vehicle={vehicle}
                selected={vehicle.id === selectedId}
                info={markerInfo}
                onSelect={onSelect}
              />
            ))}
          {playbackPosition && (
            <AdvancedMarker position={toLatLng(playbackPosition)} zIndex={6}>
              <div className="size-4 rounded-full border-2 border-white bg-amber-500 shadow" />
            </AdvancedMarker>
          )}
        </Map>
      </APIProvider>

      {onToggleVehicles && onToggleGeofences && onTogglePois && (
        <MapLayerToggles
          showVehicles={showVehicles}
          showGeofences={showGeofences}
          showPois={showPois}
          onToggleVehicles={onToggleVehicles}
          onToggleGeofences={onToggleGeofences}
          onTogglePois={onTogglePois}
          markerInfo={markerInfo}
          onToggleMarkerInfo={onToggleMarkerInfo}
          action={layersAction}
        />
      )}

      <div className="pointer-events-none absolute top-3 right-3 bottom-3 flex w-[min(28rem,calc(100%-1.5rem))] flex-col items-end gap-2">
        <button
          type="button"
          onClick={onFitFleet}
          className="pointer-events-auto flex items-center gap-1.5 rounded-lg bg-surface px-2.5 py-1.5 text-xs font-medium text-foreground shadow-card"
          aria-label="Centralizar frota"
        >
          <Locate className="size-3.5" />
          Centralizar frota
        </button>
        <button
          type="button"
          onClick={onFitSelected}
          disabled={!selectedId}
          className="pointer-events-auto flex items-center gap-1.5 rounded-lg bg-surface px-2.5 py-1.5 text-xs font-medium text-foreground shadow-card disabled:opacity-50"
          aria-label="Centralizar veículo selecionado"
        >
          <Crosshair className="size-3.5" />
          Centralizar veículo
        </button>
        {sidePanel && (
          <div className="pointer-events-auto flex min-h-0 w-full flex-col">{sidePanel}</div>
        )}
      </div>
    </div>
  )
}
