import { useState, type FormEvent } from 'react'
import { useNavigate } from 'react-router'
import { ChevronDown, ChevronRight, Pencil, Plus, Trash2 } from 'lucide-react'
import { Button, ConfirmDialog, Field, Input, Modal } from '@/shared/design-system'
import { cn } from '@/shared/utils/cn'
import { useCanEditWiki, useWikiEquipmentsQuery, useWikiMutation } from '../hooks/useWiki'
import { normalizeSearch } from '../lib/manual'
import { wikiService, type WikiManufacturer } from '../services/wiki.service'
import { WikiNavLink } from './WikiNavLink'

type Dialog =
  | { kind: 'manufacturer'; manufacturer?: WikiManufacturer }
  | { kind: 'model'; manufacturer: WikiManufacturer }
  | { kind: 'delete'; manufacturer: WikiManufacturer }

/** Equipamentos → fabricante → modelo. */
export function EquipmentNav({
  search,
  activeModelId,
  onNavigate,
}: {
  search: string
  activeModelId?: string
  onNavigate: () => void
}) {
  const { data: manufacturers = [], isPending, isError } = useWikiEquipmentsQuery()
  const canEdit = useCanEditWiki()
  const [toggled, setToggled] = useState<Record<string, boolean>>({})
  const [dialog, setDialog] = useState<Dialog | null>(null)

  const term = normalizeSearch(search)
  const visible = manufacturers
    .map((manufacturer) =>
      !term || normalizeSearch(manufacturer.name).includes(term)
        ? manufacturer
        : {
            ...manufacturer,
            models: manufacturer.models.filter((model) => normalizeSearch(model.name).includes(term)),
          },
    )
    .filter(
      (manufacturer) =>
        !term || normalizeSearch(manufacturer.name).includes(term) || manufacturer.models.length > 0,
    )

  if (term && visible.length === 0) return null

  return (
    <div>
      <div className="flex items-center justify-between pr-1">
        <p className="px-3 py-1.5 text-xs font-semibold text-subtle">Equipamentos</p>
        {canEdit && (
          <NavAction
            icon={Plus}
            label="Novo fabricante"
            onClick={() => setDialog({ kind: 'manufacturer' })}
          />
        )}
      </div>

      {isError && <p className="px-3 text-[13px] text-muted">Não foi possível carregar.</p>}
      {!isPending && !isError && manufacturers.length === 0 && (
        <p className="px-3 text-[13px] text-muted">Nenhum fabricante cadastrado.</p>
      )}

      <ul className="space-y-0.5">
        {visible.map((manufacturer) => {
          const hasActive = manufacturer.models.some((model) => model.id === activeModelId)
          const open = term !== '' || (toggled[manufacturer.id] ?? hasActive)
          const Chevron = open ? ChevronDown : ChevronRight

          return (
            <li key={manufacturer.id}>
              <div className="flex items-center pr-1">
                <button
                  type="button"
                  aria-expanded={open}
                  onClick={() => setToggled((state) => ({ ...state, [manufacturer.id]: !open }))}
                  className="flex min-w-0 flex-1 cursor-pointer items-center gap-1.5 rounded-lg px-2 py-1.5 text-left text-sm text-foreground hover:bg-surface-2"
                >
                  <Chevron className="size-4 shrink-0 text-subtle" aria-hidden="true" />
                  <span className="truncate">{manufacturer.name}</span>
                </button>
                {canEdit && (
                  <>
                    <NavAction
                      icon={Plus}
                      label={`Novo modelo de ${manufacturer.name}`}
                      onClick={() => setDialog({ kind: 'model', manufacturer })}
                    />
                    <NavAction
                      icon={Pencil}
                      label={`Renomear ${manufacturer.name}`}
                      onClick={() => setDialog({ kind: 'manufacturer', manufacturer })}
                    />
                    <NavAction
                      icon={Trash2}
                      label={`Excluir ${manufacturer.name}`}
                      onClick={() => setDialog({ kind: 'delete', manufacturer })}
                    />
                  </>
                )}
              </div>
              {open && (
                <ul className="space-y-0.5 pl-5">
                  {manufacturer.models.map((model) => (
                    <li key={model.id}>
                      <WikiNavLink
                        to={`/wiki/equipamentos/${model.id}`}
                        active={model.id === activeModelId}
                        onNavigate={onNavigate}
                      >
                        {model.name}
                      </WikiNavLink>
                    </li>
                  ))}
                  {manufacturer.models.length === 0 && (
                    <li className="px-3 py-1 text-[13px] text-muted">Nenhum modelo.</li>
                  )}
                </ul>
              )}
            </li>
          )
        })}
      </ul>

      {(dialog?.kind === 'manufacturer' || dialog?.kind === 'model') && (
        <NameDialog dialog={dialog} onClose={() => setDialog(null)} onNavigate={onNavigate} />
      )}
      {dialog?.kind === 'delete' && (
        <DeleteManufacturerDialog
          manufacturer={dialog.manufacturer}
          onClose={() => setDialog(null)}
        />
      )}
    </div>
  )
}

