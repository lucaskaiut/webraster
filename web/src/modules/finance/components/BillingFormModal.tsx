import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { Button, Form, Modal, SearchSelectField, TextField } from '@/shared/design-system'
import { isApiError } from '@/shared/api/errors'
import { applyApiErrorsToForm } from '@/shared/utils/forms'
import { clientsService } from '@/modules/clients/services/clients.service'
import type { FinanceBilling } from '@/shared/types/models'
import { centsToReais, reaisToCents } from '../lib/labels'
import { billingFormSchema, type BillingFormValues } from '../schemas/billing.schema'

export interface BillingFormPayload {
  client_id?: string
  amount_cents: number
  discount_cents: number
  due_at: string
  description: string | null
}

async function loadClientOptions(search: string) {
  const response = await clientsService.list({ search: search || undefined, per_page: 20 })
  return response.data.map((client) => ({ value: client.id, label: client.name }))
}

function defaults(billing?: FinanceBilling | null, clientId?: string): BillingFormValues {
  return {
    client_id: clientId ?? '',
    amount: billing ? String(centsToReais(billing.amount_cents)) : '',
    discount: billing?.discount_cents ? String(centsToReais(billing.discount_cents)) : '',
    due_at: billing?.due_at ?? '',
    description: billing?.description ?? '',
  }
}

/**
 * Formulário de cobrança: cria uma cobrança avulsa (com seleção de cliente)
 * ou edita valor, desconto, vencimento e descrição de uma cobrança em aberto.
 */
export function BillingFormModal({
  open,
  onClose,
  billing,
  clientId,
  submitting,
  onSubmit,
}: {
  open: boolean
  onClose: () => void
  /** Cobrança em edição; sem ela, o formulário cria uma cobrança avulsa. */
  billing?: FinanceBilling | null
  /** Cliente fixo da cobrança avulsa (ex.: aberta a partir do cadastro do cliente). */
  clientId?: string
  submitting: boolean
  onSubmit: (payload: BillingFormPayload) => Promise<unknown>
}) {
  const editing = !!billing
  const askClient = !editing && !clientId

  const form = useForm<BillingFormValues>({
    resolver: zodResolver(billingFormSchema),
    defaultValues: defaults(billing, clientId),
  })

  useEffect(() => {
    if (open) form.reset(defaults(billing, clientId))
  }, [open, billing, clientId, form])

  const handleSubmit = async (values: BillingFormValues) => {
    if (askClient && !values.client_id) {
      form.setError('client_id', { message: 'Selecione o cliente' })
      return
    }

    if (!editing && !values.description.trim()) {
      form.setError('description', { message: 'Informe a descrição' })
      return
    }

    try {
      await onSubmit({
        ...(editing ? {} : { client_id: clientId ?? values.client_id }),
        amount_cents: reaisToCents(values.amount),
        discount_cents: values.discount.trim() ? reaisToCents(values.discount) : 0,
        due_at: values.due_at,
        description: values.description.trim() || null,
      })
      onClose()
    } catch (error) {
      if (isApiError(error) && error.status === 422) {
        applyApiErrorsToForm(form, error)
      }
    }
  }

  return (
    <Modal open={open} onClose={onClose} title={editing ? 'Editar cobrança' : 'Nova cobrança avulsa'}>
      <Form form={form} onSubmit={handleSubmit} className="space-y-4">
        {askClient && (
          <SearchSelectField
            name="client_id"
            label="Cliente"
            required
            placeholder="Buscar cliente..."
            emptyMessage="Nenhum cliente encontrado"
            loadOptions={loadClientOptions}
          />
        )}
        <div className="grid gap-3 sm:grid-cols-2">
          <TextField
            name="amount"
            label="Valor (R$)"
            type="number"
            step="0.01"
            min={0}
            required
          />
          <TextField name="discount" label="Desconto (R$)" type="number" step="0.01" min={0} />
          <TextField name="due_at" label="Vencimento" type="date" required />
        </div>
        <TextField
          name="description"
          label="Descrição"
          required={!editing}
          placeholder={editing ? undefined : 'Ex.: Taxa de instalação'}
        />
        {editing && billing?.gateway_payment_id && (
          <p className="text-sm text-muted">
            O boleto/PIX já emitido será cancelado e um novo será gerado na próxima cobrança.
          </p>
        )}
        <div className="flex justify-end gap-2">
          <Button type="button" variant="secondary" onClick={onClose}>
            Fechar
          </Button>
          <Button type="submit" loading={submitting}>
            {editing ? 'Salvar' : 'Gerar cobrança'}
          </Button>
        </div>
      </Form>
    </Modal>
  )
}
