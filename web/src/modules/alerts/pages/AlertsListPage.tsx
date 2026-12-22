import { useMemo, useState } from 'react'
import { useSearchParams } from 'react-router'
import { BellRing } from 'lucide-react'
import {
  Badge,
  Button,
  DataTable,
  EmptyState,
  FilterBar,
  Page,
  PageContent,
  PageHeader,
  Pagination,
  SearchSelect,
  Select,
  type Column,
} from '@/shared/design-system'
import type { SearchSelectOption } from '@/shared/design-system/SearchSelect'
import { vehiclesService } from '@/modules/vehicles/services/vehicles.service'
import { vehicleOptionLabel } from '@/modules/vehicles/lib/vehicle-label'
import { Permission } from '@/shared/constants/permissions'
import { usePermissions } from '@/shared/hooks/usePermissions'
import type { Alert } from '@/shared/types/models'
import { SpeedAlertDetailModal } from '../components/SpeedAlertDetailModal'
import { useAcknowledgeAlert, useAlertsQuery, useResolveAlert } from '../hooks/useAlerts'
import { useTablePerPage } from '@/shared/hooks/useTablePerPage'

async function loadVehicleOptions(search: string) {
  const response = await vehiclesService.list({ search: search || undefined, per_page: 20 })

  return response.data.map((vehicle) => ({
    value: vehicle.id,
    label: vehicleOptionLabel(vehicle, vehicle.model),
  }))
}

async function resolveVehicleLabel(value: string) {
  try {
    const vehicle = await vehiclesService.get(value)

    return {
      value: vehicle.id,
      label: vehicleOptionLabel(vehicle, vehicle.model),
    }
  } catch {
    return null
  }
}

const TYPE_OPTIONS = [
  { value: '', label: 'Todos os tipos' },
  { value: 'speed', label: 'Velocidade' },
  { value: 'ignition_on', label: 'Ignição ligada' },
  { value: 'ignition_off', label: 'Ignição desligada' },
  { value: 'sos', label: 'SOS' },
  { value: 'offline', label: 'Offline' },
  { value: 'online', label: 'Online' },
  { value: 'battery', label: 'Bateria baixa' },
  { value: 'battery_tamper', label: 'Bateria violada' },
  { value: 'jamming', label: 'Jamming' },
  { value: 'geofence', label: 'Entrada e saída de cerca' },
  { value: 'device_alarm', label: 'Alarme do dispositivo' },
]