function NavAction({
  icon: Icon,
  label,
  onClick,
}: {
  icon: typeof Plus
  label: string
  onClick: () => void
}) {
  return (
    <button
      type="button"
      title={label}
      aria-label={label}
      onClick={onClick}
      className={cn(
        'flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-md text-subtle',
        'hover:bg-surface-2 hover:text-foreground',
      )}
    >
      <Icon className="size-3.5" aria-hidden="true" />
    </button>
  )
}

function NameDialog({
  dialog,
  onClose,
  onNavigate,
}: {
  dialog: Extract<Dialog, { kind: 'manufacturer' | 'model' }>
  onClose: () => void
  onNavigate: () => void
}) {
  const navigate = useNavigate()
  const isModel = dialog.kind === 'model'
  const current = dialog.manufacturer
  const [name, setName] = useState(isModel ? '' : (current?.name ?? ''))
  const save = useWikiMutation(
    async (value: string) => {
      if (dialog.kind === 'model') {
        return wikiService.createModel(dialog.manufacturer.id, { name: value, content: null })
      }
      await wikiService.saveManufacturer(value, current?.id)
      return null
    },
    isModel ? 'Modelo criado' : 'Fabricante salvo',
  )

  const submit = (event: FormEvent) => {
    event.preventDefault()
    save.mutate(name.trim(), {
      onSuccess: (model) => {
        onClose()
        if (model) {
          navigate(`/wiki/equipamentos/${model.id}`)
          onNavigate()
        }
      },
    })
  }

  const title = isModel
    ? `Novo modelo · ${dialog.manufacturer.name}`
    : current
      ? 'Renomear fabricante'
      : 'Novo fabricante'

  return (
    <Modal open onClose={onClose} title={title} size="sm">
      <form onSubmit={submit} className="space-y-5">
        <Field label={isModel ? 'Modelo' : 'Fabricante'} required htmlFor="wiki-name">
          <Input
            id="wiki-name"
            value={name}
            maxLength={120}
            required
            autoFocus
            onChange={(event) => setName(event.target.value)}
          />
        </Field>
        <div className="flex justify-end gap-2">
          <Button type="button" variant="secondary" onClick={onClose} disabled={save.isPending}>
            Cancelar
          </Button>
          <Button type="submit" loading={save.isPending} disabled={!name.trim()}>
            Salvar
          </Button>
        </div>
      </form>
    </Modal>
  )
}

function DeleteManufacturerDialog({
  manufacturer,
  onClose,
}: {
  manufacturer: WikiManufacturer
  onClose: () => void
}) {
  const remove = useWikiMutation(
    () => wikiService.deleteManufacturer(manufacturer.id),
    'Fabricante excluído',
  )

  return (
    <ConfirmDialog
      open
      onClose={onClose}
      onConfirm={() => remove.mutate(undefined, { onSettled: onClose })}
      title="Excluir fabricante"
      description={
        manufacturer.models.length > 0
          ? `Exclua antes os modelos de ${manufacturer.name}.`
          : `${manufacturer.name} será apagado do wiki.`
      }
      confirmLabel="Excluir"
      loading={remove.isPending}
    />
  )
}
