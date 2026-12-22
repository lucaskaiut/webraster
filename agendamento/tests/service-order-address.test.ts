import assert from 'node:assert/strict'
import test from 'node:test'
import { serviceOrderSchema } from '../src/modules/service-orders/schemas/service-order.schema.ts'

const suggestion = 'Rua Doutor Brasílio Ferreira da Luz, 50 - Curitiba - PR, Brasil'

const values = {
  address: suggestion,
  confirmed_address: suggestion,
  latitude: -25.4,
  longitude: -49.2,
  contact_phone: '(41) 99999-0000',
  service_id: 'service',
  scheduled_start_at: '2026-12-22T10:00',
}

function addressMessages(input: Record<string, unknown>): string[] {
  const result = serviceOrderSchema.safeParse(input)

  return result.success
    ? []
    : result.error.issues.filter((issue) => issue.path[0] === 'address').map((issue) => issue.message)
}

test('accepts an address chosen from the suggestions', () => {
  assert.equal(serviceOrderSchema.safeParse(values).success, true)
})

test('rejects typed text without a chosen suggestion', () => {
  assert.equal(addressMessages({ ...values, confirmed_address: '' }).length, 1)
})

test('rejects an address edited after choosing the suggestion', () => {
  assert.equal(addressMessages({ ...values, address: 'Rua Doutor Brasílio 50' }).length, 1)
})

test('reports only the required message when the address is empty', () => {
  assert.equal(addressMessages({ ...values, address: '', confirmed_address: '' }).length, 1)
})

test('reports the missing suggestion along with other form errors', () => {
  assert.equal(addressMessages({ ...values, confirmed_address: '', service_id: '' }).length, 1)
})
