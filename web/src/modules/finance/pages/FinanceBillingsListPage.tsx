import { useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router'
import { Eye, Plus, Receipt, Trash2 } from 'lucide-react'
import {
  Badge,
  Button,
  ConfirmDialog,
  DataTable,
  EmptyState,
  FilterBar,
  Page,
  PageContent,
  PageHeader,
  Pagination,
  SearchInput,
  Select,
  type Column,
} from '@/shared/design-system'
import { Permission } from '@/shared/constants/permissions'
import { useDebounce } from '@/shared/hooks/useDebounce'
import { usePermissions } from '@/shared/hooks/usePermissions'
import { formatCurrency, formatDate } from '@/shared/utils/format'
import type { FinanceBilling } from '@/shared/types/models'
import {
  useCreateStandaloneBilling,
  useDeleteFinanceBilling,
  useFinanceBillingsQuery,
} from '../hooks/useFinance'
import { BillingFormModal } from '../components/BillingFormModal'
import {
  BILLING_STATUS_OPTIONS,
  billingStatusBadgeVariant,
  billingStatusLabel,
  canDeleteBilling,
  paymentMethodLabel,
} from '../lib/labels'
import { useTablePerPage } from '@/shared/hooks/useTablePerPage'

export default function FinanceBillingsListPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const [search, setSearch] = useState(searchParams.get('search') ?? '')
  const debouncedSearch = useDebounce(search)
  const page = Number(searchParams.get('page') ?? 1)
  const { perPage, perPageProps } = useTablePerPage()
  const status = searchParams.get('status') ?? ''
  const navigate = useNavigate()
  const { can } = usePermissions()
  const [toDelete, setToDelete] = useState<FinanceBilling | null>(null)
  const remove = useDeleteFinanceBilling()
  const create = useCreateStandaloneBilling()
  const [createOpen, setCreateOpen] = useState(false)

  const query = useFinanceBillingsQuery({
    page,
    per_page: perPage,
    search: debouncedSearch || undefined,
    status: status || undefined,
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

  const columns: Array<Column<FinanceBilling>> = [
    {
      key: 'code',
      header: 'Código',
      render: (item) => (
        <Link
          to={`/finance/billings/${item.id}`}
          className="font-medium text-primary hover:underline"
        >
          {item.code}
        </Link>
      ),
    },
    {
      key: 'client',
      header: 'Cliente',
      render: (item) =>
        item.client_id ? (
          <Link
            to={`/clients/${item.client_id}/edit?tab=assinatura`}
            className="text-primary hover:underline"
          >
            {item.client?.name ?? '—'}
          </Link>
        ) : (
          (item.client?.name ?? '—')
        ),
    },
    {
      key: 'total',
      header: 'Total',
      render: (item) => formatCurrency(item.total),
    },
    {
      key: 'due_at',
      header: 'Vencimento',
      render: (item) => formatDate(item.due_at),
    },
    {
      key: 'payment_method',
      header: 'Método',
      render: (item) => item.payment_method_label ?? paymentMethodLabel(item.payment_method),
    },
    {
      key: 'status',
      header: 'Status',
      render: (item) => (
        <Badge variant={billingStatusBadgeVariant(item.status)}>
          {item.status_label ?? billingStatusLabel(item.status)}
        </Badge>
      ),
    },
    {
      key: 'actions',
      header: <span className="sr-only">Ações</span>,
      className: 'w-24 text-right',
      render: (item) => (
        <div className="flex justify-end gap-1">
          <Button
            variant="ghost"
            size="sm"
            onClick={() => navigate(`/finance/billings/${item.id}`)}
            aria-label={`Ver ${item.code}`}
          >
            <Eye className="size-4" />
          </Button>
          {can(Permission.FINANCE_BILLING_DELETE) && canDeleteBilling(item) && (
            <Button
              variant="ghost"
              size="sm"
              onClick={() => setToDelete(item)}
              aria-label={`Excluir ${item.code}`}
              className="text-danger hover:bg-danger-soft hover:text-danger"
            >
              <Trash2 className="size-4" />
            </Button>
          )}
        </div>
      ),
    },
  ]

  return (
    <Page>
      <PageHeader
        title="Cobranças"
        description="Faturas das assinaturas, das OS e cobranças avulsas."
        breadcrumb={[
          { label: 'Dashboard', to: '/dashboard' },
          { label: 'Financeiro' },
          { label: 'Cobranças' },
        ]}
        actions={
          can(Permission.FINANCE_BILLING_CREATE) ? (
            <Button onClick={() => setCreateOpen(true)}>
              <Plus className="size-4" />
              Nova cobrança avulsa
            </Button>
          ) : undefined
        }
      />
      <PageContent variant="table">
        <FilterBar>
          <SearchInput
            placeholder="Buscar cobranças..."
            aria-label="Buscar cobranças"
            value={search}
            onChange={(event) => {
              setSearch(event.target.value)
              setFilter('search', event.target.value)
            }}
          />
          <Select
            aria-label="Status"
            className="w-52"
            value={status}
            onChange={(event) => setFilter('status', event.target.value)}
            options={[{ value: '', label: 'Todos os status' }, ...BILLING_STATUS_OPTIONS]}
          />
        </FilterBar>

        <DataTable fillHeight
          caption="Lista de cobranças"
          columns={columns}
          rows={query.data?.data ?? []}
          rowKey={(item) => item.id}
          loading={query.isPending}
          emptyState={
            <EmptyState
              icon={Receipt}
              title="Nenhuma cobrança"
              description="Gere cobranças a partir de uma assinatura ativa."
            />
          }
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

      <BillingFormModal
        open={createOpen}
        onClose={() => setCreateOpen(false)}
        submitting={create.isPending}
        onSubmit={async ({ client_id, description, ...payload }) => {
          const billing = await create.mutateAsync({
            ...payload,
            client_id: client_id ?? '',
            description: description ?? '',
          })
          navigate(`/finance/billings/${billing.id}`)
        }}
      />

      <ConfirmDialog
        open={toDelete !== null}
        onClose={() => setToDelete(null)}
        onConfirm={() => {
          if (!toDelete) return
          remove.mutate(toDelete.id, { onSettled: () => setToDelete(null) })
        }}
        loading={remove.isPending}
        title="Excluir cobrança"
        description={
          <>
            Excluir a cobrança <strong>{toDelete?.code}</strong>? Esta ação não pode ser desfeita.
          </>
        }
        confirmLabel="Excluir"
      />
    </Page>
  )
}
