import type { SearchSelectOption } from '@/shared/design-system'
import { EQUIPMENT_MODELS } from './equipment-models.ts'

const DIACRITICS = /[\u0300-\u036f]/g
const NON_ALPHANUMERIC = /[^a-z0-9]+/g

/**
 * Normaliza o texto para busca por equivalência.
 *
 * "Abest-Tech GT-110ES" e "abest tech gt 110es" viram "abesttechgt110es",
 * então qualquer variação (separadores, acentos, maiúsculas) casa entre si.
 */
function normalizeForSearch(value: string): string {
  return value.normalize('NFD').replace(DIACRITICS, '').toLowerCase().replace(NON_ALPHANUMERIC, '')
}

interface IndexedModel {
  option: SearchSelectOption
  index: string
}

const INDEXED_MODELS: IndexedModel[] = EQUIPMENT_MODELS.map((option) => ({
  option,
  index: normalizeForSearch(option.label),
}))

interface RegisteredBrand {
  name: string
  port: number | null
  models: Array<{ name: string }>
}

/** Modelos cadastrados no sistema pai, com a marca e a porta na descrição. */
export function registeredModelOptions(brands: RegisteredBrand[]): SearchSelectOption[] {
  const options = new Map<string, SearchSelectOption>()

  for (const brand of brands) {
    for (const model of brand.models) {
      // O equipamento guarda só o nome do modelo: nomes iguais são um só.
      if (options.has(model.name)) continue

      options.set(model.name, {
        value: model.name,
        label: model.name,
        description: brand.port ? `${brand.port} · ${brand.name}` : brand.name,
      })
    }
  }

  return [...options.values()]
}

/** Cadastrados primeiro; o do catálogo com o mesmo nome dá lugar ao cadastrado. */
function indexedModels(registered: SearchSelectOption[]): IndexedModel[] {
  if (registered.length === 0) return INDEXED_MODELS

  const names = new Set(registered.map((option) => option.value))

  return [
    // Modelo dos dois lados da marca: acha "ST310", "Suntech" e "Suntech ST310".
    ...registered.map((option) => ({
      option,
      index: normalizeForSearch(`${option.label}${option.description ?? ''}${option.label}`),
    })),
    ...INDEXED_MODELS.filter((entry) => !names.has(entry.option.value)),
  ]
}

/** Busca modelos do catálogo pelo índice normalizado (prefixo primeiro, depois o restante). */
export function searchEquipmentModels(
  search: string,
  limit: number,
  registered: SearchSelectOption[] = [],
): SearchSelectOption[] {
  const models = indexedModels(registered)
  const term = normalizeForSearch(search)

  if (!term) {
    return models.slice(0, limit).map((entry) => entry.option)
  }

  const matches = models.filter((entry) => entry.index.includes(term))
  const prioritized = [
    ...matches.filter((entry) => entry.index.startsWith(term)),
    ...matches.filter((entry) => !entry.index.startsWith(term)),
  ]

  return prioritized.slice(0, limit).map((entry) => entry.option)
}
