import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

// O manual importa por alias (@/), que o node não resolve: confere pelo texto.
const source = readFileSync(new URL('../src/modules/wiki/lib/manual.ts', import.meta.url), 'utf8')

test('every bold mark in the manual is closed', () => {
  for (const [, value] of source.matchAll(/'((?:[^'\\]|\\.)*)'/g)) {
    if (value === '**') continue
    assert.equal((value.split('**').length - 1) % 2, 0, value)
  }
})

test('article slugs are unique and do not clash with the equipment route', () => {
  const slugs = [...source.matchAll(/slug: '([^']+)'/g)].map((match) => match[1])

  assert.ok(slugs.length > 10)
  assert.equal(new Set(slugs).size, slugs.length)
  assert.ok(!slugs.includes('equipamentos'))
})
