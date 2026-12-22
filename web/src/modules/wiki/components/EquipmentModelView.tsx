import { useState } from 'react'
import { useNavigate } from 'react-router'
import { Pencil, Trash2 } from 'lucide-react'
import {
  Button,
  ConfirmDialog,
  Field,
  Input,
  Loading,
  RichTextEditor,
} from '@/shared/design-system'
import { formatDateTime } from '@/shared/utils/format'
import { useCanEditWiki, useWikiModelQuery, useWikiMutation } from '../hooks/useWiki'
import { wikiService, type WikiEquipmentModel, type WikiModelPayload } from '../services/wiki.service'

/** Formatação do texto escrito no editor, igual na leitura e na edição. */
const CONTENT_CLASS =
  '[&_h2]:mt-6 [&_h2]:mb-2 [&_h2]:text-lg [&_h2]:font-semibold [&_h3]:mt-4 [&_h3]:mb-2 [&_h3]:font-semibold [&_p]:my-2 [&_p]:leading-relaxed [&_ul]:my-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:my-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_li]:my-1 [&_a]:text-primary [&_a]:underline [&_blockquote]:my-3 [&_blockquote]:rounded-xl [&_blockquote]:bg-surface-2 [&_blockquote]:px-4 [&_blockquote]:py-2 [&_pre]:my-3 [&_pre]:overflow-x-auto [&_pre]:rounded-xl [&_pre]:bg-surface-2 [&_pre]:p-4 [&_pre]:font-mono [&_pre]:text-sm [&_code]:font-mono [&_img]:my-3 [&_img]:max-w-full [&_img]:rounded-xl'

export function EquipmentModelView({ modelId }: { modelId: string }) {
  const { data: model, isError } = useWikiModelQuery(modelId)
  const canEdit = useCanEditWiki()
  const navigate = useNavigate()
  const [editing, setEditing] = useState(false)
  const [removing, setRemoving] = useState(false)
  const update = useWikiMutation(
    (payload: WikiModelPayload) => wikiService.updateModel(modelId, payload),
    'Modelo salvo',
  )
  const remove = useWikiMutation(() => wikiService.deleteModel(modelId), 'Modelo excluído')

  if (isError) return <p className="text-muted">Este modelo não foi encontrado.</p>
  if (!model) return <Loading />

  if (editing) {
    return (
      <EquipmentModelForm
        model={model}
        saving={update.isPending}
        onCancel={() => setEditing(false)}
        onSave={(payload) => update.mutate(payload, { onSuccess: () => setEditing(false) })}
      />
    )
  }

  return (
    <article className="space-y-6">
      <header className="flex flex-wrap items-start justify-between gap-4">
        <div className="min-w-0 space-y-1">
          <p className="text-sm text-muted">Equipamentos · {model.manufacturer_name}</p>
          <h1 className="text-2xl font-semibold tracking-tight break-words text-foreground">
            {model.name}
          </h1>
          <p className="text-[13px] text-subtle">
            {model.updated_by_name
              ? `Editado por ${model.updated_by_name} em ${formatDateTime(model.updated_at)}`
              : `Editado em ${formatDateTime(model.updated_at)}`}
          </p>
        </div>
        {canEdit && (
          <div className="flex gap-2">
            <Button variant="secondary" size="sm" onClick={() => setEditing(true)}>
              <Pencil className="size-4" aria-hidden="true" />
              Editar
            </Button>
            <Button variant="secondary" size="sm" onClick={() => setRemoving(true)}>
              <Trash2 className="size-4" aria-hidden="true" />
              Excluir
            </Button>
          </div>
        )}
      </header>

      {model.content ? (
        // O HTML chega limpo da API (WikiHtmlSanitizer).
        <div
          className={`text-foreground ${CONTENT_CLASS}`}
          dangerouslySetInnerHTML={{ __html: model.content }}
        />
      ) : (
        <p className="text-muted">Ainda não há comandos cadastrados para este modelo.</p>
      )}

      <ConfirmDialog
        open={removing}
        onClose={() => setRemoving(false)}
        onConfirm={() => remove.mutate(undefined, { onSuccess: () => navigate('/wiki', { replace: true }) })}
        title="Excluir modelo"
        description={`O modelo ${model.name} e seus comandos serão apagados do wiki.`}
        confirmLabel="Excluir"
        loading={remove.isPending}
      />
    </article>
  )
}

function EquipmentModelForm({
  model,
  saving,
  onCancel,
  onSave,
}: {
  model: WikiEquipmentModel
  saving: boolean
  onCancel: () => void
  onSave: (payload: WikiModelPayload) => void
}) {
  const [name, setName] = useState(model.name)
  const [content, setContent] = useState(model.content ?? '')

  return (
    <form
      className="space-y-6"
      onSubmit={(event) => {
        event.preventDefault()
        onSave({ name: name.trim(), content })
      }}
    >
      <Field label="Modelo" required htmlFor="wiki-model-name">
        <Input
          id="wiki-model-name"
          value={name}
          maxLength={120}
          required
          onChange={(event) => setName(event.target.value)}
        />
      </Field>
      <div className={CONTENT_CLASS}>
        <RichTextEditor
          label="Comandos de configuração"
          hint="Use o botão Código para os comandos: eles ficam destacados e fáceis de copiar."
          value={content}
          onChange={setContent}
          placeholder="Ex.: servidor, APN, tempo de transmissão, bloqueio..."
        />
      </div>
      <div className="flex justify-end gap-2">
        <Button type="button" variant="secondary" onClick={onCancel} disabled={saving}>
          Cancelar
        </Button>
        <Button type="submit" loading={saving} disabled={!name.trim()}>
          Salvar
        </Button>
      </div>
    </form>
  )
}
