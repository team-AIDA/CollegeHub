import { useEffect } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, Outlet, useOutletContext, useParams } from 'react-router'
import { Icon } from '@/components/ui/Icon'
import { roleLabel, statusOf, type Account } from '@/features/auth/session'
import { getMembership } from '@/features/colleges/access'
import { collegeKey, type CollegeContext } from '@/features/colleges/queryKeys'

export function DashboardLayout() {
  const account = useOutletContext<Account>()
  const { collegeId } = useParams()
  const selected = account.memberships.find(item => String(item.college_id) === collegeId)
  if (!selected) return <AccessDenied />

  const context = { userId: account.user_id, membership: selected }
  return <CollegeWorkspace key={collegeKey(context).join('/')} context={context} />
}

function CollegeWorkspace({ context }: { context: CollegeContext }) {
  const client = useQueryClient()
  const checked = useQuery({
    queryKey: [...collegeKey(context), 'membership'],
    queryFn: ({ signal }) => getMembership(context.membership.college_id, signal),
    retry: false,
  })
  const expired = statusOf(checked.error) === 401
  const forbidden = statusOf(checked.error) === 403
  const changed = checked.data && (checked.data.membership_id !== context.membership.membership_id ||
    checked.data.college_id !== context.membership.college_id ||
    checked.data.roles.join() !== context.membership.roles.join())

  useEffect(() => {
    if (expired || forbidden || changed) void client.invalidateQueries({ queryKey: ['session'] })
  }, [client, expired, forbidden, changed])

  if (checked.isPending || expired) return <p role="status">Проверяем доступ…</p>
  if (forbidden || changed) return <AccessDenied />
  if (checked.isError) return <>
    <p role="alert">Не удалось проверить доступ к колледжу.</p>
    <button onClick={() => void checked.refetch()}>Повторить</button>
    <Link to="/">Выбрать колледж</Link>
  </>

  return <>
    <div className="college-bar">
      <Icon name="college" />
      <strong>{checked.data.college_name}</strong>
      <span>{roleLabel(checked.data)}</span>
      <Link to="/"><Icon name="switch" /> Сменить колледж</Link>
    </div>
    <Outlet context={{ userId: context.userId, membership: checked.data }} />
  </>
}

function AccessDenied() {
  return <section className="narrow">
    <h1>Нет доступа к колледжу</h1>
    <p>Проверьте выбранный колледж или обратитесь к администратору.</p>
    <Link to="/"><Icon name="left" /> К моим колледжам</Link>
  </section>
}
