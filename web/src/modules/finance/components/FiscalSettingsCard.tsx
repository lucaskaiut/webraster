import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import {
  Alert,
  Button,
  Card,
  CardContent,
  Form,
  SearchSelectField,
  Section,
  SwitchField,
  TextField,
  TextareaField,
} from '@/shared/design-system'
import { Can } from '@/app/guards/PermissionGuard'
import { Permission } from '@/shared/constants/permissions'
import { isApiError } from '@/shared/api/errors'
import { applyApiErrorsToForm } from '@/shared/utils/forms'
import type { FinanceFiscalSettings, MunicipalService } from '@/shared/types/models'
import { useFinanceFiscalSettingsQuery, useUpdateFinanceFiscalSettings } from '../hooks/useFinance'
import { financeService } from '../services/finance.service'

const RATES = [
  { key: 'iss', label: 'ISS (%)' },
  { key: 'pis', label: 'PIS (%)' },
  { key: 'cofins', label: 'COFINS (%)' },
  { key: 'csll', label: 'CSLL (%)' },
  { key: 'inss', label: 'INSS (%)' },
  { key: 'ir', label: 'IR (%)' },
] as const

const CODES = [
  { key: 'nbsCode', label: 'Código NBS' },
  { key: 'taxSituationCode', label: 'Situação tributária' },
  { key: 'taxClassificationCode', label: 'Classificação tributária' },
  { key: 'operationIndicatorCode', label: 'Indicador de operação' },
  { key: 'pisCofinsTaxStatus', label: 'Situação do PIS/COFINS' },
] as const

type TaxKey = (typeof RATES)[number]['key'] | (typeof CODES)[number]['key']

interface FiscalFormValues {
  municipal_service_id: string
  municipal_service_code: string
  municipal_service_name: string
  service_description: string
  observations: string
  retain_iss: boolean
  taxes: Record<TaxKey, string>
}

function toFormValues(data: FinanceFiscalSettings): FiscalFormValues {
  const taxes = {} as FiscalFormValues['taxes']
  for (const { key } of RATES) taxes[key] = String(data.taxes[key])
  for (const { key } of CODES) taxes[key] = data.taxes[key] ?? ''

  return {
    municipal_service_id: data.municipal_service_id ?? '',
    municipal_service_code: data.municipal_service_code ?? '',
    municipal_service_name: data.municipal_service_name ?? '',
    service_description:
      data.service_description ?? 'Serviço de rastreamento veicular. Cobrança {codigo}.',
    observations: data.observations ?? '',
    retain_iss: data.retain_iss,
    taxes,
  }
}

/** Dados usados nas notas dos pedidos com "Emitir e enviar nota fiscal" ligado. */
export function FiscalSettingsCard() {
  const query = useFinanceFiscalSettingsQuery()

  if (!query.data) return null

  return <FiscalSettingsForm data={query.data} />
}

function FiscalSettingsForm({ data }: { data: FinanceFiscalSettings }) {
  const update = useUpdateFinanceFiscalSettings()
  const form = useForm<FiscalFormValues>({ defaultValues: toFormValues(data) })
  const [services, setServices] = useState<MunicipalService[]>([])

  useEffect(() => {
    form.reset(toFormValues(data))
  }, [data, form])

  const loadServices = async (search: string) => {
    try {
      const found = await financeService.municipalServices(search)
      setServices(found)
      return found.map((service) => ({ value: service.id, label: service.description }))
    } catch {
      // Prefeitura sem lista (Portal Nacional): usa-se o código do serviço.
      return []
    }
  }

  const onSubmit = async (values: FiscalFormValues) => {
    const taxes = {} as FinanceFiscalSettings['taxes']
    for (const { key } of RATES) taxes[key] = Number(values.taxes[key].replace(',', '.') || 0)
    for (const { key } of CODES) taxes[key] = values.taxes[key].trim() || null

    try {
      await update.mutateAsync({
        ...values,
        municipal_service_id: values.municipal_service_id || null,
        municipal_service_code: values.municipal_service_code.trim() || null,
        observations: values.observations.trim() || null,
        taxes,
      })
    } catch (error) {
      if (isApiError(error) && error.status === 422) applyApiErrorsToForm(form, error)
    }
  }

  return (
    <Card className="mt-6">
      <CardContent>
        <Form form={form} onSubmit={onSubmit} className="space-y-8">
          <Section
            title="Nota fiscal de serviço"
            description="Usada nos clientes que têm o envio de nota fiscal ativado na aba Pedido."
          >
            <div className="space-y-4">
              <Alert variant="info" title="Antes de ativar">
                As informações fiscais da empresa (inscrição municipal, certificado ou senha da
                prefeitura) são cadastradas no próprio Asaas. Confirme o serviço e as alíquotas com o
                seu contador.
              </Alert>
              <div className="grid gap-4 sm:grid-cols-2">
                <SearchSelectField
                  name="municipal_service_id"
                  label="Serviço da prefeitura"
                  hint="Se a busca não trouxer nada, informe o código ao lado."
                  loadOptions={loadServices}
                  resolveLabel={async (value) => ({
                    value,
                    label: data.municipal_service_name ?? value,
                  })}
                  disabled={!data.gateway_ready}
                  placeholder={data.gateway_ready ? 'Buscar serviço...' : 'Ative o Asaas para buscar'}
                  onSelectOption={(option) => {
                    form.setValue('municipal_service_name', option.label.slice(0, 255))
                    const service = services.find((item) => item.id === option.value)
                    if (service) form.setValue('taxes.iss', String(service.iss))
                  }}
                />
                <TextField name="municipal_service_code" label="Código do serviço" placeholder="Ex.: 11.02" />
                <TextField
                  name="municipal_service_name"
                  label="Nome do serviço"
                  required
                  className="sm:col-span-2"
                />
                <TextareaField
                  name="service_description"
                  label="Descrição na nota"
                  required
                  className="sm:col-span-2"
                  hint="Pode usar {cliente}, {codigo}, {vencimento} e {descricao}."
                />
                <TextareaField name="observations" label="Observações" className="sm:col-span-2" />
              </div>
            </div>
          </Section>
          <Section title="Impostos" description="Deixe 0 no que não se aplica à empresa.">
            <div className="space-y-4">
              <div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                {RATES.map((rate) => (
                  <TextField key={rate.key} name={`taxes.${rate.key}`} label={rate.label} />
                ))}
              </div>
              <SwitchField name="retain_iss" label="ISS retido pelo cliente" />
              <div className="grid gap-4 sm:grid-cols-2">
                {CODES.map((code) => (
                  <TextField
                    key={code.key}
                    name={`taxes.${code.key}`}
                    label={code.label}
                    hint="Só se a prefeitura ou o regime exigir."
                  />
                ))}
              </div>
            </div>
          </Section>
          <Can permission={Permission.FINANCE_GATEWAY_CONFIG_UPDATE}>
            <div className="flex justify-end">
              <Button type="submit" loading={update.isPending}>
                Salvar nota fiscal
              </Button>
            </div>
          </Can>
        </Form>
      </CardContent>
    </Card>
  )
}
