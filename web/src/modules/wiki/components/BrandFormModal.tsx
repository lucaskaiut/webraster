import { useState, type FormEvent } from 'react'
import { Button, Field, Input, Modal } from '@/shared/design-system'
import { useWikiMutation } from '../hooks/useWiki'
import { wikiService, type WikiManufacturer } from '../services/wiki.service'

const MAX_PORT = 65535

export function BrandFormModal({
  brand,
  onClose,
}: {
  brand?: WikiManufacturer
  onClose: () => void
}) {
  const [name, setName] = useState(brand?.name ?? '')
  const [port, setPort] = useState(brand?.port ? String(brand.port) : '')
  const save = useWikiMutation(
    (payload: { name: string; port: number }) => wikiService.saveManufacturer(payload, brand?.id),
    'Marca salva',
  )

  const portNumber = Number(port)
  const portInvalid = port !== '' && (portNumber < 1 || portNumber > MAX_PORT)

  const submit = (event: FormEvent) => {
    event.preventDefault()
    save.mutate({ name: name.trim(), port: portNumber }, { onSuccess: onClose })
  }

  return (
    <Modal open onClose={onClose} title={brand ? 'Editar marca' : 'Nova marca'} size="sm">
      <form onSubmit={submit} className="space-y-5">
        <Field label="Marca" required htmlFor="brand-name">
          <Input
            id="brand-name"
            value={name}
            maxLength={120}
            required
            autoFocus
            onChange={(event) => setName(event.target.value)}
          />
        </Field>
        <Field
          label="Porta"
          required
          htmlFor="brand-port"
          hint="Serve de orientação para configurar o rastreador. Não abre a porta no servidor."
          error={portInvalid ? `A porta deve estar entre 1 e ${MAX_PORT}.` : undefined}
        >
          <Input
            id="brand-port"
            value={port}
            inputMode="numeric"
            required
            autoComplete="off"
            onChange={(event) => setPort(event.target.value.replace(/\D/g, '').slice(0, 5))}
          />
        </Field>
        <div className="flex justify-end gap-2">
          <Button type="button" variant="secondary" onClick={onClose} disabled={save.isPending}>
            Cancelar
          </Button>
          <Button type="submit" loading={save.isPending} disabled={!name.trim() || !port || portInvalid}>
            Salvar
          </Button>
        </div>
      </form>
    </Modal>
  )
}
