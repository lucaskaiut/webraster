import { ConfirmDialog } from '@/shared/design-system'
import { useWikiMutation } from '../hooks/useWiki'
import { wikiService, type WikiManufacturer } from '../services/wiki.service'

export function DeleteManufacturerDialog({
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
