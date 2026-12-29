import { QueryClient } from '@tanstack/react-query'

export function createQueryClient() {
  const client = new QueryClient()
  // После ухода со страницы персональные ответы не должны ждать очистки кэша 5 минут.
  client.setQueryDefaults(['college'], { gcTime: 0 })
  return client
}

export async function clearSession(client: QueryClient) {
  // Сначала отменяем старые запросы, чтобы их ответы не вернулись в кэш после выхода.
  await client.cancelQueries()
  client.removeQueries({ queryKey: ['college'] })
  client.setQueryData(['session'], null)
}