export default function AlertsListPage() {
  const [selectedAlert, setSelectedAlert] = useState<Alert | null>(null)
  const [searchParams, setSearchParams] = useSearchParams()
  const page = Number(searchParams.get('page') ?? 1)
  const { perPage, perPageProps } = useTablePerPage()
  const type = searchParams.get('type') ?? ''
  const status = searchParams.get('status') ?? ''
  const severity = searchParams.get('severity') ?? ''
  const vehicleId = searchParams.get('vehicle_id') ?? ''
  const vehicleLabelParam = searchParams.get('vehicle_label') ?? ''

  const vehicleDefaultOption = useMemo<SearchSelectOption | null>(() => {
    if (!vehicleId || !vehicleLabelParam) return null

    return { value: vehicleId, label: vehicleLabelParam }
  }, [vehicleId, vehicleLabelParam])
  const { can } = usePermissions()
  const acknowledge = useAcknowledgeAlert()
  const resolve = useResolveAlert()

  const query = useAlertsQuery({
    page,
    per_page: perPage,
    vehicle_id: vehicleId || undefined,
    type: type || undefined,
    status: status || undefined,
    severity: severity || undefined,
  })

  const setFilter = (key: string, value: string) => {
    setSearchParams(
      (params) => {
        value ? params.set(key, value) : params.delete(key)
        params.delete('page')
        return params
      },
      { replace: true },
    )
  }

  const setVehicleFilter = (value: string, option?: SearchSelectOption) => {
    setSearchParams(
      (params) => {
        if (value) {
          params.set('vehicle_id', value)
          if (option?.label) {
            params.set('vehicle_label', option.label)
          }
        } else {
          params.delete('vehicle_id')
          params.delete('vehicle_label')
        }
        params.delete('page')
        return params
      },
      { replace: true },
    )
  }

  const columns: Array<Column<Alert>> = [
    {
      key: 'title',
      header: 'Alerta',
      render: (item) => (
        <div className="min-w-0">
          <p className="truncate font-medium text-foreground">{item.title}</p>
          <p className="truncate text-[13px] text-muted">{item.vehicle?.plate ?? '—'}</p>
        </div>
      ),
    },
    {
      key: 'type',
      header: 'Tipo',
      render: (item) => <span className="text-muted">{item.type_label ?? item.type}</span>,
    },
    {
      key: 'severity',
      header: 'Severidade',
      render: (item) => (
        <Badge
          variant={
            item.severity === 'critical'
              ? 'danger'
              : item.severity === 'high'
                ? 'warning'
                : item.severity === 'medium'
                  ? 'primary'
                  : 'neutral'
          }
        >
          {item.severity}
        </Badge>
      ),
    },
    {
      key: 'status',
      header: 'Status',
      render: (item) => (
        <Badge variant={item.status === 'open' ? 'warning' : item.status === 'resolved' ? 'success' : 'neutral'}>
          {item.status}
        </Badge>
      ),
    },
    {
      key: 'duration',
      header: 'Duração',
      render: (item) => (
        <span className="text-muted">
          {item.type === 'speed' && item.speed_excess?.duration_seconds != null
            ? `${item.speed_excess.duration_seconds}s`
            : '—'}
        </span>
      ),
    },
    {
      key: 'when',
      header: 'Início',
      render: (item) => (
        <span className="text-muted">
          {item.speed_excess?.started_at
            ? new Date(item.speed_excess.started_at).toLocaleString('pt-BR')
            : item.occurred_at
              ? new Date(item.occurred_at).toLocaleString('pt-BR')
              : '—'}
        </span>
      ),
    },
    {
      key: 'closure',
      header: 'Encerramento',
      render: (item) => (
        <div className="min-w-0 text-[13px]">
          <p className="truncate text-muted">{item.acknowledged_by?.name ?? '—'}</p>
          <p className="truncate text-subtle">
            {item.resolved_at
              ? new Date(item.resolved_at).toLocaleString('pt-BR')
              : item.acknowledged_at
                ? new Date(item.acknowledged_at).toLocaleString('pt-BR')
                : '—'}
          </p>
        </div>
      ),
    },
    ...(can(Permission.ALERT_MANAGE)
      ? [
          {
            key: 'actions',
            header: <span className="sr-only">Ações</span>,
            className: 'w-40 text-right',
            render: (item: Alert) => (
              <div className="flex justify-end gap-1">
                {item.status === 'open' && (
                  <Button
                    size="sm"
                    variant="secondary"
                    onClick={(event) => {
                      event.stopPropagation()
                      acknowledge.mutate(item.id)
                    }}
                  >
                    Reconhecer
                  </Button>
                )}
                {item.status !== 'resolved' && (
                  <Button
                    size="sm"
                    variant="ghost"
                    onClick={(event) => {
                      event.stopPropagation()
                      resolve.mutate(item.id)
                    }}
                  >
                    Resolver
                  </Button>
                )}
              </div>
            ),
          } satisfies Column<Alert>,
        ]
      : []),
  ]

  return (
    <Page>
      <PageHeader
        title="Alertas"
        description={
          vehicleId
            ? `Alertas do veículo ${vehicleLabelParam || vehicleId}.`
            : 'Histórico de alertas gerados pelo rastreamento.'
        }
        breadcrumb={[{ label: 'Dashboard', to: '/dashboard' }, { label: 'Alertas' }]}
      />
      <PageContent variant="table">
        <FilterBar>
          <SearchSelect
            label="Veículo"
            className="w-full sm:max-w-xs"
            placeholder="Todos os veículos"
            value={vehicleId}
            defaultOption={vehicleDefaultOption}
            onChange={(value, option) => setVehicleFilter(value, option)}
            loadOptions={loadVehicleOptions}
            resolveLabel={resolveVehicleLabel}
          />
          <Select
            aria-label="Filtrar por tipo"
            className="w-52"
            value={type}
            onChange={(event) => setFilter('type', event.target.value)}
            options={TYPE_OPTIONS}
          />
          <Select
            aria-label="Filtrar por status"
            className="w-48"
            value={status}
            onChange={(event) => setFilter('status', event.target.value)}
            options={[
              { value: '', label: 'Todos os status' },
              { value: 'open', label: 'Abertos' },
              { value: 'acknowledged', label: 'Reconhecidos' },
              { value: 'resolved', label: 'Resolvidos' },
            ]}
          />
          <Select
            aria-label="Filtrar por severidade"
            className="w-48"
            value={severity}
            onChange={(event) => setFilter('severity', event.target.value)}
            options={[
              { value: '', label: 'Todas as severidades' },
              { value: 'low', label: 'Low' },
              { value: 'medium', label: 'Medium' },
              { value: 'high', label: 'High' },
              { value: 'critical', label: 'Critical' },
            ]}
          />
        </FilterBar>

        <DataTable fillHeight
          caption="Lista de alertas"
          columns={columns}
          rows={query.data?.data ?? []}
          rowKey={(item) => item.id}
          onRowClick={(item) => {
            if (item.type === 'speed') {
              setSelectedAlert(item)
            }
          }}
          loading={query.isPending}
          emptyState={
            <EmptyState
              icon={BellRing}
              title="Nenhum alerta"
              description="Alertas aparecerão conforme as regras configuradas."
            />
          }
        />

        <SpeedAlertDetailModal
          alert={selectedAlert}
          open={selectedAlert !== null}
          onClose={() => setSelectedAlert(null)}
        />

        {query.data && (
          <Pagination
            meta={query.data.meta}
            onPageChange={(next) =>
              setSearchParams(
                (params) => {
                  next > 1 ? params.set('page', String(next)) : params.delete('page')
                  return params
                },
                { replace: true },
              )
            }
            {...perPageProps}
          />
        )}
      </PageContent>
    </Page>
  )
}
