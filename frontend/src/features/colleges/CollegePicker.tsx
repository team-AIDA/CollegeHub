import { useQueryClient } from '@tanstack/react-query'
import { Link, useOutletContext } from 'react-router'
import { Icon } from '@/components/ui/Icon'
import { roleLabel, type Account } from '@/features/auth/session'

export function CollegePicker() {
  const { memberships } = useOutletContext<Account>()
  const client = useQueryClient()
  return <section className="narrow">
    <p className="eyebrow">Личный кабинет</p>
    <h1>{memberships.length ? 'Выберите колледж' : 'Нет доступных колледжей'}</h1>
    {memberships.length ? <div className="options">
      {memberships.map(item => <Link className="option" to={'/colleges/' + item.college_id} key={item.membership_id}>
        <span className="tile-icon"><Icon name="college" /></span>
        <span><strong>{item.college_name}</strong><small>{roleLabel(item)}</small></span>
        <Icon name="right" />
      </Link>)}
    </div> : <>
      <p>Обратитесь к администратору колледжа, чтобы получить доступ.</p>
      <button onClick={() => void client.invalidateQueries({ queryKey: ['session'] })}>Обновить список</button>
    </>}
  </section>
}
