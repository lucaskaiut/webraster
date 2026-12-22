import { FileText, RotateCcw, Send } from 'lucide-react'
import { Badge, Button, Card, CardContent, Section } from '@/shared/design-system'
import { Can } from '@/app/guards/PermissionGuard'
import { Permission } from '@/shared/constants/permissions'
import { formatCurrency, formatDate } from '@/shared/utils/format'
import { useClientFiscalInvoicesQuery, useFiscalInvoiceAction } from '@/modules/finance/hooks/useFinance'
import { fiscalChannelLabel } from '@/modules/finance/lib/fiscal'
import type { FinanceFiscalInvoice } from '@/shared/types/models'

const STATUS_VARIANT = {
  issuing: 'primary',
  processing: 'primary',
  authorized: 'success',
  canceled: 'neutral',
  error: 'danger',
} as const satisfies Record<FinanceFiscalInvoice['status'], string>

/** Notas já emitidas para o cliente; some enquanto não houver nenhuma. */
export function ClientFiscalInvoicesSection({ clientId }: { clientId: string }) {
  const { data: invoices } = useClientFiscalInvoicesQuery(clientId)
  const action = useFiscalInvoiceAction(clientId)

  if (!invoices || invoices.length === 0) return null

  return (
    <Card>
      <CardContent>
        <Section title="Notas fiscais" description="Notas emitidas pelo Asaas para as cobranças pagas.">
          <ul className="space-y-2">
            {invoices.map((invoice) => (
              <li
                key={invoice.id}
                className="flex flex-col gap-3 rounded-xl bg-surface-2/60 p-4 sm:flex-row sm:items-center sm:justify-between"
              >
                <div className="min-w-0 space-y-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <span className="text-sm font-medium text-foreground">
                      {invoice.number ? `Nota nº ${invoice.number}` : 'Nota fiscal'}
                    </span>
                    <Badge variant={STATUS_VARIANT[invoice.status]}>{invoice.status_label}</Badge>
                  </div>
                  <p className="text-[13px] text-muted">
                    Cobrança {invoice.billing_code} · {formatCurrency(invoice.amount_cents / 100)}
                    {invoice.issued_at && ` · ${formatDate(invoice.issued_at)}`}
                  </p>
                  {invoice.error && <p className="text-[13px] text-danger">{invoice.error}</p>}
                  {Object.entries(invoice.deliveries).map(([channel, delivery]) => (
                    <p
                      key={channel}
                      className={delivery.sent ? 'text-[13px] text-muted' : 'text-[13px] text-danger'}
                    >
                      {fiscalChannelLabel(channel)}: {delivery.sent ? 'enviada' : delivery.error}
                    </p>
                  ))}
                </div>
                <div className="flex shrink-0 flex-wrap gap-2">
                  {invoice.pdf_url && (
                    <a
                      href={invoice.pdf_url}
                      target="_blank"
                      rel="noreferrer"
                      className="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium text-primary hover:bg-surface-3"
                    >
                      <FileText className="size-4" aria-hidden="true" />
                      Abrir PDF
                    </a>
                  )}
                  <Can permission={Permission.FINANCE_BILLING_UPDATE}>
                    {invoice.status === 'error' && (
                      <Button
                        size="sm"
                        variant="secondary"
                        disabled={action.isPending}
                        onClick={() => action.mutate({ id: invoice.id, action: 'retry' })}
                      >
                        <RotateCcw className="size-4" aria-hidden="true" />
                        Tentar de novo
                      </Button>
                    )}
                    {invoice.status === 'authorized' && invoice.pdf_url && (
                      <Button
                        size="sm"
                        variant="secondary"
                        disabled={action.isPending}
                        onClick={() => action.mutate({ id: invoice.id, action: 'resend' })}
                      >
                        <Send className="size-4" aria-hidden="true" />
                        Reenviar
                      </Button>
                    )}
                  </Can>
                </div>
              </li>
            ))}
          </ul>
        </Section>
      </CardContent>
    </Card>
  )
}
