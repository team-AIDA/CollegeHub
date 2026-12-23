import { useQuery } from '@tanstack/react-query'
import { http } from '@/services/http'
import { StatusRow } from '@/components/ui/StatusRow'

async function checkHealth() {
  // При сбое PostgreSQL сервер отвечает 503, но сам API доступен.
  const { data } = await http.get<{ api: string; database: string }>('/health', {
    validateStatus: status => status === 200 || status === 503,
  })
  if (data.api !== 'ok' || !['ok', 'unavailable'].includes(data.database)) {
    throw new Error('Неожиданный ответ API')
  }
  return data.database === 'ok'
}

export function HealthPage() {
  const check = useQuery({ queryKey: ['health'], queryFn: checkHealth, retry: false })
  const waiting = check.isFetching
  const api = waiting ? undefined : check.isSuccess
  const db = api ? check.data : undefined
  return <>
    <p className="eyebrow">СРЕДА РАЗРАБОТКИ</p>
    <h1>Проверка запуска</h1>
    <dl aria-live="polite">
      <StatusRow label="React" ok detail="Запущен" />
      <StatusRow label="Laravel API" ok={api} detail={waiting ? 'Проверяем…' : api ? 'Доступен' : 'Нет ответа'} />
      <StatusRow label="PostgreSQL" ok={db} detail={waiting ? 'Проверяем…' : !api ? 'Не проверен' : db ? 'Подключён' : 'Нет подключения'} />
    </dl>
    <p>{waiting ? 'Запрашиваем состояние сервера…' : !api ? 'Проверьте запуск Laravel на порту 8000.' :
      db ? 'Все три компонента работают.' : 'Проверьте сервер PostgreSQL и параметры DB_* в backend/.env.'}</p>
    <button className="primary" disabled={waiting} onClick={() => void check.refetch()}>Проверить ещё раз</button>
  </>
}
