import { useState, type FormEvent } from 'react'
import { BookOpen, Trash2 } from 'lucide-react'
import { Button, ButtonLink, ConfirmDialog, Input, Modal } from '@/shared/design-system'
import { useWikiMutation } from '../hooks/useWiki'
import { wikiService, type WikiManufacturer } from '../services/wiki.service'

export function BrandModelsModal({
  brand,
  onClose,
}: {
  brand: WikiManufacturer
  onClose: () => void
}) {
  const [name, setName] = useState('')
  const [removing, setRemoving] = useState<{ id: string; name: string } | null>(null)
  const create = useWikiMutation(
    (value: string) => wikiService.createModel(brand.id, { name: value, content: null }),
    'Modelo criado',
  )
  const remove = useWikiMutation((id: string) => wikiService.deleteModel(id), 'Modelo excluído')

  const submit = (event: FormEvent) => {
    event.preventDefault()
    create.mutate(name.trim(), { onSuccess: () => setName('') })
  }

  if (removing) {
    return (
      <ConfirmDialog
        open
        onClose={() => setRemoving(null)}
        onConfirm={() => remove.mutate(removing.id, { onSettled: () => setRemoving(null) })}
        title="Excluir modelo"
        description={`${removing.name} sai da lista e os comandos dele são apagados do wiki. Equipamentos já cadastrados não mudam.`}
        confirmLabel="Excluir"
        loading={remove.isPending}
      />
    )
  }

  return (
    <Modal open onClose={onClose} title={`Modelos · ${brand.name}`} size="sm">
      <div className="space-y-5">
        <form onSubmit={submit} className="flex gap-2">
          <Input
            value={name}
            maxLength={100}
            autoFocus
            placeholder="Nome do modelo"
            aria-label="Nome do modelo"
            onChange={(event) => setName(event.target.value)}
          />
          <Button type="submit" loading={create.isPending} disabled={!name.trim()}>
            Adicionar
          </Button>
        </form>

        {brand.models.length === 0 ? (
          <p className="text-sm text-muted">Nenhum modelo cadastrado.</p>
        ) : (
          <ul className="space-y-1">
            {brand.models.map((model) => (
              <li key={model.id} className="flex items-center gap-1">
                <span className="min-w-0 flex-1 truncate text-sm text-foreground">{model.name}</span>
                <ButtonLink
                  to={`/wiki/equipamentos/${model.id}`}
                  target="_blank"
                  size="sm"
                  variant="ghost"
                  aria-label={`Comandos de ${model.name}`}
                  title="Comandos de configuração"
                >
                  <BookOpen className="size-4" aria-hidden="true" />
                </ButtonLink>
                <Button
                  size="sm"
                  variant="ghost"
                  aria-label={`Excluir ${model.name}`}
                  title="Excluir"
                  onClick={() => setRemoving(model)}
                >
                  <Trash2 className="size-4" aria-hidden="true" />
                </Button>
              </li>
            ))}
          </ul>
        )}
      </div>
    </Modal>
  )
}
