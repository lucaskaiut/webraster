import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { useSearchParams } from 'react-router'
import { useTopbarSlot } from '@/app/layouts/topbar-slot'
import { useTrackingLiveQuery } from '../hooks/useTracking'
import { useTrackingRealtime } from '../hooks/useTrackingRealtime'
import { useMapMarkerInfo } from '../hooks/useMapMarkerInfo'
import type { GpsPosition } from '@/shared/types/models'
import { matchesSearch, type FleetFilter, type FleetSort } from '../lib/tracking'
import { FleetPanel, FleetPanelToggle } from '../components/FleetPanel'
import { HistoryDrawer } from '../components/HistoryDrawer'
import { MonitoringHeader } from '../components/MonitoringHeader'
import { TrackingMap } from '../components/TrackingMap'
import { VehicleInfoPanel } from '../components/VehicleInfoPanel'
import { useGeofencesMapQuery } from '@/modules/geofences/hooks/useGeofences'
import { usePoisMapQuery } from '@/modules/pois/hooks/usePois'
import { useDebounce } from '@/shared/hooks/useDebounce'
import { usePermissions } from '@/shared/hooks/usePermissions'
import { Permission } from '@/shared/constants/permissions'

export default function MonitoringPage() {
  const [searchParams] = useSearchParams()
  const [search, setSearch] = useState('')
  const [filter, setFilter] = useState<FleetFilter>('online')
  const [sort, setSort] = useState<FleetSort>('recent')
  const [perPage, setPerPage] = useState<number | 'all'>(50)
  const [selectedId, setSelectedId] = useState<string | null>(null)
  const [route, setRoute] = useState<GpsPosition[]>([])
  const [playbackIndex, setPlaybackIndex] = useState(0)
  const [playing, setPlaying] = useState(false)
  const [playbackSpeed, setPlaybackSpeed] = useState<0.5 | 1 | 2 | 4 | 8>(1)
  const [follow, setFollow] = useState(false)
  const [onlySelected, setOnlySelected] = useState(false)
  const [historyOpen, setHistoryOpen] = useState(false)
  const [showEvents, setShowEvents] = useState(false)
  const [now, setNow] = useState(() => Date.now())
  const [fitRequest, setFitRequest] = useState<{
    id: number
    target: 'fleet' | 'vehicle' | 'route'
  } | null>(null)
  const [showVehicles, setShowVehicles] = useState(true)
  const [fleetOpen, setFleetOpen] = useState(
    () => typeof window !== 'undefined' && window.matchMedia('(min-width: 1024px)').matches,
  )
  const [showGeofences, setShowGeofences] = useState(true)
  const [showPois, setShowPois] = useState(true)
  const [selectedGeofenceId, setSelectedGeofenceId] = useState<string | null>(null)
  const [selectedPoiId, setSelectedPoiId] = useState<string | null>(null)
  const { markerInfo, toggleMarkerInfo } = useMapMarkerInfo()

  const { can } = usePermissions()
  const liveQuery = useTrackingLiveQuery()
  useTrackingRealtime()
  const geofencesQuery = useGeofencesMapQuery(undefined, can(Permission.GEOFENCE_READ) && showGeofences)
  const poisQuery = usePoisMapQuery(undefined, can(Permission.POI_READ) && showPois)

  const vehicles = liveQuery.data ?? []
  const selected = useMemo(
    () => vehicles.find((item) => item.id === selectedId) ?? null,
    [vehicles, selectedId],
  )
  // A busca da lista também vale para o mapa: só aparecem os encontrados.
  const mapVehicles = useMemo(() => {
    if (onlySelected && selected) return [selected]

    return vehicles.filter((vehicle) => matchesSearch(vehicle, search))
  }, [vehicles, search, onlySelected, selected])
  const playbackPosition = route[playbackIndex] ?? null

  useEffect(() => {
    const timer = window.setInterval(() => setNow(Date.now()), 5000)
    return () => window.clearInterval(timer)
  }, [])

  useEffect(() => {
    const vehicleId = searchParams.get('vehicle')
    const onlyParam = searchParams.get('only')

    if (!vehicleId) return

    setSelectedId(vehicleId)
    setOnlySelected(onlyParam === '1')
    setFleetOpen(false)
    setFitRequest((current) => ({ id: (current?.id ?? 0) + 1, target: 'vehicle' }))
  }, [searchParams])

  useEffect(() => {
    if (!playing || route.length < 2) return

    const timer = window.setInterval(() => {
      setPlaybackIndex((current) => {
        if (current >= route.length - 1) {
          setPlaying(false)
          return current
        }
        return current + 1
      })
    }, Math.max(80, 400 / playbackSpeed))

    return () => window.clearInterval(timer)
  }, [playing, route.length, playbackSpeed])

  const requestFit = useCallback((target: 'fleet' | 'vehicle' | 'route') => {
    setFitRequest((current) => ({ id: (current?.id ?? 0) + 1, target }))
  }, [])

  // Enquadra os encontrados quando a digitação para (ou a frota, ao limpar).
  const settledSearch = useDebounce(search.trim())
  const framedSearchRef = useRef(settledSearch)

  useEffect(() => {
    if (framedSearchRef.current === settledSearch) return
    framedSearchRef.current = settledSearch

    if (mapVehicles.some((vehicle) => vehicle.position)) requestFit('fleet')
  }, [settledSearch, mapVehicles, requestFit])

  const handleSelect = useCallback((id: string) => {
    setSelectedId(id)
    setSelectedGeofenceId(null)
    setSelectedPoiId(null)
    setRoute([])
    setPlaybackIndex(0)
    setPlaying(false)
    setFollow(false)
    setFleetOpen(false)
    setFitRequest((current) => ({ id: (current?.id ?? 0) + 1, target: 'vehicle' }))
  }, [])

  const handleClose = useCallback(() => {
    setSelectedId(null)
    setRoute([])
    setPlaybackIndex(0)
    setPlaying(false)
    setFollow(false)
    setOnlySelected(false)
    setHistoryOpen(false)
    setShowEvents(false)
  }, [])

  const handleRouteChange = useCallback(
    (next: GpsPosition[]) => {
      setRoute(next)
      setPlaybackIndex(0)
      setPlaying(false)
      if (next.length > 0) requestFit('route')
    },
    [requestFit],
  )

  useEffect(() => {
    if (!selected) return

    const handleKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') handleClose()
    }

    window.addEventListener('keydown', handleKeyDown)

    return () => window.removeEventListener('keydown', handleKeyDown)
  }, [selected, handleClose])

  const refreshFleet = useCallback(() => {
    void liveQuery.refetch()
  }, [liveQuery])

  const topbarContent = useMemo(
    () => (
      <MonitoringHeader
        variant="topbar"
        updating={liveQuery.isFetching}
        updatedAt={liveQuery.dataUpdatedAt || null}
        onRefresh={refreshFleet}
        error={liveQuery.isError ? 'tracking' : null}
      />
    ),
    [liveQuery.isFetching, liveQuery.dataUpdatedAt, liveQuery.isError, refreshFleet],
  )

  useTopbarSlot(topbarContent)

  return (
    <div className="flex min-h-0 flex-1 flex-col">
      <div className="relative min-h-0 flex-1">
        <TrackingMap
          vehicles={mapVehicles}
          selectedId={selectedId}
          onSelect={handleSelect}
          route={route}
          playbackPosition={playing || playbackIndex > 0 ? playbackPosition : null}
          follow={follow}
          fitRequest={fitRequest}
          onFitFleet={() => requestFit('fleet')}
          onFitSelected={() => selected && requestFit('vehicle')}
          showVehicles={showVehicles}
          showGeofences={showGeofences && can(Permission.GEOFENCE_READ)}
          showPois={showPois && can(Permission.POI_READ)}
          onToggleVehicles={setShowVehicles}
          onToggleGeofences={setShowGeofences}
          onTogglePois={setShowPois}
          markerInfo={markerInfo}
          onToggleMarkerInfo={toggleMarkerInfo}
          geofences={geofencesQuery.data ?? []}
          pois={poisQuery.data ?? []}
          selectedGeofenceId={selectedGeofenceId}
          selectedPoiId={selectedPoiId}
          onSelectGeofence={(id) => {
            setSelectedGeofenceId(id)
            setSelectedPoiId(null)
          }}
          onSelectPoi={(id) => {
            setSelectedPoiId(id)
            setSelectedGeofenceId(null)
          }}
          sidePanel={
            selected ? (
              <VehicleInfoPanel
                vehicle={selected}
                now={now}
                follow={follow}
                onFollowChange={setFollow}
                onCenter={() => requestFit('vehicle')}
                onHistory={() => {
                  setShowEvents(false)
                  setHistoryOpen(true)
                }}
                onEvents={() => {
                  setShowEvents(true)
                  setHistoryOpen(true)
                }}
                onClose={handleClose}
                onlySelected={onlySelected}
                onOnlySelectedChange={setOnlySelected}
              />
            ) : null
          }
          layersAction={
            fleetOpen ? null : (
              <FleetPanelToggle count={vehicles.length} onClick={() => setFleetOpen(true)} />
            )
          }
        />

        <FleetPanel
          open={fleetOpen}
          onOpenChange={setFleetOpen}
          vehicles={vehicles}
          search={search}
          onSearch={setSearch}
          filter={filter}
          onFilter={setFilter}
          sort={sort}
          onSortChange={setSort}
          perPage={perPage}
          onPerPageChange={setPerPage}
          selectedId={selectedId}
          onSelect={handleSelect}
          loading={liveQuery.isPending}
          now={now}
        />
      </div>

      <HistoryDrawer
        open={historyOpen}
        onClose={() => setHistoryOpen(false)}
        vehicle={selected}
        route={route}
        onRouteChange={handleRouteChange}
        playbackIndex={playbackIndex}
        onPlaybackIndexChange={setPlaybackIndex}
        playing={playing}
        onPlayingChange={setPlaying}
        playbackSpeed={playbackSpeed}
        onPlaybackSpeedChange={setPlaybackSpeed}
        showEvents={showEvents}
      />
    </div>
  )
}
