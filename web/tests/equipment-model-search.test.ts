import assert from 'node:assert/strict'
import test from 'node:test'
import {
  registeredModelOptions,
  searchEquipmentModels,
} from '../src/modules/equipments/lib/model-search.ts'

const registered = registeredModelOptions([
  { name: 'Marca Nova', port: 5999, models: [{ name: 'MN-10' }, { name: 'A306' }] },
  { name: 'Sem Porta', port: null, models: [{ name: 'SP1' }, { name: 'MN-10' }] },
])

test('registered models show the brand and its port', () => {
  assert.deepEqual(registered, [
    { value: 'MN-10', label: 'MN-10', description: '5999 · Marca Nova' },
    { value: 'A306', label: 'A306', description: '5999 · Marca Nova' },
    { value: 'SP1', label: 'SP1', description: 'Sem Porta' },
  ])
})

test('registered models come first and replace the catalog model with the same name', () => {
  const results = searchEquipmentModels('a306', 10, registered)

  assert.equal(results[0]?.description, '5999 · Marca Nova')
  assert.equal(results.filter((option) => option.value === 'A306').length, 1)
})

test('models can be found by the brand followed by the model', () => {
  assert.equal(searchEquipmentModels('marca nova mn', 10, registered)[0]?.value, 'MN-10')
})

test('models can be found by the brand name', () => {
  const values = searchEquipmentModels('marca nova', 10, registered).map((option) => option.value)

  assert.deepEqual(values, ['MN-10', 'A306'])
})

test('without registered brands the catalog is unchanged', () => {
  assert.equal(searchEquipmentModels('', 5).length, 5)
  assert.equal(searchEquipmentModels('A306', 5)[0]?.value, 'A306')
})
