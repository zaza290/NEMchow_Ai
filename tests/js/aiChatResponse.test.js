import test from 'node:test'
import assert from 'node:assert/strict'
import { canStartChatRequest, shouldShowMenuCards, uniqueRecommendations } from '../../resources/js/Components/aiChatResponse.js'

test('menu cards only render for relevant menu response types', () => {
  const results = [{ id: 1, name: 'Meal', price: '25.00', store_name: 'Store', store_slug: 'store' }]
  assert.equal(shouldShowMenuCards('live_menu', results), true)
  assert.equal(shouldShowMenuCards('budget_recommendation', results), true)
  for (const type of ['text', 'store_directory', 'payment_help', 'general_knowledge', 'programming_help']) {
    assert.equal(shouldShowMenuCards(type, results), false)
  }
})

test('duplicate menu results are removed by stable item id', () => {
  const item = { name: 'Meal', price: 25, store_name: 'Store', store_slug: 'store' }
  assert.deepEqual(uniqueRecommendations([
    { ...item, id: 1 }, { ...item, id: 1 }, { ...item, id: 2 }, { ...item, name: '', id: 3 },
    { ...item, price: 'invalid', id: 4 }, { ...item, store_slug: '', id: 5 }, { name: 'missing id', price: 5 },
  ]), [
    { ...item, id: 1 }, { ...item, id: 2 },
  ])
})

test('menu cards require a valid item name, price, and store association', () => {
  assert.equal(shouldShowMenuCards('live_menu', [{ id: 1, name: 'Meal', price: 10 }]), false)
  assert.equal(shouldShowMenuCards('general_knowledge', [{ id: 1, name: 'Meal', price: 10, store_name: 'Store', store_slug: 'store' }]), false)
})

test('blank and overlapping chat sends are rejected before making a request', () => {
  assert.equal(canStartChatRequest('hello', false), true)
  assert.equal(canStartChatRequest('hello', true), false)
  assert.equal(canStartChatRequest('   ', false), false)
})
