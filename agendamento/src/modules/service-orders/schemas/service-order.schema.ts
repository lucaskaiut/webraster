import { z } from 'zod'
import { isValidPhone } from '../../../shared/utils/mask.ts'

/** O endereço só vale quando veio de uma sugestão escolhida na lista. */
export function isAddressConfirmed(values: {
  address?: string
  confirmed_address?: string
}): boolean {
  const address = values.address?.trim()

  return Boolean(address) && address === values.confirmed_address?.trim()
}

export const INVALID_PHONE_MESSAGE = 'Número incompleto: informe o DDD e o número, sem o 55'

export const serviceOrderSchema = z
  .object({
  address: z
    .string()
    .trim()
    .min(1, 'Informe o endereço do atendimento')
    .max(500, 'Máximo de 500 caracteres'),
  // Preenchidos ao escolher uma sugestão; o texto digitado não vale como endereço.
  confirmed_address: z.string(),
  latitude: z.number().nullable(),
  longitude: z.number().nullable(),
  address_reference: z
    .string()
    .trim()
    .max(1000, 'Máximo de 1000 caracteres')
    .optional()
    .or(z.literal('')),
  // Telefone do cliente: o técnico confirma o atendimento pelo WhatsApp no dia.
  contact_phone: z
    .string()
    .trim()
    .refine(isValidPhone, INVALID_PHONE_MESSAGE),
  service_id: z.string().min(1, 'Selecione o serviço'),
  technician_id: z.string().optional().or(z.literal('')),
  scheduled_start_at: z.string().min(1, 'Selecione um horário'),
  scheduled_end_at: z.string().optional().or(z.literal('')),
  description: z.string().trim().max(5000, 'Máximo de 5000 caracteres').optional().or(z.literal('')),
})
  .refine((values) => !values.address || isAddressConfirmed(values), {
    path: ['address'],
    message: 'Escolha uma das sugestões de endereço da lista',
    // Mostra junto com os demais erros do formulário.
    when: () => true,
  })

export type ServiceOrderFormValues = z.infer<typeof serviceOrderSchema>
