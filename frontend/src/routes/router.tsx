import { createBrowserRouter } from 'react-router'
import { DashboardLayout } from '@/layouts/DashboardLayout'
import { HealthPage } from '@/features/system/HealthPage'
import skills from './modules/skills'
import projects from './modules/projects'
import matching from './modules/matching'
import portfolio from './modules/portfolio'

export const router = createBrowserRouter([{
  path: '/',
  Component: DashboardLayout,
  children: [
    { index: true, Component: HealthPage },
    ...skills, ...projects, ...matching, ...portfolio,
    { path: '*', element: <a href="/">Страница не найдена. Вернуться к проверке</a> },
  ],
}])
