import { useState } from 'react'
import { Link, Outlet, useLocation } from 'react-router'
import { Icon } from '@/components/ui/Icon'

export function AppShell() {
  const [dark, setDark] = useState(() => localStorage.theme === 'dark' ||
    (!localStorage.theme && matchMedia('(prefers-color-scheme: dark)').matches))
  const { pathname } = useLocation()
  const theme = dark ? 'Светлая тема' : 'Тёмная тема'

  return <div className={pathname === '/login' ? 'shell split' : 'shell'} data-theme={dark ? 'dark' : 'light'}>
    <header className="topbar">
      <Link to="/" className="brand">
        <svg width="38" height="38" viewBox="0 0 40 40" aria-hidden="true">
          <path fill="currentColor" d="M1 14 20 4l19 10-19 10zM7 20l13 7 13-7v9l-13 7-13-7z"/>
          <path stroke="currentColor" strokeWidth="2.8" strokeLinecap="round" d="M37 15v11"/>
        </svg>
        <span>College<b>Hub</b></span>
      </Link>
      <button className="icon-btn theme" aria-label={theme} title={theme} onClick={() => {
        localStorage.theme = dark ? 'light' : 'dark'
        setDark(!dark)
      }}><Icon name={dark ? 'sun' : 'moon'} /></button>
    </header>
    <main><Outlet /></main>
    <footer>{pathname === '/health' ? <Link to="/"><Icon name="left" /> В кабинет</Link> :
      <Link to="/health"><Icon name="health" /> Статус системы</Link>}</footer>
    {pathname === '/login' && <div className="campus" aria-hidden="true" />}
  </div>
}
