import type { FiscalInvoiceChannel } from '@/shared/types/models'

export const FISCAL_CHANNELS: Array<{
  value: FiscalInvoiceChannel
  label: string
  description: string
}> = [
  { value: 'email', label: 'E-mail', description: 'E-mail financeiro do cliente ou o principal.' },
  { value: 'whatsapp', label: 'WhatsApp', description: 'Telefone do cliente, pelo WhatsApp conectado no CRM.' },
  { value: 'app', label: 'App e portal', description: 'Notificação para os usuários do cliente.' },
]

export function fiscalChannelLabel(channel: string): string {
  return FISCAL_CHANNELS.find((item) => item.value === channel)?.label ?? channel
}
