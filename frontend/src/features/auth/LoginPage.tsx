import { useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Icon } from '@/components/ui/Icon'
import { login, statusOf } from './session'

function message(error: unknown) {
  switch (statusOf(error)) {
    case 401: return 'Неверная почта или пароль. Попробуйте ещё раз.'
    case 419: return 'Сессия устарела. Нажмите «Войти» ещё раз.'
    case 422: return 'Проверьте адрес почты и пароль.'
    case 429: return 'Слишком много попыток. Попробуйте через минуту.'
    default: return 'Не удалось связаться с сервером. Проверьте подключение и повторите вход.'
  }
}

export function LoginPage() {
  const [visible, setVisible] = useState(false)
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const client = useQueryClient()
  const signIn = useMutation({
    mutationFn: () => login(email, password),
    gcTime: 0,
    onSuccess: async () => {
      setPassword('')
      localStorage.sessionChanged = Date.now()
      await client.invalidateQueries({ queryKey: ['session'] })
    },
  })
  return <section className="login">
    <h1>Вход в кабинет</h1>
    <p className="subtitle">Войдите с аккаунтом вашего колледжа</p>
    <form onChange={() => { if (signIn.isError) signIn.reset() }} onSubmit={event => {
      event.preventDefault()
      if (!signIn.isPending) signIn.mutate()
    }}>
      <label htmlFor="email">Электронная почта</label>
      <div className="field">
        <Icon name="mail" />
        <input id="email" name="email" type="email" autoComplete="username" required
          placeholder="name@college.ru" value={email} onChange={event => setEmail(event.target.value)} />
      </div>
      <label htmlFor="password">Пароль</label>
      <div className="field">
        <Icon name="lock" />
        <input id="password" name="password" type={visible ? 'text' : 'password'}
          autoComplete="current-password" required placeholder="Введите пароль"
          value={password} onChange={event => setPassword(event.target.value)} />
        <button type="button" className="icon-btn" aria-label={visible ? 'Скрыть пароль' : 'Показать пароль'}
          onClick={() => setVisible(!visible)}><Icon name={visible ? 'hidden' : 'eye'} /></button>
      </div>
      {signIn.isError && <p className="error" role="alert">{message(signIn.error)}</p>}
      <button type="submit" className="primary" disabled={signIn.isPending}>
        {signIn.isPending ? 'Входим…' : 'Войти'} <Icon name="right" />
      </button>
    </form>
    <p className="hint">Нет доступа? Обратитесь к администратору колледжа.</p>
  </section>
}
