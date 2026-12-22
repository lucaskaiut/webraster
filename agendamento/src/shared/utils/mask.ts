/**
 * DDD + número, sem o código do país (55) nem o zero da operadora. Só com mais
 * de 11 dígitos dá para saber que o 55 é o código do país: também é um DDD.
 */
export function phoneDigits(value: string): string {
  const digits = value.replace(/\D/g, '').replace(/^0+/, '')

  return (digits.length > 11 ? digits.replace(/^550*/, '') : digits).slice(0, 11)
}

/** Fixo (10 dígitos) ou celular (11, sempre com o 9 depois do DDD). */
export function isValidPhone(value: string): boolean {
  return /^[1-9]\d(9\d{8}|[2-9]\d{7})$/.test(phoneDigits(value))
}

/** Telefone BR: (00) 0000-0000 ou (00) 00000-0000 */
export function maskPhone(value: string): string {
  const digits = phoneDigits(value)

  if (digits.length === 0) return ''
  if (digits.length <= 2) return `(${digits}`
  if (digits.length <= 6) return `(${digits.slice(0, 2)}) ${digits.slice(2)}`
  if (digits.length <= 10) {
    return `(${digits.slice(0, 2)}) ${digits.slice(2, 6)}-${digits.slice(6)}`
  }

  return `(${digits.slice(0, 2)}) ${digits.slice(2, 7)}-${digits.slice(7)}`
}
