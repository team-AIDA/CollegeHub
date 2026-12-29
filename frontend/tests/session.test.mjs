import assert from 'node:assert/strict'
import { test } from 'node:test'
import { QueryObserver } from '@tanstack/react-query'
import { collegeKey } from '../src/features/colleges/queryKeys.ts'
import { clearSession, createQueryClient } from '../src/services/queryClient.ts'

const membership = { college_id: 10, membership_id: 101, roles: ['student'] }
const key = (userId, changes = {}) => [
  ...collegeKey({ userId, membership: { ...membership, ...changes } }), 'projects',
]

test('смена аккаунта, колледжа, членства или ролей разделяет ответы', () => {
  const client = createQueryClient()
  client.setQueryData(key(7), ['Проект студента'])
  assert.deepEqual(client.getQueryData(key(7)), ['Проект студента'])
  assert.equal(client.getQueryData(key(8)), undefined)
  assert.equal(client.getQueryData(key(7, { college_id: 20 })), undefined)
  assert.equal(client.getQueryData(key(7, { membership_id: 202 })), undefined)
  assert.equal(client.getQueryData(key(7, { roles: ['teacher'] })), undefined)
  client.clear()
})

test('после закрытия экрана его персональный запрос удаляется', async () => {
  const client = createQueryClient()
  const observer = new QueryObserver(client, { queryKey: key(7), initialData: 'A', enabled: false })
  const unsubscribe = observer.subscribe(() => {})
  assert.equal(client.getQueryData(key(7)), 'A')
  unsubscribe()
  await new Promise(resolve => setTimeout(resolve, 0))
  assert.equal(client.getQueryData(key(7)), undefined)
})

test('выход отменяет запросы, прежний ответ не восстанавливает данные', async () => {
  const client = createQueryClient()
  client.setQueryData(['session'], { user_id: 7 })
  client.setQueryData(key(7), 'A')
  const { promise, resolve } = Promise.withResolvers()
  const request = client.fetchQuery({ queryKey: key(8), queryFn: () => promise })
  const cancelled = assert.rejects(request, { name: 'Error', message: 'CancelledError' })
  await clearSession(client)
  resolve('Запоздалый ответ')
  await cancelled
  assert.equal(client.getQueryData(['session']), null)
  assert.equal(client.getQueriesData({ queryKey: ['college'] }).length, 0)
})
