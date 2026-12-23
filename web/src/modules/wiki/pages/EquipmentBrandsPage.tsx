import { useState } from 'react'
import { Barcode, ListPlus, Pencil, Plus, Trash2 } from 'lucide-react'
import {
  Button,
  DataTable,
  EmptyState,
  Page,
  PageContent,
  PageHeader,
  SearchInput,
  type Column,
} from '@/shared/design-system'
import { BrandFormModal } from '../components/BrandFormModal'
import { BrandModelsModal } from '../components/BrandModelsModal'
import { DeleteManufacturerDialog } from '../components/DeleteManufacturerDialog'
import { useWikiEquipmentsQuery } from '../hooks/useWiki'
import { normalizeSearch } from '../lib/manual'
import type { WikiManufacturer } from '../services/wiki.service'

type Dialog =
  | { kind: 'form'; brandId?: string }
  | { kind: 'models'; brandId: string }
  | { kind: 'delete'; brandId: string }

/** Marcas de rastreador e suas portas, usadas por todas as empresas. */
export default function EquipmentBrandsPage() {
  const { data: brands = [], isPending, isError, refetch } = useWikiEquipmentsQuery()
  const [search, setSearch] = useState('')
  const [dialog, setDialog] = useState<Dialog | null>(null)

  const term = normalizeSearch(search)
  const visible = brands.filter(
    (brand) =>
      !term ||
      normalizeSearch(`${brand.name} ${brand.port ?? ''}`).includes(term) ||
      brand.models.some((model) => normalizeSearch(model.name).includes(term)),
  )

  const close = () => setDialog(null)
  const current = dialog?.brandId ? brands.find((brand) => brand.id === dialog.brandId) : undefined

  const columns: Array<Column<WikiManufacturer>> = [
    {
      key: 'name',
      header: 'Marca',
      render: (brand) => <span className="font-medium text-foreground">{brand.name}</span>,
    },
    {
      key: 'port',
      header: 'Porta',
      render: (brand) => <span className="tabular-nums">{brand.port ?? '—'}</span>,
    },
    {
      key: 'models',
      header: 'Modelos',
      render: (brand) =>
        brand.models.length > 0 ? (
          <span className="line-clamp-2">{brand.models.map((model) => model.name).join(', ')}</span>
        ) : (
          '—'
        ),
    },
    {
      key: 'actions',
      header: '',
      className: 'w-px whitespace-nowrap',
      render: (brand) => (
        <div className="flex justify-end gap-1">
          <Button
            size="sm"
            variant="ghost"
            aria-label={`Modelos de ${brand.name}`}
            title="Modelos"
            onClick={() => setDialog({ kind: 'models', brandId: brand.id })}
          >
            <ListPlus className="size-4" aria-hidden="true" />
          </Button>
          <Button
            size="sm"
            variant="ghost"
            aria-label={`Editar ${brand.name}`}
            title="Editar"
            onClick={() => setDialog({ kind: 'form', brandId: brand.id })}
          >
            <Pencil className="size-4" aria-hidden="true" />
          </Button>
          <Button
            size="sm"
            variant="ghost"
            aria-label={`Excluir ${brand.name}`}
            title="Excluir"
            onClick={() => setDialog({ kind: 'delete', brandId: brand.id })}
          >
            <Trash2 className="size-4" aria-hidden="true" />
          </Button>
        </div>
      ),
    },
  ]

  return (
    <Page>
      <PageHeader
        title="Marcas de equipamentos"
        description="Marcas, portas e modelos que aparecem no cadastro de equipamentos de todas as empresas."
        actions={
          <Button onClick={() => setDialog({ kind: 'form' })}>
            <Plus className="size-4" aria-hidden="true" />
            Nova marca
          </Button>
        }
      />
      <PageContent variant="table">
        <SearchInput
          value={search}
          onChange={(event) => setSearch(event.target.value)}
          placeholder="Buscar marca, porta ou modelo..."
          aria-label="Buscar marca, porta ou modelo"
          className="sm:max-w-sm"
        />
        <DataTable
          fillHeight
          caption="Marcas de equipamentos"
          columns={columns}
          rows={visible}
          rowKey={(brand) => brand.id}
          loading={isPending}
          emptyState={
            isError ? (
              <EmptyState
                icon={Barcode}
                title="Não foi possível carregar as marcas"
                action={
                  <Button variant="secondary" onClick={() => refetch()}>
                    Tentar novamente
                  </Button>
                }
              />
            ) : (
              <EmptyState
                icon={Barcode}
                title={term ? 'Nenhuma marca encontrada' : 'Nenhuma marca cadastrada'}
                description={term ? undefined : 'Cadastre a primeira marca com a porta que ela usa.'}
              />
            )
          }
        />
      </PageContent>

      {dialog?.kind === 'form' && <BrandFormModal brand={current} onClose={close} />}
      {dialog?.kind === 'models' && current && <BrandModelsModal brand={current} onClose={close} />}
      {dialog?.kind === 'delete' && current && (
        <DeleteManufacturerDialog manufacturer={current} onClose={close} />
      )}
    </Page>
  )
}
