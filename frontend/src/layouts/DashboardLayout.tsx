import { Outlet } from 'react-router'
import { useState } from 'react'

export function DashboardLayout() {
  const [dark, setDark] = useState(() => localStorage.theme === 'dark' ||
    (!localStorage.theme && matchMedia('(prefers-color-scheme: dark)').matches))
  function toggle() {
    localStorage.theme = dark ? 'light' : 'dark'
    setDark(!dark)
  }
  return <div className="shell" data-theme={dark ? 'dark' : 'light'}>
    <header><strong>CollegeHub</strong>
      <button onClick={toggle}>{dark ? 'Светлая' : 'Тёмная'} тема</button>
    </header>
    <main><Outlet /></main>
  </div>
}
