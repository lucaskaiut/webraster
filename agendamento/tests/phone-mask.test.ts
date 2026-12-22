import test from 'node:test'
import assert from 'node:assert/strict'
import { isValidPhone, maskPhone } from '../src/shared/utils/mask.ts'

const type = (text: string) => [...text].reduce((value, char) => maskPhone(value + char), '')

test('tira o código do país ao colar ou digitar, sem perder o final do número', () => {
  for (const enter of [maskPhone, type]) {
    assert.equal(enter('+55 41 99819-1234'), '(41) 99819-1234')
    assert.equal(enter('5541998191234'), '(41) 99819-1234')
    assert.equal(enter('554133334444'), '(41) 3333-4444')
    assert.equal(enter('041998191234'), '(41) 99819-1234')
    assert.equal(enter('+55 55 99819-1234'), '(55) 99819-1234')
  }
})

test('mantém o DDD 55 e os números sem código do país', () => {
  assert.equal(type('55998191234'), '(55) 99819-1234')
  assert.equal(maskPhone('41998191234'), '(41) 99819-1234')
  assert.equal(maskPhone('4133334444'), '(41) 3333-4444')
  assert.equal(maskPhone(''), '')
})

test('recusa número cortado pelo código do país', () => {
  assert.equal(isValidPhone('(55) 41998-1912'), false)
  assert.equal(isValidPhone('(41) 9981-912'), false)
  assert.equal(isValidPhone('(55) 99819-1234'), true)
  assert.equal(isValidPhone('(41) 3333-4444'), true)
})
