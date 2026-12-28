import { useEffect } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Navigate, Outlet, useLocation } from 'react-router'
import { Icon } from '@/components/ui/Icon'
import { clearSession } from '@/services/queryClient'
import { getAccount, logout } from './session'

export function SessionGate() {
  const { pathname } = useLocation()
  const client = useQueryClient()
  const account = useQuery({ queryKey: ['session'], queryFn: getAccount, retry: false, gcTime: 0 })
  const signOut = useMutation({
    mutationFn: logout,
    onSuccess: async () => {
      await clearSession(client)
      localStorage.sessionChanged = Date.now()
    },
  })

  useEffect(() => {
    // Между вкладками передаём только сигнал. Данные и права заново запрашиваем у Laravel.
    function onChange(event: StorageEvent) {
      if (event.key === 'sessionChanged') window.location.replace('/')
    }
    window.addEventListener('storage', onChange)
    return () => window.removeEventListener('storage', onChange)
  }, [])

  if (account.isPending) return <p role="status">Проверяем сессию…</p>
  if (account.isError) return <section className="narrow">
    <h1>Сервер недоступен</h1>
    <p>Не удалось проверить сессию. Проверьте подключение и повторите запрос.</p>
    <button className="primary" onClick={() => void account.refetch()}>Повторить</button>
  </section>
  if (!account.data) return pathname === '/login' ? <Outlet /> : <Navigate to="/login" replace />
  if (pathname === '/login') return <Navigate to="/" replace />

  return <div key={account.data.user_id} className="workspace">
    <button className="exit" onClick={() => signOut.mutate()} disabled={signOut.isPending}>
      <Icon name="logout" /> {signOut.isPending ? 'Выходим…' : 'Выйти'}
    </button>
    {signOut.isError && <p className="error" role="alert">Не удалось выйти. Проверьте соединение и повторите попытку.</p>}
    <Outlet context={account.data} />
  </div>
}
