import { z } from 'zod'

function toNumber(value: string): number {
  return Number(value.replace(',', '.'))
}

export const billingFormSchema = z
  .object({
    client_id: z.string(),
    amount: z.string().trim().min(1, 'Informe o valor'),
    discount: z.string(),
    due_at: z.string().min(1, 'Informe o vencimento'),
    description: z.string().max(255, 'Máximo de 255 caracteres'),
  })
  .superRefine((values, ctx) => {
    const amount = toNumber(values.amount)
    if (!Number.isFinite(amount) || amount <= 0) {
      ctx.addIssue({ code: 'custom', path: ['amount'], message: 'Informe um valor maior que zero' })
      return
    }

    if (!values.discount.trim()) return

    const discount = toNumber(values.discount)
    if (!Number.isFinite(discount) || discount < 0) {
      ctx.addIssue({ code: 'custom', path: ['discount'], message: 'Desconto inválido' })
    } else if (discount > amount) {
      ctx.addIssue({
        code: 'custom',
        path: ['discount'],
        message: 'O desconto não pode ser maior que o valor',
      })
    }
  })

export type BillingFormValues = z.infer<typeof billingFormSchema>
